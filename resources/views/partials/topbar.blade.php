<header class="h-16 bg-white border-b border-[#dce8e5] px-6 flex items-center justify-between">
    <div class="text-sm text-[#58706d]">
        Hasanah One / <span class="font-semibold text-[#0f2422]">@yield('breadcrumb', 'Dashboard')</span>
    </div>

    <div class="flex items-center gap-3">
        <span class="text-xs px-3 py-1.5 rounded-lg border border-[#d5e2df] bg-[#f7faf9] text-[#0f2422]">
            {{ auth()->user()->role ?? 'Internal' }}
        </span>
        <div class="w-9 h-9 rounded-full bg-[#d8ece7] text-[#033835] text-xs font-semibold flex items-center justify-center">
            {{ strtoupper(substr(auth()->user()->name ?? 'HT', 0, 2)) }}
        </div>
    </div>
</header>
