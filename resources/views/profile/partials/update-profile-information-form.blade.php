<section>
    <header class="flex items-start justify-between gap-3">
        <div>
            <h2 class="text-lg font-medium text-gray-900 flex items-center gap-1.5">
                <span>{{ __('Profile Information') }}</span>
                @if($user->isVerifiedAccount())
                    <span title="Akun Resmi Terverifikasi (Centang Biru)" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-600 border border-sky-200">
                        <svg class="w-3.5 h-3.5 text-sky-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M22.5 12.5c0-1.58-.875-2.95-2.148-3.6.154-.435.238-.905.238-1.4 0-2.21-1.71-3.998-3.818-3.998-.47 0-.92.084-1.336.25C14.818 2.415 13.51 1.5 12 1.5s-2.816.917-3.437 2.25c-.415-.165-.866-.25-1.336-.25-2.11 0-3.818 1.79-3.818 4 0 .494.083.964.237 1.4-1.272.65-2.147 2.018-2.147 3.6 0 1.495.782 2.798 1.942 3.486-.02.17-.032.34-.032.514 0 2.21 1.708 4 3.818 4 .47 0 .92-.086 1.335-.25.62 1.334 1.926 2.25 3.437 2.25 1.512 0 2.818-.916 3.437-2.25.415.163.865.248 1.336.248 2.11 0 3.818-1.79 3.818-4 0-.174-.012-.344-.033-.513 1.158-.687 1.943-1.99 1.943-3.484zm-6.616-3.334l-4.334 6.5c-.145.217-.382.334-.625.334-.143 0-.288-.04-.416-.126l-.115-.094-2.415-2.415c-.293-.293-.293-.768 0-1.06s.768-.294 1.06 0l1.77 1.767 3.825-5.74c.23-.345.696-.436 1.04-.207.346.23.44.696.21 1.04z"/>
                        </svg>
                        <span>Terverifikasi</span>
                    </span>
                @endif
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                Perbarui foto profil, nama, dan alamat email akun Anda.
            </p>
        </div>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}">
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <!-- Pengaturan Foto Profil -->
        <div class="flex items-center gap-5 p-4 rounded-2xl bg-slate-50 border border-slate-100">
            <div class="relative shrink-0">
                <div class="w-20 h-20 rounded-full overflow-hidden border-2 border-emerald-200 bg-gradient-to-br from-emerald-600 to-green-700 flex items-center justify-center text-white font-bold text-2xl shadow-sm">
                    @if($user->profile_photo_url)
                        <img id="profile-photo-preview" src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                    @else
                        <img id="profile-photo-preview" src="" alt="{{ $user->name }}" class="w-full h-full object-cover hidden">
                        <span id="profile-photo-initial">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                    @endif
                </div>
                @if($user->isVerifiedAccount())
                    <span title="Centang Biru Resmi" class="absolute -bottom-0.5 -right-0.5 bg-white rounded-full p-0.5 shadow">
                        <svg class="w-5 h-5 text-sky-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                            <path d="M22.5 12.5c0-1.58-.875-2.95-2.148-3.6.154-.435.238-.905.238-1.4 0-2.21-1.71-3.998-3.818-3.998-.47 0-.92.084-1.336.25C14.818 2.415 13.51 1.5 12 1.5s-2.816.917-3.437 2.25c-.415-.165-.866-.25-1.336-.25-2.11 0-3.818 1.79-3.818 4 0 .494.083.964.237 1.4-1.272.65-2.147 2.018-2.147 3.6 0 1.495.782 2.798 1.942 3.486-.02.17-.032.34-.032.514 0 2.21 1.708 4 3.818 4 .47 0 .92-.086 1.335-.25.62 1.334 1.926 2.25 3.437 2.25 1.512 0 2.818-.916 3.437-2.25.415.163.865.248 1.336.248 2.11 0 3.818-1.79 3.818-4 0-.174-.012-.344-.033-.513 1.158-.687 1.943-1.99 1.943-3.484zm-6.616-3.334l-4.334 6.5c-.145.217-.382.334-.625.334-.143 0-.288-.04-.416-.126l-.115-.094-2.415-2.415c-.293-.293-.293-.768 0-1.06s.768-.294 1.06 0l1.77 1.767 3.825-5.74c.23-.345.696-.436 1.04-.207.346.23.44.696.21 1.04z"/>
                        </svg>
                    </span>
                @endif
            </div>
            <div class="flex-1 min-w-0">
                <label for="profile_photo" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-1">
                    Foto Profil
                </label>
                <input id="profile_photo" name="profile_photo" type="file" accept="image/jpeg,image/png,image/jpg,image/webp"
                       onchange="previewAdminPhoto(event)"
                       class="block w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 cursor-pointer">
                <p class="mt-1 text-[11px] text-slate-400">JPG, PNG, atau WEBP maksimal 2 MB. Foto juga otomatis tersinkron ke E-Learning &amp; Portal Alumni.</p>
                <x-input-error class="mt-1" :messages="$errors->get('profile_photo')" />
            </div>
        </div>

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1 block w-full" :value="old('email', $user->email)" required autocomplete="username" />
            @if($user->hasRole('Admin Program'))
                <p class="mt-1 text-[11px] text-emerald-700 font-medium">Email Admin Program wajib menggunakan domain resmi <strong>@instituthijauindonesia.or.id</strong>.</p>
            @endif
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="text-sm mt-2 text-gray-800">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="underline text-sm text-gray-600 hover:text-gray-900 rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                            {{ __('Click here to re-send the verification email.') }}
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p class="mt-2 font-medium text-sm text-green-600">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save') }}</x-primary-button>

            @if (session('status') === 'profile-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-emerald-600 font-semibold"
                >Profil berhasil disimpan.</p>
            @endif
        </div>
    </form>

    <script>
        function previewAdminPhoto(event) {
            const file = event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.getElementById('profile-photo-preview');
                const initial = document.getElementById('profile-photo-initial');
                if (img) {
                    img.src = e.target.result;
                    img.classList.remove('hidden');
                }
                if (initial) {
                    initial.classList.add('hidden');
                }
            };
            reader.readAsDataURL(file);
        }
    </script>
</section>
