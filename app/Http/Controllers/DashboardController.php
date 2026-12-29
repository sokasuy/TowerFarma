<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('dashboard', [
            'stats' => $request->user()->can('FormMasterUser') ? [
                'users' => User::count(),
                'activeUsers' => User::where('is_active', true)->withinPeriod()->count(),
                'roles' => Role::count(),
            ] : null,
        ]);
    }
}
