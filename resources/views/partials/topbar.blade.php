@php
    $user = auth()->user();
    $name = $user?->name ?? 'Pengguna';
    $role = $user?->getRoleNames()->first() ?? 'Internal';
    $initials = collect(explode(' ', trim($name)))
        ->filter()
        ->take(2)
        ->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');
@endphp

<header class="h-14 bg-white border-b border-[#dce8e5] px-4 sm:px-6 flex items-center justify-between gap-3">
    <div class="flex items-center gap-2.5 min-w-0">
        <button type="button"
                onclick="toggleSidebar()"
                aria-label="Buka atau tutup menu navigasi"
                class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg border border-[#dce8e5] text-[#0f2422] hover:bg-[#f3f7f6] cursor-pointer shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>

        <nav class="min-w-0 truncate text-sm text-[#6a827f]" aria-label="Breadcrumb">
            <span class="hidden sm:inline">Hasanah One <span class="mx-1.5 text-[#b5c9c5]">/</span></span>
            <span class="font-semibold text-[#0f2422]">@yield('breadcrumb', 'Dashboard')</span>
        </nav>
    </div>

    <details id="userMenu" class="relative shrink-0">
        <summary class="list-none [&::-webkit-details-marker]:hidden flex items-center gap-2.5 rounded-lg py-1 pl-1 pr-2 cursor-pointer hover:bg-[#f3f7f6]">
            <span class="w-8 h-8 rounded-full bg-[#033835] text-white text-xs font-semibold flex items-center justify-center">
                {{ $initials }}
            </span>
            <span class="hidden sm:block text-left leading-tight">
                <span class="block max-w-40 truncate text-sm font-medium text-[#0f2422]">{{ $name }}</span>
                <span class="block text-xs text-[#6a827f]">{{ \Illuminate\Support\Str::headline($role) }}</span>
            </span>
            <svg class="w-4 h-4 text-[#6a827f]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
            </svg>
        </summary>

        <div class="absolute right-0 top-full z-40 mt-2 w-56 rounded-xl border border-[#dce8e5] bg-white p-1.5 shadow-lg">
            <div class="px-3 py-2 border-b border-[#eef4f2] mb-1">
                <p class="truncate text-sm font-medium text-[#0f2422]">{{ $name }}</p>
                <p class="truncate text-xs text-[#6a827f]">{{ $user?->email }}</p>
                @if (strtolower($role) === 'admin')
                    <span class="mt-1.5 inline-block rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Full Access</span>
                @endif
            </div>
            <form method="POST" action="{{ route('logout') }}" onsubmit="return confirm('Yakin ingin logout?')">
                @csrf
                <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm font-medium text-red-600 hover:bg-red-50 cursor-pointer">
                    Logout
                </button>
            </form>
        </div>
    </details>
</header>

<script>
    document.addEventListener('click', (e) => {
        const menu = document.getElementById('userMenu');
        if (menu && !menu.contains(e.target)) menu.open = false;
    });

    function toggleSidebar() {
        const sidebar = document.getElementById('sidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar) return;

        sidebar.classList.toggle('-translate-x-full');
        if (backdrop) backdrop.classList.toggle('hidden');
    }
</script>
