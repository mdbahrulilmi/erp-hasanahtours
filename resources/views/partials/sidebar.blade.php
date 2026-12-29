@php
    $menuGroups = [
        [
            'label' => 'Menu Utama',
            'open_by_default' => true,
            'items' => [
                ['label' => 'Dashboard', 'route' => 'dashboard', 'icon' => 'grid'],
                ['label' => 'Pusat Tugas', 'route' => 'tasks.index', 'icon' => 'list'],
            ],
        ],
        [
            'label' => 'Produk & Keberangkatan',
            'open_by_default' => false,
            'items' => [
                ['label' => 'Pengajuan Produk', 'route' => 'products.proposals.index', 'icon' => 'doc-plus'],
                ['label' => 'Hitung HPP', 'route' => 'products.hpp.index', 'icon' => 'calculator'],
                ['label' => 'Persetujuan Product', 'route' => 'products.approvals.index', 'icon' => 'shield-check'],
                ['label' => 'Katalog Paket', 'route' => 'products.catalog.index', 'icon' => 'box'],
                ['label' => 'Keberangkatan', 'route' => 'products.departures.index', 'icon' => 'plane'],
            ],
        ],
        [
            'label' => 'Penjualan & Jamaah',
            'open_by_default' => false,
            'items' => [
                ['label' => 'Booking', 'route' => 'customers.bookings.index', 'icon' => 'ticket'],
                ['label' => 'Database Jamaah', 'route' => 'customers.jamaahs.index', 'icon' => 'users'],
            ],
        ],
        [
            'label' => 'Keuangan',
            'open_by_default' => false,
            'items' => [
                ['label' => 'Pembayaran', 'route' => 'finances.payments.index', 'icon' => 'wallet'],
                ['label' => 'Konfirmasi Pembayaran', 'route' => 'finances.verification.index', 'icon' => 'circle-check'],
            ],
        ],
        [
            'label' => 'Layanan & Operasional',
            'open_by_default' => false,
            'items' => [
                ['label' => 'Administrasi Dokumen', 'route' => 'ops.documents', 'icon' => 'doc'],
                ['label' => 'Operasional Keberangkatan', 'route' => 'ops.departures', 'icon' => 'sliders'],
                ['label' => 'Dashboard Saudi', 'route' => 'saudi.dashboard', 'icon' => 'grid'],
                ['label' => 'Keberangkatan Saudi', 'route' => 'saudi.departures', 'icon' => 'plane'],
                ['label' => 'Database Jamaah Saudi', 'route' => 'saudi.pilgrims', 'icon' => 'users'],
                ['label' => 'Airport Operations', 'route' => 'saudi.airport', 'icon' => 'bolt'],
                ['label' => 'Rooming & Hotel', 'route' => 'saudi.rooming', 'icon' => 'hotel'],
                ['label' => 'Persiapan Tour Leader', 'route' => 'saudi.tour-leaders', 'icon' => 'check-box'],
                ['label' => 'Baggage Tracking', 'route' => 'saudi.baggage', 'icon' => 'luggage'],
                ['label' => 'Attendance', 'route' => 'saudi.attendance', 'icon' => 'check'],
                ['label' => 'Transportation', 'route' => 'saudi.transport', 'icon' => 'bus'],
                ['label' => 'Itinerary & Activity', 'route' => 'saudi.itinerary', 'icon' => 'clock'],
                ['label' => 'Health & Incident', 'route' => 'saudi.health', 'icon' => 'heart-pulse'],
                ['label' => 'Communication Center', 'route' => 'saudi.comms', 'icon' => 'message'],
                ['label' => 'Reports & Analytics', 'route' => 'saudi.reports', 'icon' => 'bars'],
                ['label' => 'Sync Center', 'route' => 'saudi.sync', 'icon' => 'sync'],
            ],
        ],
        [
            'label' => 'Pengendalian',
            'open_by_default' => false,
            'items' => [
                ['label' => 'Laporan & Analitik', 'route' => 'director.reports', 'icon' => 'bars'],
                // ['label' => 'Pengaturan Akses', 'route' => 'director.access', 'icon' => 'key'],
            ],
        ],
        [
            'label' => 'Master Data',
            'open_by_default' => false,
            'items' => [
                ['label' => 'Tipe Paket', 'route' => 'master.package-types.index', 'icon' => 'box'],
                ['label' => 'Airlines', 'route' => 'master.airlines.index', 'icon' => 'plane'],
                ['label' => 'Negara', 'route' => 'master.countries.index', 'icon' => 'globe'],
                ['label' => 'Kota', 'route' => 'master.cities.index', 'icon' => 'map-pin'],
                ['label' => 'Keberangkatan', 'route' => 'master.departures.index', 'icon' => 'map'],
                ['label' => 'Tujuan', 'route' => 'master.destinations.index', 'icon' => 'map'],
                ['label' => 'Hotel', 'route' => 'master.hotels.index', 'icon' => 'hotel'],
                ['label' => 'Komponen Hpp', 'route' => 'master.hpps.index', 'icon' => 'hpp'],
            ],
        ],
        [
            'label' => 'Settings',
            'open_by_default' => false,
            'items' => [
                ['label' => 'User', 'route' => 'settings.users.index', 'icon' => 'user-cog'],
                ['label' => 'Akses & Role', 'route' => 'settings.access.index', 'icon' => 'key'],
                // ['label' => 'Pengaturan Perusahaan', 'route' => 'settings.company', 'icon' => 'gear'],
                // ['label' => 'Integrasi & API', 'route' => 'settings.integrations', 'icon' => 'plug'],
                // ['label' => 'Audit Log', 'route' => 'settings.audit', 'icon' => 'history'],
            ],
        ],
    ];

    $resolveUrl = fn (string $route) => \Illuminate\Support\Facades\Route::has($route) ? route($route) : '#';
    $isActive = function (string $route) {
        if ($route === 'products.proposals.index') {
            return request()->routeIs('products.proposals.*');
        }

        return request()->routeIs($route) || request()->routeIs($route . '.*');
    };
@endphp

<div id="sidebarOverlay"
    class="fixed inset-0 z-40 bg-black/50 opacity-0 invisible transition-opacity duration-300 lg:hidden">
</div>

<aside id="appSidebar"
    class="fixed inset-y-0 left-0 z-50 w-72 max-w-[85vw] h-dvh bg-[#033835] text-white flex flex-col select-none
    -translate-x-full transition-transform duration-300 ease-in-out
    lg:sticky lg:top-0 lg:translate-x-0 lg:w-64 lg:max-w-none lg:h-screen lg:shrink-0">
    <div class="px-4 py-3.5 border-b border-white/10 flex items-center gap-3 shrink-0">
        <div class="w-9 h-9 rounded-lg bg-[#f59e0b] text-white font-bold flex items-center justify-center shrink-0">H</div>
        <div class="min-w-0">
            <p class="text-xs font-bold tracking-wider uppercase truncate">Hasanah One</p>
            <p class="text-[10px] tracking-widest uppercase text-teal-200/75 truncate">Tour &amp; Travel ERP</p>
        </div>
    </div>

    <div class="px-3 pt-2.5 pb-1.5 flex items-center gap-1.5 shrink-0">
        <input
            id="sidebarSearch"
            type="text"
            placeholder="Cari menu..."
            class="w-full rounded-md bg-white/10 border border-white/10 px-2.5 py-1.5 text-xs text-white placeholder:text-teal-200/60 focus:outline-none focus:border-[#f59e0b]"
        >
        <button
            type="button"
            id="toggleAllGroups"
            title="Tutup / Buka semua grup"
            class="px-2 py-1.5 rounded-md bg-white/10 hover:bg-white/15 text-[11px] text-teal-100 shrink-0 transition"
        >
            Tutup
        </button>
    </div>

    <nav id="sidebarNav" class="flex-1 overflow-y-auto px-2.5 py-2 space-y-1.5 [scrollbar-width:thin] [scrollbar-color:rgba(255,255,255,0.2)_transparent]">
        @foreach ($menuGroups as $group)
            @php
                $groupActive = collect($group['items'])->contains(fn ($item) => $isActive($item['route']));
                $isOpen = $group['open_by_default'] || $groupActive;
            @endphp
            <div class="menu-group" data-open="{{ $isOpen ? '1' : '0' }}">
                <button
                    type="button"
                    class="group-toggle w-full flex items-center justify-between px-2 py-1 text-[10px] font-semibold tracking-widest uppercase text-teal-200/70 hover:text-white transition"
                >
                    <span>{{ $group['label'] }}</span>
                    <svg class="group-chevron w-3.5 h-3.5 transition-transform {{ $isOpen ? 'rotate-0' : '-rotate-90' }}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19 9-7 7-7-7"/>
                    </svg>
                </button>

                <div class="group-items mt-0.5 space-y-0.5 {{ $isOpen ? '' : 'hidden' }}">
                    @foreach ($group['items'] as $item)
                        @php $active = $isActive($item['route']); @endphp
                        <a
                            href="{{ $resolveUrl($item['route']) }}"
                            data-label="{{ strtolower($item['label']) }}"
                            class="menu-link relative flex items-center gap-2.5 px-2.5 py-1.5 rounded-lg text-[13px] transition {{ $active ? 'bg-white/12 text-white font-medium' : 'text-teal-100/80 hover:bg-white/8 hover:text-white' }}"
                        >
                            @if ($active)
                                <span class="absolute left-0 top-1.5 bottom-1.5 w-1 rounded-r bg-[#f59e0b]"></span>
                            @endif

                            <svg class="w-4 h-4 shrink-0 opacity-90" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24">
                                @switch($item['icon'])
                                    @case('grid')
                                        <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
                                        @break
                                    @case('list')
                                        <path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/>
                                        @break
                                    @case('doc-plus')
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M12 11v6M9 14h6"/>
                                        @break
                                    @case('calculator')
                                        <rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h8M8 10h.01M12 10h.01M16 10h.01M8 14h.01M12 14h.01M16 14h.01M8 18h.01M12 18h.01M16 18h.01"/>
                                        @break
                                    @case('box')
                                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="m3.3 7 8.7 5 8.7-5M12 22V12"/>
                                        @break
                                    @case('plane')
                                        <path d="M17.8 19.2 16 11l3.5-3.5C21 6 21.5 4 21 3c-1-.5-3 0-4.5 1.5L13 8 4.8 6.2c-.5-.1-.9.1-1.1.5l-.3.5c-.2.5-.1 1 .3 1.3L9 12l-2 3H4l-1 1 3 2 2 3 1-1v-3l3-2 3.5 5.3c.3.4.8.5 1.3.3l.5-.2c.4-.3.6-.7.5-1.2z"/>
                                        @break
                                    @case('ticket')
                                        <path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/><path d="M13 5v2M13 17v2M13 11v2"/>
                                        @break
                                    @case('users')
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>
                                        @break
                                    @case('dollar')
                                        <path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>
                                        @break
                                    @case('swap')
                                        <path d="m16 3 4 4-4 4M20 7H4M8 21l-4-4 4-4M4 17h16"/>
                                        @break
                                    @case('doc')
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>
                                        @break
                                    @case('sliders')
                                        <path d="M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M2 14h4M10 8h4M18 16h4"/>
                                        @break
                                    @case('bolt')
                                        <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8z"/>
                                        @break
                                    @case('hotel')
                                        <path d="M3 21h18M5 21V7l8-4v18M19 21V11l-6-4M9 9v.01M9 12v.01M9 15v.01M9 18v.01"/>
                                        @break
                                    @case('check-box')
                                        <path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>
                                        @break
                                    @case('luggage')
                                        <path d="M6 20h12a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2z"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M8 11v5M16 11v5"/>
                                        @break
                                    @case('check')
                                        <path d="M20 6 9 17l-5-5"/>
                                        @break
                                    @case('bus')
                                        <path d="M8 6v6M16 6v6M2 12h20M7 18h.01M17 18h.01"/><rect x="4" y="3" width="16" height="16" rx="2"/><path d="M6 19v2M18 19v2"/>
                                        @break
                                    @case('clock')
                                        <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
                                        @break
                                    @case('heart-pulse')
                                        <path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/><path d="M3.22 12H9.5l.5-1 2 4.5 2-7 1.5 3.5h5.27"/>
                                        @break
                                    @case('message')
                                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                                        @break
                                    @case('bars')
                                        <path d="M12 20V10M18 20V4M6 20v-4"/>
                                        @break
                                    @case('sync')
                                        <path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/>
                                        @break
                                    @case('building')
                                        <rect x="4" y="2" width="16" height="20" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>
                                        @break
                                    @case('database')
                                        <ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>
                                        @break
                                    @case('shield-check')
                                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10"/><path d="m9 12 2 2 4-4"/>
                                        @break
                                    @case('key')
                                        <circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>
                                        @break
                                    @case('user-cog')
                                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><circle cx="19" cy="11" r="2"/><path d="m19 8.5.4.8.9.2-.6.6.1.9-.8-.4-.8.4.1-.9-.6-.6.9-.2z"/>
                                        @break
                                    @case('gear')
                                        <circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/>
                                        @break
                                    @case('plug')
                                        <path d="M12 22v-5M9 8V2M15 8V2M7 13h10a2 2 0 0 0 2-2V8H5v3a2 2 0 0 0 2 2zm5 4a5 5 0 0 0 5-5H7a5 5 0 0 0 5 5z"/>
                                        @break
                                    @case('history')
                                        <path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5M12 7v5l4 2"/>
                                        @break
                                    @case('globe')
                                        <circle cx="12" cy="12" r="10"/><path d="M2 12h20M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>
                                        @break
                                    @case('map-pin')
                                        <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>
                                        @break
                                    @case('map')
                                        <path d="M14.106 5.553a2 2 0 0 0 1.788 0l3.659-1.83A1 1 0 0 1 21 4.619v12.764a1 1 0 0 1-.553.894l-4.553 2.277a2 2 0 0 1-1.788 0l-4.212-2.106a2 2 0 0 0-1.788 0l-3.659 1.83A1 1 0 0 1 3 19.381V6.618a1 1 0 0 1 .553-.894l4.553-2.277a2 2 0 0 1 1.788 0z"/><path d="M15 5.764v15M9 3.236v15"/>
                                        @break
                                    @case('hpp')
                                        <path d="M6 2h12a2 2 0 0 1 2 2v16a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2zM8 6h8M16 14v4M16 10h.01M12 10h.01M8 10h.01M12 14h.01M8 14h.01M12 18h.01M8 18h.01"/>
                                        @break
                                    @case('wallet')
                                        <rect x="3" y="5" width="18" height="14" rx="2"/>
                                        <path d="M3 8h18"/>
                                        <path d="M16 14h2"/>
                                        @break

                                    @case('circle-check')
                                        <circle cx="12" cy="12" r="10"/>
                                        <path d="m8 12 2.5 2.5L16 9"/>
                                        @break
                                    @default
                                        <circle cx="12" cy="12" r="3"/>
                                @endswitch
                            </svg>

                            <span class="truncate">{{ $item['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        @endforeach
    </nav>

    <div class="px-4 py-2.5 border-t border-white/10 text-[10px] leading-tight text-teal-200/70 shrink-0">
        <p class="font-medium text-teal-100/90 truncate">PT Hasanah Asyesa Internasional</p>
        <p class="truncate">Integrated Hajj &amp; Umrah Management</p>
    </div>
</aside>

<script>
(() => {
    const sidebar = document.getElementById('appSidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const openBtn = document.getElementById('openSidebar');
    const closeBtn = document.getElementById('closeSidebar');
    const searchInput = document.getElementById('sidebarSearch');
    const toggleAllBtn = document.getElementById('toggleAllGroups');
    const groups = Array.from(document.querySelectorAll('#sidebarNav .menu-group'));

    const isMobile = () => window.innerWidth < 1024;

    const openSidebar = () => {
        sidebar.classList.remove('-translate-x-full');
        overlay.classList.remove('opacity-0', 'invisible');
        document.body.classList.add('overflow-hidden');
    };

    const closeSidebar = () => {
        sidebar.classList.add('-translate-x-full');
        overlay.classList.add('opacity-0', 'invisible');
        document.body.classList.remove('overflow-hidden');
    };

    openBtn?.addEventListener('click', openSidebar);
    closeBtn?.addEventListener('click', closeSidebar);
    overlay?.addEventListener('click', closeSidebar);

    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') closeSidebar();
    });

    window.addEventListener('resize', () => {
        if (!isMobile()) {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.add('opacity-0', 'invisible');
            document.body.classList.remove('overflow-hidden');
        } else {
            sidebar.classList.add('-translate-x-full');
        }
    });

    const setGroupOpen = (group, open) => {
        const items = group.querySelector('.group-items');
        const chevron = group.querySelector('.group-chevron');

        group.dataset.open = open ? '1' : '0';
        items.classList.toggle('hidden', !open);
        chevron.classList.toggle('-rotate-90', !open);
    };

    groups.forEach(group => {
        group.querySelector('.group-toggle')?.addEventListener('click', () => {
            setGroupOpen(group, group.dataset.open !== '1');
        });
    });

    toggleAllBtn?.addEventListener('click', () => {
        const anyOpen = groups.some(g => g.dataset.open === '1');

        groups.forEach(group => setGroupOpen(group, !anyOpen));

        toggleAllBtn.textContent = anyOpen ? 'Buka' : 'Tutup';
    });

    searchInput?.addEventListener('input', e => {
        const q = e.target.value.trim().toLowerCase();

        groups.forEach(group => {
            const links = Array.from(group.querySelectorAll('.menu-link'));
            let visibleCount = 0;

            links.forEach(link => {
                const match = !q || link.dataset.label.includes(q);

                link.classList.toggle('hidden', !match);

                if (match) visibleCount++;
            });

            group.classList.toggle('hidden', visibleCount === 0);

            if (q) setGroupOpen(group, visibleCount > 0);
        });
    });

    document.querySelectorAll('#sidebarNav .menu-link').forEach(link => {
        link.addEventListener('click', () => {
            if (isMobile()) closeSidebar();
        });
    });
})();
</script>
