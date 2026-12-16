<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\UserSession;
use App\Services\LogoutReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class LogoutController extends Controller
{
    public function logout(Request $request, LogoutReportService $reports)
    {
        $user = $request->user();

        try {
            if ($user) {
                $uuid = $request->session()->get('audit_session_uuid');

                $session = $uuid
                    ? UserSession::query()->where('uuid', $uuid)->where('user_id', $user->id)->first()
                    : $user->sessions()->whereNull('logout_at')->latest('login_at')->first();

                if ($session) {
                    $reports->handle($session, $user);
                }
            }
        } catch (\Throwable $e) {
            Log::error('Logout audit failed: '.$e->getMessage(), ['exception' => $e]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been logged out. The sales report has been generated.');
    }
}
