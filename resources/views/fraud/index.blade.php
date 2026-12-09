<x-layouts.app title="Konsol Investigasi Dugaan Fraud &amp; Eskalasi Pengaduan">
    <div class="max-w-[1520px] mx-auto px-4 lg:px-6 pb-12 antialiased font-sans">
        @if (session('status'))
            <div class="mb-5 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-xs">
                <div class="flex items-center gap-2.5">
                    <svg class="w-4 h-4 text-emerald-600 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <span>{{ session('status') }}</span>
                </div>
                <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold">✕</button>
            </div>
        @endif

        <!-- TOP BAR: BREADCRUMB & HEADER -->
        <div class="mb-5">
            <div class="flex items-center gap-2 text-[11px] font-semibold text-slate-400">
                <span>Tata Kelola &amp; Keamanan</span>
                <span>&gt;</span>
                <span class="text-slate-600 font-bold">Investigasi Dugaan Fraud (PBI-15)</span>
            </div>

            <div class="flex flex-wrap items-start justify-between gap-4 mt-2">
                <div>
                    <h1 class="text-2xl font-black text-[#14171F] tracking-tight">
                        Konsol Investigasi &amp; Eskalasi Pengaduan Fraud
                    </h1>
                    <p class="text-xs text-slate-500 mt-1 max-w-3xl leading-relaxed">
                        Pusat pemantauan indikasi kecurangan proyek 3T, penelusuran bukti forensik digital SHA-256, dan eksekusi protokol pembekuan escrow.
                    </p>
                </div>

                <div class="flex items-center gap-3">
                    @if (auth()->user()->role_enum === 'admin_dinas')
                        <a href="{{ route('admin.users.index', ['tab' => 'fraud']) }}"
                           class="inline-flex items-center gap-2 px-4 py-2.5 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold rounded-full border border-slate-200/80 shadow-xs transition-all">
                            Konsol Akun &amp; RBAC
                        </a>
                    @endif

                    <a href="{{ route('fraud.create') }}"
                       class="inline-flex items-center gap-2 px-4 py-2.5 bg-[#FF5C2A] hover:bg-[#e04f22] text-white text-xs font-bold rounded-full shadow-sm hover:shadow-md transition-all">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Buat Laporan Indikasi Fraud
                    </a>
                </div>
            </div>
        </div>

        <!-- 4 KPI CARDS FOR FRAUD CONSOLE -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-gradient-to-br from-[#FF5C2A] to-[#EA4A18] text-white rounded-2xl p-5 shadow-sm flex items-start justify-between">
                <div>
                    <p class="text-[10px] font-extrabold tracking-wider text-orange-100 uppercase">Tiket Pengaduan &amp; Fraud</p>
                    <div class="text-2xl font-black mt-1">
                        {{ $fraudStats['active_count'] }} Kasus <span class="text-xs font-semibold text-orange-100">Aktif</span>
                    </div>
                    <div class="flex items-center gap-1.5 mt-2 text-[11px] font-bold text-orange-50">
                        <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                        {{ $fraudStats['kritis_count'] }} Prioritas Kritis • {{ $fraudStats['irjen_count'] }} Eskalasi Irjen
                    </div>
                </div>
                <div class="w-10 h-10 rounded-xl bg-white/15 flex items-center justify-center text-white">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126z" />
                    </svg>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs flex items-start justify-between">
                <div>
                    <p class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">Escrow Dibekukan</p>
                    <div class="text-2xl font-black text-[#14171F] mt-1">
                        {{ $fraudStats['frozen_count'] }} <span class="text-xs font-semibold text-slate-400">Proyek</span>
                    </div>
                    <p class="text-[11px] font-medium text-slate-500 mt-2">Penahanan termin sementara aktif</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs flex items-start justify-between">
                <div>
                    <p class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">Audit Forensik Berjalan</p>
                    <div class="text-2xl font-black text-[#14171F] mt-1">
                        {{ $fraudStats['forensic_count'] }} <span class="text-xs font-semibold text-slate-400">Berkas</span>
                    </div>
                    <p class="text-[11px] font-medium text-slate-500 mt-2">Verifikasi bukti &amp; uji lab material</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-cyan-50 border border-cyan-100 flex items-center justify-center text-cyan-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </div>
            </div>

            <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs flex items-start justify-between">
                <div>
                    <p class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">Kasus Selesai / Arsip</p>
                    <div class="text-2xl font-black text-[#14171F] mt-1">
                        {{ $fraudStats['closed_count'] }} <span class="text-xs font-semibold text-slate-400">Tiket</span>
                    </div>
                    <p class="text-[11px] font-medium text-emerald-600 mt-2 font-bold">Integritas Audit Trail SHA-256</p>
                </div>
                <div class="w-10 h-10 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                    </svg>
                </div>
            </div>
        </div>

        @include('fraud.partials.console', [
            'tickets' => $tickets,
            'fraudStats' => $fraudStats,
            'fraudRegions' => $fraudRegions,
            'investigators' => $investigators,
            'watchdogAlert' => $watchdogAlert,
            'fraudFilters' => $fraudFilters,
            'filterActionRoute' => route('fraud.index'),
            'includeTabInput' => false,
        ])
    </div>
</x-layouts.app>
