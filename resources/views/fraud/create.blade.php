@php
    $currentUser = auth()->user();
    $roleLabel = \App\Enums\UserRole::tryFrom($currentUser->role_enum)?->label() ?? ucfirst(str_replace('_', ' ', (string) $currentUser->role_enum));
    $initials = collect(explode(' ', $currentUser->name))->filter()->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->join('');
    $defaultProjectId = old('project_id', $projects->first()['id'] ?? '');
@endphp

<x-layouts.app title="Registrasi Laporan Indikasi Fraud &amp; Penyelewengan Sarpras 3T">
    <div x-data='{
            projects: @json($projects),
            selectedProjectId: @json((string) $defaultProjectId),
            riskLevel: @json(old("risk_level", "kritis")),
            violationTypes: @json(old("violation_types", ["deviasi_sni", "markup_rab"])),
            indicationTitle: @json(old("indication_title", "")),
            claimDetail: @json(old("claim_detail", "")),
            potentialLoss: @json((int) old("potential_loss_amount", 0)),
            freezeEscrow: @json((bool) old("freeze_escrow", true)),
            issueSp1: @json((bool) old("issue_sp1", true)),
            recommendBlacklist: @json((bool) old("recommend_blacklist", false)),
            escalateIrjen: @json((bool) old("escalate_irjen", false)),
            selectedFiles: [],
            showDraftSaved: false,
            showLogModal: false,
            get activeProject() {
                if (!this.selectedProjectId) return null;
                return this.projects.find(p => String(p.id) === String(this.selectedProjectId)) || null;
            },
            init() {
                if (this.activeProject && !this.potentialLoss) {
                    this.potentialLoss = this.activeProject.budget_locked || this.activeProject.budget_allocated || 0;
                }
            },
            onProjectChange() {
                if (this.activeProject) {
                    this.potentialLoss = this.activeProject.budget_locked || this.activeProject.budget_allocated || 0;
                }
            },
            handleFiles(event) {
                const files = Array.from(event.target.files || []);
                this.selectedFiles = files.map(f => ({
                    name: f.name,
                    sizeKb: (f.size / 1024).toFixed(1),
                    type: f.type || "Berkas Forensik"
                }));
            },
            saveLocalDraft() {
                localStorage.setItem("eduinfra_fraud_draft", JSON.stringify({
                    project_id: this.selectedProjectId,
                    risk_level: this.riskLevel,
                    violation_types: this.violationTypes,
                    indication_title: this.indicationTitle,
                    claim_detail: this.claimDetail,
                    potential_loss: this.potentialLoss
                }));
                this.showDraftSaved = true;
                setTimeout(() => this.showDraftSaved = false, 3000);
            }
        }'
         class="max-w-[1520px] mx-auto px-4 lg:px-6 pb-12 antialiased font-sans">

        <!-- TOP NAVIGATION BAR -->
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <a href="{{ auth()->user()->canPerformFieldAudit() ? route('fraud.index') : route('dashboard') }}"
               class="inline-flex items-center gap-2 text-xs font-extrabold text-[#FF5C2A] hover:text-[#e04f22] transition-colors">
                <span>&larr;</span>
                <span>{{ auth()->user()->canPerformFieldAudit() ? 'Kembali ke Konsol Investigasi Fraud' : 'Kembali ke Dashboard' }}</span>
            </a>

            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200/80 text-[11px] font-bold text-[#FF5C2A]">
                <span class="w-1.5 h-1.5 rounded-full bg-[#FF5C2A]"></span>
                Sesi Penanganan Tindak Pidana Korupsi &amp; Maladministrasi Sarpras Aktif
            </div>
        </div>

        <!-- VALIDATION ERRORS -->
        @if ($errors->any())
            <div class="mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                <div class="font-extrabold mb-1">Mohon periksa kembali isian formulir berikut:</div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- FORM HEADER CARD -->
        <div class="bg-white rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs mb-6 flex flex-wrap items-center justify-between gap-5">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-2.5">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-orange-50 text-[#FF5C2A] border border-orange-200">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#FF5C2A]"></span>
                        Audit Forensik Sarpras 3T • PBI-15
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                        Protokol Kerahasiaan Tingkat Tinggi (Strict Whistleblower Protection)
                    </span>
                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600">
                        ISO 37001 SMAP Kepatuhan
                    </span>
                </div>

                <h1 class="text-xl sm:text-2xl font-black text-[#14171F] tracking-tight">
                    Registrasi Laporan Indikasi Fraud &amp; Penyelewengan Sarpras 3T
                </h1>
                <p class="text-xs text-slate-500 mt-1 max-w-2xl leading-relaxed">
                    Formulir resmi pelaporan anomali konstruksi, pemalsuan geotagging spasial, deviasi spesifikasi mutu RAB, dan penyimpangan penyerapan dana bantuan sekolah terluar/terpencil.
                </p>
            </div>

            <div class="bg-[#F8FAFC] border border-slate-200/80 rounded-2xl p-4 min-w-[270px]">
                <div class="flex items-center justify-between gap-3">
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400">Nomor Tiket:</span>
                    <span class="text-base font-black text-[#14171F] tracking-tight">#{{ $nextTicketCode }}</span>
                </div>
                <div class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-rose-50 border border-rose-200 text-[10px] font-bold text-rose-700">
                    <span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>
                    Draft Forensik Aktif (Enkripsi SHA-256)
                </div>
                <div class="grid grid-cols-2 gap-2 mt-3">
                    <button type="button" @click="saveLocalDraft()"
                            class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-[11px] font-bold text-slate-700 transition-colors">
                        Simpan Draf Lokal
                    </button>
                    <button type="button" @click="showLogModal = true"
                            class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 border border-slate-200 text-[11px] font-bold text-slate-700 transition-colors">
                        Riwayat Log
                    </button>
                </div>
                <p x-show="showDraftSaved" x-cloak class="text-[10px] text-emerald-600 font-bold mt-2">
                    ✓ Draf formulir tersimpan di browser lokal.
                </p>
            </div>
        </div>

        <!-- MAIN FORM -->
        <form method="POST" action="{{ route('fraud.store') }}" enctype="multipart/form-data">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                <!-- LEFT COLUMN: 3 STEP SECTIONS -->
                <div class="lg:col-span-8 space-y-6">

                    <!-- SECTION 01: KLASIFIKASI PRIORITAS & ENTITAS TERLAPOR -->
                    <div class="bg-white rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs space-y-5">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-xl bg-orange-50 text-[#FF5C2A] border border-orange-200 flex items-center justify-center text-xs font-black">01</span>
                                <div>
                                    <h2 class="text-sm font-black text-[#14171F]">Klasifikasi Prioritas &amp; Entitas Terlapor</h2>
                                    <p class="text-[11px] text-slate-400">Tentukan keparahan temuan dan kaitkan proyek 3T yang teridentifikasi anomali.</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-[10px] font-bold text-slate-600">Tahap 1 dari 3</span>
                        </div>

                        <!-- Tingkat Risiko & SLA -->
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-2">
                                Tingkat Risiko &amp; SLA Penanganan Investigasi <span class="text-[#FF5C2A]">*</span>
                            </label>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                <label @click="riskLevel = 'kritis'"
                                       :class="riskLevel === 'kritis' ? 'bg-orange-50/70 border-[#FF5C2A] ring-1 ring-[#FF5C2A]' : 'bg-white border-slate-200 hover:border-slate-300'"
                                       class="p-3.5 rounded-2xl border cursor-pointer transition-all">
                                    <input type="radio" name="risk_level" value="kritis" x-model="riskLevel" class="sr-only">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-black text-rose-700">
                                            <span class="w-2 h-2 rounded-full bg-rose-500"></span> Kritis / Red Alert
                                        </span>
                                        <span x-show="riskLevel === 'kritis'" class="text-[#FF5C2A] text-xs font-black">✓</span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 mt-1.5 leading-relaxed">
                                        SLA &lt; 12 Jam • Wajib Rekomendasi Freeze Escrow &amp; Eskalasi Khusus Irjen.
                                    </p>
                                </label>

                                <label @click="riskLevel = 'tinggi'"
                                       :class="riskLevel === 'tinggi' ? 'bg-amber-50/70 border-amber-500 ring-1 ring-amber-500' : 'bg-white border-slate-200 hover:border-slate-300'"
                                       class="p-3.5 rounded-2xl border cursor-pointer transition-all">
                                    <input type="radio" name="risk_level" value="tinggi" x-model="riskLevel" class="sr-only">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-black text-amber-700">
                                            <span class="w-2 h-2 rounded-full bg-amber-500"></span> Tinggi
                                        </span>
                                        <span x-show="riskLevel === 'tinggi'" class="text-amber-600 text-xs font-black">✓</span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 mt-1.5 leading-relaxed">
                                        SLA &lt; 48 Jam • Uji Lab Forensik Lapangan &amp; Audit Dokumen Teknis.
                                    </p>
                                </label>

                                <label @click="riskLevel = 'sedang'"
                                       :class="riskLevel === 'sedang' ? 'bg-slate-100 border-slate-500 ring-1 ring-slate-500' : 'bg-white border-slate-200 hover:border-slate-300'"
                                       class="p-3.5 rounded-2xl border cursor-pointer transition-all">
                                    <input type="radio" name="risk_level" value="sedang" x-model="riskLevel" class="sr-only">
                                    <div class="flex items-center justify-between">
                                        <span class="inline-flex items-center gap-1.5 text-xs font-black text-slate-700">
                                            <span class="w-2 h-2 rounded-full bg-slate-400"></span> Sedang
                                        </span>
                                        <span x-show="riskLevel === 'sedang'" class="text-slate-700 text-xs font-black">✓</span>
                                    </div>
                                    <p class="text-[10px] text-slate-500 mt-1.5 leading-relaxed">
                                        SLA &lt; 5 Hari • Klarifikasi Dokumen Administrasi &amp; BAP PPK.
                                    </p>
                                </label>
                            </div>
                        </div>

                        <!-- Hubungkan Proyek Sasaran Terverifikasi -->
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-slate-700">
                                    Hubungkan Proyek Sasaran Terverifikasi
                                </label>
                                <span class="text-[10px] font-bold text-sky-600">Database Sarpras 3T Terintegrasi</span>
                            </div>
                            <select name="project_id" x-model="selectedProjectId" @change="onProjectChange()"
                                    class="w-full px-4 py-2.5 text-xs font-bold rounded-xl bg-[#F8FAFC] border border-slate-200 focus:border-[#FF5C2A] focus:bg-white focus:outline-none">
                                <option value="">-- Input Entitas Terlapor Manual / Non-Proyek --</option>
                                @foreach ($projects as $proj)
                                    <option value="{{ $proj['id'] }}">
                                        #{{ $proj['code'] }} — {{ $proj['school_name'] }} ({{ $proj['title'] }} • Nilai Rp {{ number_format($proj['budget_allocated'], 0, ',', '.') }})
                                    </option>
                                @endforeach
                            </select>

                            <!-- Live Project Metadata Card -->
                            <template x-if="activeProject">
                                <div class="mt-3 p-4 rounded-2xl bg-[#F8FAFC] border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                                    <div>
                                        <div class="text-[10px] font-black uppercase text-slate-400">Lokasi Satuan Pendidikan:</div>
                                        <div class="font-extrabold text-[#14171F] mt-0.5" x-text="activeProject.school_name + ' — ' + activeProject.region_name"></div>
                                        <div class="text-[10px] text-slate-500 mt-0.5" x-text="activeProject.is_3t ? 'Wilayah 3T Prioritas Terverifikasi' : 'Wilayah Non-3T'"></div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-black uppercase text-slate-400">Entitas Kontraktor Pelaksana:</div>
                                        <div class="font-extrabold text-[#14171F] mt-0.5" x-text="activeProject.vendor_name"></div>
                                        <div class="text-[10px] font-mono text-slate-500 mt-0.5" x-text="'ID/NIB: ' + activeProject.vendor_nib"></div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-black uppercase text-slate-400">Status Escrow Account:</div>
                                        <div class="font-bold text-emerald-700 mt-0.5" x-text="'Progres ' + activeProject.progress_pct + '% • Pagu Rp ' + Number(activeProject.budget_allocated).toLocaleString('id-ID')"></div>
                                        <div class="text-[10px] text-slate-500 mt-0.5">
                                            Terserap: <strong x-text="'Rp ' + Number(activeProject.budget_spent).toLocaleString('id-ID')"></strong> •
                                            Sisa Terkunci: <strong class="text-[#FF5C2A]" x-text="'Rp ' + Number(activeProject.budget_locked).toLocaleString('id-ID')"></strong>
                                        </div>
                                    </div>
                                    <div>
                                        <div class="text-[10px] font-black uppercase text-slate-400">Pengawas Lapangan &amp; PPK:</div>
                                        <div class="font-extrabold text-[#14171F] mt-0.5" x-text="activeProject.surveyor_name"></div>
                                        <div class="text-[10px] text-slate-500 mt-0.5">Terhubung ke modul Renovasi &amp; Pencairan</div>
                                    </div>
                                </div>
                            </template>

                            <!-- Manual Fallback Inputs if no project chosen -->
                            <div x-show="!activeProject" x-cloak class="mt-3 p-4 rounded-2xl bg-[#F8FAFC] border border-slate-200/80 grid grid-cols-1 md:grid-cols-3 gap-3">
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Sekolah Terlapor</label>
                                    <input type="text" name="target_school_name" value="{{ old('target_school_name') }}" placeholder="Contoh: SDN 14 Mahakam Ulu"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-white border border-slate-200 focus:border-[#FF5C2A] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Wilayah / Kabupaten 3T</label>
                                    <input type="text" name="target_region_name" value="{{ old('target_region_name') }}" placeholder="Contoh: Kab. Mahakam Ulu, Kaltim"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-white border border-slate-200 focus:border-[#FF5C2A] focus:outline-none">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Vendor / Kontraktor</label>
                                    <input type="text" name="target_vendor_name" value="{{ old('target_vendor_name') }}" placeholder="Contoh: CV Mahakam Karya Perkasa"
                                           class="w-full px-3 py-2 text-xs rounded-xl bg-white border border-slate-200 focus:border-[#FF5C2A] focus:outline-none">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 02: TIPOLOGI INDIKASI PELANGGARAN & MODUS OPERANDI -->
                    <div class="bg-white rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs space-y-5">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-xl bg-orange-50 text-[#FF5C2A] border border-orange-200 flex items-center justify-center text-xs font-black">02</span>
                                <div>
                                    <h2 class="text-sm font-black text-[#14171F]">Tipologi Indikasi Pelanggaran &amp; Modus Operandi</h2>
                                    <p class="text-[11px] text-slate-400">Centang seluruh modus anomali yang ditemukan dalam temuan inspeksi forensik.</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-[10px] font-bold text-slate-600">Multi-Pilihan</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            @foreach ($violationTypes as $vKey => $vInfo)
                                <label :class="violationTypes.includes('{{ $vKey }}') ? 'bg-orange-50/50 border-[#FF5C2A]' : 'bg-white border-slate-200 hover:border-slate-300'"
                                       class="p-3.5 rounded-2xl border cursor-pointer flex items-start gap-3 transition-all">
                                    <input type="checkbox" name="violation_types[]" value="{{ $vKey }}" x-model="violationTypes"
                                           class="mt-0.5 rounded text-[#FF5C2A] focus:ring-[#FF5C2A]">
                                    <div>
                                        <div class="text-xs font-extrabold text-[#14171F]">{{ $vInfo['label'] }}</div>
                                        <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $vInfo['desc'] }}</p>
                                    </div>
                                </label>
                            @endforeach
                        </div>

                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1.5">
                                Judul Ringkas Indikasi Temuan (Opsional)
                            </label>
                            <input type="text" name="indication_title" x-model="indicationTitle"
                                   placeholder="Contoh: Deviasi Seng SNI &amp; Mark-Up Volume Sloof 35%"
                                   class="w-full px-4 py-2.5 text-xs font-semibold rounded-xl bg-[#F8FAFC] border border-slate-200 focus:border-[#FF5C2A] focus:bg-white focus:outline-none">
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-bold text-slate-700">
                                    Uraian Kronologi &amp; Fakta Temuan Investigasi Lapangan <span class="text-[#FF5C2A]">*</span>
                                </label>
                                <span class="text-[10px] font-semibold text-slate-400">Format Forensik Baku Kemendikbudristek</span>
                            </div>
                            <textarea name="claim_detail" x-model="claimDetail" rows="4" required
                                      placeholder="Uraikan hasil inspeksi berkala, perbandingan spesifikasi RAB definitif vs temuan riil lapangan, serta taksiran deviasi kerugian..."
                                      class="w-full p-3.5 text-xs leading-relaxed rounded-2xl bg-[#F8FAFC] border border-slate-200 focus:border-[#FF5C2A] focus:bg-white focus:outline-none"></textarea>
                            <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1">
                                <span>Mencakup: Lokasi fisik, spesifikasi RAB, temuan riil, dan nominal taksiran deviasi kerugian.</span>
                                <span class="font-bold text-emerald-700"><span x-text="claimDetail.length"></span> Karakter</span>
                            </div>
                        </div>
                    </div>

                    <!-- SECTION 03: BERKAS BUKTI DIGITAL, GEOTAGGING & UJI LABORATORIUM -->
                    <div class="bg-white rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-xl bg-orange-50 text-[#FF5C2A] border border-orange-200 flex items-center justify-center text-xs font-black">03</span>
                                <div>
                                    <h2 class="text-sm font-black text-[#14171F]">Berkas Bukti Digital, Geotagging &amp; Uji Laboratorium</h2>
                                    <p class="text-[11px] text-slate-400">Seluruh lampiran akan dihitung checksum SHA-256 anti-tampering secara otomatis.</p>
                                </div>
                            </div>
                            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-200"
                                  x-text="selectedFiles.length + ' Berkas Siap Unggah'"></span>
                        </div>

                        <div class="p-6 rounded-2xl border-2 border-dashed border-slate-200 bg-[#F8FAFC] text-center space-y-2">
                            <div class="mx-auto w-10 h-10 rounded-full bg-orange-50 text-[#FF5C2A] flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5m-13.5-9L12 3m0 0l4.5 4.5M12 3v13.5" />
                                </svg>
                            </div>
                            <div class="text-xs font-extrabold text-[#14171F]">
                                + Unggah Bukti Tambahan (Foto/Video Lapangan, Uji Lab, Invoice RAB)
                            </div>
                            <p class="text-[11px] text-slate-400">
                                Format yang didukung: JPG, PNG, PDF, XLSX, CSV, GeoJSON, KML, MP4 (Maks 10MB/file, maksimal 5 file).
                            </p>
                            <div class="pt-2">
                                <label class="inline-flex items-center px-4 py-2 rounded-full bg-white hover:bg-slate-100 border border-slate-300 text-xs font-extrabold text-[#14171F] cursor-pointer shadow-2xs transition-colors">
                                    Pilih Berkas dari Perangkat
                                    <input type="file" name="evidence_files[]" multiple @change="handleFiles($event)" class="sr-only">
                                </label>
                            </div>
                        </div>

                        <!-- Preview Selected Files -->
                        <div x-show="selectedFiles.length > 0" x-cloak class="space-y-2">
                            <template x-for="(file, i) in selectedFiles" :key="i">
                                <div class="p-3 rounded-xl bg-slate-50 border border-slate-200/80 flex items-center justify-between text-xs">
                                    <div>
                                        <div class="font-extrabold text-[#14171F]" x-text="file.name"></div>
                                        <div class="text-[10px] text-slate-500" x-text="file.sizeKb + ' KB • Siap verifikasi SHA-256 saat terbit'"></div>
                                    </div>
                                    <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 text-[10px] font-bold border border-emerald-200">Valid</span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <!-- RIGHT COLUMN: EMERGENCY PROTOCOL & DIGITAL SIGNATURE SIDEBAR -->
                <div class="lg:col-span-4 space-y-5">

                    <!-- DARK CARD: PROTOKOL PENINDAKAN DARURAT -->
                    <div class="bg-[#14171F] text-white rounded-3xl p-5 lg:p-6 shadow-xl space-y-4">
                        <div class="flex items-start gap-3">
                            <div class="w-9 h-9 rounded-xl bg-[#FF5C2A]/20 border border-[#FF5C2A]/40 text-[#FF5C2A] flex items-center justify-center shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z" />
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-sm font-black tracking-tight">Protokol Penindakan Darurat</h2>
                                <p class="text-[10px] text-slate-400 mt-0.5">Wewenang Satgas Level-4 • Permendikbudristek 46/2024</p>
                            </div>
                        </div>

                        <p class="text-[11px] text-slate-300 leading-relaxed">
                            Opsi tindakan mitigasi otomatis yang langsung dieksekusi pada tiket investigasi saat laporan ini diterbitkan:
                        </p>

                        <div class="space-y-2.5 text-xs">
                            <label class="p-3.5 rounded-2xl bg-white/5 border border-white/10 flex items-start justify-between gap-3 cursor-pointer hover:bg-white/10 transition-colors">
                                <div>
                                    <div class="font-extrabold text-white">Instruksikan Pembekuan Rekening Escrow Penampung</div>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Tahan pencairan termin proyek hingga hasil audit keluar.</p>
                                </div>
                                <input type="hidden" name="freeze_escrow" value="0">
                                <input type="checkbox" name="freeze_escrow" value="1" x-model="freezeEscrow" class="mt-1 rounded text-[#FF5C2A]">
                            </label>

                            <label class="p-3.5 rounded-2xl bg-white/5 border border-white/10 flex items-start justify-between gap-3 cursor-pointer hover:bg-white/10 transition-colors">
                                <div>
                                    <div class="font-extrabold text-white">Terbitkan Surat Panggilan Klarifikasi Khusus (SP-1)</div>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Pemberitahuan resmi kepada direktur vendor pelaksana (2x24 jam).</p>
                                </div>
                                <input type="hidden" name="issue_sp1" value="0">
                                <input type="checkbox" name="issue_sp1" value="1" x-model="issueSp1" class="mt-1 rounded text-[#FF5C2A]">
                            </label>

                            <label class="p-3.5 rounded-2xl bg-white/5 border border-white/10 flex items-start justify-between gap-3 cursor-pointer hover:bg-white/10 transition-colors">
                                <div>
                                    <div class="font-extrabold text-white">Rekomendasi Blacklist Sementara Vendor LPJK</div>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Tandai profil vendor pada daftar pengawasan tender nasional.</p>
                                </div>
                                <input type="hidden" name="recommend_blacklist" value="0">
                                <input type="checkbox" name="recommend_blacklist" value="1" x-model="recommendBlacklist" class="mt-1 rounded text-[#FF5C2A]">
                            </label>

                            <label class="p-3.5 rounded-2xl bg-white/5 border border-white/10 flex items-start justify-between gap-3 cursor-pointer hover:bg-white/10 transition-colors">
                                <div>
                                    <div class="font-extrabold text-white">Eskalasi Berkas ke Inspektorat Jenderal &amp; APH</div>
                                    <p class="text-[10px] text-slate-400 mt-0.5">Diserahkan setelah Berita Acara Klarifikasi SP-1 terbit.</p>
                                </div>
                                <input type="hidden" name="escalate_irjen" value="0">
                                <input type="checkbox" name="escalate_irjen" value="1" x-model="escalateIrjen" class="mt-1 rounded text-[#FF5C2A]">
                            </label>
                        </div>

                        <!-- Estimasi Potensi Kerugian Negara -->
                        <div class="p-4 rounded-2xl bg-gradient-to-br from-[#FF5C2A] to-[#EA4A18] text-white space-y-2">
                            <div class="text-[10px] font-black uppercase tracking-wider text-orange-100">
                                Estimasi Pencegahan Potensi Kerugian Negara (Rp):
                            </div>
                            <input type="number" name="potential_loss_amount" x-model="potentialLoss" min="0" step="1000"
                                   class="w-full px-3 py-2 rounded-xl bg-white/15 border border-white/30 text-lg font-black text-white placeholder-orange-200 focus:outline-none">
                            <div class="text-[10px] font-bold text-orange-50">
                                ● Dilindungi dalam catatan audit trail investigasi
                            </div>
                        </div>
                    </div>

                    <!-- WHITE CARD: OTENTIKASI PELAPOR & TANDA TANGAN BSrE -->
                    <div class="bg-white rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs space-y-4">
                        <div class="flex items-center gap-2 text-xs font-black text-[#14171F]">
                            <span class="w-2 h-2 rounded-full bg-sky-500"></span>
                            Otentikasi Pelapor &amp; Tanda Tangan BSrE
                        </div>

                        <div class="p-3.5 rounded-2xl bg-[#F8FAFC] border border-slate-200/80 space-y-2.5">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-full bg-[#14171F] text-white flex items-center justify-center text-xs font-bold shrink-0">
                                    {{ $initials }}
                                </div>
                                <div class="min-w-0">
                                    <div class="text-xs font-black text-[#14171F] truncate">{{ $currentUser->name }}</div>
                                    <div class="text-[10px] text-slate-500 truncate">
                                        NIP. {{ $currentUser->identity_number ?? '-' }} • {{ $roleLabel }}
                                    </div>
                                </div>
                            </div>

                            <div class="pt-2 border-t border-slate-200/70 flex items-center justify-between text-[10px]">
                                <span class="text-slate-500">Kredensial Keamanan:</span>
                                <span class="font-bold text-emerald-700">✓ FIDO2 Token Terverifikasi</span>
                            </div>
                        </div>

                        <label class="p-3.5 rounded-2xl bg-sky-50/70 border border-sky-200/80 flex items-start gap-2.5 text-[11px] text-slate-700 cursor-pointer">
                            <input type="checkbox" name="integrity_confirmed" value="1" {{ old('integrity_confirmed') ? 'checked' : '' }} required class="mt-0.5 rounded text-[#FF5C2A]">
                            <span>
                                Saya menyatakan dengan sadar dan di bawah sumpah jabatan bahwa seluruh data bukti dan fakta temuan adalah benar dan dapat dipertanggungjawabkan secara forensik.
                            </span>
                        </label>

                        <button type="submit"
                                class="w-full py-3 px-5 rounded-full bg-[#FF5C2A] hover:bg-[#e04f22] text-white text-xs font-extrabold shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-2">
                            <span x-text="freezeEscrow ? 'Terbitkan Tiket & Jalankan Protokol Freeze' : 'Terbitkan Tiket Investigasi'"></span>
                        </button>

                        <a href="{{ auth()->user()->canPerformFieldAudit() ? route('fraud.index') : route('dashboard') }}"
                           class="block w-full py-2.5 px-5 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold text-center transition-colors">
                            Batal / Kembali ke Dashboard
                        </a>
                    </div>
                </div>
            </div>
        </form>

        <!-- MODAL RIWAYAT LOG KEAMANAN -->
        <div x-show="showLogModal" x-cloak class="fixed inset-0 z-50 bg-slate-900/60 flex items-center justify-center p-4">
            <div @click.away="showLogModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-3">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-sm font-black text-[#14171F]">Status Enkripsi Sesi Forensik</h3>
                    <button type="button" @click="showLogModal = false" class="text-slate-400 hover:text-slate-700">✕</button>
                </div>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Saat tiket diterbitkan, sistem otomatis menghitung checksum <strong>SHA-256</strong> untuk seluruh berkas bukti dan mencatat jejak audit awal atas nama <strong>{{ $currentUser->name }}</strong>.
                </p>
                <div class="text-right pt-2">
                    <button type="button" @click="showLogModal = false" class="px-4 py-2 rounded-full bg-[#14171F] text-white text-xs font-bold">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</x-layouts.app>
