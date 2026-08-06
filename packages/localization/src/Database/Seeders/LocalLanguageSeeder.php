<?php

declare(strict_types=1);

namespace TerraSphere\Localization\Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;
use TerraSphere\Localization\Models\Language;

/**
 * Seeds Danish and German as additional local test languages.
 *
 * Idempotent: languages are matched by locale. The default language is left untouched.
 */
final class LocalLanguageSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'development', 'testing'])) {
            throw new RuntimeException('The local language seeder cannot run in this environment.');
        }

        $fallbackId = Language::query()->where('is_default', true)->value('id');

        $languages = [
            'da' => ['name' => 'Danish', 'native_name' => 'Dansk', 'flag' => '🇩🇰'],
            'de' => ['name' => 'German', 'native_name' => 'Deutsch', 'flag' => '🇩🇪'],
        ];

        foreach ($languages as $locale => $attributes) {
            $language = Language::query()->firstOrNew(['locale' => $locale]);

            $language->fill([
                ...$attributes,
                'direction' => 'ltr',
                'fallback_language_id' => $language->exists
                    ? $language->fallback_language_id
                    : $fallbackId,
                'position' => $language->exists
                    ? $language->position
                    : (int) Language::query()->max('position') + 1,
            ]);

            if (! $language->exists) {
                $language->is_default = false;
            }

            $language->save();
        }
    }
}
