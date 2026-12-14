@extends('layouts.app')

@section('title', 'Unggah Proyek · Revio')

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
        <div>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Unggah Proyek &amp; Kunci Bounty</h1>
            <p class="mt-1 text-sm text-slate-600">Dana bounty dikunci di escrow (UC-12) dan baru cair setelah Anda memvalidasi review (UC-06).</p>
        </div>
        <a href="{{ route('developer.projects.index') }}" class="px-4 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-[#0F172A] hover:border-[#0F172A] shrink-0">
            Kembali
        </a>
    </div>

    <div class="bg-white border border-slate-200 rounded-xl p-6 sm:p-8">
        <form method="POST" action="{{ route('developer.projects.store') }}" enctype="multipart/form-data" class="space-y-5">
            @csrf
            <div>
                <label for="title" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Judul Proyek</label>
                <input id="title" name="title" type="text" value="{{ old('title') }}" placeholder="Contoh: Sistem Kasir REST API Laravel" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#2563EB] focus:outline-none" required>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="repository_link" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Tautan Repository (wajib)</label>
                    <input id="repository_link" name="repository_link" type="url" value="{{ old('repository_link') }}" placeholder="https://github.com/username/repo" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#2563EB] focus:outline-none" required>
                </div>

                <div>
                    <label for="sandbox_link" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Tautan Cloud Sandbox (wajib)</label>
                    <input id="sandbox_link" name="sandbox_link" type="url" value="{{ old('sandbox_link') }}" placeholder="https://codesandbox.io/s/..." class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#2563EB] focus:outline-none" required>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="skill_category" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Kategori Keahlian</label>
                    <select id="skill_category" name="skill_category" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm bg-white focus:border-[#2563EB] focus:outline-none">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}" {{ old('skill_category') === $cat ? 'selected' : '' }}>{{ $cat }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="bounty_amount" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Nominal Bounty (Rp)</label>
                    <input id="bounty_amount" name="bounty_amount" type="number" min="10000" step="5000" value="{{ old('bounty_amount', 150000) }}" oninput="updateBreakdown(this.value)" class="w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:border-[#2563EB] focus:outline-none" required>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-[#F8FAFC] p-4 text-sm text-slate-700" id="bountyBreakdown">
                Saldo Anda: <strong>Rp {{ number_format($balance, 0, ',', '.') }}</strong>. Expert menerima bounty setelah dipotong komisi 2,5%.
            </div>

            <div>
                <label for="images" class="block text-xs font-semibold text-[#0F172A] mb-1.5">Gambar Pratinjau Antarmuka (opsional, maks 5 gambar)</label>
                <input id="images" name="images[]" type="file" accept="image/*" multiple class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm bg-white">
            </div>

            <label class="flex items-center gap-2 text-xs text-slate-600 cursor-pointer">
                <input type="checkbox" name="simulate_error" value="1" class="rounded text-[#2563EB]">
                <span>Simulasikan gangguan gerbang pembayaran (demo Exception UC-12)</span>
            </label>

            <div class="pt-2">
                <button type="submit" class="px-6 py-2.5 rounded-lg bg-[#0F172A] text-white text-sm font-semibold hover:bg-slate-800 transition-colors">
                    Unggah &amp; Kunci Bounty
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    const userBalance = {{ $balance }};
    function updateBreakdown(raw) {
        const val = Number(raw || 0);
        const box = document.getElementById('bountyBreakdown');
        if (val >= 10000 && box) {
            const comm = Math.round(val * 0.025);
            const net = val - comm;
            box.innerHTML = `Expert menerima <strong>Rp ${net.toLocaleString('id-ID')}</strong> (komisi platform 2,5%: Rp ${comm.toLocaleString('id-ID')}). Saldo Anda: <strong>Rp ${userBalance.toLocaleString('id-ID')}</strong>.`;
        }
    }
    updateBreakdown(document.getElementById('bounty_amount').value);
</script>
@endsection
