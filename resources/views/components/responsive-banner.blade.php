@props([
    'path' => null,
    'src' => null,
    'mobileSrc' => null,
    'alt' => '',
    'width' => 1200,
    'height' => 400,
    'sizes' => '(max-width: 768px) 100vw, 1200px',
    'priority' => false,
    'imgClass' => 'w-full h-full object-cover object-center',
])

@php
    if (!empty($path)) {
        $urls = \App\Services\ImageOptimizationService::resolveResponsiveStorageUrls($path);
        $desktopUrl = $urls['desktop'];
        $mobileUrl = $urls['mobile'];
        $fallbackUrl = $urls['fallback'];
    } else {
        $desktopUrl = $src;
        $mobileUrl = $mobileSrc ?: $src;
        $fallbackUrl = $src;
    }

    $loadingAttr = $priority ? 'eager' : 'lazy';
    $fetchPriorityAttr = $priority ? 'high' : 'auto';
@endphp

@if($fallbackUrl)
<picture>
    @if($mobileUrl && str_ends_with(strtolower($mobileUrl), '.webp'))
        <source media="(max-width: 768px)" srcset="{{ $mobileUrl }}" type="image/webp">
    @endif
    @if($desktopUrl && str_ends_with(strtolower($desktopUrl), '.webp'))
        <source srcset="{{ $desktopUrl }}" type="image/webp">
    @endif
    <img src="{{ $desktopUrl ?: $fallbackUrl }}"
         @if($mobileUrl && $desktopUrl && $mobileUrl !== $desktopUrl)
             srcset="{{ $mobileUrl }} 768w, {{ $desktopUrl }} {{ (int) $width }}w"
             sizes="{{ $sizes }}"
         @endif
         alt="{{ $alt }}"
         width="{{ (int) $width }}"
         height="{{ (int) $height }}"
         loading="{{ $loadingAttr }}"
         decoding="async"
         fetchpriority="{{ $fetchPriorityAttr }}"
         {{ $attributes->merge(['class' => $imgClass]) }}>
</picture>
@endif
