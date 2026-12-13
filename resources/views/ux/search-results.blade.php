<x-layouts.app active="dashboard" title="Hasil Pencarian Terpadu - EduInfra Tracker">
    <div class="space-y-6">
        <div class="bg-white rounded-2xl lg:rounded-3xl p-6 shadow-sm border border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div class="space-y-1">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FFF2ED] text-[#EA4A18]">
                    OMNI SEARCH TERPADU
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#14171F]">
                    @if ($query !== '')
                        Hasil untuk &ldquo;{{ $query }}&rdquo;
                    @else
                        Direktori Cepat Modul EduInfra
                    @endif
                </h1>
                <p class="text-xs sm:text-sm text-slate-500">
                    Ditemukan {{ $total }} entri lintas domain sesuai kewenangan peran Anda.
                </p>
            </div>

            <form method="GET" action="{{ route('omni-search') }}" class="flex items-center gap-2 w-full md:w-auto">
                <input
                    type="text"
                    name="q"
                    value="{{ $query }}"
                    placeholder="Cari sekolah, NPSN, tiket, atau proyek..."
                    class="w-full md:w-72 px-4 py-2.5 text-xs font-medium text-slate-800 bg-[#F8FAFC] border border-slate-200 rounded-full focus:bg-white focus:border-[#FF5C2A] focus:outline-none"
                />
                <button
                    type="submit"
                    class="px-5 py-2.5 bg-[#14171F] hover:bg-slate-800 text-white text-xs font-bold rounded-full transition-colors cursor-pointer shrink-0"
                >
                    Cari
                </button>
            </form>
        </div>

        @if ($groups === [])
            <div class="bg-white rounded-2xl lg:rounded-3xl p-10 border border-slate-100 text-center space-y-3">
                <h2 class="text-base font-bold text-[#14171F]">Belum ada data yang cocok</h2>
                <p class="text-xs text-slate-500 max-w-md mx-auto">
                    Coba gunakan kata kunci nama sekolah (contoh: Sambas), nomor NPSN, kode tiket laporan, atau kode proyek renovasi.
                </p>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center px-4 py-2 bg-[#FF5C2A] text-white text-xs font-bold rounded-full hover:bg-[#EA4A18] transition-colors">
                    Kembali ke Dashboard
                </a>
            </div>
        @else
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                @foreach ($groups as $group)
                    <section class="bg-white rounded-2xl lg:rounded-3xl p-5 border border-slate-100 shadow-xs space-y-3">
                        <div class="flex items-center justify-between pb-2.5 border-b border-slate-100">
                            <h2 class="text-sm font-extrabold text-[#14171F]">{{ $group['label'] }}</h2>
                            <span class="px-2 py-0.5 text-[11px] font-bold bg-slate-100 text-slate-700 rounded-full">
                                {{ count($group['items']) }} item
                            </span>
                        </div>

                        <div class="space-y-2">
                            @foreach ($group['items'] as $item)
                                <a href="{{ $item['url'] }}" class="flex items-center justify-between gap-3 p-3 rounded-2xl border border-slate-100 hover:border-[#FF5C2A]/40 hover:bg-[#FFF9F6] transition-all group">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-900 group-hover:text-[#EA4A18] truncate">
                                            {{ $item['title'] }}
                                        </div>
                                        <div class="text-[11px] text-slate-500 truncate mt-0.5">
                                            {{ $item['subtitle'] }}
                                        </div>
                                    </div>
                                    <span class="px-2.5 py-1 text-[10px] font-bold rounded-full bg-slate-100 text-slate-700 shrink-0">
                                        {{ $item['badge'] }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.app>
