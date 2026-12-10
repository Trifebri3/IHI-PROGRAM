@php
    // Deteksi Layout Otomatis Berdasarkan Role (hormati Mode User Biasa bila sedang aktif)
    $layout = 'pesertabiasa.layouts.app';
    if (!session('view_as_participant')) {
        if (auth()->user()->hasRole('Super Admin')) {
            $layout = 'superadmin.layouts.app';
        } elseif (auth()->user()->hasRole('Admin Program')) {
            $layout = 'adminprogram.layouts.app';
        }
    }
@endphp

@extends($layout)

@section('content')
<div class="max-w-4xl mx-auto p-4 py-8">

    <!-- Header -->
    <div class="mb-8">
        <h1 class="text-2xl font-black text-slate-900">Identitas Pengguna</h1>
        <p class="text-sm text-slate-500">Kelola informasi profil, alamat, dan data pribadi Anda.</p>
    </div>

    <!-- Notifikasi -->
    @if(session('success'))
        <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 text-sm font-bold shadow-sm rounded-r-xl">
            {{ session('success') }}
        </div>
    @endif
    @if(session('success_password'))
        <div class="mb-6 p-4 bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 text-sm font-bold shadow-sm rounded-r-xl">
            {{ session('success_password') }}
        </div>
    @endif
    @if(session('warning'))
        <div class="mb-6 p-4 bg-amber-50 border-l-4 border-amber-500 text-amber-700 text-sm font-bold shadow-sm rounded-r-xl">
            {{ session('warning') }}
        </div>
    @endif
    @if(session('error'))
        <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-700 text-sm font-bold shadow-sm rounded-r-xl">
            {{ session('error') }}
        </div>
    @endif
    @if($errors->any())
        <div class="mb-6 p-4 bg-rose-50 border-l-4 border-rose-500 text-rose-700 text-sm shadow-sm rounded-r-xl">
            <p class="font-bold mb-1">Perhatian: Terjadi kesalahan pengisian formulir</p>
            <ul class="list-disc list-inside text-xs space-y-0.5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="{{ route('identitas.update') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
        @csrf
        @method('PUT')

        <!-- Bagian 1: Akun & Foto -->
        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <h2 class="text-sm font-black text-slate-800 mb-6 uppercase tracking-wider">Informasi Akun</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="flex flex-col items-center">
                    <div class="w-32 h-32 rounded-full overflow-hidden bg-slate-200 border-4 border-white shadow-md mb-3 flex items-center justify-center">
                        @if($user->profile_photo_url)
                            <img id="identitas-photo-preview" src="{{ $user->profile_photo_url }}" alt="{{ $user->name }}" class="w-full h-full object-cover">
                            <span id="identitas-photo-initial" class="hidden font-bold text-2xl text-slate-400 uppercase">{{ substr($user->name, 0, 2) }}</span>
                        @else
                            <img id="identitas-photo-preview" src="" alt="{{ $user->name }}" class="hidden w-full h-full object-cover">
                            <span id="identitas-photo-initial" class="font-bold text-2xl text-slate-400 uppercase">{{ substr($user->name, 0, 2) }}</span>
                        @endif
                    </div>
                    <input type="file" name="profile_photo" id="profile_photo" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                           onchange="handleProfilePhotoSelect(event, 'identitas-photo-preview', 'identitas-photo-initial')"
                           class="hidden">
                    <label for="profile_photo" class="cursor-pointer text-[11px] font-bold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border border-emerald-200/60 px-3.5 py-1.5 rounded-lg transition">
                        Ganti &amp; Crop Foto
                    </label>
                    <span class="text-[10px] text-slate-400 mt-1">JPG/PNG/WEBP maks 2MB</span>
                </div>
                <div class="md:col-span-2 space-y-4">
                    <div>
                        <label class="block text-[11px] font-bold text-slate-500 uppercase">Nama</label>
                        <input type="text" name="name" value="{{ $user->name }}" class="w-full p-2 border rounded-xl text-sm">
                    </div>
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="block text-[11px] font-bold text-slate-500 uppercase">Email</label>
                            @if($user->google_id)
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    Terhubung dengan Google
                                </span>
                            @endif
                        </div>
                        <input type="email" name="email" value="{{ $user->email }}" class="w-full p-2 border rounded-xl text-sm">
                    </div>
                </div>
            </div>
        </div>

        <!-- Bagian 2: Alamat (Sinkron ke Tabel Alamat) -->
        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <h2 class="text-sm font-black text-slate-800 mb-6 uppercase tracking-wider">Data Alamat</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <input type="text" name="negara" placeholder="Negara" value="{{ $address->negara ?? '' }}" class="p-2 border rounded-xl text-sm" required>
                <input type="text" name="provinsi" placeholder="Provinsi" value="{{ $address->provinsi ?? '' }}" class="p-2 border rounded-xl text-sm" required>
                <input type="text" name="kabupaten" placeholder="Kabupaten" value="{{ $address->kabupaten ?? '' }}" class="p-2 border rounded-xl text-sm" required>
                <input type="text" name="kecamatan" placeholder="Kecamatan" value="{{ $address->kecamatan ?? '' }}" class="p-2 border rounded-xl text-sm" required>
                <input type="text" name="desa" placeholder="Desa" value="{{ $address->desa ?? '' }}" class="p-2 border rounded-xl text-sm" required>
                <input type="text" name="kampung" placeholder="Kampung" value="{{ $address->kampung ?? '' }}" class="p-2 border rounded-xl text-sm" required>
                <textarea name="detail_alamat" placeholder="Detail Alamat" class="sm:col-span-2 p-2 border rounded-xl text-sm">{{ $address->detail_alamat ?? '' }}</textarea>
            </div>
        </div>

        <!-- Bagian 3: Biodata Dinamis -->
        <div class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm">
            <h2 class="text-sm font-black text-slate-800 mb-6 uppercase tracking-wider">Informasi Tambahan</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                @foreach($biodataFields as $field)
                    <div class="space-y-1">
                        <label class="block text-[11px] font-bold text-slate-600 uppercase tracking-wide">
                            {{ $field->name }}
                            @if($field->is_required)
                                <span class="text-rose-500 font-extrabold">*</span>
                            @endif
                        </label>

                        @if($field->description)
                            <span class="block text-[10px] text-slate-400 font-semibold mb-1.5">{{ $field->description }}</span>
                        @endif

                        {{-- Render text, number, date inputs --}}
                        @if(in_array($field->type, ['text', 'number', 'date']))
                            <input type="{{ $field->type }}"
                                   name="biodata[{{ $field->id }}]"
                                   value="{{ old('biodata.'.$field->id, $field->user_value) }}"
                                   placeholder="{{ $field->example ? 'Contoh: ' . $field->example : '' }}"
                                   class="w-full p-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50/30 focus:bg-white focus:ring-1 focus:ring-emerald-500 outline-none"
                                   {{ $field->is_required && !$field->user_value ? 'required' : '' }}>

                        {{-- Render dropdown --}}
                        @elseif($field->type === 'select')
                            <select name="biodata[{{ $field->id }}]"
                                    class="w-full p-2.5 border border-slate-200 rounded-xl text-xs bg-slate-50/30 focus:bg-white focus:ring-1 focus:ring-emerald-500 outline-none font-semibold text-slate-700"
                                    {{ $field->is_required && !$field->user_value ? 'required' : '' }}>
                                <option value="">-- Pilih --</option>
                                @if($field->options)
                                    @foreach($field->options as $opt)
                                        <option value="{{ trim($opt) }}" {{ old('biodata.'.$field->id, $field->user_value) == trim($opt) ? 'selected' : '' }}>
                                            {{ trim($opt) }}
                                        </option>
                                    @endforeach
                                @endif
                            </select>

                        {{-- Render file upload --}}
                        @elseif($field->type === 'file')
                            <div class="space-y-1.5">
                                <input type="file"
                                       name="biodata[{{ $field->id }}]"
                                       class="w-full p-2 border border-slate-200 rounded-xl text-xs bg-slate-50/30 focus:bg-white outline-none"
                                       {{ $field->is_required && !$field->user_value ? 'required' : '' }}>
                                @if($field->user_value)
                                    <div class="flex items-center gap-2">
                                        <span class="text-[10px] text-emerald-600 font-bold bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100 flex items-center gap-1">
                                            📄 File Sudah Ada
                                        </span>
                                        <a href="{{ asset('storage/' . $field->user_value) }}" target="_blank" class="text-[10px] font-bold text-slate-600 hover:text-slate-900 underline">
                                            Unduh / Lihat File &rarr;
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endif
                        
                        @error('biodata.'.$field->id)
                            <span class="text-[10px] text-rose-500 font-bold block mt-1">{{ $message }}</span>
                        @enderror
                    </div>
                @endforeach
            </div>
        </div>

        <button type="submit" class="w-full py-3 bg-emerald-600 text-white font-bold rounded-xl text-xs hover:bg-emerald-700">Simpan Perubahan Identitas</button>
    </form>

    <!-- Bagian 4: Password (Form Terpisah) -->
    <div id="keamanan-akun" class="bg-white p-6 rounded-2xl border border-slate-100 shadow-sm mt-8">
        <div class="flex items-center justify-between mb-4">
            <h2 class="text-sm font-black text-slate-800 uppercase tracking-wider">Keamanan Akun</h2>
            @if($user->must_change_password)
                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-extrabold bg-amber-100 text-amber-800">
                    Wajib Ganti Password
                </span>
            @endif
        </div>

        @if($user->must_change_password)
            <div class="mb-5 p-3.5 bg-amber-50/80 border border-amber-200 rounded-xl text-xs text-amber-800 flex items-start gap-2.5">
                <span class="text-base leading-none">⚠️</span>
                <div>
                    <span class="font-bold block">Perbarui Password Baru Anda</span>
                    <p class="mt-0.5 text-amber-700">Untuk keamanan akun Anda, silakan buat password baru di bawah ini (minimal 8 karakter). Anda tidak perlu memasukkan password lama.</p>
                </div>
            </div>
        @endif

        <form action="{{ route('identitas.password') }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')

            @if(!$user->must_change_password)
                <div>
                    <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Password Saat Ini</label>
                    <input type="password" name="current_password" placeholder="Masukkan password saat ini" class="w-full p-2.5 border @error('current_password') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror rounded-xl text-sm outline-none focus:ring-1 focus:ring-slate-900" required>
                    @error('current_password')
                        <span class="text-[11px] text-rose-500 font-bold block mt-1">{{ $message }}</span>
                    @enderror
                </div>
            @endif

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Password Baru</label>
                <input type="password" name="password" placeholder="Minimal 8 karakter" class="w-full p-2.5 border @error('password') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror rounded-xl text-sm outline-none focus:ring-1 focus:ring-slate-900" required>
                @error('password')
                    <span class="text-[11px] text-rose-500 font-bold block mt-1">{{ $message }}</span>
                @enderror
            </div>

            <div>
                <label class="block text-[11px] font-bold text-slate-500 uppercase mb-1">Konfirmasi Password Baru</label>
                <input type="password" name="password_confirmation" placeholder="Ketik ulang password baru" class="w-full p-2.5 border @error('password_confirmation') border-rose-400 bg-rose-50/30 @else border-slate-200 @enderror rounded-xl text-sm outline-none focus:ring-1 focus:ring-slate-900" required>
                @error('password_confirmation')
                    <span class="text-[11px] text-rose-500 font-bold block mt-1">{{ $message }}</span>
                @enderror
            </div>

            <button type="submit" class="w-full py-2.5 bg-slate-900 text-white font-bold rounded-xl text-xs hover:bg-slate-800 transition-colors shadow-sm">
                {{ $user->must_change_password ? 'Simpan Password Baru & Lanjutkan' : 'Perbarui Password' }}
            </button>
        </form>
    </div>
</div>

<x-profile-photo-cropper-modal preview-img-id="identitas-photo-preview" initial-span-id="identitas-photo-initial" />
@endsection
