<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * UC-17: Mengelola Data Pengguna (SM-06)
 */
class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $roleFilter = $request->query('role', 'Semua');

        $query = User::query()->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if (in_array($roleFilter, User::ROLES, true)) {
            $query->where('role', $roleFilter);
        }

        $users = $query->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users', 'search', 'roleFilter'));
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->role === 'Admin') {
            return back()->with('toast_err', 'Akun Admin sistem tidak dapat diubah statusnya.');
        }

        if ($user->account_status === 'Deleted') {
            return back()->with('toast_err', 'Akun yang sudah dihapus bersifat permanen (final state SM-06).');
        }

        $validated = $request->validate([
            'account_status' => ['required', 'in:Active,Inactive,Deleted'],
        ]);

        $user->account_status = $validated['account_status'];
        $user->save();

        $label = match ($validated['account_status']) {
            'Active' => 'diaktifkan kembali',
            'Inactive' => 'dinonaktifkan',
            'Deleted' => 'dihapus',
        };

        return back()->with('toast_ok', "Akun {$user->name} berhasil {$label}.");
    }
}
