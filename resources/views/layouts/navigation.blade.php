<nav x-data="{ open: false }" @keydown.escape.window="open = false" class="site-nav bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex min-w-0">
                <!-- Logo -->
                <div class="shrink-0 flex items-center gap-2">
                    <a href="{{ route('dashboard') }}" class="shrink-0">
                        <x-application-logo class="block h-10 w-10 rounded-xl object-contain" />
                    </a>
                    <a href="{{ route('dashboard') }}" class="truncate font-bold text-gray-800 dark:text-gray-100">
                        SIREMON
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-2 xl:-my-px xl:ms-6 xl:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Dashboard') }}
                    </x-nav-link>
                    <x-nav-link :href="route('tujuan.index')" :active="request()->routeIs('tujuan.*')">
                        {{ __('Tujuan') }}
                    </x-nav-link>
                    <x-nav-link :href="route('program.index')" :active="request()->routeIs('program.*')">
                        {{ __('Program') }}
                    </x-nav-link>
                    <x-nav-link :href="route('kegiatan.index')" :active="request()->routeIs('kegiatan.*')">
                        {{ __('Kegiatan') }}
                    </x-nav-link>
                    <x-nav-link :href="route('sub-kegiatan.index')" :active="request()->routeIs('sub-kegiatan.*')">
                        {{ __('Subkegiatan') }}
                    </x-nav-link>
                    <x-nav-link :href="route('triwulan.index')" :active="request()->routeIs('triwulan.*')">
                        {{ __('Triwulan') }}
                    </x-nav-link>
                    <x-nav-link :href="route('laporan.index')" :active="request()->routeIs('laporan.*')">
                        {{ __('Laporan') }}
                    </x-nav-link>
                </div>
            </div>

            <div class="hidden xl:flex xl:items-center xl:ms-4 gap-1">
                <!-- Theme Toggle -->
                <button type="button" onclick="toggleTheme()" aria-label="Ganti tema terang atau gelap" title="Mode gelap / terang"
                        class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-300 hover:text-gray-500 dark:hover:text-gray-100 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none transition duration-150 ease-in-out">
                    <svg class="icon-moon h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    <svg class="icon-sun h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.36 6.36l-.7-.7M6.34 6.34l-.7-.7m12.02 0l-.7.7M6.34 17.66l-.7.7M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </button>

                <!-- Settings Dropdown -->
                <x-dropdown align="right" width="48" contentClasses="py-1 bg-white dark:bg-gray-800">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-300 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-100 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        @if (auth()->user()->isAdmin())
                            <x-dropdown-link :href="route('users.index')">Manajemen Pengguna</x-dropdown-link>
                            <x-dropdown-link :href="route('audit.index')">Riwayat Perubahan</x-dropdown-link>
                            <x-dropdown-link :href="route('import.index')">Impor dan Backup</x-dropdown-link>
                        @endif
                        <x-dropdown-link :href="route('notifications.index')">
                            Notifikasi
                            @if (auth()->user()->unreadNotifications()->count() > 0)
                                <span class="ml-1 rounded-full bg-red-600 px-2 py-0.5 text-xs text-white">{{ auth()->user()->unreadNotifications()->count() }}</span>
                            @endif
                        </x-dropdown-link>
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center xl:hidden gap-1">
                <button type="button" onclick="toggleTheme()" aria-label="Ganti tema terang atau gelap" title="Mode gelap / terang"
                        class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-300 hover:text-gray-500 dark:hover:text-gray-100 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none transition duration-150 ease-in-out">
                    <svg class="icon-moon h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
                    </svg>
                    <svg class="icon-sun h-5 w-5 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.36 6.36l-.7-.7M6.34 6.34l-.7-.7m12.02 0l-.7.7M6.34 17.66l-.7.7M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                </button>
                <button type="button" @click="open = ! open" :aria-expanded="open.toString()" aria-controls="mobile-navigation" aria-label="Buka atau tutup menu" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-300 hover:text-gray-500 dark:hover:text-gray-100 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none focus:bg-gray-100 dark:focus:bg-gray-700 focus:text-gray-500 dark:focus:text-gray-100 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div id="mobile-navigation" x-cloak x-show="open" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter-end="opacity-100 translate-y-0" x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 translate-y-0" x-transition:leave-end="opacity-0 -translate-y-2" @click.outside="open = false" class="mobile-nav xl:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Dashboard') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('tujuan.index')" :active="request()->routeIs('tujuan.*')">
                {{ __('Tujuan') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('program.index')" :active="request()->routeIs('program.*')">
                {{ __('Program') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('kegiatan.index')" :active="request()->routeIs('kegiatan.*')">
                {{ __('Kegiatan') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('sub-kegiatan.index')" :active="request()->routeIs('sub-kegiatan.*')">
                {{ __('Subkegiatan') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('triwulan.index')" :active="request()->routeIs('triwulan.*')">
                {{ __('Triwulan') }}
            </x-responsive-nav-link>
            <x-responsive-nav-link :href="route('laporan.index')" :active="request()->routeIs('laporan.*')">
                {{ __('Laporan') }}
            </x-responsive-nav-link>
            @if (auth()->user()->isAdmin())
                <x-responsive-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">Pengguna</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('audit.index')" :active="request()->routeIs('audit.*')">Riwayat Perubahan</x-responsive-nav-link>
                <x-responsive-nav-link :href="route('import.index')" :active="request()->routeIs('import.*')">Impor CSV</x-responsive-nav-link>
                <form method="POST" action="{{ route('backup.download') }}" class="px-3 py-2">
                    @csrf
                    <button class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">Unduh backup database</button>
                </form>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-700">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800 dark:text-gray-200">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500 dark:text-gray-400">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                    Notifikasi
                    @if (auth()->user()->unreadNotifications()->count() > 0)
                        <span class="ml-1 rounded-full bg-red-600 px-2 py-0.5 text-xs text-white">{{ auth()->user()->unreadNotifications()->count() }}</span>
                    @endif
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
