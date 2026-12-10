<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Terjadi Kendala') - Institut Hijau Indonesia</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 via-emerald-50/30 to-slate-100 text-slate-800 antialiased flex items-center justify-center p-4 sm:p-6">
    <main class="w-full max-w-xl bg-white rounded-[2rem] border border-slate-200/80 shadow-[0_24px_60px_-20px_rgba(15,23,42,0.14)] overflow-hidden">
        <div class="h-2 w-full @yield('accent_bar', 'bg-gradient-to-r from-emerald-500 via-teal-500 to-emerald-600')"></div>

        <div class="p-6 sm:p-10 text-center space-y-6">
            <div class="mx-auto w-44 h-44 sm:w-52 sm:h-52 flex items-center justify-center rounded-3xl bg-slate-50/80 border border-slate-100 p-4">
                <img src="{{ asset('images/icons/' . trim($__env->yieldContent('icon_file', 'error.webp'))) }}"
                     alt="@yield('title')"
                     width="208"
                     height="208"
                     decoding="async"
                     class="w-full h-full object-contain drop-shadow-sm">
            </div>

            <div class="space-y-2.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-black uppercase tracking-widest @yield('badge_class', 'bg-emerald-50 text-emerald-700 border border-emerald-200')">
                    @yield('code_badge')
                </span>

                <h1 class="text-2xl sm:text-3xl font-black text-slate-900 tracking-tight leading-tight">
                    @yield('headline')
                </h1>

                <p class="text-xs sm:text-sm text-slate-500 leading-relaxed max-w-md mx-auto">
                    @yield('description')
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                @yield('actions')
                <a href="{{ url('/') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold uppercase tracking-wider transition">
                    Kembali ke Beranda
                </a>
            </div>
        </div>

        <div class="px-6 py-3.5 bg-slate-50 border-t border-slate-100 text-[11px] text-slate-400 flex items-center justify-between">
            <span class="font-semibold">Institut Hijau Indonesia</span>
            <span class="font-mono">Ref: {{ now()->format('d/m H:i') }}</span>
        </div>
    </main>
</body>
</html>
