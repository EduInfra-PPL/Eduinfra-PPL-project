@php
    $currentUser = auth()->user();
    $canAudit = $currentUser?->canPerformFieldAudit() ?? false;
    $canManageReport = $report->isManageableBy($currentUser);
    $canManageMedia = $report->canManageMediaBy($currentUser);
    $isLockedStatus = in_array($report->status, ['in_repair', 'resolved'], true);
    $canEditPendingReport = $canManageReport && $report->status === 'pending' && ! $report->repairProject;

    $tier = $report->school->region->is_3t_tier ?? 0;
    $createdAtWib = $report->created_at->copy()->timezone('Asia/Jakarta');
    $todayWib = now('Asia/Jakarta')->toDateString();
    $latestAudit = $report->auditLogs->first();

    $statusBadgeClasses = match ($report->status) {
        'pending' => 'text-amber-800 bg-amber-50 border-amber-200/80',
        'verified' => 'text-emerald-800 bg-emerald-50 border-emerald-200/80',
        'rejected' => 'text-rose-800 bg-rose-50 border-rose-200/80',
        'in_repair' => 'text-indigo-800 bg-indigo-50 border-indigo-200/80',
        'resolved' => 'text-teal-800 bg-teal-50 border-teal-200/80',
        default => 'text-slate-700 bg-slate-100 border-slate-200',
    };

    $severityBadgeClasses = match ((int) $report->severity_level) {
        5 => 'text-rose-700 bg-rose-50 border-rose-200',
        4 => 'text-amber-800 bg-amber-50 border-amber-200',
        3 => 'text-slate-700 bg-slate-100 border-slate-200',
        default => 'text-emerald-700 bg-emerald-50 border-emerald-200',
    };

    $openReportEditOnLoad = $errors->hasAny(['category_id', 'title', 'description', 'severity_level'])
        || old('_report_form') === 'edit';
    $editingAuditIdOnLoad = str_starts_with((string) old('_audit_form'), 'edit_')
        ? (int) str_replace('edit_', '', (string) old('_audit_form'))
        : null;
@endphp

<x-layouts.app active="audit" title="Detail Tiket #{{ $report->ticket_num }} - EduInfra Tracker">

    <!-- BREADCRUMB -->
    <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs font-medium text-slate-400 mb-4 pt-2">
        <a href="{{ route('dashboard') }}" class="hover:text-slate-700 transition-colors">Beranda</a>
        <span>&rsaquo;</span>
        <a href="{{ route('reports.index') }}" class="hover:text-slate-700 transition-colors">Laporan Fasilitas Sekolah</a>
        <span>&rsaquo;</span>
        <span class="text-slate-800 font-semibold font-mono">#{{ $report->ticket_num }}</span>
    </nav>

    <!-- FLASH NOTIFICATIONS -->
    @if (session('success'))
        <div role="status" class="mb-5 p-4 bg-emerald-50 border border-emerald-200/80 rounded-2xl flex items-start justify-between gap-3 shadow-xs">
            <div class="flex items-start gap-3">
                <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-xs font-bold text-emerald-900">Operasi Berhasil</h3>
                    <p class="text-xs text-emerald-800 mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi" class="text-emerald-600 hover:text-emerald-800 p-1 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

    @if (session('error'))
        <div role="alert" class="mb-5 p-4 bg-rose-50 border border-rose-200/90 rounded-2xl flex items-start justify-between gap-3 shadow-xs">
            <div class="text-xs text-rose-900">
                <h3 class="font-extrabold">Operasi Gagal</h3>
                <p class="mt-0.5 text-rose-800">{{ session('error') }}</p>
            </div>
            <button type="button" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi" class="text-rose-600 hover:text-rose-800 p-1 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-5 p-4 bg-rose-50 border border-rose-200/90 rounded-2xl text-xs text-rose-900 shadow-xs">
            <div class="font-extrabold mb-1">Periksa kembali data yang dikirim:</div>
            <ul class="list-disc list-inside space-y-0.5 text-rose-800">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- HEADER RINGKASAN TIKET -->
    <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs mb-6">
        <div class="flex flex-wrap items-center gap-2 mb-3">
            <span class="px-2.5 py-1 text-xs font-bold font-mono text-slate-800 bg-slate-100 rounded-lg border border-slate-200/70">
                #{{ $report->ticket_num }}
            </span>
            <span class="px-2.5 py-1 text-[11px] font-bold rounded-full border {{ $tier > 0 ? 'text-amber-800 bg-amber-50 border-amber-200' : 'text-slate-600 bg-slate-100 border-slate-200' }}">
                {{ $tier > 0 ? "Wilayah 3T Tier-{$tier}" : 'Wilayah Non-3T' }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 text-xs font-bold rounded-full border {{ $statusBadgeClasses }}">
                <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
                {{ $report->status_label }}
            </span>
            <span class="inline-flex items-center gap-1 px-2.5 py-1 text-[11px] font-bold rounded-full border {{ $severityBadgeClasses }}">
                {{ $report->severity_label }}
            </span>
        </div>

        <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-4">
            <div class="space-y-2 max-w-3xl">
                <h1 class="text-xl lg:text-2xl font-extrabold text-[#14171F] tracking-tight leading-snug">
                    {{ $report->title }}
                </h1>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-xs text-slate-600">
                    <span>
                        Sekolah: <strong class="text-slate-900">{{ $report->school->name ?? 'Satuan Pendidikan' }}</strong>
                        (NPSN: <span class="font-mono">{{ $report->school->npsn ?? '-' }}</span>)
                    </span>
                    <span>&bull;</span>
                    <span>Wilayah: <strong class="text-slate-800">{{ $report->school->region->name ?? 'Nasional' }}</strong></span>
                    <span>&bull;</span>
                    <span>Kategori: <strong class="text-slate-800">{{ $report->category->full_name ?? ($report->category->name ?? 'Fasilitas Umum') }}</strong></span>
                </div>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-500">
                    <span>Dilaporkan oleh <strong class="text-slate-700">{{ $report->reporter->name ?? 'Pelapor Publik' }}</strong></span>
                    <span>&bull;</span>
                    <span>{{ $createdAtWib->format('d M Y, H:i') }} WIB</span>
                    @if ($report->school?->address)
                        <span>&bull;</span>
                        <span>{{ $report->school->address }}</span>
                    @endif
                </div>
            </div>

            <!-- AKSI HEADER -->
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a href="{{ route('reports.index') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-200 rounded-full transition-colors">
                    &larr; Daftar Tiket
                </a>

                @if ($report->repairProject)
                    <a href="{{ route('renovasi.projects.show', $report->repairProject->project_code) }}"
                       class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-full shadow-xs transition-colors">
                        Proyek {{ $report->repairProject->project_code }} &rarr;
                    </a>
                @endif

                @if ($canEditPendingReport)
                    <button type="button"
                            onclick="togglePanel('editReportPanel')"
                            class="cursor-pointer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-white bg-[#14171F] hover:bg-slate-800 rounded-full shadow-xs transition-colors">
                        Koreksi Tiket
                    </button>

                    <form method="POST" action="{{ route('reports.destroy', $report) }}"
                          data-confirm="Batalkan dan hapus tiket #{{ $report->ticket_num }}? Semua foto bukti yang terlampir juga akan dihapus."
                          onsubmit="return confirm(this.dataset.confirm);"
                          class="inline m-0">
                        @csrf
                        @method('DELETE')
                        <button type="submit"
                                class="cursor-pointer inline-flex items-center gap-1.5 px-4 py-2 text-xs font-bold text-rose-700 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-full transition-colors">
                            Batalkan Tiket
                        </button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <!-- MAIN 2-COLUMN WORKSPACE -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

        <!-- KOLOM KIRI: DESKRIPSI, KOREKSI PENDING, & GALERI MEDIA (PBI-04 & PBI-05) -->
        <div class="lg:col-span-7 space-y-6">

            <!-- PANEL KOREKSI TIKET PENDING (KHUSUS PELAPOR ASLI / ADMIN DINAS) -->
            @if ($canEditPendingReport)
                <div id="editReportPanel" class="{{ $openReportEditOnLoad ? '' : 'hidden' }} bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 border border-[#FF5C2A]/30 shadow-xs">
                    <div class="flex items-center justify-between gap-2 mb-4">
                        <div>
                            <h2 class="text-sm font-extrabold text-[#14171F]">Koreksi Rincian Tiket (Status Pending)</h2>
                            <p class="text-[11px] text-slate-500 mt-0.5">Perubahan hanya diizinkan sebelum auditor menerbitkan keputusan final.</p>
                        </div>
                        <button type="button" onclick="togglePanel('editReportPanel')" class="text-xs font-bold text-slate-500 hover:text-slate-800 cursor-pointer">Tutup</button>
                    </div>

                    <form method="POST" action="{{ route('reports.update', $report) }}" class="space-y-4">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="_report_form" value="edit">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="edit_category_id" class="block text-xs font-bold text-slate-700 mb-1.5">Kategori Fasilitas</label>
                                <select id="edit_category_id" name="category_id" required
                                        class="w-full px-3.5 py-2.5 text-xs font-medium text-slate-800 bg-[#F8FAFC] border border-slate-200 rounded-xl focus:bg-white focus:border-[#FF5C2A] focus:outline-none">
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}" @selected((int) old('category_id', $report->category_id) === (int) $category->id)>
                                            {{ $category->full_name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="edit_severity_level" class="block text-xs font-bold text-slate-700 mb-1.5">Tingkat Urgensi (1–5)</label>
                                <select id="edit_severity_level" name="severity_level" required
                                        class="w-full px-3.5 py-2.5 text-xs font-medium text-slate-800 bg-[#F8FAFC] border border-slate-200 rounded-xl focus:bg-white focus:border-[#FF5C2A] focus:outline-none">
                                    @for ($lvl = 1; $lvl <= 5; $lvl++)
                                        <option value="{{ $lvl }}" @selected((int) old('severity_level', $report->severity_level) === $lvl)>
                                            Level {{ $lvl }}
                                        </option>
                                    @endfor
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="edit_title" class="block text-xs font-bold text-slate-700 mb-1.5">Judul Laporan</label>
                            <input id="edit_title" type="text" name="title" maxlength="200" required
                                   value="{{ old('title', $report->title) }}"
                                   class="w-full px-3.5 py-2.5 text-xs font-medium text-slate-800 bg-[#F8FAFC] border border-slate-200 rounded-xl focus:bg-white focus:border-[#FF5C2A] focus:outline-none">
                        </div>

                        <div>
                            <label for="edit_description" class="block text-xs font-bold text-slate-700 mb-1.5">Deskripsi Kerusakan</label>
                            <textarea id="edit_description" name="description" rows="4" minlength="10" maxlength="1000" required
                                      class="w-full px-3.5 py-2.5 text-xs font-medium text-slate-800 bg-[#F8FAFC] border border-slate-200 rounded-xl focus:bg-white focus:border-[#FF5C2A] focus:outline-none">{{ old('description', $report->description) }}</textarea>
                        </div>

                        <div class="flex justify-end gap-2">
                            <button type="button" onclick="togglePanel('editReportPanel')" class="px-4 py-2 text-xs font-bold text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-full cursor-pointer">
                                Batal
                            </button>
                            <button type="submit" class="px-5 py-2 text-xs font-bold text-white bg-[#FF5C2A] hover:bg-[#EA4A18] rounded-full shadow-xs cursor-pointer">
                                Simpan Koreksi
                            </button>
                        </div>
                    </form>
                </div>
            @endif

            <!-- DESKRIPSI KERUSAKAN FISIK -->
            <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs">
                <h2 class="text-sm font-extrabold text-[#14171F] mb-3">Kronologi &amp; Deskripsi Kerusakan Fisik</h2>
                <p class="text-xs text-slate-700 leading-relaxed whitespace-pre-line bg-[#F8FAFC] p-4 rounded-2xl border border-slate-100">{{ $report->description }}</p>
            </div>

            <!-- GALERI MEDIA BUKTI FISIK & VALIDASI EXIF GPS (PBI-05) -->
            <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#14171F]">Galeri Foto Bukti Fisik &amp; Integritas EXIF GPS</h2>
                        <p class="text-[11px] text-slate-500 mt-0.5">
                            Validasi geofence radius &le; 250 meter terhadap koordinat master sekolah (metadata perangkat dibersihkan).
                        </p>
                    </div>
                    <span class="px-2.5 py-1 text-[11px] font-bold text-slate-700 bg-slate-100 rounded-full">
                        {{ $report->media->count() }} Berkas
                    </span>
                </div>

                @if ($report->media->isEmpty())
                    <div class="p-6 text-center bg-[#F8FAFC] rounded-2xl border border-dashed border-slate-200 text-xs text-slate-500">
                        Belum ada berkas foto bukti fisik yang dilampirkan pada tiket ini.
                    </div>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        @foreach ($report->media as $media)
                            @php
                                $mediaBadgeClasses = $media->is_verified_location
                                    ? 'text-emerald-700 bg-emerald-50 border-emerald-200'
                                    : ($media->exif_lat !== null
                                        ? 'text-rose-700 bg-rose-50 border-rose-200'
                                        : 'text-amber-700 bg-amber-50 border-amber-200');
                            @endphp
                            <div class="bg-[#F8FAFC] border border-slate-200/80 rounded-2xl overflow-hidden flex flex-col">
                                <a href="{{ $media->url }}" target="_blank" rel="noopener noreferrer" class="block aspect-video bg-slate-200 overflow-hidden group relative">
                                    <img src="{{ $media->url }}" alt="{{ $media->file_name }}"
                                         onerror="this.style.display='none'; this.nextElementSibling.classList.replace('hidden', 'flex');"
                                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                                    <div class="hidden w-full h-full items-center justify-center text-[11px] font-semibold text-slate-500 bg-slate-100">
                                        Pratinjau tidak tersedia di disk lokal
                                    </div>
                                </a>
                                <div class="p-3.5 flex-1 flex flex-col justify-between gap-2.5 text-xs">
                                    <div>
                                        <div class="font-bold text-slate-800 truncate" title="{{ $media->file_name }}">{{ $media->file_name }}</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">
                                            {{ number_format($media->file_size / 1024, 1) }} KB
                                            @if ($media->captured_at)
                                                &bull; Foto: {{ $media->captured_at->copy()->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                                            @endif
                                        </div>
                                        <div class="mt-2">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 text-[10px] font-bold rounded-full border {{ $mediaBadgeClasses }}">
                                                {{ $media->location_status_label }}
                                            </span>
                                        </div>
                                        @if ($media->exif_lat !== null && $media->exif_lng !== null)
                                            <div class="text-[10px] font-mono text-slate-500 mt-1.5">
                                                EXIF: {{ number_format((float) $media->exif_lat, 6) }}, {{ number_format((float) $media->exif_lng, 6) }}
                                            </div>
                                        @endif
                                    </div>

                                    @if ($canManageMedia && ! $isLockedStatus)
                                        <form method="POST" action="{{ route('reports.media.destroy', $media) }}"
                                              data-confirm="Hapus foto bukti {{ $media->file_name }}?"
                                              onsubmit="return confirm(this.dataset.confirm);"
                                              class="pt-2 border-t border-slate-200/70 flex justify-end m-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="cursor-pointer text-[11px] font-bold text-rose-600 hover:text-rose-800">
                                                Hapus Foto
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- FORM UNGGAH FOTO BUKTI SUSULAN -->
                @if ($canManageMedia && ! $isLockedStatus)
                    <form method="POST" action="{{ route('reports.media.store', $report) }}" enctype="multipart/form-data"
                          class="mt-5 pt-4 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center gap-3">
                        @csrf
                        <div class="flex-1">
                            <label for="media_file_input" class="block text-[11px] font-bold text-slate-700 mb-1">
                                Tambah Foto Bukti Lapangan (JPEG/JPG/PNG/WebP, Maks. 10 MB)
                            </label>
                            <input id="media_file_input" type="file" name="file" accept="image/jpeg,image/png,image/webp" required
                                   class="block w-full text-xs text-slate-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-full file:border-0 file:text-xs file:font-bold file:bg-slate-100 file:text-slate-700 hover:file:bg-slate-200">
                        </div>
                        <button type="submit"
                                class="cursor-pointer inline-flex items-center justify-center px-4 py-2 text-xs font-bold text-white bg-[#14171F] hover:bg-slate-800 rounded-full shrink-0 transition-colors">
                            Unggah Foto
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- KOLOM KANAN: LEMBAR INSPEKSI & LOG VERIFIKASI AUDIT (PBI-06) -->
        <div class="lg:col-span-5 space-y-6">

            <!-- KARTU RINGKASAN AUDIT -->
            <div class="bg-[#14171F] text-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 shadow-xs">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-300">Panel Verifikasi Lapangan (PBI-06)</span>
                    <span class="px-2.5 py-0.5 text-[10px] font-bold bg-white/10 text-white rounded-full">
                        {{ $report->auditLogs->count() }} Log Audit
                    </span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3.5 rounded-2xl bg-white/5 border border-white/10">
                        <div class="text-[11px] text-slate-300">Skor Fisik Terakhir</div>
                        <div class="text-2xl font-extrabold mt-0.5">
                            {{ $latestAudit ? number_format((float) $latestAudit->physical_score, 2) : '-' }}
                            <span class="text-xs font-semibold text-slate-400">/ 5.00</span>
                        </div>
                    </div>
                    <div class="p-3.5 rounded-2xl bg-white/5 border border-white/10">
                        <div class="text-[11px] text-slate-300">Keputusan Terakhir</div>
                        <div class="text-xs font-bold mt-1.5 text-white">
                            {{ $latestAudit ? $latestAudit->status_label : 'Belum Ada Inspeksi' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- FORM CATAT HASIL INSPEKSI BARU (KHUSUS AUDITOR / ADMIN DINAS) -->
            <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs">
                <h2 class="text-sm font-extrabold text-[#14171F] mb-1">Lembar Inspeksi Auditor</h2>
                <p class="text-[11px] text-slate-500 mb-4">
                    Pencatatan keputusan <strong>Approved</strong> akan memvalidasi tiket menjadi <em>Verified Auditor</em> agar siap diproses ke Domain Renovasi &amp; CSR.
                </p>

                @if ($canAudit)
                    @if ($isLockedStatus)
                        <div class="mb-4 p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-[11px] text-indigo-800 font-medium">
                            Tiket sedang berstatus <strong>{{ $report->status_label }}</strong>. Catatan inspeksi baru tetap tersimpan sebagai riwayat pemantauan tanpa menimpa status proyek.
                        </div>
                    @endif

                    <form method="POST" action="{{ route('reports.audit-logs.store', $report) }}" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="_audit_form" value="create">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="audit_inspection_date" class="block text-xs font-bold text-slate-700 mb-1">Tanggal Inspeksi</label>
                                <input id="audit_inspection_date" type="date" name="inspection_date"
                                       max="{{ $todayWib }}"
                                       value="{{ old('_audit_form') === 'create' ? old('inspection_date', $todayWib) : $todayWib }}"
                                       required
                                       class="w-full px-3 py-2 text-xs font-medium text-slate-800 bg-[#F8FAFC] border border-slate-200 rounded-xl focus:bg-white focus:border-[#FF5C2A] focus:outline-none">
                            </div>

                            <div>
                                <label for="audit_physical_score" class="block text-xs font-bold text-slate-700 mb-1">Skor Fisik (0.0 – 5.0)</label>
                                <input id="audit_physical_score" type="number" name="physical_score" step="0.01" min="0" max="5"
                                       placeholder="Contoh: 4.25"
                                       value="{{ old('_audit_form') === 'create' ? old('physical_score') : '' }}"
                                       required
                                       class="w-full px-3 py-2 text-xs font-medium text-slate-800 bg-[#F8FAFC] border border-slate-200 rounded-xl focus:bg-white focus:border-[#FF5C2A] focus:outline-none">
                            </div>
                        </div>

                        <div>
                            <label for="audit_status" class="block text-xs font-bold text-slate-700 mb-1">Keputusan Verifikasi</label>
                            <select id="audit_status" name="audit_status" required
                                    class="w-full px-3 py-2 text-xs font-medium text-slate-800 bg-[#F8FAFC] border border-slate-200 rounded-xl focus:bg-white focus:border-[#FF5C2A] focus:outline-none">
                                @php
                                    $selectedCreateStatus = old('_audit_form') === 'create' ? old('audit_status') : 'Approved';
                                @endphp
                                <option value="Approved" @selected($selectedCreateStatus === 'Approved')>Approved &mdash; Setujui (Verified)</option>
                                <option value="Needs_Review" @selected($selectedCreateStatus === 'Needs_Review')>Needs_Review &mdash; Perlu Tinjauan Ulang</option>
                                <option value="Rejected" @selected($selectedCreateStatus === 'Rejected')>Rejected &mdash; Tolak Laporan</option>
                            </select>
                        </div>

                        <div>
                            <label for="audit_notes" class="block text-xs font-bold text-slate-700 mb-1">Catatan Temuan Lapangan (Min. 10 Karakter)</label>
                            <textarea id="audit_notes" name="notes" rows="3" minlength="10" maxlength="1000" required
                                      placeholder="Tuliskan temuan kondisi fisik bangunan, kecocokan bukti foto, dan rekomendasi tindak lanjut..."
                                      class="w-full px-3 py-2 text-xs font-medium text-slate-800 bg-[#F8FAFC] border border-slate-200 rounded-xl focus:bg-white focus:border-[#FF5C2A] focus:outline-none">{{ old('_audit_form') === 'create' ? old('notes') : '' }}</textarea>
                        </div>

                        <button type="submit"
                                class="cursor-pointer w-full py-2.5 px-4 bg-[#FF5C2A] hover:bg-[#EA4A18] text-white text-xs font-bold rounded-full shadow-xs transition-colors">
                            Simpan Hasil Inspeksi Audit
                        </button>
                    </form>
                @else
                    <div class="p-4 rounded-2xl bg-[#F8FAFC] border border-slate-200 text-xs text-slate-600 leading-relaxed">
                        Hanya akun <strong>Auditor / Relawan</strong> atau <strong>Admin Dinas</strong> terverifikasi yang berwenang mencatat, mengubah, atau menganulir lembar inspeksi lapangan.
                    </div>
                @endif
            </div>

            <!-- RIWAYAT LOG VERIFIKASI AUDIT -->
            <div class="bg-white rounded-2xl lg:rounded-3xl p-5 lg:p-6 border border-slate-100 shadow-xs">
                <h2 class="text-sm font-extrabold text-[#14171F] mb-4">Riwayat Log Verifikasi Audit</h2>

                @if ($report->auditLogs->isEmpty())
                    <div class="p-5 text-center bg-[#F8FAFC] rounded-2xl border border-dashed border-slate-200 text-xs text-slate-500">
                        Belum ada catatan inspeksi auditor untuk tiket laporan ini.
                    </div>
                @else
                    <div class="space-y-4">
                        @foreach ($report->auditLogs as $log)
                            @php
                                $isEditingThis = $editingAuditIdOnLoad === $log->id;
                            @endphp
                            <div class="p-4 rounded-2xl bg-[#F8FAFC] border border-slate-200/80 space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="inline-flex items-center px-2.5 py-0.5 text-[11px] font-bold rounded-full border {{ $log->status_badge_class }}">
                                        {{ $log->status_label }}
                                    </span>
                                    <span class="text-[11px] font-bold text-slate-700 font-mono">
                                        Skor: {{ number_format((float) $log->physical_score, 2) }} / 5.00
                                    </span>
                                </div>

                                <p class="text-xs text-slate-700 leading-relaxed">{{ $log->notes }}</p>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-200/70 text-[11px] text-slate-500">
                                    <div>
                                        <strong class="text-slate-700">{{ $log->auditor->name ?? 'Auditor' }}</strong>
                                        &bull; Inspeksi {{ $log->inspection_date->format('d M Y') }}
                                    </div>

                                    @if ($canAudit)
                                        <div class="flex items-center gap-3">
                                            <button type="button"
                                                    onclick="togglePanel('editAuditPanel-{{ $log->id }}')"
                                                    class="cursor-pointer font-bold text-slate-700 hover:text-[#FF5C2A]">
                                                Koreksi
                                            </button>

                                            <form method="POST" action="{{ route('reports.audit-logs.destroy', $log) }}"
                                                  onsubmit="return confirm('Anulir log inspeksi ini? Status laporan akan disinkronkan ulang berdasarkan log audit tersisa.');"
                                                  class="inline m-0">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="cursor-pointer font-bold text-rose-600 hover:text-rose-800">
                                                    Anulir
                                                </button>
                                            </form>
                                        </div>
                                    @endif
                                </div>

                                @if ($canAudit)
                                    <form id="editAuditPanel-{{ $log->id }}" method="POST" action="{{ route('reports.audit-logs.update', $log) }}"
                                          class="{{ $isEditingThis ? '' : 'hidden' }} pt-3 mt-2 border-t border-slate-200 space-y-2.5">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="_audit_form" value="edit_{{ $log->id }}">

                                        <div class="grid grid-cols-2 gap-2">
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 mb-1">Tanggal</label>
                                                <input type="date" name="inspection_date" max="{{ $todayWib }}" required
                                                       value="{{ $isEditingThis ? old('inspection_date', $log->inspection_date->format('Y-m-d')) : $log->inspection_date->format('Y-m-d') }}"
                                                       class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:border-[#FF5C2A] focus:outline-none">
                                            </div>
                                            <div>
                                                <label class="block text-[10px] font-bold text-slate-600 mb-1">Skor (0–5)</label>
                                                <input type="number" name="physical_score" step="0.01" min="0" max="5" required
                                                       value="{{ $isEditingThis ? old('physical_score', $log->physical_score) : $log->physical_score }}"
                                                       class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:border-[#FF5C2A] focus:outline-none">
                                            </div>
                                        </div>

                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Keputusan</label>
                                            @php
                                                $editStatusVal = $isEditingThis ? old('audit_status', $log->audit_status) : $log->audit_status;
                                            @endphp
                                            <select name="audit_status" required
                                                    class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:border-[#FF5C2A] focus:outline-none">
                                                <option value="Approved" @selected($editStatusVal === 'Approved')>Approved (Disetujui)</option>
                                                <option value="Needs_Review" @selected($editStatusVal === 'Needs_Review')>Needs_Review (Tinjau Ulang)</option>
                                                <option value="Rejected" @selected($editStatusVal === 'Rejected')>Rejected (Ditolak)</option>
                                            </select>
                                        </div>

                                        <div>
                                            <label class="block text-[10px] font-bold text-slate-600 mb-1">Catatan</label>
                                            <textarea name="notes" rows="2" minlength="10" maxlength="1000" required
                                                      class="w-full px-2.5 py-1.5 text-xs bg-white border border-slate-200 rounded-lg focus:border-[#FF5C2A] focus:outline-none">{{ $isEditingThis ? old('notes', $log->notes) : $log->notes }}</textarea>
                                        </div>

                                        <div class="flex justify-end gap-2">
                                            <button type="button" onclick="togglePanel('editAuditPanel-{{ $log->id }}')"
                                                    class="px-3 py-1 text-[11px] font-bold text-slate-600 bg-slate-200 hover:bg-slate-300 rounded-full cursor-pointer">
                                                Batal
                                            </button>
                                            <button type="submit"
                                                    class="px-3.5 py-1 text-[11px] font-bold text-white bg-[#14171F] hover:bg-slate-800 rounded-full cursor-pointer">
                                                Simpan
                                            </button>
                                        </div>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    <script>
        function togglePanel(panelId) {
            const el = document.getElementById(panelId);
            if (!el) return;
            el.classList.toggle('hidden');
        }

        window.addEventListener('pageshow', function(event) {
            if (!event.persisted) {
                return;
            }
            document.querySelectorAll('form').forEach(function(form) {
                form.dataset.submitting = 'false';
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('opacity-60', 'cursor-not-allowed');
                }
            });
        });

        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('form').forEach(function(form) {
                form.addEventListener('submit', function(e) {
                    if (e.defaultPrevented) {
                        return;
                    }
                    if (form.dataset.submitting === 'true') {
                        e.preventDefault();
                        return;
                    }
                    form.dataset.submitting = 'true';
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        submitBtn.classList.add('opacity-60', 'cursor-not-allowed');
                    }
                });
            });
        });
    </script>

</x-layouts.app>
