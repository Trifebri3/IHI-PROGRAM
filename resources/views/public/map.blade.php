@extends('layouts.public')

@section('content')
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-6">
    
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-2xl border-2 border-slate-100">
        <div>
            <div class="inline-block bg-emerald-50 text-emerald-700 text-[10px] font-bold px-2.5 py-1 rounded-md uppercase tracking-widest mb-1.5">
                Visualisasi Densitas Geografis
            </div>
            <h2 class="text-2xl font-black text-slate-900 tracking-tight">Peta Persebaran Official Peserta</h2>
            <p class="text-xs text-slate-400 mt-0.5">Klik provinsi mana saja untuk masuk dan melihat jumlah serta heatmap persebaran per kabupaten/kota.</p>
        </div>
        
        <div id="program-map-legend" class="flex items-center gap-1.5 bg-slate-50 p-2 rounded-xl text-[10px] font-mono text-slate-600 self-start sm:self-center border border-slate-100">
            <span class="font-sans font-bold text-slate-400">Sedikit</span>
            <span class="w-3 h-3 bg-[#a7f3d0] inline-block rounded-xs"></span>
            <span class="w-3 h-3 bg-[#34d399] inline-block rounded-xs"></span>
            <span class="w-3 h-3 bg-[#059669] inline-block rounded-xs"></span>
            <span class="w-3 h-3 bg-[#047857] inline-block rounded-xs"></span>
            <span class="font-sans font-bold text-slate-500">Banyak</span>
        </div>
    </div>

    <div class="bg-white p-3 rounded-3xl border-2 border-slate-100 shadow-xs relative">
        <div id="map" class="w-full h-[600px] lg:h-[680px] rounded-2xl z-0 bg-slate-900"></div>
    </div>
</div>

@include('public.partials.satellite-heatmap-engine')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        window.initIhiSatelliteMap({
            mapId: 'map',
            dataUrl: "{{ route('public.program.map.data', $programSlug ?? $programId) }}",
            legendContainerId: 'program-map-legend',
            participantLabel: 'Official Peserta',
            theme: 'emerald'
        });
    });
</script>
@endsection