<?php

declare(strict_types=1);

namespace TerraSphere\Core\Console;

use Illuminate\Console\Command;
use TerraSphere\Core\Demo\DemoMode;

final class ResetDemoCommand extends Command
{
    protected $signature = 'terrasphere:demo-reset
        {--force : Reset now, even when the demo window has not expired}';

    protected $description = 'Reset the demo content when the demo window has expired';

    public function handle(DemoMode $demo): int
    {
        if (! $demo->enabled()) {
            $this->warn('Demo login is disabled (DEMO_LOGIN=false). Nothing to reset.');

            return self::SUCCESS;
        }

        if ($this->option('force')) {
            $demo->reset();
            $this->info('Demo content reset.');

            return self::SUCCESS;
        }

        $this->info($demo->resetIfExpired()
            ? 'Demo window expired: demo content reset.'
            : 'Demo window still running or not started. Nothing to reset.');

        return self::SUCCESS;
    }
}
