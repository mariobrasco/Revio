@extends('layouts.app')

@section('title', 'Manajemen Pengguna · Revio')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Pengelolaan Pengguna</h1>
        <p class="mt-1 text-sm text-slate-600">Cari akun, aktifkan, nonaktifkan, atau hapus akun pengguna sesuai siklus status SM-06 (UC-17).</p>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col sm:flex-row gap-3">
        <input
            name="q"
            value="{{ $search }}"
            placeholder="Cari nama atau email pengguna…"
            class="flex-1 max-w-md rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none"
        >
        <select name="role" onchange="this.form.submit()" class="rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus:border-[#2563EB] focus:outline-none">
            <option value="Semua">Semua Peran</option>
            @foreach(['Developer', 'Expert', 'Perusahaan', 'Admin'] as $r)
                <option value="{{ $r }}" {{ $roleFilter === $r ? 'selected' : '' }}>{{ $r }}</option>
            @endforeach
        </select>
        <button type="submit" class="px-5 py-2 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800">Cari</button>
    </form>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="bg-[#F8FAFC] border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Nama</th>
                        <th class="py-3 px-4">Email</th>
                        <th class="py-3 px-4">Peran</th>
                        <th class="py-3 px-4">Status Akun</th>
                        <th class="py-3 px-4">Tindakan (SM-06)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($users as $u)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-4 font-semibold text-[#0F172A]">{{ $u->name }}</td>
                            <td class="py-3.5 px-4 text-slate-600">{{ $u->email }}</td>
                            <td class="py-3.5 px-4"><x-status-chip :status="$u->role" tone="info" /></td>
                            <td class="py-3.5 px-4"><x-status-chip :status="$u->account_status" /></td>
                            <td class="py-3.5 px-4">
                                @if($u->role !== 'Admin' && $u->account_status !== 'Deleted')
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if($u->account_status === 'Active')
                                            <form method="POST" action="{{ route('admin.users.status', $u) }}" class="m-0">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="account_status" value="Inactive">
                                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs font-semibold text-slate-700 hover:border-[#0F172A]">Nonaktifkan</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.users.status', $u) }}" class="m-0">
                                                @csrf
                                                @method('PATCH')
                                                <input type="hidden" name="account_status" value="Active">
                                                <button type="submit" class="px-3 py-1.5 rounded-lg border border-emerald-200 bg-[#ECFDF5] text-xs font-semibold text-[#047857]">Aktifkan</button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('admin.users.status', $u) }}" class="m-0" onsubmit="return confirm('Yakin menghapus akun {{ $u->name }}?')">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="account_status" value="Deleted">
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700">Hapus</button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 px-4 text-center text-sm text-slate-500">Data pengguna tidak ditemukan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div>{{ $users->links() }}</div>
</div>
@endsection
