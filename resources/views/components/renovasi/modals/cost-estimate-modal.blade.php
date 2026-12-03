@props([
    'project' => null,
    'categories' => collect(),
    'availableGroups' => collect(),
    'plafonBudget' => 0,
])

@php
    $storeUrl = $project ? route('renovasi.rab.store', $project->project_code) : '#';
    $defaultGroup = $availableGroups->first() ?: 'II. PEKERJAAN STRUKTUR RANGKA ATAP & DINDING (SNI)';
    $defaultCatId = $categories->first()?->id ?? '';
@endphp

<div x-data="{
        open: false,
        mode: 'create',
        submitting: false,
        submitMode: 'sync',
        estimateId: null,
        itemCode: '',
        itemName: '',
        categoryGroup: @js($defaultGroup),
        facilityCategoryId: '{{ $defaultCatId }}',
        specs: '',
        quantity: 1,
        unit: 'm2',
        unitPrice: 150000,
        indexMultiplier: 1.00,
        approvalStatus: 'Approved',
        revisionNote: '',
        plafonBudget: {{ (float) $plafonBudget }},
        get computedTotal() {
            const q = parseFloat(this.quantity) || 0;
            const p = parseFloat(this.unitPrice) || 0;
            const m = parseFloat(this.indexMultiplier) || 1;
            return Math.round(q * p * m);
        },
        formatRupiah(val) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(val || 0));
        },
        get formAction() {
            if (this.mode === 'edit' && this.estimateId) {
                return '{{ url('/renovasi/rab') }}/' + this.estimateId;
            }
            return '{{ $storeUrl }}';
        },
        openModal(detail) {
            this.submitting = false;
            this.submitMode = 'sync';
            if (detail && detail.mode === 'edit' && detail.estimate) {
                const e = detail.estimate;
                this.mode = 'edit';
                this.estimateId = e.id;
                this.itemCode = e.item_code || '';
                this.itemName = e.item_name || '';
                this.categoryGroup = e.category_group || @js($defaultGroup);
                this.facilityCategoryId = e.facility_category_id ? String(e.facility_category_id) : '{{ $defaultCatId }}';
                this.specs = e.specs || '';
                this.quantity = Number(e.quantity || 1);
                this.unit = e.unit || 'paket';
                this.unitPrice = Number(e.unit_price || 0);
                this.indexMultiplier = Number(e.index_multiplier || 1.00);
                this.approvalStatus = e.normalized_status || 'Pending';
                this.revisionNote = e.revision_note || '';
            } else {
                this.mode = 'create';
                this.estimateId = null;
                this.itemCode = '';
                this.itemName = '';
                this.categoryGroup = (detail && detail.group) ? detail.group : @js($defaultGroup);
                this.facilityCategoryId = '{{ $defaultCatId }}';
                this.specs = '';
                this.quantity = 1;
                this.unit = 'm2';
                this.unitPrice = 150000;
                this.indexMultiplier = 1.00;
                this.approvalStatus = 'Approved';
                this.revisionNote = '';
            }
            this.open = true;
        },
        onCategorySelect(e) {
            const opt = e.target.options[e.target.selectedIndex];
            const defaultUnit = opt.getAttribute('data-unit');
            if (defaultUnit && this.mode === 'create') {
                this.unit = defaultUnit;
            }
        }
     }"
     x-show="open"
     @open-rab-modal.window="openModal($event.detail)"
     @keydown.escape.window="open = false"
     role="dialog"
     aria-modal="true"
     aria-labelledby="modal-rab-item-title"
     class="relative z-50"
     style="display: none;">

    <div x-show="open"
         x-transition:enter="ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 bg-slate-900/65 backdrop-blur-xs transition-opacity"
         @click="open = false"></div>

    <div class="fixed inset-0 z-10 overflow-y-auto p-4 sm:p-6 md:p-8 flex items-center justify-center">
        <div x-show="open"
             x-transition:enter="ease-out duration-200"
             x-transition:enter-start="opacity-0 scale-95"
             x-transition:enter-end="opacity-100 scale-100"
             x-transition:leave="ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="relative w-full max-w-4xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">

            <!-- Modal Header -->
            <div class="p-6 pb-4 border-b border-slate-200 flex items-start justify-between gap-4 bg-slate-50">
                <div class="flex items-start gap-3.5">
                    <div class="w-11 h-11 rounded-2xl bg-[#C83E13] text-white flex items-center justify-center shadow-xs shrink-0">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    </div>
                    <div>
                        <h2 id="modal-rab-item-title" class="text-lg font-black text-[#14171F]"
                            x-text="mode === 'edit' ? 'Edit Baris Rencana Anggaran Biaya (RAB)' : 'Tambah Baris Rencana Anggaran Biaya (RAB)'"></h2>
                        <p class="text-xs text-slate-600 font-medium mt-0.5">
                            Domain 3 &bull; <code class="font-mono text-[#C83E13] font-bold">cost_estimates</code> : Rincian item pekerjaan konstruksi standar SNI PUPR &amp; harga satuan wilayah 3T.
                        </p>
                        <div class="flex flex-wrap items-center gap-1.5 mt-2">
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-mono font-bold bg-slate-200/80 text-slate-800">
                                {{ $project?->project_code ?? '#PRI' }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-900 border border-blue-200">
                                SNI Sarpras 3T
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 text-amber-900 border border-amber-200">
                                Formula Kalkulasi Terkunci
                            </span>
                        </div>
                    </div>
                </div>

                <button type="button"
                        @click="open = false"
                        aria-label="Tutup dialog"
                        class="cursor-pointer w-8 h-8 rounded-full bg-white border border-slate-300 hover:bg-slate-100 text-slate-600 flex items-center justify-center transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <!-- Main Form -->
            <form :action="formAction" method="POST" @submit="submitting = true" class="flex flex-col flex-1 overflow-hidden">
                @csrf
                <template x-if="mode === 'edit'">
                    <input type="hidden" name="_method" value="PUT">
                </template>
                <input type="hidden" name="submit_mode" x-model="submitMode">

                <div class="p-6 overflow-y-auto grid grid-cols-1 md:grid-cols-12 gap-6 text-xs flex-1">

                    <!-- LEFT COLUMN (7 cols): Uraian & Taksonomi Sarpras -->
                    <div class="md:col-span-7 space-y-4">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                            <h3 class="font-extrabold uppercase tracking-wider text-[11px] text-[#C83E13]">
                                Bagian 1: Uraian &amp; Taksonomi Sarpras
                            </h3>
                            <span class="font-mono text-[10px] text-slate-600 font-semibold" x-text="itemCode ? ('Kode: ' + itemCode) : 'Kode Otomatis'"></span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            <div class="sm:col-span-3">
                                <label for="rab-item-code" class="block font-bold text-slate-800 mb-1.5">Kode Baris</label>
                                <input id="rab-item-code"
                                       type="text"
                                       name="item_code"
                                       x-model="itemCode"
                                       placeholder="Auto (2.3)"
                                       class="w-full font-mono font-semibold rounded-xl border-slate-300 focus:border-[#C83E13] focus:ring-[#C83E13] py-2.5 px-3 text-slate-900">
                            </div>
                            <div class="sm:col-span-9">
                                <label for="rab-item-name" class="block font-bold text-slate-800 mb-1.5">
                                    Nama Item Pekerjaan <span class="text-rose-600">*</span>
                                </label>
                                <input id="rab-item-name"
                                       type="text"
                                       name="item_name"
                                       x-model="itemName"
                                       required
                                       placeholder="Contoh: Rangka Kuda-Kuda Baja Ringan Kanal C75 SNI"
                                       class="w-full font-semibold rounded-xl border-slate-300 focus:border-[#C83E13] focus:ring-[#C83E13] py-2.5 px-3 text-slate-900">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="rab-category-group" class="block font-bold text-slate-800 mb-1.5">
                                    Kelompok Kategori Pekerjaan <span class="text-rose-600">*</span>
                                </label>
                                <select id="rab-category-group"
                                        name="category_group"
                                        x-model="categoryGroup"
                                        required
                                        class="w-full font-semibold rounded-xl border-slate-300 focus:border-[#C83E13] focus:ring-[#C83E13] py-2.5 px-3 text-slate-900">
                                    @foreach($availableGroups as $grp)
                                        <option value="{{ $grp }}">{{ $grp }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="rab-facility-cat" class="block font-bold text-slate-800 mb-1.5">
                                    Komponen Master Sarpras (PBI-03)
                                </label>
                                <select id="rab-facility-cat"
                                        name="facility_category_id"
                                        x-model="facilityCategoryId"
                                        @change="onCategorySelect($event)"
                                        class="w-full font-semibold rounded-xl border-slate-300 focus:border-[#C83E13] focus:ring-[#C83E13] py-2.5 px-3 text-slate-900">
                                    <option value="">-- Umum / Sarpras Sekolah --</option>
                                    @foreach($categories as $cat)
                                        <option value="{{ $cat->id }}" data-unit="{{ $cat->default_unit ?: 'paket' }}">
                                            {{ $cat->name }}{{ $cat->sub_category ? ' - ' . $cat->sub_category : '' }} (Urgensi {{ $cat->urgency_weight }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="rab-specs" class="font-bold text-slate-800">Spesifikasi Teknis &amp; Persyaratan Material</label>
                                <span class="text-[10px] font-bold text-blue-800">Acuan Standar SNI / Permen PUPR</span>
                            </div>
                            <textarea id="rab-specs"
                                      name="specs"
                                      rows="3"
                                      x-model="specs"
                                      placeholder="Contoh: Baja ringan profil C75.75 tebal inti 0.75mm BMT, lapisan anti korosi Zincalume AZ100, jarak kuda-kuda maks 1.20m."
                                      class="w-full font-medium rounded-xl border-slate-300 focus:border-[#C83E13] focus:ring-[#C83E13] py-2.5 px-3 text-slate-900"></textarea>
                        </div>

                        <div>
                            <label for="rab-revision-note" class="block font-bold text-slate-800 mb-1.5">Catatan Audit / Sumber Harga Satuan</label>
                            <input id="rab-revision-note"
                                   type="text"
                                   name="revision_note"
                                   x-model="revisionNote"
                                   placeholder="Contoh: Penyesuaian harga semen & ongkos angkut wilayah kepulauan sesuai HPS Dinas"
                                   class="w-full font-medium rounded-xl border-slate-300 focus:border-[#C83E13] focus:ring-[#C83E13] py-2.5 px-3 text-slate-900">
                        </div>
                    </div>

                    <!-- RIGHT COLUMN (5 cols): Volume, Indeks & Total -->
                    <div class="md:col-span-5 space-y-4 border-t md:border-t-0 md:border-l border-slate-200 md:pl-6 pt-4 md:pt-0">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200">
                            <h3 class="font-extrabold uppercase tracking-wider text-[11px] text-blue-900">
                                Bagian 2: Volume, Indeks &amp; Total
                            </h3>
                            <span class="text-[10px] font-bold text-emerald-800">Sinkronisasi Realtime</span>
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label for="rab-quantity" class="block font-bold text-slate-800 mb-1.5">
                                    Volume (quantity) <span class="text-rose-600">*</span>
                                </label>
                                <input id="rab-quantity"
                                       type="number"
                                       name="quantity"
                                       x-model="quantity"
                                       step="0.01"
                                       min="0.01"
                                       required
                                       class="w-full font-black text-sm rounded-xl border-slate-300 focus:border-[#C83E13] focus:ring-[#C83E13] py-2.5 px-3 text-slate-900">
                            </div>

                            <div>
                                <label for="rab-unit" class="block font-bold text-slate-800 mb-1.5">
                                    Satuan Ukur <span class="text-rose-600">*</span>
                                </label>
                                <select id="rab-unit"
                                        name="unit"
                                        x-model="unit"
                                        required
                                        class="w-full font-semibold rounded-xl border-slate-300 focus:border-[#C83E13] focus:ring-[#C83E13] py-2.5 px-3 text-slate-900">
                                    <option value="m2">m2 (Meter Persegi)</option>
                                    <option value="m3">m3 (Meter Kubik)</option>
                                    <option value="m1">m1 (Meter Lari)</option>
                                    <option value="unit">unit</option>
                                    <option value="set">set</option>
                                    <option value="paket">paket</option>
                                    <option value="ruang">ruang</option>
                                    <option value="titik">titik</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="rab-unit-price" class="block font-bold text-slate-800 mb-1.5">
                                Harga Satuan Acuan (Rp) <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 font-bold text-slate-600">Rp</span>
                                <input id="rab-unit-price"
                                       type="number"
                                       name="unit_price"
                                       x-model="unitPrice"
                                       min="1000"
                                       step="500"
                                       required
                                       class="w-full pl-10 pr-3 font-black text-sm rounded-xl border-slate-300 focus:border-[#C83E13] focus:ring-[#C83E13] py-2.5 text-slate-900">
                            </div>
                            <p class="text-[10px] text-slate-600 mt-1">
                                Koefisien indeks kemahalan konstruksi (IKK) lokasi 3T:
                            </p>
                            <input type="hidden" name="index_multiplier" x-model="indexMultiplier">
                            <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                                <button type="button"
                                        @click="indexMultiplier = 1.00"
                                        :class="Number(indexMultiplier) === 1 ? 'bg-[#C83E13] text-white border-[#C83E13]' : 'bg-slate-100 text-slate-800 border-slate-300 hover:bg-slate-200'"
                                        class="cursor-pointer px-2.5 py-1 rounded-full text-[10px] font-bold border transition-colors">
                                    +0% Standar PUPR
                                </button>
                                <button type="button"
                                        @click="indexMultiplier = 1.05"
                                        :class="Number(indexMultiplier) === 1.05 ? 'bg-[#C83E13] text-white border-[#C83E13]' : 'bg-slate-100 text-slate-800 border-slate-300 hover:bg-slate-200'"
                                        class="cursor-pointer px-2.5 py-1 rounded-full text-[10px] font-bold border transition-colors">
                                    +5% Medan Berat
                                </button>
                                <button type="button"
                                        @click="indexMultiplier = 1.10"
                                        :class="Number(indexMultiplier) === 1.10 ? 'bg-[#C83E13] text-white border-[#C83E13]' : 'bg-slate-100 text-slate-800 border-slate-300 hover:bg-slate-200'"
                                        class="cursor-pointer px-2.5 py-1 rounded-full text-[10px] font-bold border transition-colors">
                                    +10% Zona Terisolir
                                </button>
                            </div>
                        </div>

                        <!-- Dark Live Formula Card (Figma) -->
                        <div class="p-4 rounded-2xl bg-[#14171F] text-white border border-slate-800 shadow-xs">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-300">Total Harga Item (total_price)</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/10 text-emerald-300 border border-white/10">
                                    Terkunci Formula
                                </span>
                            </div>
                            <div class="text-2xl font-black tracking-tight text-white mt-1" x-text="formatRupiah(computedTotal)"></div>
                            <div class="text-[11px] font-mono text-slate-300 mt-1">
                                <span x-text="quantity"></span> <span x-text="unit"></span> &times;
                                <span x-text="formatRupiah(unitPrice)"></span>
                                <span x-show="Number(indexMultiplier) !== 1" x-text="' × ' + Number(indexMultiplier).toFixed(2) + 'x'"></span>
                            </div>
                            <div class="mt-2.5 pt-2.5 border-t border-white/15 flex items-center gap-1.5 text-[11px] font-semibold"
                                 :class="plafonBudget > 0 && computedTotal > plafonBudget ? 'text-amber-300' : 'text-emerald-300'">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                <span x-text="plafonBudget > 0 && computedTotal > plafonBudget ? 'Perhatian: Melebihi plafon awal proyek' : 'Tersinkronisasi otomatis ke pagu proyek'"></span>
                            </div>
                        </div>

                        <!-- Approval Status Selector -->
                        <fieldset>
                            <legend class="block font-bold text-slate-800 mb-1.5">Status Validasi &amp; Rekomendasi (approval_status)</legend>
                            <div class="space-y-1.5">
                                <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition-colors"
                                       :class="approvalStatus === 'Approved' ? 'bg-emerald-50 border-emerald-300' : 'bg-white border-slate-200 hover:bg-slate-50'">
                                    <input type="radio" name="approval_status" value="Approved" x-model="approvalStatus" class="mt-0.5 text-emerald-700 focus:ring-emerald-600">
                                    <div>
                                        <span class="font-bold text-slate-900 block">Disetujui Konsultan &amp; PUPR (Approved)</span>
                                        <span class="text-[10px] text-slate-600">Kesesuaian volume &amp; spesifikasi material valid</span>
                                    </div>
                                </label>
                                <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition-colors"
                                       :class="approvalStatus === 'Pending' ? 'bg-amber-50 border-amber-300' : 'bg-white border-slate-200 hover:bg-slate-50'">
                                    <input type="radio" name="approval_status" value="Pending" x-model="approvalStatus" class="mt-0.5 text-amber-700 focus:ring-amber-600">
                                    <div>
                                        <span class="font-bold text-slate-900 block">Menunggu Review Lapangan (Pending)</span>
                                        <span class="text-[10px] text-slate-600">Draf usulan anggaran yang menunggu telaah PPK</span>
                                    </div>
                                </label>
                                <label class="flex items-start gap-2.5 p-2.5 rounded-xl border cursor-pointer transition-colors"
                                       :class="approvalStatus === 'Rejected' ? 'bg-rose-50 border-rose-300' : 'bg-white border-slate-200 hover:bg-slate-50'">
                                    <input type="radio" name="approval_status" value="Rejected" x-model="approvalStatus" class="mt-0.5 text-rose-700 focus:ring-rose-600">
                                    <div>
                                        <span class="font-bold text-slate-900 block">Ditolak / Perlu Revisi Harga (Rejected)</span>
                                        <span class="text-[10px] text-slate-600">Harga satuan melebihi batas HPS atau perlu klarifikasi</span>
                                    </div>
                                </label>
                            </div>
                        </fieldset>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-4 px-6 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <button type="button"
                                x-show="mode === 'edit' && estimateId"
                                @click="if (confirm('Hapus baris anggaran RAB ini? Total pagu proyek akan dihitung ulang.')) { $refs.deleteRabForm.action = '{{ url('/renovasi/rab') }}/' + estimateId; $refs.deleteRabForm.submit(); }"
                                class="cursor-pointer inline-flex items-center gap-1.5 px-3 py-2 rounded-full text-xs font-bold text-rose-800 hover:bg-rose-100 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                            <span>Hapus Baris Anggaran</span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button"
                                @click="open = false"
                                class="cursor-pointer px-4 py-2 rounded-full text-xs font-bold text-slate-700 hover:bg-slate-200/70 transition-colors">
                            Batal
                        </button>
                        <button type="submit"
                                @click="submitMode = 'draft'; approvalStatus = 'Pending'"
                                :disabled="submitting"
                                class="cursor-pointer px-4 py-2.5 rounded-full text-xs font-bold bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 transition-colors">
                            Simpan Sebagai Draft
                        </button>
                        <button type="submit"
                                @click="submitMode = 'sync'"
                                :disabled="submitting"
                                :class="submitting ? 'opacity-60 cursor-not-allowed' : 'cursor-pointer'"
                                class="px-5 py-2.5 rounded-full text-xs font-bold bg-[#C83E13] hover:bg-[#A9320D] text-white shadow-xs transition-all flex items-center gap-1.5">
                            <span x-text="submitting ? 'Menyimpan...' : 'Simpan Baris RAB &amp; Sinkronkan'"></span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </button>
                    </div>
                </div>
            </form>

            <!-- Hidden Delete Form (Avoid Nested Forms) -->
            <form x-ref="deleteRabForm" method="POST" class="hidden">
                @csrf
                @method('DELETE')
            </form>

        </div>
    </div>
</div>
