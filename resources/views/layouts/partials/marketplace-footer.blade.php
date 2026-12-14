<footer class="bg-[#0F172A] text-slate-300 border-t border-slate-800 noprint">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
            <div class="md:col-span-2 space-y-3">
                <a href="{{ route('home') }}" class="inline-flex items-center">
                    <x-revio-logo variant="light" size="md" />
                </a>
                <p class="text-sm text-slate-400 max-w-md leading-relaxed">
                    Marketplace code review asinkron dan portofolio talenta teknis dengan mekanisme escrow transparan. Dana bounty hanya cair setelah Developer memvalidasi hasil audit Expert.
                </p>
                <p class="text-xs text-slate-500">
                    Komisi platform tetap 2,5% per pencairan bounty yang tervalidasi.
                </p>
            </div>

            <div>
                <h4 class="font-heading text-sm font-bold text-white uppercase tracking-wider mb-3">Marketplace</h4>
                <ul class="space-y-2 text-sm">
                    <li><a href="{{ route('marketplace.browse') }}" class="hover:text-white transition-colors">Semua Katalog</a></li>
                    <li><a href="{{ route('marketplace.browse', ['type' => 'experts']) }}" class="hover:text-white transition-colors">Expert Terverifikasi</a></li>
                    <li><a href="{{ route('marketplace.browse', ['type' => 'bounties']) }}" class="hover:text-white transition-colors">Bounty Terbuka</a></li>
                    <li><a href="{{ route('home') }}#cara-kerja-escrow" class="hover:text-white transition-colors">Alur Kerja Escrow</a></li>
                </ul>
            </div>

            <div>
                <h4 class="font-heading text-sm font-bold text-white uppercase tracking-wider mb-3">Akun &amp; Legal</h4>
                <ul class="space-y-2 text-sm">
                    @auth
                        <li><a href="{{ route('dashboard') }}" class="hover:text-white transition-colors">Dashboard {{ auth()->user()->role }}</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="hover:text-white transition-colors">Masuk ke Akun</a></li>
                        <li><a href="{{ route('register') }}" class="hover:text-white transition-colors">Daftar Developer / Expert / Perusahaan</a></li>
                    @endauth
                    <li><a href="{{ route('legal.terms') }}" class="hover:text-white transition-colors">Syarat &amp; Ketentuan</a></li>
                    <li><a href="{{ route('legal.privacy') }}" class="hover:text-white transition-colors">Kebijakan Privasi</a></li>
                </ul>
            </div>
        </div>

        <div class="mt-10 pt-6 border-t border-slate-800 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-xs text-slate-500">
            <p>&copy; {{ date('Y') }} Revio. Platform Review Input Output untuk talenta rekayasa perangkat lunak.</p>
            <p>Escrow Terlindung &middot; Audit Asinkron &middot; Reputasi Terverifikasi</p>
        </div>
    </div>
</footer>
