<header class="fixed top-0 inset-x-0 z-50 bg-white border-b border-slate-100 shadow-sm" x-data="{ profileMenuOpen: false }">
    <div class="px-4 mx-auto max-w-7xl sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">

            <!-- Kiri: Area Logo Utama & Hamburger Menu HP -->
            <div class="flex items-center">
                <button type="button" 
                        @click="mobileSidebarOpen = !mobileSidebarOpen" 
                        class="lg:hidden p-2 -ml-2 mr-2 text-slate-600 hover:text-emerald-700 hover:bg-slate-100 rounded-xl transition-colors focus:outline-none"
                        aria-label="Buka Menu Navigasi">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
                <a href="{{ route('dashboard') }}" class="flex items-center focus:outline-none">
                    <img src="{{ asset('images/logo.webp') }}" alt="Logo PROGRAM" class="h-14 w-auto object-contain md:h-16">
                </a>
            </div>

            <!-- Kanan (Desktop & Mobile): Switch Mode, Notifikasi & Tombol Profil Premium -->
            <div class="flex items-center gap-2 sm:gap-3">
                <form method="POST" action="{{ route('mode.switch.participant') }}" class="m-0">
                    @csrf
                    <button type="submit"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-600 hover:text-white border border-emerald-200 transition-all shadow-xs"
                            title="Beralih ke tampilan Mode User Biasa (Peserta)">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                        </svg>
                        <span class="hidden sm:inline">Mode User Biasa</span>
                    </button>
                </form>

                @include('components.notification-bell')

                <div class="relative">
                    <button @click="profileMenuOpen = !profileMenuOpen"
                            class="flex items-center space-x-2.5 text-sm font-bold text-slate-700 hover:text-emerald-700 transition-colors focus:outline-none p-1.5 rounded-xl hover:bg-slate-50">

                        <!-- Foto Profil / Lingkaran Inisial Nama -->
                        <div class="flex items-center justify-center w-9 h-9 overflow-hidden text-white rounded-full font-bold shadow-sm bg-gradient-to-br from-emerald-600 to-green-700 text-xs tracking-wider md:w-8 md:h-8 border border-emerald-200">
                            @if(auth()->user()->profile_photo_url)
                                <img src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}" class="w-full h-full object-cover">
                            @else
                                {{ substr(auth()->user()->name, 0, 1) }}
                            @endif
                        </div>

                        <!-- Nama & Centang Biru Resmi -->
                        <span class="hidden sm:inline-flex items-center gap-1 max-w-[175px]">
                            <span class="truncate">{{ auth()->user()->name }}</span>
                            @if(auth()->user()->isVerifiedAccount())
                                <svg class="w-4 h-4 text-sky-500 shrink-0" viewBox="0 0 24 24" fill="currentColor" title="Akun Resmi Terverifikasi" aria-hidden="true">
                                    <path d="M22.5 12.5c0-1.58-.875-2.95-2.148-3.6.154-.435.238-.905.238-1.4 0-2.21-1.71-3.998-3.818-3.998-.47 0-.92.084-1.336.25C14.818 2.415 13.51 1.5 12 1.5s-2.816.917-3.437 2.25c-.415-.165-.866-.25-1.336-.25-2.11 0-3.818 1.79-3.818 4 0 .494.083.964.237 1.4-1.272.65-2.147 2.018-2.147 3.6 0 1.495.782 2.798 1.942 3.486-.02.17-.032.34-.032.514 0 2.21 1.708 4 3.818 4 .47 0 .92-.086 1.335-.25.62 1.334 1.926 2.25 3.437 2.25 1.512 0 2.818-.916 3.437-2.25.415.163.865.248 1.336.248 2.11 0 3.818-1.79 3.818-4 0-.174-.012-.344-.033-.513 1.158-.687 1.943-1.99 1.943-3.484zm-6.616-3.334l-4.334 6.5c-.145.217-.382.334-.625.334-.143 0-.288-.04-.416-.126l-.115-.094-2.415-2.415c-.293-.293-.293-.768 0-1.06s.768-.294 1.06 0l1.77 1.767 3.825-5.74c.23-.345.696-.436 1.04-.207.346.23.44.696.21 1.04z"/>
                                </svg>
                            @endif
                        </span>

                        <!-- Panah Dropdown Hanya Muncul di Desktop -->
                        <svg class="hidden sm:block w-4 h-4 text-slate-400 transition-transform duration-200" :class="{ 'rotate-180 text-emerald-600': profileMenuOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>

                    <!-- ========================================== -->
                    <!-- A. DROPDOWN UTK DESKTOP (Kanan Atas)       -->
                    <!-- ========================================== -->
                    <div x-show="profileMenuOpen"
                         @click.away="profileMenuOpen = false"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95 translate-y-1"
                         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                         x-transition:leave-end="opacity-0 scale-95 translate-y-1"
                         class="hidden sm:block absolute right-0 w-48 py-1.5 mt-2 origin-top-right bg-white border border-slate-100 rounded-xl shadow-xl ring-1 ring-black ring-opacity-5"
                         style="display: none;">

                        <div class="px-4 py-2 border-b border-slate-50">
                            <span class="inline-block px-2 py-0.5 text-[10px] font-extrabold tracking-wider text-emerald-800 bg-emerald-50 rounded-md uppercase">
                                {{ auth()->user()->roles->first()->name ?? 'Peserta' }}
                            </span>
                        </div>

                        <a href="{{ route('profile.edit') }}" class="block px-4 py-2 text-sm text-slate-600 hover:bg-slate-50 hover:text-slate-900 font-medium">
                            Pengaturan Akun
                        </a>

                        <form method="POST" action="{{ route('mode.switch.participant') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-sm text-left text-emerald-700 hover:bg-emerald-50 font-bold">
                                Switch ke User Biasa
                            </button>
                        </form>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="block w-full px-4 py-2 text-sm text-left text-rose-600 hover:bg-rose-50/50 font-bold">
                                Keluar Sistem
                            </button>
                        </form>
                    </div>

                </div>
            </div>

        </div>
    </div>

    <!-- ========================================== -->
    <!-- B. SLIDE-UP SHEET UTK MOBILE (Muncul Dr Bawah)-->
    <!-- ========================================== -->
    <!-- Backdrop Hitam Transparan -->
    <div x-show="profileMenuOpen"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         @click="profileMenuOpen = false"
         class="sm:hidden fixed inset-0 z-40 bg-slate-900/40 backdrop-blur-sm"
         style="display: none;"></div>

    <!-- Panel Menu Geser -->
    <div x-show="profileMenuOpen"
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="translate-y-full"
         x-transition:enter-end="translate-y-0"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="translate-y-0"
         x-transition:leave-end="translate-y-full"
         class="sm:hidden fixed inset-x-0 bottom-0 z-50 bg-white rounded-t-2xl border-t border-slate-100 shadow-2xl px-4 pt-4 pb-8"
         style="display: none;">

        <!-- Handle Bar Kecil di Atas Panel -->
        <div class="w-12 h-1 bg-slate-200 rounded-full mx-auto mb-4"></div>

        <!-- Info Singkat User -->
        <div class="flex items-center space-x-3 p-3 bg-slate-50 rounded-xl mb-4">
            <div class="flex items-center justify-center w-10 h-10 overflow-hidden text-white rounded-full font-bold bg-gradient-to-br from-emerald-600 to-green-700 text-sm shrink-0">
                @if(auth()->user()->profile_photo_url)
                    <img src="{{ auth()->user()->profile_photo_url }}" alt="{{ auth()->user()->name }}" class="w-full h-full object-cover">
                @else
                    {{ substr(auth()->user()->name, 0, 1) }}
                @endif
            </div>
            <div class="truncate">
                <div class="text-sm font-bold text-slate-800 flex items-center gap-1">
                    <span class="truncate">{{ auth()->user()->name }}</span>
                    @if(auth()->user()->isVerifiedAccount())
                        <svg class="w-4 h-4 text-sky-500 shrink-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M22.5 12.5c0-1.58-.875-2.95-2.148-3.6.154-.435.238-.905.238-1.4 0-2.21-1.71-3.998-3.818-3.998-.47 0-.92.084-1.336.25C14.818 2.415 13.51 1.5 12 1.5s-2.816.917-3.437 2.25c-.415-.165-.866-.25-1.336-.25-2.11 0-3.818 1.79-3.818 4 0 .494.083.964.237 1.4-1.272.65-2.147 2.018-2.147 3.6 0 1.495.782 2.798 1.942 3.486-.02.17-.032.34-.032.514 0 2.21 1.708 4 3.818 4 .47 0 .92-.086 1.335-.25.62 1.334 1.926 2.25 3.437 2.25 1.512 0 2.818-.916 3.437-2.25.415.163.865.248 1.336.248 2.11 0 3.818-1.79 3.818-4 0-.174-.012-.344-.033-.513 1.158-.687 1.943-1.99 1.943-3.484zm-6.616-3.334l-4.334 6.5c-.145.217-.382.334-.625.334-.143 0-.288-.04-.416-.126l-.115-.094-2.415-2.415c-.293-.293-.293-.768 0-1.06s.768-.294 1.06 0l1.77 1.767 3.825-5.74c.23-.345.696-.436 1.04-.207.346.23.44.696.21 1.04z"/>
                        </svg>
                    @endif
                </div>
                <div class="text-xs text-slate-400 truncate">{{ auth()->user()->email }}</div>
            </div>
        </div>

        <!-- Opsi Menu -->
        <div class="space-y-1">
            <span class="block px-3 py-1 text-[10px] font-bold tracking-wider text-slate-400 uppercase">
                Peran: {{ auth()->user()->roles->first()->name ?? 'Peserta' }}
            </span>

            <a href="{{ route('profile.edit') }}" class="flex items-center space-x-3 px-3 py-3 text-sm font-semibold text-slate-600 rounded-xl hover:bg-slate-50 active:bg-slate-100">
                <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <span>Pengaturan Akun</span>
            </a>

            <form method="POST" action="{{ route('mode.switch.participant') }}">
                @csrf
                <button type="submit" class="flex w-full items-center space-x-3 px-3 py-3 text-sm font-bold text-emerald-700 rounded-xl hover:bg-emerald-50 active:bg-emerald-100 text-left">
                    <svg class="w-5 h-5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4" />
                    </svg>
                    <span>Switch ke Mode User Biasa</span>
                </button>
            </form>

            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex w-full items-center space-x-3 px-3 py-3 text-sm font-bold text-rose-600 rounded-xl hover:bg-rose-50 active:bg-rose-100 text-left">
                    <svg class="w-5 h-5 text-rose-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                    </svg>
                    <span>Keluar Sistem</span>
                </button>
            </form>
        </div>
    </div>
</header>
