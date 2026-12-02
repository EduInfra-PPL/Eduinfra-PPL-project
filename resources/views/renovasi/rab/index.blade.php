<x-layouts.app active="renovasi" title="EduInfra Tracker - Rincian Anggaran Biaya (RAB) & Line Items">

    @if(session('success'))
        <div role="status" class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-center justify-between text-xs font-bold shadow-2xs">
            <div class="flex items-center gap-2.5">
                <div class="w-6 h-6 rounded-full bg-emerald-700 text-white flex items-center justify-center shrink-0 text-[11px]">✓</div>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi" class="cursor-pointer text-emerald-700 hover:text-emerald-950 text-base font-black leading-none">&times;</button>
        </div>
    @endif

    @if($errors->any())
        <div role="alert" class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs font-semibold shadow-2xs">
            <div class="font-bold mb-1">Periksa kembali data baris RAB yang diinputkan:</div>
            <ul class="list-disc list-inside space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- HEADER SECTION (FIGMA SCREEN RINCIAN ANGGARAN / RAB) -->
    <div class="mb-6 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs font-semibold text-slate-600 mb-2">
                <a href="{{ route('dashboard') }}" class="hover:text-slate-900 transition-colors">Beranda</a>
                <svg class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <a href="{{ route('renovasi.index') }}" class="hover:text-slate-900 transition-colors">Renovasi &amp; RAB</a>
                <svg class="w-3 h-3 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                <span class="text-[#C83E13] font-bold" aria-current="page">Rincian Anggaran / RAB</span>
            </nav>

            <h1 class="text-2xl font-black text-[#14171F] tracking-tight">Rincian Anggaran Biaya (RAB) &amp; Penyusunan Line Items</h1>
            <p class="text-xs text-slate-600 mt-0.5 max-w-[68ch]">
                Penyusunan baris item pekerjaan konstruksi standar SNI PUPR, validasi harga satuan wilayah 3T, dan sinkronisasi plafon pencairan proyek.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            @if($project)
                <button type="button"
                        onclick="window.dispatchEvent(new CustomEvent('open-rab-modal', { detail: { mode: 'create' } }))"
                        class="cursor-pointer inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-[#C83E13] hover:bg-[#A9320D] text-white text-xs font-bold shadow-xs transition-all active:scale-[0.98] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#C83E13]">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    <span>Tambah Baris RAB</span>
                </button>

                <a href="{{ route('renovasi.projects.show', $project->project_code) }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-white hover:bg-slate-50 text-slate-800 border border-slate-300 text-xs font-bold shadow-2xs transition-colors">
                    <svg class="w-4 h-4 text-slate-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Monitoring Milestone Proyek</span>
                </a>
            @endif
        </div>
    </div>

    <!-- PROJECT SELECTOR BAR -->
    @if($allProjects->isNotEmpty())
    <div class="bg-white rounded-2xl p-3.5 px-4 border border-slate-200 shadow-xs mb-6 flex flex-col md:flex-row md:items-center justify-between gap-3">
        <div class="flex items-center gap-2.5 text-xs">
            <span class="px-2.5 py-1 rounded-lg bg-orange-50 text-[#C83E13] border border-orange-200 font-extrabold uppercase text-[10px]">Proyek Aktif</span>
            @if($project)
                <div>
                    <strong class="text-slate-900 font-extrabold">{{ $project->project_code }} &bull; {{ $project->school_name }}</strong>
                    <span class="text-slate-600 ml-1">({{ $project->location }} &bull; {{ $project->zonasi }})</span>
                </div>
            @endif
        </div>

        <form method="GET" action="{{ route('renovasi.rab') }}" class="flex items-center gap-2">
            <label for="rab-project-switcher" class="text-xs font-bold text-slate-700 whitespace-nowrap">Ganti Proyek:</label>
            <select id="rab-project-switcher"
                    name="project"
                    onchange="this.form.submit()"
                    class="text-xs font-semibold rounded-full bg-slate-50 border border-slate-300 text-slate-900 py-1.5 px-3.5 max-w-[320px] focus:border-[#C83E13] focus:ring-[#C83E13]">
                @foreach($allProjects as $projOption)
                    <option value="{{ $projOption->project_code }}" @selected($project && $project->id === $projOption->id)>
                        {{ $projOption->project_code }} - {{ $projOption->school?->name ?? $projOption->title }}
                    </option>
                @endforeach
            </select>
        </form>
    </div>
    @endif

    <!-- 4 KPI CARDS (FIGMA SCREEN RAB) -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between mb-1">
                <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">TOTAL PAGU RAB DISETUJUI</span>
                <span class="w-7 h-7 rounded-lg bg-orange-50 text-[#C83E13] flex items-center justify-center border border-orange-200">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="text-xl font-black text-[#14171F] tracking-tight">{{ $kpis['approved_budget']['val'] }}</div>
            <div class="mt-2 flex items-center gap-1.5 text-[11px] font-bold text-emerald-800">
                <span>✓ {{ $kpis['approved_budget']['sub'] }}</span>
            </div>
            <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2.5 overflow-hidden">
                <div class="h-full bg-emerald-600 rounded-full" style="width: {{ $kpis['approved_budget']['pct'] }}%"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between mb-1">
                <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">TOTAL NILAI ITEM TERINPUT</span>
                <span class="w-7 h-7 rounded-lg bg-blue-50 text-blue-800 flex items-center justify-center border border-blue-200">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                </span>
            </div>
            <div class="text-xl font-black text-[#14171F] tracking-tight">{{ $kpis['input_total']['val'] }}</div>
            <div class="mt-2 flex items-center justify-between gap-2 text-[11px]">
                <span class="text-slate-600 font-semibold">{{ $kpis['input_total']['count_label'] }}</span>
                <span class="px-2 py-0.5 rounded-full font-bold text-[10px] {{ $kpis['input_total']['over_budget'] ? 'bg-amber-100 text-amber-900' : 'bg-slate-100 text-slate-800' }}">
                    {{ $kpis['input_total']['remaining_label'] }}
                </span>
            </div>
            <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2.5 overflow-hidden">
                <div class="h-full bg-[#C83E13] rounded-full" style="width: {{ $kpis['input_total']['pct'] }}%"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between mb-1">
                <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">KEPATUHAN HARGA SNI 3T</span>
                <span class="w-7 h-7 rounded-lg bg-emerald-50 text-emerald-800 flex items-center justify-center border border-emerald-200">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </span>
            </div>
            <div class="text-xl font-black text-[#14171F] tracking-tight">{{ $kpis['compliance']['val'] }}</div>
            <div class="mt-2 flex items-center justify-between gap-2 text-[11px]">
                <span class="text-slate-600 font-semibold">{{ $kpis['compliance']['sub'] }}</span>
                <span class="font-bold text-emerald-800">{{ $kpis['compliance']['badge'] }}</span>
            </div>
            <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2.5 overflow-hidden">
                <div class="h-full bg-emerald-600 rounded-full" style="width: {{ min(100, (float) $kpis['compliance']['val']) }}%"></div>
            </div>
        </div>

        <div class="bg-white rounded-2xl p-4 border border-slate-200 shadow-xs">
            <div class="flex items-center justify-between mb-1">
                <span class="text-[10px] font-bold text-slate-600 uppercase tracking-wider">STATUS OTORISASI ANGGARAN</span>
                <span class="w-7 h-7 rounded-lg bg-amber-50 text-amber-800 flex items-center justify-center border border-amber-200">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                </span>
            </div>
            <div class="text-lg font-black text-[#14171F] tracking-tight">{{ $kpis['authorization']['val'] }}</div>
            <div class="mt-2 flex items-center justify-between gap-2 text-[11px]">
                <span class="text-slate-600 font-semibold truncate">{{ $kpis['authorization']['sub'] }}</span>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0 {{ $kpis['authorization']['ready'] ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                    {{ $kpis['authorization']['badge'] }}
                </span>
            </div>
            <div class="w-full bg-slate-100 rounded-full h-1.5 mt-2.5 overflow-hidden">
                <div class="h-full {{ $kpis['authorization']['ready'] ? 'bg-emerald-600' : 'bg-amber-600' }} rounded-full" style="width: {{ $kpis['authorization']['ready'] ? 100 : 65 }}%"></div>
            </div>
        </div>
    </div>

    <x-renovasi.tabs-nav activeTab="rab" :rabCount="$totalRabItemsGlobal ?? 0" />

    @if(!$project)
        <div class="bg-white rounded-3xl p-12 border border-slate-200 text-center">
            <h2 class="text-base font-extrabold text-slate-900">Belum Ada Proyek Renovasi Terdaftar</h2>
            <p class="text-xs text-slate-600 mt-1">Buka proyek renovasi terlebih dahulu pada tab Proyek Berjalan untuk mulai menyusun rincian baris RAB.</p>
            <a href="{{ route('renovasi.index') }}" class="inline-flex items-center gap-2 mt-4 px-5 py-2.5 rounded-full bg-[#C83E13] hover:bg-[#A9320D] text-white text-xs font-bold">
                Buka Halaman Proyek Berjalan
            </a>
        </div>
    @else
    <!-- MAIN 2-COLUMN LAYOUT (8 COLS RAB TABLE + 4 COLS ALOKASI, APPROVAL & AUDIT TRAIL) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- LEFT COLUMN (8 cols) -->
        <div class="lg:col-span-8 space-y-6">

            <!-- FILTER BAR -->
            <form method="GET" action="{{ route('renovasi.projects.rab', $project->project_code) }}" class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-xs flex flex-col md:flex-row items-stretch md:items-center justify-between gap-2.5">
                <div class="relative flex-1 flex items-center gap-2">
                    <div class="relative flex-1">
                        <label for="rab-search" class="sr-only">Cari uraian pekerjaan atau kode RAB</label>
                        <div class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-500">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                        </div>
                        <input id="rab-search"
                               type="text"
                               name="search"
                               value="{{ $search }}"
                               placeholder="Cari uraian pekerjaan, spesifikasi, atau kode..."
                               class="w-full pl-10 pr-4 py-2 text-xs font-medium rounded-full bg-slate-50 border border-slate-300 text-slate-900 focus:bg-white focus:border-[#C83E13] focus:outline-hidden">
                    </div>
                    <button type="submit" class="cursor-pointer px-4 py-2 rounded-full bg-[#14171F] hover:bg-slate-800 text-white text-xs font-bold shrink-0">
                        Cari
                    </button>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <label for="rab-group-filter" class="sr-only">Filter Kategori Pekerjaan</label>
                    <select id="rab-group-filter"
                            name="group"
                            onchange="this.form.submit()"
                            class="px-3 py-2 text-xs font-semibold rounded-full bg-slate-50 border border-slate-300 text-slate-800 max-w-[200px]">
                        <option value="">Semua Kategori Pekerjaan</option>
                        @foreach($availableGroups as $grp)
                            <option value="{{ $grp }}" @selected($group === $grp)>{{ \Illuminate\Support\Str::limit($grp, 32) }}</option>
                        @endforeach
                    </select>

                    <label for="rab-status-filter" class="sr-only">Filter Status Audit Item</label>
                    <select id="rab-status-filter"
                            name="status"
                            onchange="this.form.submit()"
                            class="px-3 py-2 text-xs font-semibold rounded-full bg-slate-50 border border-slate-300 text-slate-800">
                        <option value="">Semua Status Item</option>
                        <option value="approved" @selected($status === 'approved')>Disetujui PUPR</option>
                        <option value="pending" @selected($status === 'pending')>Menunggu Telaah</option>
                        <option value="rejected" @selected($status === 'rejected')>Perlu Revisi Harga</option>
                    </select>

                    @if($search || $group || $status)
                        <a href="{{ route('renovasi.projects.rab', $project->project_code) }}" class="text-xs font-bold text-[#C83E13] hover:underline px-2">
                            Reset
                        </a>
                    @endif
                </div>
            </form>

            <!-- GROUPED RAB LINE ITEMS TABLE -->
            <div class="bg-white rounded-3xl border border-slate-200 shadow-xs overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-slate-50 border-b border-slate-200 text-slate-700 font-bold uppercase tracking-wider text-[10px]">
                                <th scope="col" class="py-3.5 px-4 w-12">NO</th>
                                <th scope="col" class="py-3.5 px-4">URAIAN SPESIFIKASI &amp; BAHAN (SNI 3T)</th>
                                <th scope="col" class="py-3.5 px-3 text-right">VOLUME</th>
                                <th scope="col" class="py-3.5 px-3 text-center">SATUAN</th>
                                <th scope="col" class="py-3.5 px-3 text-right">HARGA SATUAN</th>
                                <th scope="col" class="py-3.5 px-3 text-right">SUBTOTAL</th>
                                <th scope="col" class="py-3.5 px-3 text-center">STATUS AUDIT</th>
                                <th scope="col" class="py-3.5 px-4 text-right">AKSI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($groupedItems as $groupData)
                                <!-- Group Header Row -->
                                <tr class="bg-slate-50/90 border-y border-slate-200">
                                    <td colspan="5" class="py-3 px-4 font-extrabold text-slate-900 text-xs">
                                        <span class="inline-flex items-center gap-2">
                                            <span class="w-2 h-2 rounded-full bg-[#C83E13]"></span>
                                            <span>{{ $groupData['name'] }}</span>
                                        </span>
                                    </td>
                                    <td class="py-3 px-3 text-right font-black text-[#C83E13] whitespace-nowrap">
                                        Rp {{ number_format($groupData['subtotal'], 0, ',', '.') }}
                                    </td>
                                    <td colspan="2" class="py-3 px-4 text-right text-[11px] font-bold text-slate-600">
                                        {{ $groupData['count'] }} Pos
                                    </td>
                                </tr>

                                @foreach($groupData['items'] as $item)
                                @php
                                    $itemPayload = [
                                        'id' => $item->id,
                                        'item_code' => $item->item_code,
                                        'category_group' => $item->category_group,
                                        'facility_category_id' => $item->facility_category_id,
                                        'item_name' => $item->item_name,
                                        'specs' => $item->specs,
                                        'unit' => $item->unit,
                                        'quantity' => (float) $item->quantity,
                                        'unit_price' => (float) $item->unit_price,
                                        'index_multiplier' => (float) ($item->index_multiplier ?: 1.00),
                                        'normalized_status' => $item->normalized_status,
                                        'revision_note' => $item->revision_note,
                                    ];
                                @endphp
                                <tr class="hover:bg-orange-50/20 transition-colors">
                                    <td class="py-4 px-4 font-mono font-bold text-slate-600 align-top">
                                        {{ $item->item_code ?: $loop->iteration }}
                                    </td>
                                    <td class="py-4 px-4 align-top max-w-[270px]">
                                        <div class="font-extrabold text-slate-900 leading-snug">{{ $item->item_name }}</div>
                                        @if($item->specs)
                                            <p class="text-[11px] text-slate-600 mt-1 leading-relaxed">{{ $item->specs }}</p>
                                        @endif
                                        @if($item->facilityCategory)
                                            <span class="inline-block mt-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-200">
                                                {{ $item->facilityCategory->name }}{{ $item->facilityCategory->sub_category ? ' - ' . $item->facilityCategory->sub_category : '' }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-3 text-right font-mono font-bold text-slate-900 align-top whitespace-nowrap">
                                        {{ number_format((float) $item->quantity, 2, ',', '.') }}
                                    </td>
                                    <td class="py-4 px-3 text-center text-slate-700 font-semibold align-top whitespace-nowrap">
                                        {{ $item->unit ?: 'paket' }}
                                    </td>
                                    <td class="py-4 px-3 text-right font-mono font-semibold text-slate-800 align-top whitespace-nowrap">
                                        {{ $item->formatted_unit_price }}
                                        @if((float) ($item->index_multiplier ?: 1.0) > 1.0)
                                            <span class="block text-[10px] font-bold text-[#C83E13]">
                                                IKK {{ number_format((float) $item->index_multiplier, 2) }}x
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-3 text-right font-mono font-black text-slate-900 align-top whitespace-nowrap">
                                        {{ $item->formatted_total_price }}
                                    </td>
                                    <td class="py-4 px-3 text-center align-top">
                                        @if($item->normalized_status === 'Approved')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200 whitespace-nowrap">
                                                &bull; Disetujui PUPR
                                            </span>
                                        @elseif($item->normalized_status === 'Rejected')
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-900 border border-rose-200 whitespace-nowrap">
                                                &bull; Perlu Revisi
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-900 border border-amber-200 whitespace-nowrap">
                                                &bull; Menunggu Telaah
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 text-right align-top whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    onclick='window.dispatchEvent(new CustomEvent("open-rab-modal", { detail: { mode: "edit", estimate: @json($itemPayload) } }))'
                                                    class="cursor-pointer px-2.5 py-1 rounded-full bg-white hover:bg-slate-100 text-slate-800 border border-slate-300 text-[11px] font-bold transition-colors">
                                                Ubah
                                            </button>
                                            <form action="{{ route('renovasi.rab.destroy', $item->id) }}" method="POST" class="inline m-0"
                                                  onsubmit="return confirm('Hapus baris anggaran {{ addslashes($item->item_name) }}?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        aria-label="Hapus {{ $item->item_name }}"
                                                        title="Hapus Baris RAB"
                                                        class="cursor-pointer p-1.5 rounded-full bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-800 border border-slate-200 transition-colors">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                                @endforeach
                            @empty
                                <tr>
                                    <td colspan="8" class="py-12 px-4 text-center">
                                        <p class="text-sm font-extrabold text-slate-900">Belum Ada Baris Anggaran RAB yang Sesuai Kriteria</p>
                                        <p class="text-xs text-slate-600 mt-1">Tambahkan rincian item pekerjaan baru untuk menyusun total kebutuhan biaya renovasi sekolah ini.</p>
                                        <button type="button"
                                                onclick="window.dispatchEvent(new CustomEvent('open-rab-modal', { detail: { mode: 'create' } }))"
                                                class="cursor-pointer mt-3 px-4 py-2 rounded-full bg-[#C83E13] hover:bg-[#A9320D] text-white text-xs font-bold">
                                            + Tambah Baris RAB Baru
                                        </button>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- TOTAL AKUMULASI BIAYA BAR (FIGMA FOOTER BAR) -->
                <div class="p-5 bg-slate-50 border-t border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-baseline gap-2">
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-700">TOTAL AKUMULASI BIAYA RAB:</span>
                            <span class="text-2xl font-black text-[#14171F]">Rp {{ number_format($inputTotal, 0, ',', '.') }}</span>
                        </div>
                        <p class="text-[11px] text-slate-600 mt-0.5">
                            Total disetujui (digunakan Domain 4 untuk kampanye &amp; pencairan CSR): <strong class="text-emerald-800">Rp {{ number_format($approvedTotal, 0, ',', '.') }}</strong>
                        </p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <div class="text-right hidden sm:block">
                            <span class="text-[10px] font-semibold text-slate-600 block">Status Sinkronisasi Sistem:</span>
                            <span class="text-xs font-bold text-emerald-800">&bull; Tersinkronisasi ke Pencairan</span>
                        </div>
                        <button type="button"
                                onclick="window.dispatchEvent(new CustomEvent('open-rab-modal', { detail: { mode: 'create' } }))"
                                class="cursor-pointer inline-flex items-center gap-2 px-4 py-2.5 rounded-full bg-[#14171F] hover:bg-slate-800 text-white text-xs font-bold shadow-xs transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                            <span>Tambah Item</span>
                        </button>
                    </div>
                </div>
            </div>

        </div>

        <!-- RIGHT COLUMN (4 cols): ALOKASI PLAFON, VALIDASI & AUDIT TRAIL -->
        <div class="lg:col-span-4 space-y-6">

            <!-- CARD 1: ALOKASI & PLAFON CSR -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between gap-2 pb-3 mb-4 border-b border-slate-200">
                    <h2 class="text-base font-extrabold text-[#14171F]">Alokasi &amp; Plafon Proyek</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold {{ $usagePct > 100 ? 'bg-amber-100 text-amber-900' : 'bg-emerald-50 text-emerald-800 border border-emerald-200' }}">
                        {{ $usagePct }}% Terpakai
                    </span>
                </div>

                <div class="space-y-2 text-xs mb-4">
                    <div class="flex items-center justify-between">
                        <span class="text-slate-600 font-semibold">Realisasi RAB Terinput</span>
                        <strong class="text-slate-900 font-black">Rp {{ number_format($inputTotal, 0, ',', '.') }}</strong>
                    </div>
                    <div class="w-full bg-slate-100 rounded-full h-2 overflow-hidden border border-slate-200">
                        <div class="h-full {{ $usagePct > 100 ? 'bg-amber-600' : 'bg-[#C83E13]' }} rounded-full" style="width: {{ min(100, $usagePct) }}%"></div>
                    </div>
                    <div class="flex items-center justify-between text-[11px]">
                        <span class="text-slate-600">Pagu Maksimal Kontrak</span>
                        <strong class="text-slate-800">Rp {{ number_format($plafonBudget, 0, ',', '.') }}</strong>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl {{ $remainingBudget >= 0 ? 'bg-amber-50 border-amber-200' : 'bg-rose-50 border-rose-200' }} border mb-4 flex items-center justify-between gap-2 text-xs">
                    <div>
                        <span class="text-[10px] font-bold uppercase text-slate-700 block">
                            {{ $remainingBudget >= 0 ? 'Cadangan Kontinjensi' : 'Selisih Melebihi Plafon' }}
                        </span>
                        <strong class="text-sm font-black {{ $remainingBudget >= 0 ? 'text-amber-900' : 'text-rose-900' }}">
                            Rp {{ number_format(abs($remainingBudget), 0, ',', '.') }}
                        </strong>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg bg-white text-[10px] font-bold text-slate-700 border border-slate-200">
                        {{ $remainingBudget >= 0 ? 'Alokasi Darurat' : 'Perlu Revisi Pagu' }}
                    </span>
                </div>

                <div class="space-y-2.5 text-xs">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-slate-600 block">SUMBER PENDANAAN &amp; PELAKSANA:</span>
                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                        <span class="font-bold text-slate-900 block">{{ $project->consortium }}</span>
                        <span class="text-[11px] text-slate-600 block mt-0.5">Pelaksana: {{ $project->vendor_name }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-blue-50/70 border border-blue-200 text-[11px] text-blue-950">
                        <strong class="block mb-0.5">Acuan Wilayah ({{ $project->zonasi }})</strong>
                        <p class="leading-relaxed text-blue-900">
                            {{ $project->school_name }} (NPSN {{ $project->npsn }}) di {{ $project->location }}. Koefisien indeks harga satuan (IKK) dapat disesuaikan pada setiap baris RAB.
                        </p>
                    </div>
                </div>
            </div>

            <!-- CARD 2: VALIDASI & APPROVAL (LOCK RAB) -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-200">
                    <h2 class="text-base font-extrabold text-[#14171F]">Validasi &amp; Approval</h2>
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-800 border border-emerald-200">
                        {{ $approvedCount }}/{{ $totalItemCount }} Item Valid
                    </span>
                </div>

                <div class="space-y-2.5 mb-4 text-xs">
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                        <div>
                            <span class="font-bold text-slate-900 block">Pejabat Pembuat Komitmen</span>
                            <span class="text-[11px] text-slate-600">Dinas Pendidikan &amp; PPK Wilayah</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $isFullyApproved ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                            {{ $isFullyApproved ? 'Disetujui' : 'Menunggu' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                        <div>
                            <span class="font-bold text-slate-900 block">Kontraktor Pelaksana LPJK</span>
                            <span class="text-[11px] text-slate-600">{{ $project->vendor_name }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-900">Terverifikasi</span>
                    </div>
                    <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-200">
                        <div>
                            <span class="font-bold text-slate-900 block">Verifikator Teknis Lapangan</span>
                            <span class="text-[11px] text-slate-600">{{ $project->lpjk_surveyor }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-900">Tervalidasi</span>
                    </div>
                </div>

                <form action="{{ route('renovasi.rab.approve-all', $project->project_code) }}" method="POST"
                      onsubmit="return confirm('Kunci & setujui seluruh baris RAB proyek {{ $project->project_code }}? Total pagu proyek akan disinkronkan ke nilai RAB disetujui.')">
                    @csrf
                    <button type="submit"
                            class="cursor-pointer w-full py-3 px-4 rounded-2xl bg-[#14171F] hover:bg-slate-800 text-white font-extrabold text-xs shadow-xs transition-all flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        <span>Kunci &amp; Finalisasi Anggaran (Lock RAB)</span>
                    </button>
                </form>
                <p class="text-[10px] text-slate-600 text-center mt-2">
                    Penguncian RAB menyinkronkan total anggaran disetujui ke kontrak proyek &amp; modul pencairan dana.
                </p>
            </div>

            <!-- CARD 3: AUDIT TRAIL LOG RAB (REAL DB TIMESTAMPS & REVISION NOTES) -->
            <div class="bg-white rounded-3xl p-6 border border-slate-200 shadow-xs">
                <div class="flex items-center justify-between pb-3 mb-4 border-b border-slate-200">
                    <h2 class="text-base font-extrabold text-[#14171F]">Audit Trail Log RAB</h2>
                    <span class="text-[11px] font-bold text-[#C83E13]">{{ $auditLogs->count() }} Terbaru</span>
                </div>

                <div class="space-y-3 text-xs">
                    @forelse($auditLogs as $logItem)
                        <div class="flex items-start gap-2.5 pb-3 border-b border-slate-100 last:border-b-0 last:pb-0">
                            <span class="w-2 h-2 rounded-full mt-1.5 shrink-0 {{ $logItem->normalized_status === 'Approved' ? 'bg-emerald-600' : ($logItem->normalized_status === 'Rejected' ? 'bg-rose-600' : 'bg-amber-600') }}"></span>
                            <div class="min-w-0 flex-1">
                                <span class="font-bold text-slate-900 block leading-snug">
                                    [{{ $logItem->item_code ?: '#' }}] {{ $logItem->item_name }}
                                </span>
                                <p class="text-[11px] text-slate-600 mt-0.5 leading-relaxed">
                                    {{ $logItem->revision_note ?: ('Nilai item ' . $logItem->formatted_total_price . ' (' . $logItem->status_label . ')') }}
                                </p>
                                <span class="text-[10px] text-slate-500 font-medium block mt-1">
                                    {{ $logItem->updated_at ? $logItem->updated_at->translatedFormat('d M Y, H:i') : '-' }}
                                    @if($logItem->approved_by)
                                        &bull; {{ $logItem->approved_by }}
                                    @endif
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-600 text-center py-3">Belum ada riwayat perubahan baris RAB.</p>
                    @endforelse
                </div>
            </div>

        </div>
    </div>

    <!-- MODAL TAMBAH / EDIT BARIS RAB -->
    <x-renovasi.modals.cost-estimate-modal
        :project="$project"
        :categories="$categories"
        :availableGroups="$availableGroups"
        :plafonBudget="$plafonBudget"
    />
    @endif

</x-layouts.app>
