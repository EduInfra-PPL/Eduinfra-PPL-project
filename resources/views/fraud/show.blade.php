@php
    use App\Models\DisputeTicket;
    use Illuminate\Support\Facades\Storage;

    $canAudit = auth()->user()?->canPerformFieldAudit() ?? false;
    $isActive = in_array($ticket->status, [DisputeTicket::STATUS_OPEN, DisputeTicket::STATUS_UNDER_INVESTIGATION], true);
@endphp

<x-layouts.app :active="$canAudit ? 'audit' : 'dashboard'" title="Detail Tiket Investigasi #{{ $ticket->ticket_code }}">
    <div class="max-w-5xl mx-auto px-4 lg:px-6 pb-12 antialiased font-sans space-y-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <a href="{{ $canAudit ? route('fraud.index') : route('dashboard') }}" class="text-xs font-extrabold text-[#FF5C2A] hover:underline">
                &larr; {{ $canAudit ? 'Kembali ke Konsol Investigasi Fraud' : 'Kembali ke Dashboard' }}
            </a>
            <span class="px-3 py-1 rounded-full bg-[#14171F] text-white text-xs font-black">#{{ $ticket->ticket_code }}</span>
        </div>

        @if (session('status'))
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-bold">
                {{ session('status') }}
            </div>
        @endif

        <!-- RINGKASAN TIKET & STATUS PROTOKOL -->
        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-xs space-y-5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-rose-50 text-rose-700 border border-rose-200">RISIKO {{ $ticket->risk_label }}</span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700">{{ $ticket->status_label }}</span>
                @if ($ticket->escrow_frozen)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-[#FF5C2A] text-white">ESCROW DIBEKUKAN</span>
                @endif
                @if ($ticket->sp1_issued)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">SP-1 DITERBITKAN</span>
                @endif
                @if ($ticket->blacklist_recommended)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-900 text-white">BLACKLIST LPJK</span>
                @endif
                @if ($ticket->irjen_escalated)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-600 text-white">ESKALASI IRJEN &amp; APH</span>
                @endif
            </div>

            <div>
                <h1 class="text-xl font-black text-[#14171F]">{{ $ticket->indication_title }}</h1>
                <p class="text-xs text-slate-500 mt-1">
                    {{ $ticket->target_school_name }} • {{ $ticket->target_region_name }} • Vendor: <strong>{{ $ticket->target_vendor_name }}</strong>
                </p>
                <p class="text-[11px] text-slate-400 mt-1">
                    Pelapor: {{ $ticket->reporter_label ?? $ticket->reporter?->name ?? '-' }}
                    • Investigator: {{ $ticket->investigator?->name ?? 'Belum ditugaskan' }}
                    • Tahap: <span class="font-semibold text-slate-600">{{ $ticket->handling_stage ?? '-' }}</span>
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-slate-100">
                    <div class="text-[10px] font-bold uppercase text-slate-400">Nilai Paket Proyek</div>
                    <div class="text-sm font-extrabold text-[#14171F] mt-0.5">Rp {{ number_format((int) $ticket->project_value, 0, ',', '.') }}</div>
                </div>
                <div class="p-3.5 rounded-2xl bg-rose-50/70 border border-rose-100">
                    <div class="text-[10px] font-bold uppercase text-rose-500">Potensi Kerugian Negara</div>
                    <div class="text-sm font-extrabold text-rose-700 mt-0.5">Rp {{ number_format((int) $ticket->potential_loss_amount, 0, ',', '.') }}</div>
                </div>
                <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-slate-100">
                    <div class="text-[10px] font-bold uppercase text-slate-400">Skor Anomali Sistem</div>
                    <div class="text-sm font-extrabold text-[#14171F] mt-0.5">{{ $ticket->anomaly_score ?? 0 }} / 100</div>
                </div>
            </div>

            @if (! empty($ticket->violation_types))
                <div class="flex flex-wrap gap-1.5">
                    @foreach ((array) $ticket->violation_types as $typeCode)
                        <span class="px-2.5 py-1 rounded-xl bg-slate-100 text-slate-700 text-[11px] font-semibold">
                            {{ DisputeTicket::VIOLATION_TYPES[$typeCode]['label'] ?? $typeCode }}
                        </span>
                    @endforeach
                </div>
            @endif

            <div class="p-4 rounded-2xl bg-[#F8FAFC] border border-slate-200/70 text-xs text-slate-700 leading-relaxed">
                <div class="text-[10px] font-bold uppercase text-slate-400 mb-1">Uraian Kronologi &amp; Temuan</div>
                {{ $ticket->claim_detail }}
            </div>

            @if ($ticket->verdict)
                <div class="p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200 text-xs text-emerald-900 leading-relaxed">
                    <div class="text-[10px] font-bold uppercase text-emerald-700 mb-1">Keputusan Akhir / Verdict</div>
                    {{ $ticket->verdict }}
                </div>
            @endif

            <div class="text-[11px] font-mono text-slate-500 break-all">
                Integrity Hash SHA-256: {{ $ticket->integrity_hash }}
            </div>
        </div>

        <!-- BERKAS BUKTI FORENSIK DIGITAL -->
        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-xs space-y-3">
            <div class="flex items-center justify-between">
                <h2 class="text-sm font-extrabold text-[#14171F]">Berkas Bukti Forensik Digital</h2>
                <span class="text-[11px] font-bold text-slate-500">{{ count((array) $ticket->evidence_files) }} berkas</span>
            </div>

            @if (! empty($ticket->evidence_files))
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach ((array) $ticket->evidence_files as $file)
                        @php
                            $filePath = is_array($file) ? ($file['path'] ?? null) : null;
                            $fileName = is_array($file) ? ($file['name'] ?? 'Berkas Bukti') : (string) $file;
                            $fileSize = is_array($file) ? ($file['size_kb'] ?? null) : null;
                            $fileSha = is_array($file) ? ($file['sha256'] ?? null) : null;
                            $fileUrl = ($filePath && Storage::disk('public')->exists($filePath)) ? Storage::disk('public')->url($filePath) : null;
                        @endphp
                        <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-slate-200/70 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate">{{ $fileName }}</div>
                                <div class="text-[10px] text-slate-500 font-mono truncate mt-0.5">
                                    {{ $fileSize ? $fileSize . ' KB' : '' }}{{ $fileSha ? ' • SHA256: ' . substr($fileSha, 0, 12) . '...' : '' }}
                                </div>
                            </div>
                            @if ($fileUrl)
                                <a href="{{ $fileUrl }}" target="_blank" class="px-3 py-1.5 bg-[#14171F] hover:bg-slate-800 text-white text-[10px] font-bold rounded-xl shrink-0">
                                    Unduh
                                </a>
                            @else
                                <span class="px-2.5 py-1 bg-slate-200 text-slate-600 text-[10px] font-semibold rounded-xl shrink-0">Tercatat</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs text-slate-400">Belum ada berkas lampiran fisik yang diunggah pada tiket ini.</p>
            @endif
        </div>

        <!-- PROTOKOL PENINDAKAN CEPAT & UPDATE STATUS (AUDITOR / ADMIN DINAS) -->
        @if ($canAudit && $isActive)
            <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-xs space-y-4">
                <h2 class="text-sm font-extrabold text-[#14171F]">Protokol Penindakan Cepat &amp; Pembaruan Investigasi</h2>

                <div class="flex flex-wrap gap-2">
                    @php
                        $protocols = [
                            $ticket->escrow_frozen ? ['unfreeze_escrow', 'Cabut Pembekuan Escrow', 'bg-emerald-600 text-white'] : ['freeze_escrow', 'Bekukan Escrow Proyek', 'bg-[#FF5C2A] text-white'],
                            ['issue_sp1', 'Terbitkan SP-1', 'bg-amber-500 text-white'],
                            ['dispatch_tpk', 'Terjunkan Tim TPK', 'bg-slate-800 text-white'],
                            ['recommend_blacklist', 'Rekomendasi Blacklist LPJK', 'bg-slate-900 text-white'],
                            ['escalate_irjen', 'Eskalasi Irjen & APH', 'bg-rose-600 text-white'],
                        ];
                    @endphp
                    @foreach ($protocols as [$actionType, $label, $btnClass])
                        <form method="POST" action="{{ route('fraud.protocol', $ticket) }}">
                            @csrf
                            <input type="hidden" name="action_type" value="{{ $actionType }}">
                            <button type="submit" class="px-3.5 py-2 rounded-xl text-[11px] font-bold {{ $btnClass }} hover:opacity-90 transition-opacity cursor-pointer">
                                {{ $label }}
                            </button>
                        </form>
                    @endforeach
                </div>

                <form method="POST" action="{{ route('fraud.update', $ticket) }}" class="grid grid-cols-1 md:grid-cols-3 gap-3 pt-3 border-t border-slate-100">
                    @csrf
                    @method('PATCH')
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Status Tiket</label>
                        <select name="status" class="w-full px-3 py-2 text-xs font-semibold rounded-xl border border-slate-200 bg-[#F8FAFC]">
                            @foreach (DisputeTicket::STATUSES as $stKey => $stLabel)
                                <option value="{{ $stKey }}" @selected($ticket->status === $stKey)>{{ $stLabel }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Tahap Penanganan</label>
                        <input type="text" name="handling_stage" value="{{ $ticket->handling_stage }}" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-[#F8FAFC]">
                    </div>
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Verdict / Catatan Tindak Lanjut</label>
                        <div class="flex gap-2">
                            <input type="text" name="verdict" value="{{ $ticket->verdict }}" placeholder="Catatan keputusan..." class="w-full px-3 py-2 text-xs rounded-xl border border-slate-200 bg-[#F8FAFC]">
                            <button type="submit" class="px-4 py-2 bg-[#14171F] text-white text-xs font-bold rounded-xl shrink-0 cursor-pointer">Simpan</button>
                        </div>
                    </div>
                </form>
            </div>
        @endif

        <!-- RIWAYAT AUDIT TRAIL -->
        <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-xs space-y-3">
            <h2 class="text-sm font-extrabold text-[#14171F]">Jejak Audit Kronologis (BSrE SHA-256)</h2>
            <div class="space-y-2.5">
                @forelse ((array) $ticket->audit_trail as $entry)
                    <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <div class="text-xs font-bold text-[#14171F]">
                                {{ $entry['action'] ?? 'AKTIVITAS' }}
                                <span class="font-medium text-slate-500">• {{ $entry['actor'] ?? 'Sistem' }}</span>
                            </div>
                            <p class="text-[11px] text-slate-600 mt-0.5">{{ $entry['detail'] ?? '' }}</p>
                        </div>
                        <div class="text-right shrink-0">
                            <div class="text-[10px] font-semibold text-slate-500">{{ $entry['timestamp'] ?? '' }}</div>
                            @if (! empty($entry['sha256']))
                                <div class="text-[10px] font-mono text-slate-400">sha256:{{ $entry['sha256'] }}</div>
                            @endif
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-slate-400">Belum ada catatan audit trail.</p>
                @endforelse
            </div>
        </div>
    </div>
</x-layouts.app>
