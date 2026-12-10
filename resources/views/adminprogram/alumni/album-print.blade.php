<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $template->header_title }} - Cetak Album Alumni</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        @page {
            size: {{ $template->paper_size === 'a4_landscape' ? 'A4 landscape' : 'A4 portrait' }};
            margin: 12mm;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: 'Plus Jakarta Sans', Arial, sans-serif;
            background: #e2e8f0;
            color: #0f172a;
        }
        .toolbar {
            position: sticky;
            top: 0;
            z-index: 50;
            background: #0f172a;
            color: #fff;
            padding: 12px 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-print {
            background: #059669;
            color: #fff;
            border: none;
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 800;
            font-size: 12px;
            cursor: pointer;
        }
        .sheet {
            width: {{ $template->paper_size === 'a4_landscape' ? '273mm' : '186mm' }};
            margin: 18px auto;
            background: {{ $template->bg_color }};
            padding: 10mm;
            border-radius: 12px;
            box-shadow: 0 12px 30px rgba(15, 23, 42, 0.14);
            page-break-after: always;
        }
        .sheet:last-child { page-break-after: auto; }
        .sheet-header {
            border-bottom: 3px solid {{ $template->accent_color }};
            padding-bottom: 10px;
            margin-bottom: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .grid {
            display: grid;
            grid-template-columns: repeat({{ max(1, (int) $template->columns) }}, minmax(0, 1fr));
            gap: 12px;
        }
        .card {
            break-inside: avoid;
            padding: 14px;
            text-align: center;
        }
        @media print {
            body { background: transparent; }
            .toolbar { display: none !important; }
            .sheet {
                margin: 0;
                width: 100%;
                box-shadow: none;
                border-radius: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    @php
        $cfg = array_merge(\App\Models\AlumniAlbumTemplate::defaultLayoutConfig(), $template->layout_config ?? []);
        $perPage = max(1, (int) $template->columns * (int) $template->rows_per_page);
        $pages = $alumniList->chunk($perPage);
        $photoRadius = match($cfg['photo_shape'] ?? 'rounded') {
            'circle' => '9999px',
            'square' => '4px',
            default => '14px',
        };
        $cardBorder = match($cfg['card_style'] ?? 'modern') {
            'classic' => "border: 2px solid {$template->accent_color}; background: #ffffff;",
            'minimal' => 'border: 1px dashed #cbd5e1; background: rgba(248, 250, 252, 0.8);',
            default => 'border: 1px solid #e2e8f0; background: #ffffff;',
        };
    @endphp

    <div class="toolbar">
        <div style="font-size: 13px; font-weight: 800;">Pratinjau Cetak Album Alumni ({{ $alumniList->count() }} Alumni)</div>
        <div style="display: flex; gap: 10px;">
            <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    @forelse($pages as $pageIndex => $chunk)
        <div class="sheet">
            <div class="sheet-header">
                <div>
                    <div style="font-size: 18px; font-weight: 800;">{{ $template->header_title }}</div>
                    @if($template->header_subtitle)
                        <div style="font-size: 11px; color: #64748b; margin-top: 2px;">{{ $template->header_subtitle }}</div>
                    @endif
                </div>
                <div style="font-size: 11px; font-weight: 700; color: {{ $template->accent_color }};">
                    Halaman {{ $pageIndex + 1 }}
                </div>
            </div>

            <div class="grid">
                @foreach($chunk as $item)
                    @php
                        $photoUrl = $item->user?->profile_photo_url ?? asset('images/icons/welcome.webp');
                        $nia = $item->user?->alumniProfile?->alumni_number ?? '-';
                        $programText = ($item->alumniProgram?->name ?? '-') . ' (' . ($item->alumniProgram?->year ?? '-') . ')';
                        $predikat = $item->extra_info['predikat'] ?? null;
                        $bio = $item->user?->alumniProfile?->bio;
                    @endphp
                    <div class="card" style="{{ $cardBorder }} border-radius: {{ (int) ($cfg['card_radius'] ?? 20) }}px;">
                        @foreach($cfg['element_order'] ?? ['photo', 'name', 'nia', 'program', 'predikat', 'bio'] as $el)
                            @if($el === 'photo' && !empty($cfg['show_photo']))
                                <img src="{{ $photoUrl }}" alt="{{ $item->user?->name }}" style="width: 68px; height: 68px; object-fit: cover; border-radius: {{ $photoRadius }}; border: 2px solid {{ $template->accent_color }}; margin: 0 auto 8px; display: block;">
                            @elseif($el === 'name')
                                <div style="font-weight: 800; font-size: 14px; color: #0f172a;">{{ $item->user?->name ?? 'Alumni' }}</div>
                            @elseif($el === 'nia' && !empty($cfg['show_nia']))
                                <div style="font-family: monospace; font-size: 11px; font-weight: 700; color: {{ $template->accent_color }}; margin-top: 2px;">{{ $nia }}</div>
                            @elseif($el === 'program' && !empty($cfg['show_program']))
                                <div style="font-size: 11px; font-weight: 600; color: #475569; margin-top: 4px;">{{ $programText }}</div>
                            @elseif($el === 'predikat' && !empty($cfg['show_predikat']) && $predikat)
                                <div style="display: inline-block; margin-top: 6px; padding: 2px 8px; border-radius: 9999px; font-size: 10px; font-weight: 800; background: {{ $template->accent_color }}18; color: {{ $template->accent_color }};">{{ $predikat }}</div>
                            @elseif($el === 'bio' && !empty($cfg['show_bio']) && $bio)
                                <p style="font-size: 10px; color: #64748b; margin: 8px 0 0; line-height: 1.45;">{{ \Illuminate\Support\Str::limit($bio, 95) }}</p>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="sheet" style="text-align: center; padding: 40px;">
            <p style="font-size: 14px; color: #64748b;">Belum ada data alumni terverifikasi untuk dicetak.</p>
        </div>
    @endforelse
</body>
</html>
