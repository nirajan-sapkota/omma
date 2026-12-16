<?php

namespace App\Http\Controllers;

use App\Services\SettingsService;
use Illuminate\Support\Facades\Storage;

class CompanyFaviconController extends Controller
{
    public function show(SettingsService $settings)
    {
        $company = $settings->company();

        if (! $company->favicon_path || ! Storage::disk('public')->exists($company->favicon_path)) {
            abort(404);
        }

        return response()->file(Storage::disk('public')->path($company->favicon_path), [
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }
}
