<?php

namespace App\Http\Middleware;

use App\Services\SettingsService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyRuntimeSettings
{
    public function __construct(protected SettingsService $settings) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->settings->applyRuntimeSettings();

        return $next($request);
    }
}
