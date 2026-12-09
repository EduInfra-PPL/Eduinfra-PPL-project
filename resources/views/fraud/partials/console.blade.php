@php
    use App\Models\DisputeTicket;
    use Illuminate\Support\Carbon;

    $stats = $fraudStats ?? [
        'total_all' => 0,
        'active_count' => 0,
        'urgent_count' => 0,
        'forensic_count' => 0,
        'closed_count' => 0,
        'kritis_count' => 0,
        'tinggi_count' => 0,
        'sedang_count' => 0,
        'frozen_count' => 0,
        'irjen_count' => 0,
    ];
    $filters = $fraudFilters ?? [
        'segment' => 'all',
        'risk' => 'all',
        'category' => 'all',
        'region' => 'all',
        'fraud_q' => '',
    ];
    $filterAction = $filterActionRoute ?? route('fraud.index');
    $baseTabInput = $includeTabInput ?? false;

    $ticketsJson = collect($tickets->items())->map(function (DisputeTicket $t) {
        return [
            'id' => $t->id,
            'ticket_code' => $t->ticket_code,
            'indication_title' => $t->indication_title,
            'claim_detail' => $t->claim_detail,
            'risk_level' => $t->risk_level,
            'risk_label' => $t->risk_label,
            'anomaly_score' => $t->anomaly_score,
            'risk_note' => $t->risk_note,
            'status' => $t->status,
            'status_label' => $t->status_label,
            'handling_stage' => $t->handling_stage,
            'assigned_team' => $t->assigned_team,
            'next_action_note' => $t->next_action_note,
            'verdict' => $t->verdict,
            'investigator_id' => $t->investigator_id,
            'reporter_label' => $t->reporter_label ?? $t->reporter?->name ?? 'Pelapor Terdaftar',
            'target_school_name' => $t->target_school_name,
            'target_region_name' => $t->target_region_name,
            'target_vendor_name' => $t->target_vendor_name,
            'project_value' => $t->project_value,
            'potential_loss_amount' => $t->potential_loss_amount,
            'violation_types' => $t->violation_types ?? [],
            'evidence_summary' => $t->evidence_summary,
            'evidence_files' => $t->evidence_files ?? [],
            'integrity_hash' => $t->integrity_hash,
            'escrow_frozen' => (bool) $t->escrow_frozen,
            'sp1_issued' => (bool) $t->sp1_issued,
            'blacklist_recommended' => (bool) $t->blacklist_recommended,
            'irjen_escalated' => (bool) $t->irjen_escalated,
            'audit_trail' => $t->audit_trail ?? [],
            'created_at_formatted' => $t->created_at ? $t->created_at->setTimezone('Asia/Jakarta')->format('d M Y, H:i').' WIB' : '-',
            'update_url' => route('fraud.update', $t),
            'protocol_url' => route('fraud.protocol', $t),
            'destroy_url' => route('fraud.destroy', $t),
            'show_url' => route('fraud.show', $t),
        ];
    })->keyBy('id');

    $firstTicketId = $tickets->first()?->id;
@endphp

<div x-data='{
        ticketsMap: @json($ticketsJson),
        selectedTicketId: @json($firstTicketId),
        ticketModalOpen: false,
        activeTicket: null,
        showWatchdogToast: true,
        openTicketModal(id) {
            if (this.ticketsMap[id]) {
                this.activeTicket = JSON.parse(JSON.stringify(this.ticketsMap[id]));
                this.ticketModalOpen = true;
            }
        }
    }'
     class="space-y-6">

    <!-- FILTER SEGMENT & DROPDOWN BAR -->
    <div class="bg-white rounded-2xl lg:rounded-3xl p-4 lg:p-5 border border-slate-100 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <!-- Left Segmented Pills -->
            <nav class="flex flex-wrap items-center gap-1.5 p-1 bg-[#F8FAFC] border border-slate-200/70 rounded-full">
                @php
                    $segments = [
                        'all' => ['label' => 'Semua Kasus', 'count' => $stats['total_all'], 'dot' => null],
                        'urgent' => ['label' => 'Butuh Tindakan Cepat', 'count' => $stats['urgent_count'], 'dot' => 'bg-rose-500'],
                        'forensic' => ['label' => 'Audit Forensik Lapangan', 'count' => $stats['forensic_count'], 'dot' => null],
                        'closed' => ['label' => 'Mediasi / Selesai', 'count' => $stats['closed_count'], 'dot' => null],
                    ];
                @endphp
                @foreach ($segments as $segKey => $seg)
                    <a href="{{ $filterAction . '?' . http_build_query(array_filter(['tab' => $baseTabInput ? 'fraud' : null, 'segment' => $segKey, 'risk' => $filters['risk'] !== 'all' ? $filters['risk'] : null, 'category' => $filters['category'] !== 'all' ? $filters['category'] : null, 'region' => $filters['region'] !== 'all' ? $filters['region'] : null, 'fraud_q' => $filters['fraud_q'] ?: null])) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-full transition-all {{ $filters['segment'] === $segKey ? 'bg-[#14171F] text-white shadow-xs' : 'text-slate-600 hover:text-slate-900 hover:bg-white' }}">
                        @if ($seg['dot'])
                            <span class="w-1.5 h-1.5 rounded-full {{ $seg['dot'] }}"></span>
                        @endif
                        {{ $seg['label'] }}
                        <span class="px-1.5 py-0.5 text-[10px] rounded-full {{ $filters['segment'] === $segKey ? 'bg-[#2A2E3B] text-slate-200' : 'bg-slate-200/70 text-slate-700' }}">
                            {{ $seg['count'] }}
                        </span>
                    </a>
                @endforeach
            </nav>

            <!-- Right Filter Dropdowns -->
            <form method="GET" action="{{ $filterAction }}" class="flex flex-wrap items-center gap-2">
                @if ($baseTabInput)
                    <input type="hidden" name="tab" value="fraud">
                @endif
                <input type="hidden" name="segment" value="{{ $filters['segment'] }}">

                <input type="text" name="fraud_q" value="{{ $filters['fraud_q'] }}"
                       placeholder="Cari tiket / sekolah / vendor..."
                       class="px-3.5 py-1.5 text-xs rounded-full bg-[#F8FAFC] border border-slate-200/80 focus:border-[#FF5C2A] focus:bg-white focus:outline-none w-48">

                <select name="risk" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-xs font-semibold rounded-full bg-[#F8FAFC] border border-slate-200/80 text-slate-700 focus:border-[#FF5C2A] focus:outline-none">
                    <option value="all">Tingkat Risiko: Semua</option>
                    @foreach (DisputeTicket::RISK_LEVELS as $rKey => $rLabel)
                        <option value="{{ $rKey }}" @selected($filters['risk'] === $rKey)>Risiko: {{ $rLabel }}</option>
                    @endforeach
                </select>

                <select name="category" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-xs font-semibold rounded-full bg-[#F8FAFC] border border-slate-200/80 text-slate-700 focus:border-[#FF5C2A] focus:outline-none max-w-[200px]">
                    <option value="all">Kategori: Semua Pelanggaran</option>
                    @foreach (DisputeTicket::VIOLATION_TYPES as $vKey => $vData)
                        <option value="{{ $vKey }}" @selected($filters['category'] === $vKey)>{{ $vData['label'] }}</option>
                    @endforeach
                </select>

                <select name="region" onchange="this.form.submit()"
                        class="px-3 py-1.5 text-xs font-semibold rounded-full bg-[#F8FAFC] border border-slate-200/80 text-slate-700 focus:border-[#FF5C2A] focus:outline-none max-w-[190px]">
                    <option value="all">Wilayah: Semua Daerah 3T</option>
                    @foreach ($fraudRegions as $regName)
                        <option value="{{ $regName }}" @selected($filters['region'] === $regName)>{{ $regName }}</option>
                    @endforeach
                </select>

                <button type="submit" class="px-3.5 py-1.5 text-xs font-bold rounded-full bg-[#14171F] text-white hover:bg-slate-800 transition-colors">
                    Filter
                </button>

                <a href="{{ $filterAction . ($baseTabInput ? '?tab=fraud' : '') }}"
                   title="Reset Filter"
                   class="w-8 h-8 rounded-full bg-[#F8FAFC] border border-slate-200/80 flex items-center justify-center text-slate-500 hover:text-slate-800 hover:bg-slate-100 transition-colors">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </a>
            </form>
        </div>
    </div>

    <!-- MAIN TICKETS TABLE CONTAINER -->
    <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
            <div class="flex flex-wrap items-center gap-3">
                <div class="flex items-center gap-2">
                    <span class="w-7 h-7 rounded-lg bg-orange-50 text-[#FF5C2A] flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                        </svg>
                    </span>
                    <h2 class="text-base font-black text-[#14171F] tracking-tight">
                        Daftar Investigasi Tiket Sarpras 3T Berstatus Terbuka
                    </h2>
                </div>
                <span class="px-2.5 py-0.5 text-[10px] font-semibold rounded-full bg-slate-100 text-slate-500">
                    Sinkronisasi Audit: Real-time
                </span>
            </div>

            <div class="flex items-center gap-4 text-[11px] font-bold">
                <span class="inline-flex items-center gap-1.5 text-rose-600">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span> Kritis: {{ $stats['kritis_count'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-amber-600">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span> Tinggi: {{ $stats['tinggi_count'] }}
                </span>
                <span class="inline-flex items-center gap-1.5 text-slate-600">
                    <span class="w-2 h-2 rounded-full bg-slate-400"></span> Sedang: {{ $stats['sedang_count'] }}
                </span>
            </div>
        </div>

        <div class="overflow-x-auto mt-2">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="text-[10px] font-black uppercase tracking-wider text-slate-400 border-b border-slate-100">
                        <th class="py-3.5 pr-4">Tiket &amp; Pelapor</th>
                        <th class="py-3.5 pr-4">Target Terlapor &amp; Sekolah 3T</th>
                        <th class="py-3.5 pr-4">Indikasi Fraud &amp; Temuan Bukti</th>
                        <th class="py-3.5 pr-4">Tingkat Risiko</th>
                        <th class="py-3.5 pr-4">Status Penanganan</th>
                        <th class="py-3.5 text-right">Tindakan Protokol Cepat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($tickets as $ticket)
                        @php
                            $riskBadge = match ($ticket->risk_level) {
                                DisputeTicket::RISK_KRITIS => ['bg' => 'bg-rose-50 text-rose-700 border-rose-200', 'dot' => 'bg-rose-500'],
                                DisputeTicket::RISK_TINGGI => ['bg' => 'bg-amber-50 text-amber-700 border-amber-200', 'dot' => 'bg-amber-500'],
                                default => ['bg' => 'bg-slate-100 text-slate-700 border-slate-200', 'dot' => 'bg-slate-500'],
                            };
                            $stageBadge = match (true) {
                                $ticket->status === DisputeTicket::STATUS_RESOLVED => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                $ticket->status === DisputeTicket::STATUS_DISMISSED => 'bg-slate-100 text-slate-600 border-slate-200',
                                $ticket->irjen_escalated => 'bg-amber-50 text-amber-800 border-amber-200',
                                $ticket->escrow_frozen => 'bg-rose-50 text-rose-700 border-rose-200',
                                str_contains((string) $ticket->handling_stage, 'Mediasi') => 'bg-sky-50 text-sky-700 border-sky-200',
                                default => 'bg-slate-100 text-slate-700 border-slate-200',
                            };
                            $titleColor = match ($ticket->risk_level) {
                                DisputeTicket::RISK_KRITIS => 'text-rose-600',
                                DisputeTicket::RISK_TINGGI => 'text-amber-600',
                                default => 'text-slate-800',
                            };
                            $evidenceCount = is_array($ticket->evidence_files) ? count($ticket->evidence_files) : 0;
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- Col 1: Tiket & Pelapor -->
                            <td class="py-4 pr-4 align-top whitespace-nowrap">
                                <div class="flex items-center gap-1.5 font-black text-sm text-[#14171F]">
                                    <span>#{{ $ticket->ticket_code }}</span>
                                    @if ($ticket->risk_level === DisputeTicket::RISK_KRITIS && in_array($ticket->status, [DisputeTicket::STATUS_OPEN, DisputeTicket::STATUS_UNDER_INVESTIGATION], true))
                                        <span class="w-2 h-2 rounded-full bg-[#FF5C2A]"></span>
                                    @endif
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5">
                                    {{ $ticket->created_at?->setTimezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                </div>
                                <div class="mt-2">
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[10px] font-bold {{ $ticket->reporter_label === 'AI Geofence Watchdog' ? 'bg-slate-100 text-slate-700 border border-slate-200' : 'bg-sky-50 text-sky-800 border border-sky-200/70' }}">
                                        {{ $ticket->reporter_label ?? $ticket->reporter?->name ?? 'Pelapor Sistem' }}
                                    </span>
                                </div>
                            </td>

                            <!-- Col 2: Target Terlapor & Sekolah 3T -->
                            <td class="py-4 pr-4 align-top max-w-[230px]">
                                <div class="font-extrabold text-[#14171F] text-xs">
                                    {{ $ticket->target_school_name }}
                                </div>
                                <div class="text-[11px] text-slate-400 mt-0.5 leading-snug">
                                    {{ $ticket->target_region_name }}
                                </div>
                                <div class="text-[11px] font-bold text-[#FF5C2A] mt-1">
                                    Vendor: {{ $ticket->target_vendor_name }}
                                </div>
                                <div class="text-[11px] text-slate-500 mt-1">
                                    Nilai Proyek: <strong class="text-[#14171F]">Rp {{ number_format($ticket->project_value, 0, ',', '.') }}</strong>
                                </div>
                            </td>

                            <!-- Col 3: Indikasi Fraud & Temuan Bukti -->
                            <td class="py-4 pr-4 align-top max-w-[330px]">
                                <div class="font-extrabold text-xs {{ $titleColor }} flex items-center gap-1.5">
                                    <span>{{ $ticket->indication_title }}</span>
                                </div>
                                <p class="text-[11px] text-slate-600 mt-1 leading-relaxed line-clamp-2">
                                    {{ $ticket->claim_detail }}
                                </p>
                                <div class="mt-2 flex flex-wrap items-center gap-2">
                                    @if ($ticket->evidence_summary)
                                        <span class="px-2 py-1 rounded-lg bg-slate-100 text-[10px] font-mono text-slate-600 border border-slate-200/70">
                                            {{ $ticket->evidence_summary }}
                                        </span>
                                    @endif
                                    <button type="button"
                                            @click="openTicketModal({{ $ticket->id }})"
                                            class="px-2.5 py-1 rounded-lg bg-sky-50 hover:bg-sky-100 text-sky-700 text-[10px] font-bold transition-colors">
                                        Lihat Bukti ({{ $evidenceCount }}) &rarr;
                                    </button>
                                </div>
                            </td>

                            <!-- Col 4: Tingkat Risiko -->
                            <td class="py-4 pr-4 align-top whitespace-nowrap">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black border {{ $riskBadge['bg'] }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $riskBadge['dot'] }}"></span>
                                    {{ $ticket->risk_label }}
                                </span>
                                <div class="text-[11px] text-slate-500 mt-1.5 leading-snug max-w-[140px] whitespace-normal">
                                    {{ $ticket->risk_note ?? "Score Anomali: {$ticket->anomaly_score}/100" }}
                                </div>
                                @if ($ticket->escrow_frozen)
                                    <span class="inline-block mt-1 px-2 py-0.5 rounded bg-rose-100 text-rose-700 text-[9px] font-extrabold">
                                        ESCROW FROZEN
                                    </span>
                                @endif
                            </td>

                            <!-- Col 5: Status Penanganan -->
                            <td class="py-4 pr-4 align-top max-w-[190px]">
                                <span class="inline-block px-2.5 py-1 rounded-lg text-[10px] font-bold border {{ $stageBadge }}">
                                    {{ $ticket->handling_stage }}
                                </span>
                                <div class="text-[11px] text-slate-500 mt-1.5 leading-snug">
                                    {{ $ticket->investigator?->name ? 'Investigator: '.$ticket->investigator->name : ($ticket->assigned_team ?? 'Satgas Audit 3T') }}
                                </div>
                                @if ($ticket->next_action_note)
                                    <div class="text-[11px] font-bold text-[#FF5C2A] mt-0.5">
                                        {{ $ticket->next_action_note }}
                                    </div>
                                @endif
                                <div class="text-[10px] text-slate-400 mt-0.5 font-semibold">
                                    Status: {{ $ticket->status_label }}
                                </div>
                            </td>

                            <!-- Col 6: Tindakan Protokol Cepat -->
                            <td class="py-4 align-top text-right whitespace-nowrap">
                                <div class="inline-flex flex-col items-end gap-1.5">
                                    <button type="button"
                                            @click="openTicketModal({{ $ticket->id }})"
                                            class="px-3.5 py-1.5 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200/80 text-slate-700 text-[11px] font-bold transition-colors w-32 text-center">
                                        Buka Berkas
                                    </button>

                                    <form method="POST" action="{{ route('fraud.protocol', $ticket) }}" class="w-32">
                                        @csrf
                                        <input type="hidden" name="action_type" value="{{ $ticket->escrow_frozen ? 'unfreeze_escrow' : 'freeze_escrow' }}">
                                        <button type="submit"
                                                class="w-full px-3 py-1.5 rounded-xl text-[11px] font-extrabold transition-colors {{ $ticket->escrow_frozen ? 'bg-slate-800 hover:bg-slate-900 text-white' : 'bg-[#FF5C2A] hover:bg-[#e04f22] text-white shadow-xs' }}">
                                            {{ $ticket->escrow_frozen ? 'Cabut Freeze' : 'Bekukan Escrow' }}
                                        </button>
                                    </form>

                                    <div class="flex items-center justify-end gap-1 w-32">
                                        <form method="POST" action="{{ route('fraud.protocol', $ticket) }}" class="flex-1">
                                            @csrf
                                            <input type="hidden" name="action_type" value="issue_sp1">
                                            <button type="submit"
                                                    class="w-full px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-[10px] font-bold transition-colors">
                                                {{ $ticket->sp1_issued ? 'SP-1 Terkirim' : 'Panggil Rekanan' }}
                                            </button>
                                        </form>

                                        @if (!in_array($ticket->status, [DisputeTicket::STATUS_RESOLVED, DisputeTicket::STATUS_DISMISSED], true))
                                            <form method="POST" action="{{ route('fraud.destroy', $ticket) }}" onsubmit="return confirm('Tutup dan arsipkan tiket #{{ $ticket->ticket_code }}?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" title="Tutup Tiket Selesai"
                                                        class="p-1.5 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 text-center text-slate-400 font-medium">
                                Tidak ada tiket investigasi dugaan fraud yang cocok dengan filter saat ini.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Table Footer -->
        <div class="flex flex-wrap items-center justify-between gap-4 mt-5 pt-4 border-t border-slate-100">
            <div class="text-[11px] font-medium text-slate-400 flex flex-wrap items-center gap-2">
                <span>Menampilkan {{ $tickets->firstItem() ?? 0 }}–{{ $tickets->lastItem() ?? 0 }} dari {{ $tickets->total() }} Kasus</span>
                <span>•</span>
                <span class="text-emerald-700 font-semibold inline-flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                    </svg>
                    Log Integritas Hash SHA-256 Terverifikasi BSrE
                </span>
            </div>

            <div>
                {{ $tickets->links() }}
            </div>
        </div>
    </div>

    <!-- PANEL PROTOKOL PENINDAKAN CEPAT SATGAS DUGAAN FRAUD (FIGMA ORANGE BANNER) -->
    @if ($tickets->count() > 0)
        <div class="rounded-3xl p-6 lg:p-7 bg-gradient-to-r from-[#FF5C2A] to-[#EA4A18] text-white shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            <div class="max-w-xl">
                <div class="flex flex-wrap items-center gap-2 text-[10px] font-extrabold uppercase tracking-wider mb-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-white/20 backdrop-blur-xs">Otoritas Khusus Level-4</span>
                    <span class="text-orange-100">Berdasarkan Permendikbudristek No. 46/2024</span>
                </div>
                <h3 class="text-xl font-black tracking-tight">
                    Panel Protokol Penindakan Cepat Satgas Dugaan Fraud
                </h3>
                <p class="text-xs text-orange-50 mt-1.5 leading-relaxed">
                    Instruksi langsung terhadap rekening escrow dan status investigasi tiket terpilih. Seluruh tindakan dicatat otomatis pada audit trail forensik digital tidak terhapus.
                </p>

                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <label class="text-[11px] font-bold text-orange-100">Target Tiket Aktif:</label>
                    <select x-model="selectedTicketId"
                            class="px-3 py-1.5 rounded-full bg-white text-[#14171F] text-xs font-extrabold focus:outline-none">
                        @foreach ($tickets as $t)
                            <option value="{{ $t->id }}">#{{ $t->ticket_code }} — {{ $t->target_school_name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 shrink-0 min-w-[340px]">
                <form method="POST" :action="'{{ url('/fraud') }}/' + selectedTicketId + '/protocol'">
                    @csrf
                    <input type="hidden" name="action_type" value="freeze_escrow">
                    <button type="submit"
                            class="w-full px-4 py-3 rounded-2xl bg-white hover:bg-orange-50 text-[#14171F] text-xs font-extrabold shadow-sm flex items-center justify-center gap-2 transition-colors">
                        <span class="w-2 h-2 rounded-full bg-[#FF5C2A]"></span>
                        Bekukan Escrow Sementara
                    </button>
                </form>

                <form method="POST" :action="'{{ url('/fraud') }}/' + selectedTicketId + '/protocol'">
                    @csrf
                    <input type="hidden" name="action_type" value="dispatch_tpk">
                    <button type="submit"
                            class="w-full px-4 py-3 rounded-2xl bg-[#14171F] hover:bg-slate-900 text-white text-xs font-extrabold shadow-sm flex items-center justify-center gap-2 transition-colors">
                        Terjunkan Tim TPK Lapangan
                    </button>
                </form>

                <form method="POST" :action="'{{ url('/fraud') }}/' + selectedTicketId + '/protocol'">
                    @csrf
                    <input type="hidden" name="action_type" value="recommend_blacklist">
                    <button type="submit"
                            class="w-full px-4 py-3 rounded-2xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-extrabold flex items-center justify-center gap-2 transition-colors">
                        Rekomendasi Blacklist LPJK
                    </button>
                </form>

                <form method="POST" :action="'{{ url('/fraud') }}/' + selectedTicketId + '/protocol'">
                    @csrf
                    <input type="hidden" name="action_type" value="close_dismissed">
                    <button type="submit"
                            class="w-full px-4 py-3 rounded-2xl bg-white/15 hover:bg-white/25 border border-white/25 text-white text-xs font-extrabold flex items-center justify-center gap-2 transition-colors">
                        Arsipkan Kasus (Gugur / Clear)
                    </button>
                </form>
            </div>
        </div>
    @endif

    <!-- FLOATING WATCHDOG GEOFENCE ALERT -->
    @if (!empty($watchdogAlert))
        <div x-show="showWatchdogToast"
             x-transition
             class="fixed bottom-5 right-5 z-30 max-w-xs bg-white rounded-2xl p-4 shadow-xl border border-rose-200 flex items-start gap-3">
            <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-[10px] font-black uppercase tracking-wider text-rose-600">Watchdog Fraud Alert</span>
                    <button type="button" @click="showWatchdogToast = false" class="text-slate-400 hover:text-slate-600 text-xs">✕</button>
                </div>
                <p class="text-[11px] text-slate-700 mt-0.5 leading-snug">
                    Tiket kritis <strong>#{{ $watchdogAlert->ticket_code }}</strong> ({{ $watchdogAlert->target_school_name }}): {{ $watchdogAlert->indication_title }}.
                </p>
                <div class="mt-2 flex items-center gap-2">
                    <button type="button"
                            @click="openTicketModal({{ $watchdogAlert->id }})"
                            class="px-3 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[10px] font-extrabold transition-colors">
                        Investigasi Sekarang
                    </button>
                    <span class="text-[10px] text-slate-400">{{ $watchdogAlert->created_at?->diffForHumans() }}</span>
                </div>
            </div>
        </div>
    @endif

    <!-- MODAL DETAIL BERKAS & TINDAK LANJUT INVESTIGASI (READ + UPDATE + AUDIT TRAIL) -->
    <div x-show="ticketModalOpen"
         x-cloak
         class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 backdrop-blur-xs flex justify-center items-start sm:items-center p-3 sm:p-5">
        <div @click.away="ticketModalOpen = false"
             class="bg-white rounded-3xl max-w-4xl w-full max-h-[92vh] flex flex-col shadow-2xl border border-slate-100 overflow-hidden my-auto">
            <template x-if="activeTicket">
                <div class="flex flex-col flex-1 overflow-hidden min-h-0">
                    <!-- Modal Header -->
                    <div class="p-5 sm:p-6 pb-4 border-b border-slate-100 flex items-start justify-between bg-white shrink-0">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 mb-1.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#14171F] text-white" x-text="'#' + activeTicket.ticket_code"></span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-50 text-rose-700 border border-rose-200" x-text="'RISIKO ' + activeTicket.risk_label"></span>
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700" x-text="activeTicket.status_label"></span>
                                <template x-if="activeTicket.escrow_frozen">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#FF5C2A] text-white">ESCROW DIBEKUKAN</span>
                                </template>
                            </div>
                            <h3 class="text-lg font-black text-[#14171F]" x-text="activeTicket.indication_title"></h3>
                            <p class="text-xs text-slate-500 mt-0.5" x-text="activeTicket.target_school_name + ' • ' + activeTicket.target_region_name + ' • Vendor: ' + activeTicket.target_vendor_name"></p>
                        </div>
                        <button type="button" @click="ticketModalOpen = false" class="text-slate-400 hover:text-slate-700 w-8 h-8 rounded-full hover:bg-slate-100 flex items-center justify-center">✕</button>
                    </div>

                    <!-- Scrollable Modal Content -->
                    <div class="overflow-y-auto p-5 sm:p-6 space-y-5 flex-1">
                        <!-- Kronologi & Nilai -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div class="md:col-span-2 p-4 rounded-2xl bg-[#F8FAFC] border border-slate-200/70">
                                <div class="text-[10px] font-black uppercase tracking-wider text-slate-400 mb-1.5">Uraian Kronologi &amp; Temuan Forensik</div>
                                <p class="text-xs text-slate-700 leading-relaxed" x-text="activeTicket.claim_detail"></p>
                                <div class="mt-3 pt-3 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-2 text-[10px] font-mono text-slate-500">
                                    <span x-text="'Hash SHA-256: ' + (activeTicket.integrity_hash ? activeTicket.integrity_hash.substring(0, 32) + '...' : '-')"></span>
                                    <span x-text="'Pelapor: ' + activeTicket.reporter_label"></span>
                                </div>
                            </div>

                            <div class="p-4 rounded-2xl bg-orange-50/60 border border-orange-200/70 space-y-2.5">
                                <div>
                                    <div class="text-[10px] font-bold text-slate-500 uppercase">Nilai Proyek Terlapor</div>
                                    <div class="text-sm font-black text-[#14171F]" x-text="'Rp ' + Number(activeTicket.project_value || 0).toLocaleString('id-ID')"></div>
                                </div>
                                <div>
                                    <div class="text-[10px] font-bold text-[#FF5C2A] uppercase">Estimasi Potensi Kerugian</div>
                                    <div class="text-base font-black text-[#FF5C2A]" x-text="'Rp ' + Number(activeTicket.potential_loss_amount || 0).toLocaleString('id-ID')"></div>
                                </div>
                                <div class="pt-2 border-t border-orange-200/60 text-[11px] text-slate-600">
                                    <div>SP-1: <strong x-text="activeTicket.sp1_issued ? 'Sudah Terbit' : 'Belum'"></strong></div>
                                    <div>Blacklist LPJK: <strong x-text="activeTicket.blacklist_recommended ? 'Direkomendasikan' : 'Tidak'"></strong></div>
                                    <div>Eskalasi Irjen: <strong x-text="activeTicket.irjen_escalated ? 'Ya' : 'Belum'"></strong></div>
                                </div>
                            </div>
                        </div>

                        <!-- Berkas Bukti Digital -->
                        <div class="p-4 rounded-2xl bg-white border border-slate-200/80">
                            <div class="text-xs font-black text-[#14171F] mb-2">Berkas Bukti Digital Terlampir</div>
                            <template x-if="!activeTicket.evidence_files || activeTicket.evidence_files.length === 0">
                                <p class="text-xs text-slate-400">Ringkasan bukti sistem: <span class="font-mono text-slate-600" x-text="activeTicket.evidence_summary || 'Belum ada lampiran file tambahan.'"></span></p>
                            </template>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" x-show="activeTicket.evidence_files && activeTicket.evidence_files.length > 0">
                                <template x-for="(file, idx) in activeTicket.evidence_files" :key="idx">
                                    <a :href="'{{ asset('storage') }}/' + file.path" target="_blank"
                                       class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 hover:bg-sky-50 border border-slate-200/70 transition-colors">
                                        <div class="min-w-0 pr-2">
                                            <div class="text-xs font-bold text-slate-800 truncate" x-text="file.name"></div>
                                            <div class="text-[10px] font-mono text-slate-400" x-text="(file.size_kb || 0) + ' KB • SHA-256: ' + (file.sha256 || '-')"></div>
                                        </div>
                                        <span class="px-2 py-0.5 rounded bg-white text-sky-700 text-[10px] font-bold border border-sky-200 shrink-0">Buka</span>
                                    </a>
                                </template>
                            </div>
                        </div>

                        <!-- Form Tindak Lanjut Investigasi (Update Status, Investigator & Verdict) -->
                        <form :action="activeTicket.update_url" method="POST" enctype="multipart/form-data" class="p-5 rounded-2xl bg-[#F8FAFC] border border-slate-200/80 space-y-4">
                            @csrf
                            @method('PATCH')

                            <div class="flex items-center justify-between">
                                <h4 class="text-xs font-black text-[#14171F] uppercase tracking-wider">Catat Tindak Lanjut &amp; Putusan Investigasi</h4>
                                <span class="text-[10px] font-semibold text-slate-400">Otoritas Auditor / Admin Dinas</span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Status Tiket Investigasi</label>
                                    <select name="status" x-model="activeTicket.status" class="w-full px-3 py-2 text-xs font-semibold rounded-xl bg-white border border-slate-200 focus:border-[#FF5C2A] focus:outline-none">
                                        @foreach (DisputeTicket::STATUSES as $stKey => $stLabel)
                                            <option value="{{ $stKey }}">{{ $stLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Investigator Ditugaskan</label>
                                    <select name="investigator_id" x-model="activeTicket.investigator_id" class="w-full px-3 py-2 text-xs font-semibold rounded-xl bg-white border border-slate-200 focus:border-[#FF5C2A] focus:outline-none">
                                        <option value="">-- Pilih Investigator --</option>
                                        @foreach ($investigators as $inv)
                                            <option value="{{ $inv->id }}">{{ $inv->name }} ({{ $inv->role_enum }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Tahap Penanganan</label>
                                    <input type="text" name="handling_stage" x-model="activeTicket.handling_stage"
                                           class="w-full px-3 py-2 text-xs font-semibold rounded-xl bg-white border border-slate-200 focus:border-[#FF5C2A] focus:outline-none">
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Tim Pelaksana / Catatan Langkah Berikutnya</label>
                                    <input type="text" name="next_action_note" x-model="activeTicket.next_action_note"
                                           placeholder="Misal: Pengambilan sampel beton H+1"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-white border border-slate-200 focus:border-[#FF5C2A] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Lampirkan Bukti Audit Tambahan (Opsional)</label>
                                    <input type="file" name="new_evidence_files[]" multiple
                                           class="w-full text-[11px] text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-slate-200 file:text-slate-700">
                                </div>
                            </div>

                            <div>
                                <label class="block text-[11px] font-bold text-slate-700 mb-1">Verdict / Hasil Putusan Audit</label>
                                <textarea name="verdict" x-model="activeTicket.verdict" rows="2"
                                          placeholder="Tuliskan kesimpulan temuan pemeriksaan, sanksi vendor, atau dasar penutupan kasus..."
                                          class="w-full p-3 text-xs rounded-xl bg-white border border-slate-200 focus:border-[#FF5C2A] focus:outline-none"></textarea>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                                <div class="flex flex-wrap items-center gap-4 text-[11px] font-bold text-slate-700">
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="hidden" name="freeze_escrow" value="0">
                                        <input type="checkbox" name="freeze_escrow" value="1" x-model="activeTicket.escrow_frozen" class="rounded text-[#FF5C2A]">
                                        Bekukan Escrow
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="hidden" name="sp1_issued" value="0">
                                        <input type="checkbox" name="sp1_issued" value="1" x-model="activeTicket.sp1_issued" class="rounded text-[#FF5C2A]">
                                        Terbit SP-1
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="hidden" name="blacklist_recommended" value="0">
                                        <input type="checkbox" name="blacklist_recommended" value="1" x-model="activeTicket.blacklist_recommended" class="rounded text-[#FF5C2A]">
                                        Blacklist LPJK
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 cursor-pointer">
                                        <input type="hidden" name="irjen_escalated" value="0">
                                        <input type="checkbox" name="irjen_escalated" value="1" x-model="activeTicket.irjen_escalated" class="rounded text-[#FF5C2A]">
                                        Eskalasi Irjen
                                    </label>
                                </div>

                                <button type="submit"
                                        class="px-5 py-2.5 rounded-full bg-[#FF5C2A] hover:bg-[#e04f22] text-white text-xs font-extrabold shadow-sm transition-colors">
                                    Simpan Tindak Lanjut
                                </button>
                            </div>
                        </form>

                        <!-- Jejak Audit Forensik -->
                        <div class="p-4 rounded-2xl bg-white border border-slate-200/80">
                            <div class="text-xs font-black text-[#14171F] mb-3">Audit Trail Forensik Digital (Immutable)</div>
                            <div class="space-y-2 max-h-44 overflow-y-auto pr-1">
                                <template x-for="(entry, idx) in activeTicket.audit_trail" :key="idx">
                                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100 text-[11px]">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-extrabold text-[#14171F]" x-text="entry.action + ' • ' + entry.actor"></span>
                                            <span class="text-[10px] font-mono text-slate-400" x-text="entry.timestamp + ' • #' + entry.sha256"></span>
                                        </div>
                                        <p class="text-slate-600 mt-0.5" x-text="entry.detail"></p>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>
</div>
