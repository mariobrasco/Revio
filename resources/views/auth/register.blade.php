@extends('layouts.auth')

@section('title', 'Daftar Akun · Revio')

@section('content')
<form method="POST" action="{{ route('register.store') }}" class="space-y-4">
    @csrf
    <div>
        <label for="role" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Daftar sebagai</label>
        <select
            id="role"
            name="role"
            onchange="toggleSkills(this.value)"
            class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#2563EB]"
        >
            @foreach(['Developer', 'Expert', 'Perusahaan'] as $r)
                <option value="{{ $r }}" {{ old('role', 'Developer') === $r ? 'selected' : '' }}>{{ $r }}</option>
            @endforeach
        </select>
        @error('role') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div id="skillsWrapper" class="{{ old('role') === 'Expert' ? '' : 'hidden' }}">
        <p class="block text-xs font-semibold text-[#0F172A] mb-2">Keahlian Utama (wajib untuk Expert)</p>
        <div class="flex flex-wrap gap-2">
            @foreach($skillsList as $skill)
                <label class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-[#0F172A] cursor-pointer hover:border-slate-400">
                    <input type="checkbox" name="skills[]" value="{{ $skill }}" {{ in_array($skill, old('skills', [])) ? 'checked' : '' }} class="rounded text-[#2563EB] focus:ring-[#2563EB]">
                    <span>{{ $skill }}</span>
                </label>
            @endforeach
        </div>
        @error('skills') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="name" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Nama Lengkap / Nama Perusahaan</label>
        <input
            id="name"
            name="name"
            type="text"
            value="{{ old('name') }}"
            placeholder="Nama Anda atau nama perusahaan"
            class="w-full rounded-lg border px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#2563EB] {{ $errors->has('name') ? 'border-rose-500' : 'border-slate-300' }}"
            required
        >
        @error('name') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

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
        >
        @error('email') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Password</label>
        <input
            id="password"
            name="password"
            type="password"
            placeholder="Minimal 6 karakter"
            class="w-full rounded-lg border px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#2563EB] {{ $errors->has('password') ? 'border-rose-500' : 'border-slate-300' }}"
            required
        >
        @error('password') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password_confirmation" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Konfirmasi Password</label>
        <input
            id="password_confirmation"
            name="password_confirmation"
            type="password"
            placeholder="Ulangi password"
            class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:outline-none focus:border-[#2563EB]"
            required
        >
    </div>

    <button type="submit" class="w-full rounded-lg bg-[#0F172A] text-white py-2.5 px-4 text-sm font-semibold hover:bg-slate-800 transition-colors">
        Daftar Akun
    </button>
</form>

<script>
    function toggleSkills(role) {
        const el = document.getElementById('skillsWrapper');
        if (!el) return;
        el.classList.toggle('hidden', role !== 'Expert');
    }
</script>
@endsection
