@php
    use App\Enums\ThreeTCategory;

    $levels = ['prov' => 'Provinsi', 'kab' => 'Kabupaten/Kota', 'kec' => 'Kecamatan'];
    $tiers = [0 => 'Bukan prioritas', 1 => 'Tier-1 (prioritas tinggi)', 2 => 'Tier-2'];
    $importResult = session('importResult');
    $selectedCategories = $selected ? array_map(fn ($c) => $c->value, ThreeTCategory::activeFor($selected)) : [];
@endphp

<x-layouts.app active="master-data" title="Batas Wilayah - EduInfra Tracker">
    <div class="max-w-[1520px] mx-auto px-4 lg:px-6 pb-10">

        {{-- Header --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">Master Wilayah dan Kelembagaan Pendidikan</p>
                <h1 class="text-xl font-extrabold text-[#14171F]">Batas Wilayah Administratif</h1>
                <p class="mt-1 text-xs text-slate-500">Poligon provinsi, kabupaten/kota, dan kecamatan. Sekolah dipetakan ke wilayah berdasarkan koordinatnya.</p>
            </div>
            <x-ui.button variant="primary" size="md" x-data x-on:click="$dispatch('open-modal', 'import-regions')">
                + Impor GeoJSON
            </x-ui.button>
        </div>

        {{-- Pesan dari server --}}
        @if (session('success'))
            <div class="mb-4 px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-700">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-4 px-4 py-3 rounded-2xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700">{{ session('error') }}</div>
        @endif
        @if ($importResult && $importResult['errors'])
            <div class="mb-4 px-4 py-3 rounded-2xl bg-amber-50 border border-amber-200 text-xs text-amber-800">
                <p class="font-semibold">Fitur yang gagal diimpor:</p>
                <ul class="mt-2 space-y-1">
                    @foreach (array_slice($importResult['errors'], 0, 20) as $error)
                        <li>Baris {{ $error['row'] }}{{ $error['code'] ? ' ('.$error['code'].')' : '' }}: {{ $error['message'] }}</li>
                    @endforeach
                </ul>
                @if (count($importResult['errors']) > 20)
                    <p class="mt-2">dan {{ count($importResult['errors']) - 20 }} galat lainnya.</p>
                @endif
            </div>
        @endif

        {{-- Kartu ringkasan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
            <x-ui.kpi-card title="Provinsi" :value="number_format($stats['prov'])" unit="wilayah" icon="building" subText="Batas tingkat provinsi" />
            <x-ui.kpi-card title="Wilayah Prioritas 3T" :value="number_format($stats['three_t'])" unit="wilayah" variant="urgent" icon="alert" subText="Tertinggal, terdepan, terluar" />
            <x-ui.kpi-card title="Kabupaten/Kota" :value="number_format($stats['kab'])" unit="wilayah" icon="link" :subText="number_format($stats['kec']).' kecamatan'" />
            <x-ui.kpi-card title="Tanpa Poligon" :value="number_format($stats['no_boundary'])" unit="wilayah" icon="hourglass" subText="Perlu impor ulang batas" />
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <div class="lg:col-span-2 space-y-6">
                {{-- Peta poligon --}}
                <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm border border-slate-100">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <div>
                            <h2 class="text-sm font-extrabold text-[#14171F]">Peta Poligon Wilayah</h2>
                            <p class="text-[11px] text-slate-500">Menampilkan wilayah di halaman tabel ini. Klik poligon untuk melihat detail.</p>
                        </div>
                        <div class="flex items-center gap-3 text-[11px] text-slate-600">
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-[#FF5C2A]/50 border border-[#EA4A18]"></span>Wilayah 3T</span>
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm bg-slate-500/30 border border-slate-600"></span>Bukan 3T</span>
                            <span class="flex items-center gap-1.5"><span class="w-3 h-3 rounded-sm border-2 border-[#14171F]"></span>Terpilih</span>
                        </div>
                    </div>
                    <div class="relative w-full h-[460px] min-h-[460px] rounded-2xl overflow-hidden border border-slate-200/70 bg-[#DCE7F3]"
                         style="height: 460px; min-height: 460px;">
                        <div id="region-boundary-map"
                             data-selected-id="{{ $selected?->id ?? '' }}"
                             data-select-url="{{ route('admin.regions.index', $filters) }}"
                             class="absolute inset-0 w-full h-full"
                             style="width: 100%; height: 100%; min-height: 460px;"></div>
                        @if ($mapData['features'] !== [])
                            <div class="absolute top-3 left-3 z-10 flex items-center gap-2 pointer-events-none">
                                <span class="px-3 py-1 rounded-full bg-white/95 backdrop-blur-xs border border-slate-200/80 text-[11px] font-bold text-[#14171F] shadow-xs">
                                    {{ count($mapData['features']) }} poligon dimuat
                                </span>
                            </div>
                            <button type="button" id="btn-region-map-reset"
                                    class="absolute bottom-3 left-3 z-10 px-3 py-1.5 rounded-full bg-white/95 hover:bg-white border border-slate-200/80 text-[11px] font-semibold text-slate-700 shadow-sm cursor-pointer transition-colors">
                                Reset Tampilan Poligon
                            </button>
                        @else
                            <div class="absolute inset-0 z-10 flex items-center justify-center pointer-events-none">
                                <span class="px-3 py-1.5 rounded-full bg-white/90 text-[11px] font-semibold text-slate-500 shadow-sm">Tidak ada poligon untuk ditampilkan.</span>
                            </div>
                        @endif
                    </div>
                    <script type="application/json" id="region-boundary-data">@json($mapData)</script>
                </div>

                {{-- Tabel wilayah --}}
                <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm border border-slate-100">
                    <form method="GET" action="{{ route('admin.regions.index') }}" class="flex flex-wrap gap-2">
                        <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari nama wilayah"
                               class="flex-1 min-w-[180px] px-4 py-2 text-xs rounded-full bg-[#F8FAFC] border border-slate-200/70 focus:border-[#FF5C2A] focus:bg-white focus:outline-none">
                        <select name="level" class="px-3 py-2 text-xs rounded-full bg-[#F8FAFC] border border-slate-200/70">
                            <option value="">Semua tingkat</option>
                            @foreach ($levels as $value => $label)
                                <option value="{{ $value }}" @selected(($filters['level'] ?? '') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <select name="is_3t" class="px-3 py-2 text-xs rounded-full bg-[#F8FAFC] border border-slate-200/70">
                            <option value="">Semua wilayah</option>
                            <option value="1" @selected(($filters['is_3t'] ?? '') === '1')>Wilayah 3T</option>
                            <option value="0" @selected(($filters['is_3t'] ?? '') === '0')>Bukan 3T</option>
                        </select>
                        <select name="category" class="px-3 py-2 text-xs rounded-full bg-[#F8FAFC] border border-slate-200/70">
                            <option value="">Semua kategori 3T</option>
                            @foreach (ThreeTCategory::cases() as $category)
                                <option value="{{ $category->value }}" @selected(($filters['category'] ?? '') === $category->value)>{{ $category->label() }}</option>
                            @endforeach
                        </select>
                        <button type="submit" class="px-4 py-2 text-xs font-semibold rounded-full bg-[#14171F] text-white">Terapkan</button>
                    </form>

                    <div class="mt-5 overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead>
                                <tr class="text-[10px] font-bold uppercase tracking-wide text-slate-400 border-b border-slate-100">
                                    <th class="py-3 pr-4">Kode</th>
                                    <th class="py-3 pr-4">Nama Wilayah</th>
                                    <th class="py-3 pr-4">Tingkat</th>
                                    <th class="py-3 pr-4">Prioritas 3T</th>
                                    <th class="py-3">Poligon</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($regions as $region)
                                    @php($rowUrl = route('admin.regions.index', array_merge($filters, ['id' => $region->id, 'page' => $regions->currentPage()])))
                                    <tr class="align-top hover:bg-[#F8FAFC] {{ $selected && $selected->id === $region->id ? 'bg-[#FFF2ED]' : '' }}">
                                        <td class="py-3 pr-4 font-mono text-slate-600">
                                            <a href="{{ $rowUrl }}" class="hover:text-[#FF5C2A]">{{ $region->code }}</a>
                                        </td>
                                        <td class="py-3 pr-4">
                                            <a href="{{ $rowUrl }}" class="font-bold text-[#14171F] hover:text-[#FF5C2A]">{{ $region->name }}</a>
                                        </td>
                                        <td class="py-3 pr-4 font-semibold">{{ $levels[$region->level] ?? $region->level }}</td>
                                        <td class="py-3 pr-4">
                                            @if ($region->is_3t)
                                                <x-ui.badge variant="orange" size="sm">{{ ThreeTCategory::labelFor($region) ?? '3T' }}{{ $region->is_3t_tier > 0 ? ' · Tier-'.$region->is_3t_tier : '' }}</x-ui.badge>
                                            @else
                                                <span class="text-slate-400">Bukan 3T</span>
                                            @endif
                                        </td>
                                        <td class="py-3">
                                            @if (ThreeTCategory::isTruthy($region->has_boundary))
                                                <x-ui.badge variant="success" size="sm">Ada</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="neutral" size="sm">Kosong</x-ui.badge>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-10 text-center text-slate-400">Tidak ada wilayah yang cocok dengan filter.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-5">
                        {{ $regions->links() }}
                    </div>
                </div>
            </div>

            {{-- Panel detail --}}
            <aside class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-sm border border-slate-100 h-fit lg:sticky lg:top-6">
                @if ($selected)
                    <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">Detail Wilayah</p>
                    <h2 class="mt-1 text-lg font-extrabold text-[#14171F]">{{ $selected->name }}</h2>
                    <p class="text-xs text-slate-500 font-mono">Kode {{ $selected->code }}</p>

                    <dl class="mt-5 space-y-3 text-xs">
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Tingkat</dt><dd class="font-semibold">{{ $levels[$selected->level] ?? $selected->level }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Klasifikasi 3T</dt><dd class="font-semibold text-right">{{ ThreeTCategory::labelFor($selected) ?? ($selected->is_3t ? '3T' : 'Bukan 3T') }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Tingkat prioritas</dt><dd class="font-semibold">{{ $tiers[$selected->is_3t_tier] ?? $selected->is_3t_tier }}</dd></div>
                        <div class="flex justify-between gap-3"><dt class="text-slate-500">Sekolah terpetakan</dt><dd class="font-semibold">{{ number_format($selectedSchools) }}</dd></div>
                    </dl>

                    {{-- Ubah prioritas 3T --}}
                    <form method="POST" action="{{ route('admin.regions.priority', $selected->id) }}" class="mt-6 pt-5 border-t border-slate-100 space-y-4">
                        @csrf
                        @method('PATCH')
                        <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">Status Prioritas 3T</p>
                        <div class="flex flex-col gap-1.5">
                            <label for="is_3t_tier" class="text-xs font-semibold text-slate-700">Tingkat prioritas</label>
                            <select id="is_3t_tier" name="is_3t_tier" class="px-4 py-2.5 text-xs rounded-xl bg-[#F1F5F9] border border-transparent focus:border-[#FF5C2A] focus:outline-none">
                                @foreach ($tiers as $value => $label)
                                    <option value="{{ $value }}" @selected((int) old('is_3t_tier', $selected->is_3t_tier) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('is_3t_tier')<span class="text-[11px] text-red-600">{{ $message }}</span>@enderror
                        </div>
                        <fieldset class="space-y-2">
                            <legend class="text-xs font-semibold text-slate-700 mb-1">Kategori 3T</legend>
                            @foreach (ThreeTCategory::cases() as $category)
                                <label class="flex items-center gap-2 text-xs text-slate-700">
                                    <input type="hidden" name="{{ $category->column() }}" value="0">
                                    <input type="checkbox" name="{{ $category->column() }}" value="1"
                                           class="rounded border-slate-300 text-[#FF5C2A] focus:ring-[#FF5C2A]"
                                           @checked(in_array($category->value, $selectedCategories, true))>
                                    {{ $category->label() }}
                                </label>
                            @endforeach
                        </fieldset>
                        <p class="text-[11px] text-slate-500">Wilayah dianggap 3T bila tingkat prioritasnya di atas 0 atau minimal satu kategori dicentang.</p>
                        <x-ui.button variant="dark" size="sm" type="submit">Simpan Status 3T</x-ui.button>
                    </form>

                    {{-- Hapus batas --}}
                    <div class="mt-6 pt-5 border-t border-slate-100">
                        <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">Hapus Batas Wilayah</p>
                        @if ($selectedSchools > 0)
                            <p class="mt-2 text-xs text-slate-500">Wilayah ini masih dipakai {{ number_format($selectedSchools) }} sekolah sehingga tidak dapat dihapus. Perbaiki poligonnya dengan mengimpor ulang GeoJSON berkode sama.</p>
                        @else
                            <p class="mt-2 text-xs text-slate-500">Gunakan untuk menghapus batas yang salah impor. Tindakan ini tidak dapat dibatalkan.</p>
                            <form method="POST" action="{{ route('admin.regions.destroy', $selected->id) }}" class="mt-3"
                                  onsubmit="return confirm('Hapus batas wilayah {{ addslashes($selected->name) }}? Tindakan ini tidak dapat dibatalkan.')">
                                @csrf
                                @method('DELETE')
                                <x-ui.button variant="danger" size="sm" type="submit">Hapus Batas</x-ui.button>
                            </form>
                        @endif
                    </div>
                @else
                    <p class="text-[10px] font-bold tracking-wide text-slate-400 uppercase">Detail Wilayah</p>
                    <p class="mt-3 text-xs text-slate-500">Pilih wilayah di tabel atau klik poligonnya di peta untuk melihat detail, mengubah status prioritas 3T, atau menghapus batas yang salah.</p>
                @endif
            </aside>
        </div>
    </div>

    {{-- Modal impor GeoJSON --}}
    <x-ui.modal name="import-regions" title="Impor Batas Wilayah (GeoJSON)" maxWidth="lg">
        <form method="POST" action="{{ route('admin.regions.import') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf
            <div class="flex flex-col gap-1.5">
                <label for="import_file" class="text-xs font-semibold text-slate-700">Berkas .geojson / .json</label>
                <input id="import_file" type="file" name="file" accept=".geojson,.json,application/geo+json,application/json" required
                       class="text-xs file:mr-3 file:px-4 file:py-2 file:rounded-full file:border-0 file:bg-[#14171F] file:text-white file:text-xs file:font-semibold">
                @error('file')<span class="text-[11px] text-red-600">{{ $message }}</span>@enderror
            </div>
            <div class="rounded-xl bg-[#F8FAFC] border border-slate-200/70 p-3 text-[11px] text-slate-600 space-y-1">
                <p>Format: <span class="font-mono">FeatureCollection</span> berisi geometri <span class="font-mono">Polygon</span> atau <span class="font-mono">MultiPolygon</span> (WGS84), maksimal {{ \App\Actions\Regions\ImportRegionFileAction::MAX_FEATURES }} fitur.</p>
                <p>Properti wajib: <span class="font-mono">code</span>, <span class="font-mono">name</span>, <span class="font-mono">level</span> (prov/kab/kec). Opsional: <span class="font-mono">is_3t_tier</span>, <span class="font-mono">is_tertinggal</span>, <span class="font-mono">is_terdepan</span>, <span class="font-mono">is_terluar</span>.</p>
                <p>Wilayah dengan kode yang sudah ada akan diperbarui poligonnya.</p>
            </div>
            <div class="flex justify-end gap-2 pt-2">
                <x-ui.button variant="outline" size="sm" type="button" x-data x-on:click="$dispatch('close-modal', 'import-regions')">Batal</x-ui.button>
                <x-ui.button variant="primary" size="sm" type="submit">Impor</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    {{-- Buka kembali modal impor bila validasi berkas gagal --}}
    @error('file')
        <div x-data x-init="$nextTick(() => $dispatch('open-modal', 'import-regions'))" class="hidden"></div>
    @enderror
</x-layouts.app>
