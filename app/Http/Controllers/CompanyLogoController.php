<?php

namespace App\Http\Controllers;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Storage;

class CompanyLogoController extends Controller
{
    public function show(SettingsService $settings)
    {
        $company = $settings->company();

        if (! $company->logo_path || ! Storage::disk('public')->exists($company->logo_path)) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($company->logo_path), [
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
