{{-- resources/views/auth/login.blade.php --}}
<x-guest-layout>
    

    
    @if (session('error'))
        <div class="mb-4 text-sm font-medium text-red-700 bg-red-50 p-3 rounded-xl border-l-4 border-red-500">
            {{ session('error') }}
        </div>
    @endif

    @if (session('status'))
        <div class="mb-4 text-sm font-medium text-green-700 bg-green-50 p-3 rounded-xl border-l-4 border-green-600">
            {{ session('status') }}
        </div>
    @endif

    @if (session('verification_sent'))
        <div class="mb-4 text-sm font-medium text-blue-700 bg-blue-50 p-3 rounded-xl border-l-4 border-blue-500">
            {{ session('verification_sent') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" id="loginForm">
        @csrf

        <div class="input-group">
            <label class="form-label" for="email">Alamat Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="input-field" placeholder="nama@instituthijau.id">
            @error('email')
                <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="input-group">
            <label class="form-label" for="password">Kata Sandi</label>
            <input id="password" type="password" name="password" required
                   class="input-field" placeholder="masukkan kata sandi">
            @error('password')
                <div class="text-red-600 text-xs mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="flex items-center justify-between mt-3 mb-6">
            <label class="flex items-center cursor-pointer">
                <input type="checkbox" name="remember" class="checkbox-custom">
                <span class="text-sm text-gray-600 ml-2">Ingat saya</span>
            </label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="link-green text-sm">Lupa kata sandi?</a>
            @endif
        </div>

        <button type="submit" class="btn-green">Masuk ke Akun</button>

        <div class="text-center mt-6 pt-4 border-t border-gray-100">
            <p class="text-sm text-gray-600">
                Belum punya akun?
                <a href="{{ route('register') }}" class="link-green font-semibold">Daftar sebagai anggota</a>
            </p>
        </div>
    </form>

    <div class="info-badge mt-5">
        <div class="font-semibold text-sm mb-1">Akses Ekosistem Hijau</div>
        <div class="text-xs leading-relaxed">
            Setelah login, Anda dapat mengakses materi pelatihan, sertifikasi ramah lingkungan, forum diskusi, dan peluang kolaborasi dengan mitra hijau Institut Hijau Indonesia.
        </div>
    </div>

    <div class="mt-3 text-center">
        <p class="text-[11px] text-gray-400">
            Belum menerima email verifikasi? <a href="{{ route('verification.send') }}" class="link-green">Kirim ulang</a>
        </p>
    </div>

    <div class="mt-6">
    <div class="relative mb-6">
        <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-gray-100"></div></div>
        <div class="relative flex justify-center text-sm"><span class="bg-white px-4 text-gray-400">Atau masuk dengan</span></div>
    </div>

<a href="{{ route('auth.google') }}"
   class="flex w-full items-center justify-center gap-3 rounded-2xl border border-gray-200 bg-white p-3 font-semibold text-gray-700 shadow-sm hover:border-green-300 hover:bg-green-50/40 hover:text-gray-900 transition-all duration-200">
    <svg class="w-5 h-5" viewBox="0 0 24 24" aria-hidden="true">
        <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.44a5.51 5.51 0 0 1-2.39 3.61v3h3.87c2.26-2.08 3.57-5.15 3.57-8.64z"/>
        <path fill="#34A853" d="M12 24c3.24 0 5.95-1.07 7.93-2.91l-3.87-3c-1.07.72-2.45 1.15-4.06 1.15-3.12 0-5.77-2.11-6.72-4.95H1.29v3.1A12 12 0 0 0 12 24z"/>
        <path fill="#FBBC05" d="M5.28 14.29A7.2 7.2 0 0 1 4.9 12c0-.79.14-1.56.38-2.29V6.61H1.29A12 12 0 0 0 0 12c0 1.94.46 3.77 1.29 5.39l3.99-3.1z"/>
        <path fill="#EA4335" d="M12 4.76c1.76 0 3.34.61 4.58 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0A12 12 0 0 0 1.29 6.61l3.99 3.1C6.23 6.87 8.88 4.76 12 4.76z"/>
    </svg>
    <span>Masuk dengan Google</span>
</a>
</div>

</x-guest-layout>
