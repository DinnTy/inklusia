<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="INKLUSIA — Inclusive Education Ecosystem. Education Without Barriers.">
<meta name="theme-color" content="#2f5bd3">
<title>@hasSection('title')@yield('title') — @endif{{ config('app.name', 'INKLUSIA') }}</title>
<link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
<link rel="preconnect" href="https://fonts.bunny.net">
<link href="https://fonts.bunny.net/css?family=fredoka:500,600,700|nunito:400,600,700,800|patrick-hand:400|atkinson-hyperlegible:400,700|bricolage-grotesque:500,700,800|instrument-serif:400,400i&display=swap" rel="stylesheet">
@vite(['resources/css/app.css', 'resources/js/app.js'])

{{-- ===== Tampilan "Neo Ceria" (tanpa build ulang; file statis di public/assets/inklusia) ===== --}}
@php
    $ikAsset = function (string $path) {
        $full = public_path($path);
        return asset($path) . (is_file($full) ? '?v=' . filemtime($full) : '');
    };
    // Pustaka animasi: pakai salinan lokal bila tersedia di public/assets/vendor, jika tidak memakai CDN.
    $ikLib = function (string $file, string $cdn) {
        return is_file(public_path('assets/vendor/' . $file)) ? asset('assets/vendor/' . $file) : $cdn;
    };
@endphp
<script>
    // Tandai JS aktif lebih awal + pengaman: judul tidak pernah tersembunyi lebih dari 2,5 detik.
    document.documentElement.classList.add('ik-js');
    setTimeout(function () { document.documentElement.classList.add('ik-failsafe'); }, 2500);
</script>
<link rel="stylesheet" href="{{ $ikAsset('assets/inklusia/css/inklusia-neo.css') }}">
<link rel="preconnect" href="https://cdn.jsdelivr.net" crossorigin>
<script src="{{ $ikLib('gsap.min.js', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/gsap.min.js') }}" defer></script>
<script src="{{ $ikLib('ScrollTrigger.min.js', 'https://cdn.jsdelivr.net/npm/gsap@3.12.5/dist/ScrollTrigger.min.js') }}" defer></script>
<script src="{{ $ikLib('lenis.min.js', 'https://cdn.jsdelivr.net/npm/lenis@1.1.18/dist/lenis.min.js') }}" defer></script>
<script src="{{ $ikLib('motion.js', 'https://cdn.jsdelivr.net/npm/motion@11.18.2/dist/motion.js') }}" defer></script>
<script src="{{ $ikAsset('assets/inklusia/js/inklusia-motion.js') }}" defer></script>
@stack('head')
