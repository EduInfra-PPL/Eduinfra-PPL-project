@php
    $sections = [
        'standar-sarpras' => [
            'category' => 'Regulasi & Acuan',
            'title' => 'Standar Sarpras Sekolah Daerah 3T',
            'summary' => 'Acuan taksonomi fasilitas dan tingkat prioritas rehabilitasi sarana prasarana pendidikan dasar hingga menengah di wilayah Tertinggal, Terdepan, dan Terluar.',
            'points' => [
                'Klasifikasi tingkat kerusakan fisik dikelompokkan dari Ringan, Sedang, Berat, hingga Kritis berdasarkan bobot komponen utama (atap, struktur, sanitasi, RKB).',
                'Sekolah yang berada pada wilayah berstatus 3T Tier-1 mendapatkan bobot prioritas eskalasi otomatis pada daftar intervensi.',
                'Data referensi wilayah dan profil NPSN disinkronkan secara terpusat oleh Admin Dinas melalui Master Data 3T.',
            ],
            'cta_label' => 'Buka Daftar Audit Fasilitas',
            'cta_url' => route('reports.index'),
        ],
        'pedoman-csr' => [
            'category' => 'Regulasi & Acuan',
            'title' => 'Pedoman Kemitraan CSR Pendidikan & PMK-128',
            'summary' => 'Mekanisme kolaborasi mitra swasta/BUMN untuk mendanai proyek rehabilitasi sekolah terverifikasi serta pemanfaatan insentif Super Tax Deduction 200%.',
            'points' => [
                'Setiap kampanye penggalangan bantuan CSR terikat langsung pada paket proyek renovasi beserta target RAB definitif.',
                'Bukti kontribusi mitra korporasi diterbitkan bersama arsip Berita Acara Penyerahan (BAP) dan Form PMK-128 pada Wall of Donors.',
                'Penyaluran dana termin vendor dicatat secara transparan dengan lampiran bukti transfer dan faktur pajak e-Faktur.',
            ],
            'cta_label' => 'Lihat Portal Matching CSR',
            'cta_url' => route('pendanaan.index'),
        ],
        'sop-verifikasi' => [
            'category' => 'Regulasi & Acuan',
            'title' => 'SOP Validasi Kerusakan Fisik & Geofencing < 250m',
            'summary' => 'Standar operasional pengambilan bukti foto lapangan dan pemeriksaan koordinat GPS EXIF untuk mencegah pelaporan fiktif.',
            'points' => [
                'Foto dokumentasi yang diunggah pada tiket laporan kerusakan divalidasi secara otomatis terhadap titik koordinat master sekolah (batas radius 250 meter).',
                'Media dengan deviasi di atas 250 meter ditandai sebagai anomali lokasi untuk peninjauan langsung oleh Auditor/Relawan.',
                'Auditor Lapangan mencatat skor fisik (0.0 - 5.0) serta status kelayakan pada lembar audit resmi sebelum proyek renovasi dibuka.',
            ],
            'cta_label' => 'Buat atau Tinjau Laporan Kerusakan',
            'cta_url' => route('reports.index'),
        ],
        'kebijakan-privasi' => [
            'category' => 'Regulasi & Acuan',
            'title' => 'Kebijakan Privasi, Keamanan Data & EXIF Stripping',
            'summary' => 'Perlindungan metadata perangkat pelapor, kontrol akses berbasis peran (RBAC 4 Persona), serta audit trail anti-manipulasi.',
            'points' => [
                'Identitas seri perangkat pada metadata EXIF foto lapangan dibersihkan otomatis saat pemrosesan media.',
                'Hak akses dipisahkan secara ketat antara Pelapor (Guru/Sekolah), Auditor/Relawan, Mitra CSR, dan Admin Dinas.',
                'Sesi aktif pengguna dijaga melalui kontrol tab sesi serta pencatatan aktivitas keamanan terpusat.',
            ],
            'cta_label' => 'Kembali ke Dashboard',
            'cta_url' => route('dashboard'),
        ],
        'helpdesk' => [
            'category' => 'Pusat Bantuan',
            'title' => 'Helpdesk Sarpras 3T & Dukungan Teknis',
            'summary' => 'Saluran bantuan operasional bagi sekolah pelapor, verifikator lapangan, maupun mitra penyandang dana CSR.',
            'points' => [
                'Kendala verifikasi akun baru atau pembaruan hak akses ditangani oleh Admin Dinas melalui antrean Persetujuan Registrasi.',
                'Jika ditemukan indikasi penyimpangan material SNI, mark-up RAB, atau manipulasi GPS, segera terbitkan tiket pengaduan fraud.',
                'Korespondensi resmi dapat dikirim melalui email sarpras3t@kemdikbud.go.id dengan menyertakan kode tiket atau NPSN sekolah.',
            ],
            'cta_label' => 'Laporkan Dugaan Penyimpangan',
            'cta_url' => route('fraud.create'),
        ],
        'layanan-auditor' => [
            'category' => 'Pusat Bantuan',
            'title' => 'Layanan Auditor Utama & Pelaporan Dugaan Fraud',
            'summary' => 'Panduan akses konsol inspeksi fisik lapangan dan eskalasi tiket investigasi dugaan penyimpangan proyek.',
            'points' => [
                'Auditor/Relawan dan Admin Dinas dapat memverifikasi laporan masuk serta menjalankan investigasi forensik digital.',
                'Seluruh pengguna terverifikasi tetap dapat mengirimkan laporan indikasi fraud melalui formulir pengaduan resmi.',
                'Setiap perubahan status dan protokol penindakan tercatat kronologis di audit trail tiket investigasi.',
            ],
            'cta_label' => auth()->user()?->canPerformFieldAudit() ? 'Buka Konsol Investigasi Fraud' : 'Ajukan Pengaduan Fraud',
            'cta_url' => auth()->user()?->canPerformFieldAudit() ? route('fraud.index') : route('fraud.create'),
        ],
        'panduan-pengguna' => [
            'category' => 'Pusat Bantuan',
            'title' => 'Buku Panduan Sistem EduInfra Tracker',
            'summary' => 'Ringkasan alur kerja lintas domain dari pelaporan kerusakan sekolah hingga serah terima dan pencairan bantuan.',
            'points' => [
                '1. Pelapor Guru mengirim tiket kerusakan sekolah beserta foto lapangan tervalidasi lokasi.',
                '2. Auditor/Relawan melakukan verifikasi fisik, menyusun estimasi RAB, dan memantau progres proyek renovasi.',
                '3. Mitra CSR mendukung kampanye pendanaan dan mengunduh dokumen BAP serta Form PMK-128 di Wall of Donors.',
                '4. Admin Dinas mengelola Master Data 3T, otorisasi akun/RBAC, serta pencairan anggaran termin ke vendor.',
            ],
            'cta_label' => 'Mulai dari Dashboard Utama',
            'cta_url' => route('dashboard'),
        ],
    ];

    $current = $sections[$activeTopic] ?? $sections['panduan-pengguna'];
@endphp

<x-layouts.app active="dashboard" :title="$current['title'] . ' - EduInfra Tracker'">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <aside class="lg:col-span-4 bg-white rounded-2xl lg:rounded-3xl p-5 border border-slate-100 shadow-xs space-y-2">
            <div class="px-2 pb-2 border-b border-slate-100">
                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Navigasi Pusat Informasi</span>
                <h2 class="text-sm font-extrabold text-[#14171F] mt-0.5">Regulasi &amp; Bantuan</h2>
            </div>

            <nav class="space-y-1 pt-1">
                @foreach ($sections as $slug => $section)
                    <a
                        href="{{ route('ux.info', ['topic' => $slug]) }}"
                        class="flex items-center justify-between px-3.5 py-2.5 rounded-2xl text-xs font-semibold transition-colors {{ $slug === $activeTopic ? 'bg-[#14171F] text-white' : 'text-slate-600 hover:bg-slate-50 hover:text-slate-900' }}"
                    >
                        <span>{{ $section['title'] }}</span>
                        <span class="text-[10px] opacity-75">&rarr;</span>
                    </a>
                @endforeach
            </nav>
        </aside>

        <article class="lg:col-span-8 bg-white rounded-2xl lg:rounded-3xl p-6 lg:p-8 border border-slate-100 shadow-xs space-y-6">
            <div class="space-y-2">
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-[#FFF2ED] text-[#EA4A18]">
                    {{ $current['category'] }}
                </span>
                <h1 class="text-xl sm:text-2xl font-extrabold text-[#14171F]">{{ $current['title'] }}</h1>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">{{ $current['summary'] }}</p>
            </div>

            <div class="space-y-3 bg-[#F8FAFC] rounded-2xl p-5 border border-slate-100">
                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500">Poin Utama</h3>
                <ul class="space-y-2.5 text-xs sm:text-sm text-slate-700 leading-relaxed list-disc pl-5">
                    @foreach ($current['points'] as $point)
                        <li>{{ $point }}</li>
                    @endforeach
                </ul>
            </div>

            <div class="flex flex-wrap items-center gap-3 pt-2">
                <a
                    href="{{ $current['cta_url'] }}"
                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#FF5C2A] hover:bg-[#EA4A18] text-white text-xs font-bold rounded-full transition-colors"
                >
                    <span>{{ $current['cta_label'] }}</span>
                    <span>&rarr;</span>
                </a>
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex items-center px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-full transition-colors"
                >
                    Kembali ke Dashboard
                </a>
            </div>
        </article>
    </div>
</x-layouts.app>
