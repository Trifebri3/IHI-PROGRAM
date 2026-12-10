@extends('superadmin.layouts.app')
@section('title', 'Manajemen Alumni Terpusat — Super Admin')

@section('content')
<div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

    {{-- Header --}}
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-md uppercase tracking-wide font-mono">
                Super Admin &bull; Alumni Control Center
            </span>
            <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight mt-2">Manajemen Alumni Keseluruhan</h1>
            <p class="text-sm text-slate-500 mt-1">
                Kelola seluruh alumni resmi (berdasarkan kepemilikan <strong>Piagam Resmi</strong> atau <strong>Verifikasi Disetujui</strong>) lintas seluruh program.
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <form action="{{ route('superadmin.alumni.sync-piagam') }}" method="POST">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    Sync dari Piagam Resmi
                </button>
            </form>
            <a href="{{ route('superadmin.alumni.export') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition">
                Export CSV
            </a>
            <a href="{{ route('adminprogram.alumni.album_studio') }}" class="px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold shadow-sm transition">
                Album Studio
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="p-3.5 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-xs font-semibold">
            {{ session('success') }}
        </div>
    @endif
    @if($errors->any())
        <div class="p-3.5 bg-rose-50 border border-rose-200 text-rose-800 rounded-xl text-xs font-semibold">
            {{ $errors->first() }}
        </div>
    @endif

    {{-- KPI Strip --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Total Alumni Unik</div>
            <div class="text-3xl font-black text-emerald-800 mt-1">{{ number_format($stats['total_alumni']) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pemilik Piagam Resmi</div>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ number_format($stats['total_piagam']) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Pengajuan Verifikasi Pending</div>
            <div class="text-3xl font-black text-amber-600 mt-1">{{ number_format($stats['pending_verifications']) }}</div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 p-5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Program Alumni</div>
            <div class="text-3xl font-black text-slate-900 mt-1">{{ number_format($stats['total_programs']) }}</div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Form Tetapkan Alumni Manual --}}
        <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-4 h-fit">
            <div>
                <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Tetapkan Alumni Manual</h2>
                <p class="text-xs text-slate-500 mt-1">Verifikasi akun peserta menjadi alumni resmi tanpa menunggu pengajuan mandiri.</p>
            </div>
            <form action="{{ route('superadmin.alumni.store-manual') }}" method="POST" class="space-y-3 text-xs">
                @csrf
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Email Akun Terdaftar</label>
                    <input type="email" name="email" required placeholder="nama@email.com"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-600 focus:outline-none">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Program</label>
                    <select name="program_id" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-emerald-600 focus:outline-none">
                        <option value="">-- Pilih Program --</option>
                        @foreach($programs as $prog)
                            <option value="{{ $prog->id }}">{{ $prog->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 mb-1">Catatan Verifikasi (Opsional)</label>
                    <input type="text" name="notes" placeholder="cth: Alumni angkatan perintis"
                           class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:border-emerald-600 focus:outline-none">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-emerald-800 text-white font-bold transition cursor-pointer">
                    Verifikasi &amp; Terbitkan NIA
                </button>
            </form>
        </div>

        {{-- Pengajuan Verifikasi Mandiri --}}
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 p-6 space-y-4">
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">Pengajuan Verifikasi Mandiri</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Persetujuan atau penolakan klaim alumni dari peserta/alumni lama.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 text-xs font-bold">
                    {{ $stats['pending_verifications'] }} Menunggu
                </span>
            </div>

            @if($verificationRequests->isEmpty())
                <div class="p-6 text-center text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
                    Belum ada pengajuan verifikasi alumni mandiri.
                </div>
            @else
                <div class="divide-y divide-slate-100 max-h-80 overflow-y-auto pr-1">
                    @foreach($verificationRequests as $vr)
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-extrabold text-slate-900">{{ $vr->user?->name ?? 'User #' . $vr->user_id }}</span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                        {{ $vr->status === 'pending' ? 'bg-amber-100 text-amber-800' : ($vr->status === 'approved' ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800') }}">
                                        {{ $vr->status }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500">
                                    {{ $vr->user?->email }} &bull;
                                    {{ $vr->alumniProgram?->name ?? $vr->legacy_program_name ?? 'Program IHI' }}
                                    @if($vr->legacy_year) ({{ $vr->legacy_year }}) @endif
                                </div>
                                @if($vr->notes)
                                    <div class="text-[11px] text-slate-600 mt-0.5">{{ $vr->notes }}</div>
                                @endif
                            </div>

                            @if($vr->status === 'pending')
                                <div class="flex items-center gap-1.5 shrink-0">
                                    <form action="{{ route('superadmin.alumni.verifications.process', $vr->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="approve">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 text-white text-[11px] font-bold cursor-pointer">
                                            Setujui
                                        </button>
                                    </form>
                                    <form action="{{ route('superadmin.alumni.verifications.process', $vr->id) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 text-[11px] font-bold cursor-pointer">
                                            Tolak
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- Direktori Seluruh Alumni --}}
    <div class="bg-white rounded-2xl border border-slate-200 p-6 space-y-5">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Direktori Seluruh Alumni Terverifikasi</h2>
                <p class="text-xs text-slate-500">Menampilkan semua alumni lintas program yang memenuhi parameter resmi.</p>
            </div>

            <form method="GET" action="{{ route('superadmin.alumni.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama, email, atau NIA..."
                       class="px-3 py-2 rounded-xl border border-slate-200 focus:border-emerald-600 focus:outline-none">
                <select name="program_id" class="px-3 py-2 rounded-xl border border-slate-200 bg-white">
                    <option value="">Semua Program</option>
                    @foreach($programs as $prog)
                        <option value="{{ $prog->id }}" @selected((string)$programId === (string)$prog->id)>{{ $prog->name }}</option>
                    @endforeach
                </select>
                <select name="year" class="px-3 py-2 rounded-xl border border-slate-200 bg-white">
                    <option value="">Semua Tahun</option>
                    @foreach($years as $yr)
                        <option value="{{ $yr }}" @selected((string)$year === (string)$yr)>{{ $yr }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 text-white font-bold cursor-pointer">Filter</button>
                @if($q || $programId || $year)
                    <a href="{{ route('superadmin.alumni.index') }}" class="px-3 py-2 text-slate-500 hover:text-slate-800 font-semibold">Reset</a>
                @endif
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-[11px] uppercase tracking-wider text-slate-400">
                        <th class="py-3 px-3">Alumni</th>
                        <th class="py-3 px-3">NIA</th>
                        <th class="py-3 px-3">Program</th>
                        <th class="py-3 px-3">Tahun</th>
                        <th class="py-3 px-3">Metode</th>
                        <th class="py-3 px-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($alumniList as $row)
                        <tr class="hover:bg-slate-50/70">
                            <td class="py-3 px-3">
                                <div class="font-bold text-slate-900">{{ $row->user?->name ?? 'User #' . $row->user_id }}</div>
                                <div class="text-[11px] text-slate-500">{{ $row->user?->email }}</div>
                            </td>
                            <td class="py-3 px-3 font-mono font-bold text-emerald-800">
                                {{ $row->user?->alumniProfile?->alumni_number ?? '-' }}
                            </td>
                            <td class="py-3 px-3 font-semibold text-slate-800">
                                {{ $row->alumniProgram?->program?->name ?? $row->alumniProgram?->name ?? '-' }}
                            </td>
                            <td class="py-3 px-3 text-slate-600">{{ $row->alumniProgram?->year ?? '-' }}</td>
                            <td class="py-3 px-3">
                                @php $method = $row->extra_info['method'] ?? 'verified'; @endphp
                                <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[10px] font-bold uppercase">
                                    {{ str_replace('_', ' ', $method) }}
                                </span>
                            </td>
                            <td class="py-3 px-3 text-right">
                                <form action="{{ route('superadmin.alumni.revoke', $row->id) }}" method="POST" onsubmit="return confirm('Cabut status alumni pada program ini?');" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] cursor-pointer">
                                        Cabut
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-10 text-center text-slate-400">
                                Belum ada data alumni terverifikasi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $alumniList->links() }}
        </div>
    </div>

</div>
@endsection
