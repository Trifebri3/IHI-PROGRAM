@extends('pesertabiasa.layouts.app')

@section('header')
<h2 class="font-semibold text-xl text-gray-800 leading-tight">
    Verifikasi Alumni Program Lama
</h2>
@endsection

@section('content')
<div class="py-12">
    <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
        
        <!-- Header / Back button -->
        <div class="flex items-center gap-4 mb-8">
            <a href="{{ route('peserta.alumni.index') }}" class="p-2 bg-white border border-gray-200 text-gray-600 hover:text-gray-900 rounded-xl shadow-sm transition-all">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
            </a>
            <div>
                <h3 class="text-lg font-black text-gray-800">Verifikasi Manual Alumni</h3>
                <p class="text-xs font-semibold text-gray-400">Ajukan bukti kelulusan untuk program kerja IHI terdahulu</p>
            </div>
        </div>

        <!-- Form Card -->
        <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-gray-100 p-6">
                <form method="POST" action="{{ route('peserta.alumni.verify.store') }}" enctype="multipart/form-data" class="space-y-6">
                    @csrf

                    <!-- Program Selection -->
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Pilih Program Yang Pernah Diikuti</label>
                        <select name="program_id" id="legacy_program_select" onchange="toggleLegacyProgramFields(this.value)" required class="w-full text-sm px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:border-emerald-500 transition-colors">
                            <option value="">-- Pilih Program --</option>
                            @foreach($programs as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                            @endforeach
                            <option value="other">Program Lama / Angkatan Terdahulu (Ketik Manual)</option>
                        </select>
                        <p class="text-[11px] text-gray-400 font-semibold mt-1.5">
                            Jika program lama Anda belum ada di daftar, pilih opsi <strong>Program Lama / Angkatan Terdahulu</strong>.
                        </p>
                    </div>

                    <div id="legacy_custom_fields" class="hidden grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 bg-emerald-50/50 rounded-xl border border-emerald-200">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-emerald-900 uppercase mb-1">Nama Program Lama</label>
                            <input type="text" name="legacy_program_name" id="legacy_program_name" placeholder="Cth: Green Leadership Indonesia Batch 1" class="w-full text-sm px-3.5 py-2 rounded-xl border border-emerald-200 bg-white">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-emerald-900 uppercase mb-1">Tahun / Angkatan</label>
                            <input type="text" name="legacy_year" placeholder="Cth: 2023" class="w-full text-sm px-3.5 py-2 rounded-xl border border-emerald-200 bg-white">
                        </div>
                    </div>

                    <!-- Scan Certificate File Upload -->
                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Unggah Bukti Kelulusan / Scan Piagam (Maks 5MB)</label>
                        <input type="file" name="certificate_scan" accept="image/jpeg,image/png,image/jpg,application/pdf" data-max-mb="5" required class="w-full text-sm file:mr-4 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-gray-200 rounded-xl p-1.5 focus:outline-none focus:border-emerald-500 transition-colors">
                        <p class="text-[11px] text-gray-400 font-semibold mt-1.5">
                            Format didukung: JPG, PNG, atau PDF. Pastikan nama lengkap dan keterangan kelulusan terlihat jelas.
                        </p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-gray-500 uppercase tracking-wider mb-2">Catatan Tambahan untuk Admin Program (Opsional)</label>
                        <textarea name="notes" rows="2" placeholder="Cth: Mengikuti kegiatan bersama koordinator wilayah Jawa Barat" class="w-full text-sm px-4 py-2.5 rounded-xl border border-gray-200 focus:outline-none focus:border-emerald-500"></textarea>
                    </div>

                    <!-- Buttons -->
                    <div class="flex justify-end gap-3 pt-4 border-t border-gray-100">
                        <a href="{{ route('peserta.alumni.index') }}" class="px-5 py-2.5 bg-white border border-gray-200 text-gray-700 font-bold rounded-xl text-sm hover:bg-gray-50 transition-colors">
                            Batal
                        </a>
                        <button type="submit" class="px-5 py-2.5 bg-emerald-600 text-white font-bold rounded-xl text-sm hover:bg-emerald-700 transition-colors shadow-md cursor-pointer">
                            Ajukan Verifikasi Berkas
                        </button>
                    </div>
                </form>
        </div>
    </div>
</div>
<script>
    function toggleLegacyProgramFields(val) {
        const box = document.getElementById('legacy_custom_fields');
        const nameInput = document.getElementById('legacy_program_name');
        if (!box || !nameInput) return;
        if (val === 'other') {
            box.classList.remove('hidden');
            nameInput.setAttribute('required', 'required');
        } else {
            box.classList.add('hidden');
            nameInput.removeAttribute('required');
        }
    }
</script>
@endsection
