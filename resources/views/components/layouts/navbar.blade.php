@props([
    'active' => 'dashboard',
    'userName' => null,
    'userRole' => null,
    'userInitials' => null
])

@php
    $currentUser = auth()->user();
    if ($currentUser) {
        $resolvedName = $userName ?? $currentUser->name;
        $resolvedRole = $userRole ?? (\App\Enums\UserRole::tryFrom($currentUser->role_enum)?->label() ?? ($currentUser->role_enum ? ucfirst(str_replace('_', ' ', $currentUser->role_enum)) : 'Pengguna'));
        $resolvedInitials = $userInitials ?? collect(explode(' ', $currentUser->name))->filter()->map(fn($part) => mb_substr($part, 0, 1))->take(2)->join('');
        $resolvedStatus = $currentUser->is_verified ? 'Aktif' : 'Menunggu';
        $resolvedStatusClass = $currentUser->is_verified ? 'text-[#059669] bg-[#DCFCE7]' : 'text-amber-700 bg-amber-100';
    } else {
        $resolvedName = $userName ?? 'Tamu';
        $resolvedRole = $userRole ?? 'Belum Masuk';
        $resolvedInitials = $userInitials ?? '?';
        $resolvedStatus = 'Tamu';
        $resolvedStatusClass = 'text-slate-600 bg-slate-200';
    }

    $notificationFeed = $currentUser
        ? app(\App\Actions\Ux\GetUserNotificationsAction::class)->execute($currentUser)
        : ['unread_count' => 0, 'is_marked_read' => true, 'role_label' => 'Tamu', 'items' => []];
@endphp

<header class="w-full pt-4 lg:pt-6 pb-4 px-4 lg:px-6 antialiased font-sans">
    <div class="max-w-[1520px] mx-auto bg-white rounded-2xl lg:rounded-3xl p-4 lg:p-5 shadow-sm border border-slate-100 flex flex-col gap-4">
        
        <!-- TIER 1: BRAND LOGO + CORE NAVIGATION TABS -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            
            <!-- Brand & Project Badge -->
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3.5 hover:opacity-95 transition-opacity">
                <!-- Logo Mark -->
                <x-ui.logo-icon size="w-11 h-11" />
                <div>
                    <div class="flex items-center gap-2">
                        <h1 class="text-lg font-extrabold text-[#14171F] tracking-tight">EduInfra Tracker</h1>
                    </div>
                    <p class="text-[11px] font-medium text-slate-500">Audit Fasilitas & Matching CSR Wilayah 3T</p>
                </div>
            </a>

            <!-- Navigation Segmented Tabs (Pill Group) -->
            <nav class="flex items-center gap-1.5 p-1 bg-[#F8FAFC] border border-slate-200/60 rounded-full">
                <!-- Dashboard -->
                <a href="{{ route('dashboard') }}" 
                   class="flex items-center gap-2 px-4 py-2 text-xs font-semibold rounded-full transition-all {{ $active === 'dashboard' ? 'bg-[#14171F] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white' }}">
                    <svg class="w-3.5 h-3.5 {{ $active === 'dashboard' ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/>
                    </svg>
                    Dashboard
                </a>
                
                <!-- Audit Fasilitas -->
                <a href="{{ route('reports.index') }}" 
                   class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold rounded-full transition-all {{ $active === 'audit' ? 'bg-[#14171F] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white' }}">
                    <svg class="w-3.5 h-3.5 {{ $active === 'audit' ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                    </svg>
                    Audit Fasilitas
                </a>

                <!-- Matching CSR -->
                <a href="{{ route('pendanaan.index') }}" 
                   class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold rounded-full transition-all {{ $active === 'csr' ? 'bg-[#14171F] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white' }}">
                    <svg class="w-3.5 h-3.5 {{ $active === 'csr' ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                    </svg>
                    Matching CSR
                </a>

                <!-- Master Data (Domain 1, khusus Admin Dinas): dropdown ke halaman master -->
                @if (auth()->user()?->role_enum === 'admin_dinas')
                    <x-ui.dropdown align="left" width="w-60">
                        <x-slot:trigger>
                            <button type="button" aria-haspopup="true"
                                    class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold rounded-full transition-all {{ $active === 'master-data' ? 'bg-[#14171F] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white' }}">
                                <svg class="w-3.5 h-3.5 {{ $active === 'master-data' ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                                </svg>
                                Master Data
                                <svg class="w-3 h-3 {{ $active === 'master-data' ? 'text-white/70' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>
                        </x-slot:trigger>

                        <x-slot:content>
                            @foreach ([
                                ['admin.schools.index', 'admin/sekolah*', 'building', 'Profil Sekolah'],
                                ['admin.regions.index', 'admin/wilayah*', 'location', 'Batas Wilayah'],
                                ['admin.categories.index', 'admin/kategori-fasilitas*', 'table', 'Kategori Fasilitas'],
                            ] as [$routeName, $pattern, $icon, $label])
                                <a href="{{ route($routeName) }}"
                                   class="flex items-center gap-2 px-3 py-2 rounded-xl font-semibold transition-colors {{ request()->is($pattern) ? 'bg-[#FFF2ED] text-[#EA4A18]' : 'text-slate-700 hover:bg-slate-50' }}">
                                    <x-ui.icon :name="$icon" class="w-4 h-4" />
                                    {{ $label }}
                                </a>
                            @endforeach
                        </x-slot:content>
                    </x-ui.dropdown>
                @endif

                <!-- Renovasi & RAB -->
                <a href="{{ route('renovasi.index') }}" 
                   class="flex items-center gap-2 px-3.5 py-2 text-xs font-semibold rounded-full transition-all {{ $active === 'renovasi' ? 'bg-[#14171F] text-white shadow-sm' : 'text-slate-600 hover:text-slate-900 hover:bg-white' }}">
                    <svg class="w-3.5 h-3.5 {{ $active === 'renovasi' ? 'text-white' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                    </svg>
                    Renovasi &amp; RAB
                </a>
            </nav>
        </div>

        <!-- TIER 2: SEARCH UTILITY + QUICK ACTIONS + USER PROFILE (GROUPED ON THE LEFT) -->
        <div class="flex flex-wrap items-center gap-3 pt-1">
            
            <!-- Omni Search Pill with Keyboard Shortcut -->
            <div class="relative w-full sm:w-[280px] lg:w-[340px]" data-omni-search>
                <form method="GET" action="{{ route('omni-search') }}" data-omni-form class="relative flex items-center w-full">
                    <div class="absolute left-3.5 text-slate-400 pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35"/>
                        </svg>
                    </div>
                    <input
                        type="search"
                        name="q"
                        value="{{ request('q') }}"
                        autocomplete="off"
                        data-omni-input
                        aria-label="Cari sekolah, tiket laporan, atau proyek"
                        placeholder="SDN 02 Sambas, NPSN, atau RPT..."
                        class="w-full pl-9 pr-14 py-2 text-xs font-medium text-slate-800 bg-[#F8FAFC] border border-slate-200/70 rounded-full focus:bg-white focus:border-[#FF5C2A] focus:outline-none transition-all placeholder-slate-400 shadow-xs"
                    />
                    <kbd class="hidden sm:inline-flex items-center px-1.5 py-0.5 text-[10px] font-bold text-slate-400 bg-white border border-slate-200 rounded-md absolute right-3 pointer-events-none">
                        Ctrl+K
                    </kbd>
                </form>

                <div
                    data-omni-panel
                    class="hidden absolute left-0 right-0 mt-2 bg-white rounded-2xl shadow-xl border border-slate-100 p-1.5 z-50 max-h-96 overflow-y-auto"
                >
                    <div data-omni-results class="space-y-0.5"></div>
                </div>
            </div>

            <!-- Action & Profile Capsule Group -->
            <div class="flex items-center gap-2.5">

                <!-- Notification Bell Dropdown -->
                <div data-notification-bell>
                    <x-ui.dropdown align="right" width="w-80 sm:w-96">
                        <x-slot:trigger>
                            <button
                                type="button"
                                aria-label="Notifikasi"
                                class="relative w-9 h-9 flex items-center justify-center rounded-full bg-[#F8FAFC] border border-slate-200/70 hover:bg-slate-100 text-slate-600 transition-colors shadow-xs cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/>
                                </svg>
                                <span
                                    data-notification-dot
                                    class="{{ $notificationFeed['unread_count'] > 0 ? '' : 'hidden' }} absolute top-1.5 right-1.5 w-2 h-2 bg-[#FF5C2A] rounded-full border-2 border-white"
                                ></span>
                            </button>
                        </x-slot:trigger>

                        <x-slot:content>
                            <div class="px-3 py-2 border-b border-slate-100 flex items-center justify-between gap-2">
                                <div>
                                    <div class="text-xs font-extrabold text-[#14171F]">Pusat Notifikasi</div>
                                    <div class="text-[10px] text-slate-400 font-medium">{{ $notificationFeed['role_label'] }}</div>
                                </div>
                                <span
                                    data-notification-badge
                                    class="px-2 py-0.5 text-[10px] font-bold rounded-full {{ $notificationFeed['unread_count'] > 0 ? 'bg-[#FFF2ED] text-[#EA4A18]' : 'bg-slate-100 text-slate-500' }}"
                                >
                                    {{ $notificationFeed['unread_count'] }} Baru
                                </span>
                            </div>

                            <div class="max-h-72 overflow-y-auto divide-y divide-slate-50 my-1">
                                @forelse ($notificationFeed['items'] as $notif)
                                    @php
                                        $pillClass = match ($notif['level']) {
                                            'urgent' => 'bg-rose-100 text-rose-700',
                                            'warning' => 'bg-amber-100 text-amber-700',
                                            'success' => 'bg-emerald-100 text-emerald-700',
                                            default => 'bg-sky-100 text-sky-700',
                                        };
                                    @endphp
                                    <a href="{{ $notif['url'] }}" class="block px-3 py-2.5 rounded-xl hover:bg-slate-50 transition-colors">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-slate-900 truncate">{{ $notif['title'] }}</span>
                                            <span class="px-1.5 py-0.5 text-[10px] font-bold rounded-md shrink-0 {{ $pillClass }}">{{ $notif['time'] }}</span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">{{ $notif['message'] }}</p>
                                    </a>
                                @empty
                                    <div class="px-3 py-6 text-center text-xs text-slate-400">
                                        Tidak ada pemberitahuan mendesak saat ini.
                                    </div>
                                @endforelse
                            </div>

                            @if ($currentUser && $notificationFeed['items'] !== [])
                                <div class="pt-1.5 border-t border-slate-100 px-1.5 pb-1">
                                    <form method="POST" action="{{ route('notifications.read') }}" data-notification-read-form>
                                        @csrf
                                        <button
                                            type="submit"
                                            @disabled($notificationFeed['is_marked_read'])
                                            class="w-full py-1.5 px-3 rounded-xl text-[11px] font-bold text-center transition-colors {{ $notificationFeed['is_marked_read'] ? 'bg-slate-100 text-slate-400 opacity-50 cursor-default' : 'bg-[#F8FAFC] hover:bg-slate-100 text-slate-700 cursor-pointer' }}"
                                        >
                                            {{ $notificationFeed['is_marked_read'] ? 'Sudah dibaca' : 'Tandai semua sudah dibaca' }}
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </x-slot:content>
                    </x-ui.dropdown>
                </div>

                <!-- User Identity Capsule: klik untuk membuka menu (Keluar / Masuk) -->
                <x-ui.dropdown align="right" width="w-56">
                    <x-slot:trigger>
                        <div class="flex items-center gap-2.5 pl-1.5 pr-3 py-1 bg-[#F8FAFC] border border-slate-200/70 rounded-full cursor-pointer hover:bg-slate-100 transition-colors shadow-xs">
                            <!-- Avatar with Online Status Indicator -->
                            <div class="relative">
                                <div class="w-7 h-7 rounded-full bg-[#14171F] text-white flex items-center justify-center text-xs font-bold">
                                    {{ $resolvedInitials }}
                                </div>
                                <span class="absolute bottom-0 right-0 w-2 h-2 {{ $currentUser && $currentUser->is_verified ? 'bg-[#10B981]' : 'bg-slate-300' }} rounded-full border border-white"></span>
                            </div>

                            <!-- Name & Role -->
                            <div class="text-left">
                                <div class="text-xs font-bold text-slate-900 leading-tight max-w-[130px] truncate">{{ $resolvedName }}</div>
                                <div class="text-[10px] text-slate-500 font-medium leading-none max-w-[130px] truncate">{{ $resolvedRole }}</div>
                            </div>

                            <!-- Status Badge -->
                            <span class="px-2 py-0.5 text-[10px] font-semibold {{ $resolvedStatusClass }} rounded-full">
                                {{ $resolvedStatus }}
                            </span>

                            <!-- Dropdown Icon -->
                            <svg class="w-3.5 h-3.5 text-slate-400 ml-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/>
                            </svg>
                        </div>
                    </x-slot:trigger>

                    <x-slot:content>
                        @auth
                            <div class="px-3 py-2 border-b border-slate-100 mb-1">
                                <div class="text-[10px] font-semibold text-slate-400 uppercase tracking-wide">Masuk sebagai</div>
                                <div class="text-xs font-bold text-slate-900 truncate">{{ auth()->user()->name }}</div>
                                <div class="text-[11px] text-slate-500 truncate">{{ auth()->user()->email }}</div>
                            </div>

                            @if (auth()->user()->role_enum === 'admin_dinas')
                                <a href="{{ route('admin.schools.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition-colors">
                                    <x-ui.icon name="building" class="w-4 h-4" />
                                    Profil Sekolah
                                </a>
                                <a href="{{ route('admin.regions.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition-colors">
                                    <x-ui.icon name="location" class="w-4 h-4" />
                                    Batas Wilayah
                                </a>
                                <a href="{{ route('admin.categories.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition-colors">
                                    <x-ui.icon name="table" class="w-4 h-4" />
                                    Kategori Fasilitas
                                </a>
                                <a href="{{ route('admin.users.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition-colors">
                                    <x-ui.icon name="shield-check" class="w-4 h-4 text-[#FF5C2A]" />
                                    Tata Kelola Akun &amp; RBAC
                                </a>
                                <a href="{{ route('admin.registrations.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition-colors">
                                    <x-ui.icon name="identification" class="w-4 h-4" />
                                    Persetujuan Registrasi
                                </a>
                            @endif

                            @if (auth()->user()->canPerformFieldAudit())
                                <a href="{{ route('fraud.index') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition-colors">
                                    <x-ui.icon name="warning" class="w-4 h-4 text-[#FF5C2A]" />
                                    Investigasi Dugaan Fraud
                                </a>
                            @endif

                            <a href="{{ route('fraud.create') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition-colors">
                                <x-ui.icon name="document" class="w-4 h-4 text-rose-500" />
                                Laporkan Dugaan Fraud
                            </a>

                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-xl text-red-600 font-semibold hover:bg-red-50 transition-colors">
                                    <x-ui.icon name="logout" class="w-4 h-4" />
                                    Keluar
                                </button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-700 font-semibold hover:bg-slate-50 transition-colors">
                                <x-ui.icon name="user" class="w-4 h-4" />
                                Masuk ke akun
                            </a>
                        @endauth
                    </x-slot:content>
                </x-ui.dropdown>

            </div>
        </div>

    </div>
</header>