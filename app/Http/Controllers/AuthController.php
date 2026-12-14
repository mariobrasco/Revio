<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View
    {
        $demoUsers = User::whereIn('email', [
            'dev@revio.id',
            'expert@revio.id',
            'budi@revio.id',
            'company@revio.id',
            'admin@revio.id',
        ])->get();

        return view('auth.login', compact('demoUsers'));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'password.required' => 'Password wajib diisi',
        ]);

        // UC-11 & SM-06: Check account existence and status before authenticating
        $user = User::where('email', $credentials['email'])
            ->where('account_status', '!=', 'Deleted')
            ->first();

        if (! $user) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password salah']);
        }

        if ($user->account_status === 'Inactive') {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun dinonaktifkan. Hubungi Admin.']);
        }

        if (! Auth::attempt(['email' => $credentials['email'], 'password' => $credentials['password']])) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau password salah']);
        }

        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function demoLogin(User $user): RedirectResponse
    {
        if (! $user->isActive()) {
            return redirect()->route('login')->withErrors([
                'email' => 'Akun demo ini sedang nonaktif.',
            ]);
        }

        Auth::login($user);
        request()->session()->regenerate();

        return redirect()->route('dashboard');
    }

    public function showRegister(): View
    {
        return view('auth.register', [
            'skillsList' => User::SKILLS,
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'role' => ['required', Rule::in(['Developer', 'Expert', 'Perusahaan'])],
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'email',
                'max:150',
                Rule::unique('users', 'email')->where(fn ($q) => $q->where('account_status', '!=', 'Deleted')),
            ],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'skills' => ['required_if:role,Expert', 'array'],
            'skills.*' => [Rule::in(User::SKILLS)],
        ], [
            'name.required' => 'Nama wajib diisi',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah digunakan',
            'password.required' => 'Password wajib diisi',
            'password.min' => 'Password minimal 6 karakter',
            'password.confirmed' => 'Konfirmasi password tidak sama',
            'skills.required_if' => 'Pilih minimal satu keahlian untuk Expert',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'], // automatically hashed via model cast
            'role' => $validated['role'],
            'account_status' => 'Active',
            'balance' => 0,
            'reputation_score' => 0,
            'skills' => $validated['role'] === 'Expert' ? ($validated['skills'] ?? []) : null,
            'contact_email' => $validated['email'],
        ]);

        return redirect()->route('login')
            ->with('toast_ok', 'Registrasi berhasil. Silakan masuk dengan akun Anda.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
