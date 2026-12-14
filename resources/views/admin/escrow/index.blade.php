@extends('layouts.app')

@section('title', 'Manajemen Escrow · Revio')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Pengawasan Mekanisme Escrow</h1>
        <p class="mt-1 text-sm text-slate-600">Pantau dana tertahan, pencairan bounty, komisi platform 2,5%, dan selesaikan sengketa aktif (UC-16, FR-14).</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Dana Ditahan (Locked/Disputed)</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#0F172A] tabular-nums">Rp {{ number_format($stats['held'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Sudah Dicairkan</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#047857] tabular-nums">Rp {{ number_format($stats['released'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Komisi Platform (2,5%)</p>
            <p class="mt-1 font-heading font-bold text-xl text-[#B45309] tabular-nums">Rp {{ number_format($stats['commission'], 0, ',', '.') }}</p>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-4">
            <p class="text-xs text-slate-500">Sengketa Aktif</p>
            <p class="mt-1 font-heading font-bold text-xl {{ $stats['disputed'] > 0 ? 'text-rose-600' : 'text-[#0F172A]' }} tabular-nums">{{ $stats['disputed'] }}</p>
        </div>
    </div>

    <div class="flex flex-wrap gap-2">
        @foreach(['Semua', 'Locked', 'Released', 'Disputed', 'Refunded'] as $bs)
            <a href="{{ route('admin.escrow.index', ['bs' => $bs]) }}" class="px-3.5 py-1.5 rounded-full text-xs font-semibold border {{ $bountyFilter === $bs ? 'bg-[#0F172A] text-white border-[#0F172A]' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400' }}">
                {{ $bs }}
            </a>
        @endforeach
    </div>

    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-sm">
                <thead class="bg-[#F8FAFC] border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Proyek</th>
                        <th class="py-3 px-4">Status Dana</th>
                        <th class="py-3 px-4">Bounty</th>
                        <th class="py-3 px-4">Developer</th>
                        <th class="py-3 px-4">Expert</th>
                        <th class="py-3 px-4">Komisi (2,5%)</th>
                        <th class="py-3 px-4">Aksi / Keputusan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($projects as $project)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3.5 px-4">
                                <p class="font-semibold text-[#0F172A]">{{ $project->title }}</p>
                                <p class="text-xs text-slate-500">{{ $project->project_status }}</p>
                            </td>
                            <td class="py-3.5 px-4"><x-status-chip :status="$project->bounty_status" /></td>
                            <td class="py-3.5 px-4 font-semibold text-[#0F172A] tabular-nums">Rp {{ number_format($project->bounty_amount, 0, ',', '.') }}</td>
                            <td class="py-3.5 px-4 text-slate-700">{{ $project->developer->name }}</td>
                            <td class="py-3.5 px-4 text-slate-700">{{ $project->expert?->name ?? '-' }}</td>
                            <td class="py-3.5 px-4 text-slate-600 tabular-nums">{{ $project->commission_amount > 0 ? 'Rp '.number_format($project->commission_amount, 0, ',', '.') : '-' }}</td>
                            <td class="py-3.5 px-4">
                                @if($project->bounty_status === 'Disputed')
                                    <button type="button" onclick="openModal('modalDispute-{{ $project->id }}')" class="px-3 py-1.5 rounded-lg bg-rose-600 text-white text-xs font-semibold hover:bg-rose-700">
                                        Investigasi Sengketa
                                    </button>

                                    <div id="modalDispute-{{ $project->id }}" class="hidden fixed inset-0 z-50 bg-slate-900/50 p-4 items-center justify-center" onclick="if(event.target===this)closeModal('modalDispute-{{ $project->id }}')">
                                        <div class="bg-white border border-slate-200 rounded-xl shadow-lg w-full max-w-lg p-6 space-y-4">
                                            <div class="flex items-start justify-between border-b border-slate-200 pb-3">
                                                <div>
                                                    <h3 class="font-heading font-bold text-lg text-[#0F172A]">Investigasi Sengketa Escrow</h3>
                                                    <p class="mt-0.5 text-xs text-slate-600">Proyek: <strong>{{ $project->title }}</strong> (Rp {{ number_format($project->bounty_amount, 0, ',', '.') }})</p>
                                                </div>
                                                <button type="button" onclick="closeModal('modalDispute-{{ $project->id }}')" class="w-8 h-8 rounded-lg border border-slate-200 flex items-center justify-center text-slate-500">&times;</button>
                                            </div>

                                            <form method="POST" action="{{ route('admin.escrow.resolve', $project) }}" class="space-y-4">
                                                @csrf
                                                <div>
                                                    <label for="dec-{{ $project->id }}" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Keputusan Penyelesaian (SM-02)</label>
                                                    <select id="dec-{{ $project->id }}" name="decision" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
                                                        <option value="Release">Cairkan ke Expert (potong komisi 2,5%)</option>
                                                        <option value="Refund">Kembalikan dana penuh ke Developer</option>
                                                    </select>
                                                </div>

                                                <div>
                                                    <label for="note-{{ $project->id }}" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Catatan Investigasi</label>
                                                    <textarea id="note-{{ $project->id }}" name="resolution_note" rows="3" placeholder="Dasar keputusan penyelesaian sengketa…" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"></textarea>
                                                </div>

                                                <div class="flex gap-2.5 pt-2">
                                                    <button type="submit" class="flex-1 rounded-lg bg-[#0F172A] text-white py-2.5 text-sm font-semibold hover:bg-slate-800">Simpan Keputusan</button>
                                                    <button type="button" onclick="closeModal('modalDispute-{{ $project->id }}')" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                @elseif($project->resolution_decision)
                                    <span class="text-xs text-slate-600">{{ $project->resolution_decision }} &middot; {{ $project->resolution_note }}</span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 px-4 text-center text-sm text-slate-500">Tidak ada data escrow pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-3 pt-2">
        <h2 class="font-heading font-bold text-lg text-[#0F172A]">Log Transaksi Platform</h2>
        <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-sm">
                    <thead class="bg-[#F8FAFC] border-b border-slate-200 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-4">Tanggal</th>
                            <th class="py-3 px-4">Pengguna</th>
                            <th class="py-3 px-4">Jenis Transaksi</th>
                            <th class="py-3 px-4">Metode</th>
                            <th class="py-3 px-4">Nominal</th>
                            <th class="py-3 px-4">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($transactions as $tx)
                            <tr class="hover:bg-slate-50/70">
                                <td class="py-3 px-4 text-xs text-slate-600 tabular-nums">{{ $tx->created_at->format('d M Y H:i') }}</td>
                                <td class="py-3 px-4 font-medium text-[#0F172A]">{{ $tx->user?->name ?? '-' }}</td>
                                <td class="py-3 px-4 text-slate-700">{{ $tx->transaction_type }}</td>
                                <td class="py-3 px-4 text-slate-600">{{ $tx->payment_method }}</td>
                                <td class="py-3 px-4 font-semibold text-[#0F172A] tabular-nums">Rp {{ number_format($tx->amount, 0, ',', '.') }}</td>
                                <td class="py-3 px-4"><x-status-chip :status="$tx->transaction_status" /></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 px-4 text-center text-sm text-slate-500">Belum ada transaksi tercatat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
