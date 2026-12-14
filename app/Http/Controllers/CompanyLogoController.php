<?php

namespace App\Http\Controllers;

use App\Services\SettingsService;

class CompanyLogoController extends Controller
{
    public function show(SettingsService $settings)
    {
        $company = $settings->company();

        if (! $company->logo_path) {
            abort(404);
        }

        $path = storage_path('app/public/'.$company->logo_path);

        if (! is_file($path)) {
            abort(404);
        }

        return response()->file($path, [
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
