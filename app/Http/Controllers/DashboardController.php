<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return match ($request->user()->role) {
            'Developer' => redirect()->route('developer.projects.index'),
            'Expert' => redirect()->route('expert.showcase.index'),
            'Perusahaan' => redirect()->route('company.talent.index'),
            'Admin' => redirect()->route('admin.escrow.index'),
            default => redirect()->route('login'),
        };
    }
}
