<?php

declare(strict_types=1);

namespace TerraSphere\Core\Demo;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use TerraSphere\Core\Localization\LocalizationManager;
use TerraSphere\Core\Models\FieldSet;
use TerraSphere\Core\Models\Menu;
use TerraSphere\Core\Models\MenuItem;
use TerraSphere\Core\Models\Page;
use TerraSphere\Core\Models\User;

/**
 * Demo login with a shared, time-limited demo window.
 *
 * The window starts at the first demo login after a reset. When it expires,
 * content created during the window is deleted, the demo seeders restore the
 * seeded content, and every demo session started in that window ends.
 */
final class DemoMode
{
    public const SESSION_KEY = 'terrasphere_demo_window';

    private const WINDOW_CACHE_KEY = 'terrasphere.demo.window_started_at';

    public function __construct(
        private readonly LocalizationManager $localization,
    ) {
    }

    public function enabled(): bool
    {
        return (bool) config('terrasphere.demo.enabled', false);
    }

    /**
     * @return list<array{key: string, name: string}>
     */
    public function loginOptions(): array
    {
        if (! $this->enabled()) {
            return [];
        }

        $options = [];

        foreach ($this->users() as $key => $user) {
            $options[] = ['key' => $key, 'name' => $user['name']];
        }

        return $options;
    }

    public function isDemoUser(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return in_array($user->email, array_column($this->users(), 'email'), true);
    }

    /**
     * Returns the demo user for the key, creating it when needed, and starts
     * a new demo window when none is running.
     */
    public function startSession(string $key): ?User
    {
        $config = $this->users()[$key] ?? null;

        if (! $this->enabled() || $config === null) {
            return null;
        }

        $this->resetIfExpired();

        $user = $this->ensureUser($config);

        if ($this->windowStartedAt() === null) {
            Cache::forever(self::WINDOW_CACHE_KEY, now()->getTimestamp());
        }

        return $user;
    }

    /**
     * The window the current demo session belongs to, stored in its session.
     */
    public function currentWindow(): ?int
    {
        return $this->windowStartedAt()?->getTimestamp();
    }

    public function expiresAt(): ?CarbonImmutable
    {
        return $this->windowStartedAt()?->addMinutes($this->sessionMinutes());
    }

    public function isSessionValid(mixed $sessionWindow): bool
    {
        $this->resetIfExpired();

        return $sessionWindow !== null && (int) $sessionWindow === $this->currentWindow();
    }

    public function resetIfExpired(): bool
    {
        $expiresAt = $this->expiresAt();

        if ($expiresAt === null || $expiresAt->isFuture()) {
            return false;
        }

        // Only one request resets; the others see the cleared window afterwards.
        return (bool) Cache::lock('terrasphere.demo.reset', 300)->get(function (): bool {
            if ($this->expiresAt()?->isFuture() !== false) {
                return false;
            }

            $this->reset();

            return true;
        });
    }

    /**
     * Deletes content created since the window started and restores the
     * seeded demo content. Content that existed before the window is kept.
     */
    public function reset(): void
    {
        $startedAt = $this->windowStartedAt();

        DB::transaction(function () use ($startedAt): void {
            if ($startedAt !== null) {
                $this->deleteContentCreatedSince($startedAt);
            }

            foreach ((array) config('terrasphere.demo.seeders', []) as $seeder) {
                /** @var Seeder $instance */
                $instance = app($seeder);
                $instance->setContainer(app())->__invoke();
            }
        });

        Cache::forget(self::WINDOW_CACHE_KEY);
    }

    private function deleteContentCreatedSince(CarbonImmutable $startedAt): void
    {
        // Delete children before parents: the self-referencing cascade on
        // menu_items leaves rows behind in MySQL.
        MenuItem::query()->where('created_at', '>=', $startedAt)->whereNotNull('parent_id')->delete();
        MenuItem::query()->where('created_at', '>=', $startedAt)->delete();

        Menu::query()->where('created_at', '>=', $startedAt)->get()->each(function (Menu $menu): void {
            MenuItem::query()->where('menu_id', $menu->getKey())->whereNotNull('parent_id')->delete();
            MenuItem::query()->where('menu_id', $menu->getKey())->delete();
            $menu->delete();
        });

        Page::query()->where('created_at', '>=', $startedAt)->get()->each(function (Page $page): void {
            $this->localization->deleteTranslations('page', $page->id);
            $page->delete();
        });

        FieldSet::query()->where('created_at', '>=', $startedAt)->delete();
    }

    /**
     * @param array{name: string, username: string, email: string} $config
     */
    private function ensureUser(array $config): User
    {
        return DB::transaction(function () use ($config): User {
            $now = now();
            $user = User::query()->withTrashed()->firstOrNew(['email' => $config['email']]);

            $user->forceFill([
                'username' => $config['username'],
                'status' => 'active',
                'deleted_at' => null,
            ]);

            if (! $user->exists) {
                // Demo users only sign in through the demo login.
                $user->forceFill([
                    'password' => Str::random(64),
                    'email_verified_at' => $now,
                    'password_changed_at' => $now,
                ]);
            }

            $user->save();

            if (! DB::table('user_profiles')->where('user_id', $user->getKey())->exists()) {
                DB::table('user_profiles')->insert([
                    'user_id' => $user->getKey(),
                    'display_name' => $config['name'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            return $user;
        });
    }

    private function windowStartedAt(): ?CarbonImmutable
    {
        $timestamp = Cache::get(self::WINDOW_CACHE_KEY);

        return is_numeric($timestamp) ? CarbonImmutable::createFromTimestamp((int) $timestamp) : null;
    }

    private function sessionMinutes(): int
    {
        return max(1, (int) config('terrasphere.demo.session_minutes', 120));
    }

    /**
     * @return array<string, array{name: string, username: string, email: string}>
     */
    private function users(): array
    {
        return (array) config('terrasphere.demo.users', []);
    }
}
