@extends('layouts.auth')

@section('title', 'Masuk · Revio')

@section('content')
<form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
    @csrf
    <div>
        <label for="email" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Email</label>
        <input
            id="email"
            name="email"
            type="email"
            value="{{ old('email') }}"
            placeholder="nama@email.com"
            class="w-full rounded-lg border px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#2563EB] {{ $errors->has('email') ? 'border-rose-500' : 'border-slate-300' }}"
            required
            autofocus
        >
        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Password</label>
        <input
            id="password"
            name="password"
            type="password"
            placeholder="Masukkan password"
            class="w-full rounded-lg border px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#2563EB] {{ $errors->has('password') ? 'border-rose-500' : 'border-slate-300' }}"
            required
        >
        @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

    <button type="submit" class="w-full rounded-lg bg-[#0F172A] text-white py-2.5 px-4 text-sm font-semibold hover:bg-slate-800 transition-colors">
        Masuk
    </button>
</form>

@if($demoUsers->isNotEmpty())
<div class="mt-6 pt-5 border-t border-slate-200">
    <p class="text-xs text-slate-500 mb-3">Akses cepat akun demo (password: <code class="px-1.5 py-0.5 rounded bg-slate-100 text-[#0F172A]">123456</code>):</p>
    <div class="flex flex-wrap gap-2">
        @foreach($demoUsers as $demo)
            <form method="POST" action="{{ route('demo.login', $demo) }}" class="m-0">
                @csrf
                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-semibold text-[#0F172A] hover:border-[#0F172A] hover:bg-slate-50 transition-colors">
                    {{ $demo->role }} ({{ explode(' ', $demo->name)[0] }})
                </button>
            </form>
        @endforeach
    </div>
</div>
@endif
@endsection
