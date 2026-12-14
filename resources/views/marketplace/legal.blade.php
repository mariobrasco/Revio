@extends('layouts.marketplace')

@section('title', ($page === 'terms' ? 'Syarat & Ketentuan' : 'Kebijakan Privasi').' · Revio')

@section('content')
<div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <div class="bg-white border border-slate-200 rounded-2xl p-6 sm:p-10 space-y-6">
        @if($page === 'terms')
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Syarat &amp; Ketentuan Platform Revio</h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                Ketentuan berikut mengatur penggunaan layanan code review asinkron, mekanisme escrow bounty, visibilitas premium, serta akses rekrutmen perusahaan di Revio.
            </p>
            <div class="space-y-4 text-sm text-slate-700 leading-relaxed">
                <div>
                    <h2 class="font-heading font-bold text-base text-[#0F172A]">1. Mekanisme Escrow &amp; Komisi</h2>
                    <p class="mt-1">Dana bounty yang ditentukan Developer dikunci di sistem escrow saat proyek dipublikasikan. Dana baru dicairkan ke saldo Expert setelah Developer memvalidasi hasil review, dengan pemotongan komisi platform sebesar 2,5%.</p>
                </div>
                <div>
                    <h2 class="font-heading font-bold text-base text-[#0F172A]">2. Penyelesaian Sengketa</h2>
                    <p class="mt-1">Apabila terjadi perbedaan pendapat antara Developer dan Expert terkait kesesuaian hasil review, salah satu pihak dapat mengajukan sengketa agar Admin meninjau dan menentukan pencairan atau pengembalian dana.</p>
                </div>
                <div>
                    <h2 class="font-heading font-bold text-base text-[#0F172A]">3. Visibilitas Premium &amp; Langganan Perusahaan</h2>
                    <p class="mt-1">Paket Visibilitas Premium menyematkan proyek pada posisi teratas Showcase selama durasi aktif. Langganan bulanan Perusahaan memberikan akses penuh ke portofolio serta kontak talenta selama 30 hari.</p>
                </div>
            </div>
        @else
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0F172A]">Kebijakan Privasi Revio</h1>
            <p class="text-sm text-slate-600 leading-relaxed">
                Revio menjaga kerahasiaan data akun, tautan repository proyek, dan informasi kontak talenta sesuai peran serta persetujuan pengguna.
            </p>
            <div class="space-y-4 text-sm text-slate-700 leading-relaxed">
                <div>
                    <h2 class="font-heading font-bold text-base text-[#0F172A]">1. Akses Tautan Repository &amp; Sandbox</h2>
                    <p class="mt-1">Tautan repository dan cloud sandbox proyek hanya dibuka kepada Expert yang klaimnya telah disetujui secara eksplisit oleh Developer pemilik proyek.</p>
                </div>
                <div>
                    <h2 class="font-heading font-bold text-base text-[#0F172A]">2. Kurasi Portofolio Expert</h2>
                    <p class="mt-1">Expert memiliki kendali penuh untuk mengatur visibilitas portofolio publik serta menyembunyikan riwayat review tertentu melalui pengaturan portofolio.</p>
                </div>
                <div>
                    <h2 class="font-heading font-bold text-base text-[#0F172A]">3. Perlindungan Kontak Rekrutmen</h2>
                    <p class="mt-1">Informasi kontak email, telepon, dan lampiran CV PDF hanya dapat diakses oleh Perusahaan dengan status langganan aktif yang telah terverifikasi.</p>
                </div>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-200">
            <a href="{{ route('home') }}" class="text-sm font-semibold text-[#2563EB] hover:underline">Kembali ke Beranda Marketplace</a>
        </div>
    </div>
</div>
@endsection
