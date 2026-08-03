<?php

declare(strict_types=1);

namespace TerraSphere\Core\Http\Controllers\Admin;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use TerraSphere\Core\Demo\DemoMode;

final class DemoLoginController
{
    public function __construct(
        private readonly DemoMode $demo,
    ) {
    }

    public function store(Request $request, string $demoUser): RedirectResponse
    {
        abort_unless($this->demo->enabled(), 404);

        $user = $this->demo->startSession($demoUser);

        abort_if($user === null, 404);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $request->session()->put(DemoMode::SESSION_KEY, $this->demo->currentWindow());

        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        return redirect()->route('terrasphere.admin.dashboard');
    }
}
