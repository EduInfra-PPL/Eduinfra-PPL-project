@php
    $sStats = $sessionStats ?? [
        'active_sessions' => 0,
        'failed_attempts' => 0,
        'hash_checked' => 0,
        'merkle_short' => '00000000 ... 00000000',
        'token_ttl_hours' => 8,
        'safe_count' => 0,
        'warning_count' => 0,
        'blocked_count' => 0,
    ];
    $sLogs = $sessionLogs ?? collect();
    $sPolicy = $sessionPolicy ?? [
        'token_ttl_hours' => 8,
        'require_2fa' => true,
        'rate_limit_max' => 5,
        'geo_anomaly_alert' => true,
    ];
@endphp

<div x-data="{
        logs: {{ \Illuminate\Support\Js::from($sLogs) }},
        activeCategory: 'all',
        searchQuery: '',
        timeframe: 'all',
        payloadModalOpen: false,
        selectedLog: null,
        policyModalOpen: false,
        get filteredLogs() {
            return this.logs.filter(item => {
                const matchCat = this.activeCategory === 'all' || item.category === this.activeCategory;
                const q = this.searchQuery.trim().toLowerCase();
                const matchSearch = !q ||
                    item.session_id.toLowerCase().includes(q) ||
                    item.actor_name.toLowerCase().includes(q) ||
                    item.ip_address.toLowerCase().includes(q) ||
                    item.activity_title.toLowerCase().includes(q) ||
                    item.region_name.toLowerCase().includes(q);
                return matchCat && matchSearch;
            });
        },
        openPayload(log) {
            this.selectedLog = log;
            this.payloadModalOpen = true;
        }
    }"
     @open-session-policy.window="policyModalOpen = true"
     class="space-y-6">

    <!-- BANNER: AUDIT TRAIL & INTEGRITAS KRIPTOGRAFIS -->
    <div class="bg-white rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs flex flex-wrap items-center justify-between gap-5">
        <div class="flex items-start gap-4 max-w-2xl">
            <div class="w-11 h-11 rounded-2xl bg-[#14171F] text-[#FF5C2A] flex items-center justify-center shrink-0 shadow-xs">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2.5">
                    <h2 class="text-base font-black text-[#14171F] tracking-tight">
                        Audit Trail &amp; Integritas Kriptografis
                    </h2>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Node Jakarta-Pusat • Sinkronisasi Real-time
                    </span>
                </div>
                <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                    Pencatatan real-time immutable setiap transaksi data, token otentikasi BSrE, eskalasi izin RBAC, serta deteksi anomali sesi transmisi satelit VSAT pada ekosistem sekolah 3T.
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-3 bg-[#F8FAFC] border border-slate-200/80 rounded-2xl p-3.5">
            <div>
                <div class="text-[9px] font-black uppercase tracking-wider text-slate-400">
                    Hash Blok Terakhir (Merkle Root)
                </div>
                <div class="text-xs font-mono font-bold text-[#14171F] mt-0.5">
                    {{ $sStats['merkle_short'] }}
                </div>
            </div>
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-extrabold">
                <svg class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 20 20">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                BSrE Sign Valid
            </span>
        </div>
    </div>

    <!-- 4 METRIC CARDS FOR SESSION & ACTIVITY -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs space-y-3">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">Sesi Aktif Saat Ini</p>
                    <div class="text-2xl font-black text-[#14171F] mt-1">
                        {{ $sStats['active_sessions'] }} <span class="text-xs font-semibold text-slate-400">Sesi</span>
                    </div>
                </div>
                <div class="w-9 h-9 rounded-xl bg-emerald-50 border border-emerald-100 flex items-center justify-center text-emerald-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.288 15.038a5.25 5.25 0 017.424 0M5.106 11.856c3.807-3.808 9.98-3.808 13.788 0M1.924 8.674c5.565-5.565 14.587-5.565 20.152 0" />
                    </svg>
                </div>
            </div>
            <div class="flex items-center gap-2 text-[11px]">
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">• Live Monitoring</span>
                <span class="text-slate-400">Akun terverifikasi</span>
            </div>
            <svg class="w-full h-6 text-emerald-500" viewBox="0 0 180 24" fill="none">
                <path d="M2 20 C 30 14, 55 8, 90 12 C 125 16, 150 6, 178 4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
            </svg>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs space-y-3">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">Upaya Gagal / Tertahan</p>
                    <div class="text-2xl font-black text-rose-600 mt-1">
                        {{ $sStats['failed_attempts'] }} <span class="text-xs font-semibold text-slate-400">Percobaan</span>
                    </div>
                </div>
                <div class="w-9 h-9 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                    </svg>
                </div>
            </div>
            <div class="flex items-center gap-2 text-[11px]">
                <span class="px-2 py-0.5 rounded-full bg-rose-50 text-rose-700 font-bold">Rate Limit {{ $sPolicy['rate_limit_max'] ?? 5 }}x/mnt</span>
                <span class="text-slate-400">&amp; Validasi RBAC</span>
            </div>
            <svg class="w-full h-6 text-rose-500" viewBox="0 0 180 24" fill="none">
                <path d="M2 18 L 45 16 L 85 10 L 125 18 L 155 6 L 178 14" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" />
            </svg>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs space-y-3">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">Integritas Data (SHA-256)</p>
                    <div class="text-2xl font-black text-[#14171F] mt-1">
                        100% <span class="text-xs font-bold text-emerald-600">Valid</span>
                    </div>
                </div>
                <div class="w-9 h-9 rounded-xl bg-sky-50 border border-sky-100 flex items-center justify-center text-sky-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
            </div>
            <div class="flex items-center gap-2 text-[11px]">
                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-bold">Zero Tampering</span>
                <span class="text-slate-400">{{ $sStats['hash_checked'] }} Hash-checked</span>
            </div>
            <div class="grid grid-cols-4 gap-1.5 pt-2">
                <div class="h-1.5 rounded-full bg-emerald-500"></div>
                <div class="h-1.5 rounded-full bg-emerald-500"></div>
                <div class="h-1.5 rounded-full bg-emerald-500"></div>
                <div class="h-1.5 rounded-full bg-emerald-500"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-5 border border-slate-100 shadow-xs space-y-3">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-[10px] font-extrabold tracking-wider text-slate-400 uppercase">Masa Berlaku Token</p>
                    <div class="text-2xl font-black text-[#14171F] mt-1">
                        {{ $sStats['token_ttl_hours'] }} <span class="text-xs font-semibold text-slate-400">Jam Maks</span>
                    </div>
                </div>
                <div class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            </div>
            <div class="flex items-center gap-2 text-[11px]">
                <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-bold">OAuth2 + Session Tab</span>
                <span class="text-slate-400">Strict Timeout</span>
            </div>
            <div class="w-full h-1.5 rounded-full bg-slate-200 overflow-hidden mt-2">
                <div class="h-full bg-[#14171F] rounded-full" style="width: 55%"></div>
            </div>
        </div>
    </div>

    <!-- FILTER & SEARCH BAR -->
    <div class="bg-white rounded-2xl lg:rounded-3xl p-4 border border-slate-100 shadow-xs flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-1.5 p-1 bg-[#F8FAFC] border border-slate-200/70 rounded-full text-xs font-bold">
            <button type="button" @click="activeCategory = 'all'"
                    :class="activeCategory === 'all' ? 'bg-[#14171F] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-full transition-all">Semua Aktivitas</button>
            <button type="button" @click="activeCategory = 'auth'"
                    :class="activeCategory === 'auth' ? 'bg-[#14171F] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-full transition-all">Login &amp; Otentikasi</button>
            <button type="button" @click="activeCategory = 'rbac'"
                    :class="activeCategory === 'rbac' ? 'bg-[#14171F] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-full transition-all">Modifikasi Hak Akses</button>
            <button type="button" @click="activeCategory = 'fraud'"
                    :class="activeCategory === 'fraud' ? 'bg-[#14171F] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900'"
                    class="px-3.5 py-1.5 rounded-full transition-all">Eskalasi Fraud</button>
            <button type="button" @click="activeCategory = 'blocked'"
                    :class="activeCategory === 'blocked' ? 'bg-[#14171F] text-white shadow-xs' : 'text-rose-600 hover:text-rose-700'"
                    class="px-3.5 py-1.5 rounded-full transition-all">Percobaan Ditolak</button>
        </div>

        <div class="flex items-center gap-2">
            <input type="text" x-model="searchQuery" placeholder="Cari ID Sesi, Nama, IP..."
                   class="px-4 py-2 text-xs rounded-full bg-[#F8FAFC] border border-slate-200/80 focus:border-[#FF5C2A] focus:bg-white focus:outline-none w-56">
            <button type="button" @click="activeCategory = 'all'; searchQuery = ''" title="Reset"
                    class="w-8 h-8 rounded-full bg-[#F8FAFC] border border-slate-200/80 flex items-center justify-center text-slate-500 hover:text-slate-800">
                ↻
            </button>
        </div>
    </div>

    <!-- TABLE: LOG AUDIT FORENSIK & SESI TERVERIFIKASI -->
    <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <h3 class="text-base font-black text-[#14171F]">Log Audit Forensik &amp; Sesi Terverifikasi</h3>
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-[10px] font-bold text-slate-500"
                      x-text="'Menampilkan ' + filteredLogs.length + ' Entri'"></span>
            </div>
            <div class="flex items-center gap-4 text-[11px] font-bold">
                <span class="inline-flex items-center gap-1.5 text-emerald-600"><span class="w-2 h-2 rounded-full bg-emerald-500"></span> Normal (TLS 1.3)</span>
                <span class="inline-flex items-center gap-1.5 text-amber-600"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Review Audit</span>
                <span class="inline-flex items-center gap-1.5 text-rose-600"><span class="w-2 h-2 rounded-full bg-rose-500"></span> Insiden Ditolak</span>
            </div>
        </div>

        <div class="overflow-x-auto mt-2">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[10px] font-black uppercase tracking-wider text-slate-400 border-b border-slate-100">
                        <th class="py-3.5 pr-4">Timestamp &amp; Sesi ID</th>
                        <th class="py-3.5 pr-4">Pengguna &amp; Perangkat</th>
                        <th class="py-3.5 pr-4">Aktivitas &amp; Tindakan</th>
                        <th class="py-3.5 pr-4">Alamat IP &amp; Wilayah Spasial</th>
                        <th class="py-3.5 pr-4">Tingkat Keamanan</th>
                        <th class="py-3.5 text-right">Integritas Hash SHA-256</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <template x-for="log in filteredLogs" :key="log.session_id">
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-4 pr-4 align-top whitespace-nowrap">
                                <div class="font-extrabold text-[#14171F]" x-text="log.date_label + ' • ' + log.time_label"></div>
                                <div class="text-[10px] font-mono text-slate-400 mt-1" x-text="log.session_id"></div>
                            </td>

                            <td class="py-4 pr-4 align-top">
                                <div class="flex items-start gap-2.5">
                                    <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-xs shrink-0"
                                         :class="log.security_level === 'blocked' ? 'bg-rose-100 text-rose-700' : 'bg-slate-100 text-slate-700'"
                                         x-text="log.actor_initials"></div>
                                    <div>
                                        <div class="font-extrabold text-[#14171F]" x-text="log.actor_name"></div>
                                        <div class="text-[10px] font-bold text-[#FF5C2A]" x-text="log.actor_role"></div>
                                        <div class="text-[10px] text-slate-400 mt-0.5" x-text="log.device"></div>
                                    </div>
                                </div>
                            </td>

                            <td class="py-4 pr-4 align-top max-w-[270px]">
                                <div class="font-extrabold text-[#14171F]"
                                     :class="log.security_level === 'blocked' ? 'text-rose-600' : ''"
                                     x-text="log.activity_title"></div>
                                <p class="text-[11px] text-slate-500 mt-0.5 leading-snug" x-text="log.activity_desc"></p>
                                <span class="inline-block mt-1.5 text-[10px] font-bold px-2 py-0.5 rounded bg-slate-100 text-slate-600"
                                      x-text="log.security_flag"></span>
                            </td>

                            <td class="py-4 pr-4 align-top">
                                <div class="font-mono font-bold text-[#14171F]"
                                     :class="log.security_level === 'blocked' ? 'text-rose-600' : ''"
                                     x-text="log.ip_address"></div>
                                <div class="text-[11px] text-slate-600 font-semibold mt-0.5" x-text="log.region_name"></div>
                                <div class="text-[10px] text-slate-400" x-text="log.network_channel"></div>
                            </td>

                            <td class="py-4 pr-4 align-top whitespace-nowrap">
                                <template x-if="log.security_level === 'safe'">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Sukses (Aman)
                                    </span>
                                </template>
                                <template x-if="log.security_level === 'warning'">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Peringatan / Audit Log
                                    </span>
                                </template>
                                <template x-if="log.security_level === 'blocked'">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span> Diblokir / Insiden
                                    </span>
                                </template>
                            </td>

                            <td class="py-4 align-top text-right whitespace-nowrap">
                                <div class="font-mono text-[11px] text-slate-500" x-text="log.sha256_short"></div>
                                <button type="button" @click="openPayload(log)"
                                        class="mt-1 text-[11px] font-bold text-[#FF5C2A] hover:underline">
                                    Lihat Payload JSON
                                </button>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- SPATIAL MAP CARD: PERSEBARAN SPASIAL SESI AKTIF -->
    <div class="bg-white rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex items-start gap-3">
                <div class="w-9 h-9 rounded-xl bg-orange-50 text-[#FF5C2A] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582" />
                    </svg>
                </div>
                <div>
                    <h3 class="text-sm font-black text-[#14171F]">Persebaran Spasial Sesi Aktif (Fokus Satelit Wilayah 3T)</h3>
                    <p class="text-[11px] text-slate-400">Pemetaan koordinat geo-IP &amp; transponder VSAT pada perbatasan Kalimantan, gugus kepulauan NTT, dan pegunungan Papua.</p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-4 text-[11px] font-bold">
                <span class="inline-flex items-center gap-1.5 text-emerald-700"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Sesi Aman</span>
                <span class="inline-flex items-center gap-1.5 text-amber-600"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Sinyal Lemah / Latensi</span>
                <span class="inline-flex items-center gap-1.5 text-[#FF5C2A]"><span class="w-2.5 h-2.5 rounded-full bg-[#FF5C2A]"></span> Anomali Terisolasi</span>
            </div>
        </div>

        <div class="relative rounded-2xl overflow-hidden border border-slate-200/80 bg-slate-100 h-[340px]">
            <div id="sessions-spatial-map" class="w-full h-full"></div>

            <div class="absolute bottom-3 left-3 z-10 px-3.5 py-2 rounded-xl bg-[#14171F]/90 text-white text-[11px] font-bold backdrop-blur-xs flex items-center gap-2.5 shadow-lg">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span class="font-mono">SAT-GEO-BRIsat-R1 / Merah-Putih</span>
                <span class="text-slate-400">Aktif: {{ $sStats['active_sessions'] }} Sesi Terhubung</span>
            </div>
        </div>
    </div>

    <!-- MODAL: LIHAT PAYLOAD JSON -->
    <div x-show="payloadModalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="payloadModalOpen = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div>
                    <h4 class="text-sm font-black text-[#14171F]">Payload Forensik JSON</h4>
                    <p class="text-[11px] font-mono text-slate-400" x-text="selectedLog ? selectedLog.session_id : ''"></p>
                </div>
                <button type="button" @click="payloadModalOpen = false" class="text-slate-400 hover:text-slate-700">✕</button>
            </div>
            <pre class="p-4 rounded-2xl bg-[#14171F] text-emerald-300 text-[11px] font-mono overflow-x-auto max-h-80"
                 x-text="selectedLog ? selectedLog.payload_json : ''"></pre>
            <div class="text-right">
                <button type="button" @click="payloadModalOpen = false" class="px-5 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-xs font-bold text-slate-700">Tutup</button>
            </div>
        </div>
    </div>

    <!-- MODAL: KONFIGURASI KEBIJAKAN SESI -->
    <div x-show="policyModalOpen" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
        <div @click.away="policyModalOpen = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-4">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <h4 class="text-base font-black text-[#14171F]">Konfigurasi Kebijakan Sesi</h4>
                <button type="button" @click="policyModalOpen = false" class="text-slate-400 hover:text-slate-700">✕</button>
            </div>

            <form method="POST" action="{{ route('admin.users.session-policy') }}" class="space-y-4 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Masa Berlaku Token Sesi (Jam)</label>
                    <input type="number" name="token_ttl_hours" min="1" max="24" value="{{ $sPolicy['token_ttl_hours'] ?? 8 }}"
                           class="w-full px-3.5 py-2 rounded-xl bg-[#F8FAFC] border border-slate-200 font-bold">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Batas Rate Limit Login Gagal / Menit</label>
                    <input type="number" name="rate_limit_max" min="3" max="20" value="{{ $sPolicy['rate_limit_max'] ?? 5 }}"
                           class="w-full px-3.5 py-2 rounded-xl bg-[#F8FAFC] border border-slate-200 font-bold">
                </div>
                <label class="flex items-center gap-2 font-bold text-slate-700">
                    <input type="hidden" name="require_2fa" value="0">
                    <input type="checkbox" name="require_2fa" value="1" @checked($sPolicy['require_2fa'] ?? true) class="rounded text-[#FF5C2A]">
                    Wajibkan Validasi 2FA / BSrE untuk Level Auditor &amp; Admin
                </label>
                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                    <button type="button" @click="policyModalOpen = false" class="px-4 py-2 rounded-full text-slate-600 font-bold hover:bg-slate-100">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-full bg-[#FF5C2A] hover:bg-[#e04f22] text-white font-extrabold">Simpan Kebijakan</button>
                </div>
            </form>
        </div>
    </div>
</div>
