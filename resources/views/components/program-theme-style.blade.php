@php
    $resolvedHex = isset($program)
        ? $program->resolved_theme_color
        : \App\Support\ProgramTheme::sanitize($themeColor ?? null);
    $themePalette = \App\Support\ProgramTheme::palette($resolvedHex);
    $shades = $themePalette['shades'];
    $scopeSelector = $scope ?? ':root';
    $overrideTailwindEmerald = $overrideEmerald ?? true;
@endphp

<style data-program-theme="{{ $resolvedHex }}">
    {{ $scopeSelector }} {
        --prog-50: {{ $shades['50'] }};
        --prog-100: {{ $shades['100'] }};
        --prog-200: {{ $shades['200'] }};
        --prog-300: {{ $shades['300'] }};
        --prog-400: {{ $shades['400'] }};
        --prog-500: {{ $shades['500'] }};
        --prog-600: {{ $shades['600'] }};
        --prog-700: {{ $shades['700'] }};
        --prog-800: {{ $shades['800'] }};
        --prog-900: {{ $shades['900'] }};
        --prog-950: {{ $shades['950'] }};
        --prog-rgb: {{ $themePalette['rgb'] }};
    }

    @if($overrideTailwindEmerald && !$themePalette['is_default'])
    .program-theme-scope .bg-emerald-50,
    .program-theme-scope .bg-emerald-50\/60,
    .program-theme-scope .bg-emerald-50\/50,
    .program-theme-scope .bg-emerald-50\/20,
    .program-theme-scope .bg-emerald-50\/10 { background-color: {{ $shades['50'] }} !important; }
    .program-theme-scope .bg-emerald-100 { background-color: {{ $shades['100'] }} !important; }
    .program-theme-scope .bg-emerald-500 { background-color: {{ $shades['500'] }} !important; }
    .program-theme-scope .bg-emerald-600,
    .program-theme-scope .bg-green-600 { background-color: {{ $shades['600'] }} !important; }
    .program-theme-scope .bg-emerald-700,
    .program-theme-scope .bg-green-700 { background-color: {{ $shades['700'] }} !important; }
    .program-theme-scope .bg-emerald-800,
    .program-theme-scope .bg-green-800 { background-color: {{ $shades['800'] }} !important; }
    .program-theme-scope .bg-emerald-900 { background-color: {{ $shades['900'] }} !important; }

    .program-theme-scope .hover\:bg-emerald-600:hover { background-color: {{ $shades['600'] }} !important; }
    .program-theme-scope .hover\:bg-emerald-700:hover { background-color: {{ $shades['700'] }} !important; }

    .program-theme-scope .from-emerald-600 {
        --tw-gradient-from: {{ $shades['600'] }} var(--tw-gradient-from-position) !important;
        --tw-gradient-to: rgb({{ $themePalette['rgb'] }} / 0) var(--tw-gradient-to-position) !important;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
    }
    .program-theme-scope .from-emerald-700 {
        --tw-gradient-from: {{ $shades['700'] }} var(--tw-gradient-from-position) !important;
        --tw-gradient-to: rgb({{ $themePalette['rgb'] }} / 0) var(--tw-gradient-to-position) !important;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
    }
    .program-theme-scope .from-emerald-800 {
        --tw-gradient-from: {{ $shades['800'] }} var(--tw-gradient-from-position) !important;
        --tw-gradient-to: rgb({{ $themePalette['rgb'] }} / 0) var(--tw-gradient-to-position) !important;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
    }
    .program-theme-scope .to-emerald-700,
    .program-theme-scope .to-green-700 {
        --tw-gradient-to: {{ $shades['700'] }} var(--tw-gradient-to-position) !important;
    }
    .program-theme-scope .to-green-800 {
        --tw-gradient-to: {{ $shades['800'] }} var(--tw-gradient-to-position) !important;
    }
    .program-theme-scope .hover\:from-emerald-700:hover {
        --tw-gradient-from: {{ $shades['700'] }} var(--tw-gradient-from-position) !important;
        --tw-gradient-stops: var(--tw-gradient-from), var(--tw-gradient-to) !important;
    }
    .program-theme-scope .hover\:to-green-800:hover {
        --tw-gradient-to: {{ $shades['800'] }} var(--tw-gradient-to-position) !important;
    }

    .program-theme-scope .text-emerald-400 { color: {{ $shades['400'] }} !important; }
    .program-theme-scope .text-emerald-500 { color: {{ $shades['500'] }} !important; }
    .program-theme-scope .text-emerald-600 { color: {{ $shades['600'] }} !important; }
    .program-theme-scope .text-emerald-700,
    .program-theme-scope .text-green-700 { color: {{ $shades['700'] }} !important; }
    .program-theme-scope .text-emerald-800 { color: {{ $shades['800'] }} !important; }
    .program-theme-scope .text-emerald-900 { color: {{ $shades['900'] }} !important; }
    .program-theme-scope .text-emerald-950 { color: {{ $shades['950'] }} !important; }
    .program-theme-scope .hover\:text-emerald-600:hover { color: {{ $shades['600'] }} !important; }
    .program-theme-scope .hover\:text-emerald-700:hover { color: {{ $shades['700'] }} !important; }

    .program-theme-scope .border-emerald-50 { border-color: {{ $shades['50'] }} !important; }
    .program-theme-scope .border-emerald-100 { border-color: {{ $shades['100'] }} !important; }
    .program-theme-scope .border-emerald-200 { border-color: {{ $shades['200'] }} !important; }
    .program-theme-scope .border-emerald-500 { border-color: {{ $shades['500'] }} !important; }
    .program-theme-scope .border-emerald-600 { border-color: {{ $shades['600'] }} !important; }
    .program-theme-scope .hover\:border-emerald-500:hover { border-color: {{ $shades['500'] }} !important; }
    .program-theme-scope .hover\:border-emerald-600:hover { border-color: {{ $shades['600'] }} !important; }
    .program-theme-scope .ring-emerald-500 { --tw-ring-color: {{ $shades['500'] }} !important; }
    .program-theme-scope .focus\:border-emerald-500:focus,
    .program-theme-scope .focus\:border-emerald-600:focus { border-color: {{ $shades['600'] }} !important; }
    .program-theme-scope .focus\:ring-emerald-500:focus,
    .program-theme-scope .focus\:ring-emerald-600:focus { --tw-ring-color: {{ $shades['500'] }} !important; }
    @endif
</style>
