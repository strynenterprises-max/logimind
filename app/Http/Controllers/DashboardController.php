<?php

namespace App\Http\Controllers;

use App\Services\OperationsDashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Operational command center.
     */
    public function index(OperationsDashboardService $dashboard): View|RedirectResponse
    {
        $user = auth()->user();

        // Platform SuperAdmin belongs on the host control center unless actively impersonating a tenant
        if ($user?->is_super_admin && ! session()->has('break_glass_session_id')) {
            return redirect()->route('superadmin.dashboard');
        }

        return view('dashboard', [
            'dashboard' => $dashboard->forUser($user),
        ]);
    }
}
