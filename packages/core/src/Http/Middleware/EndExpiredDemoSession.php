<?php

declare(strict_types=1);

namespace TerraSphere\Core\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use TerraSphere\Core\Demo\DemoMode;

/**
 * Signs a demo user out when their demo window has expired (and the demo
 * content has been reset).
 */
final class EndExpiredDemoSession
{
    public function __construct(
        private readonly DemoMode $demo,
    ) {
    }

    public function handle(Request $request, Closure $next): Response|RedirectResponse
    {
        if (! $this->demo->isDemoUser($request->user())) {
            return $next($request);
        }

        if ($this->demo->enabled() && $this->demo->isSessionValid($request->session()->get(DemoMode::SESSION_KEY))) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('terrasphere.admin.login')
            ->withErrors(['login' => 'The demo session has expired and the demo data has been reset.']);
    }
}
