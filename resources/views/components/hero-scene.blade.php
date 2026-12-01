{{--
    Adegan hero berlapis (parallax) untuk landing page INKLUSIA.
    Setiap .lp-layer memiliki data-depth; inklusia-motion.js menggerakkannya saat digulir & saat pointer bergerak.
    Tanpa JavaScript adegan tetap tampil utuh (statis).
--}}
<div {{ $attributes->merge(['class' => 'lp-scene']) }} data-parallax-scene role="img"
     aria-label="Ilustrasi tiga anak dengan kebutuhan belajar berbeda tersenyum sambil belajar: satu memakai tablet, satu memakai headphone peredam bising, dan satu memakai alat bantu dengar.">

    {{-- Lapisan 1: langit & matahari --}}
    <div class="lp-layer lp-layer-sky" data-depth="0.15" aria-hidden="true">
        <svg viewBox="0 0 600 640" preserveAspectRatio="xMidYMax slice" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <linearGradient id="lpSky" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0" stop-color="#7CC8FF"/>
                    <stop offset=".55" stop-color="#C9EBFF"/>
                    <stop offset="1" stop-color="#FFF1CC"/>
                </linearGradient>
                <pattern id="lpDots" width="22" height="22" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.6" fill="#141933" opacity=".12"/>
                </pattern>
            </defs>
            <rect width="600" height="640" fill="url(#lpSky)"/>
            <rect width="600" height="640" fill="url(#lpDots)"/>
            <g class="lp-sun" transform="translate(470 150)">
                <g class="lp-spin">
                    @for ($r = 0; $r < 12; $r++)
                        <rect x="-5" y="-92" width="10" height="26" rx="5" fill="#FFD23F" stroke="#141933" stroke-width="3" transform="rotate({{ $r * 30 }})"/>
                    @endfor
                </g>
                <circle r="56" fill="#FFD23F" stroke="#141933" stroke-width="4"/>
                <circle cx="-18" cy="-18" r="14" fill="#fff" opacity=".5"/>
            </g>
        </svg>
    </div>

    {{-- Lapisan 2: awan & pesawat kertas --}}
    <div class="lp-layer" data-depth="0.35" aria-hidden="true">
        <svg viewBox="0 0 600 640" preserveAspectRatio="xMidYMax slice" xmlns="http://www.w3.org/2000/svg" fill="none">
            <g stroke="#141933" stroke-width="4" stroke-linejoin="round">
                <path d="M54 170C40 170 30 160 30 147C30 134 41 124 54 125C58 106 74 96 91 96C110 96 124 110 126 128C139 125 152 135 152 149C152 161 143 170 131 170Z" fill="#fff"/>
                <path d="M270 96C259 96 252 88 252 79C252 69 260 62 270 63C273 49 285 42 298 42C312 42 323 52 325 66C335 64 345 71 345 82C345 90 338 96 330 96Z" fill="#fff"/>
                <path d="M388 290C376 290 368 282 368 272C368 261 377 253 388 254C391 239 404 231 418 231C434 231 446 242 448 258C459 256 470 264 470 276C470 284 462 290 453 290Z" fill="#fff"/>
            </g>
            <path d="M178 230C210 214 236 214 262 228" stroke="#141933" stroke-width="3" stroke-dasharray="4 8" stroke-linecap="round" opacity=".55"/>
            <path d="M262 214L300 228L262 242L270 228Z" fill="#FF7AA8" stroke="#141933" stroke-width="3.5" stroke-linejoin="round"/>
        </svg>
    </div>

    {{-- Lapisan 3: bukit, sekolah, pohon --}}
    <div class="lp-layer" data-depth="0.55" aria-hidden="true">
        <svg viewBox="0 0 600 640" preserveAspectRatio="xMidYMax slice" xmlns="http://www.w3.org/2000/svg" fill="none">
            <path d="M-20 470C60 400 150 380 250 410C340 436 420 380 520 372C570 368 610 380 640 396V660H-20Z" fill="#A8EC9A" stroke="#141933" stroke-width="4"/>
            <g transform="translate(430 300)" stroke="#141933" stroke-width="4" stroke-linejoin="round">
                <path d="M0 80V30L45 0L90 30V80Z" fill="#FF8C61"/>
                <path d="M-8 34L45 -6L98 34" fill="none" stroke-linecap="round"/>
                <rect x="33" y="44" width="24" height="36" rx="10" fill="#FFD23F"/>
                <rect x="10" y="36" width="16" height="16" rx="3" fill="#fff"/>
                <rect x="64" y="36" width="16" height="16" rx="3" fill="#fff"/>
                <path d="M45 -6V-34" stroke-linecap="round"/>
                <path d="M45 -34L68 -26L45 -18Z" fill="#C6F36B"/>
            </g>
            <g stroke="#141933" stroke-width="4">
                <path d="M92 428V470" stroke-linecap="round"/>
                <circle cx="92" cy="410" r="26" fill="#4FBF8B"/>
                <circle cx="84" cy="402" r="8" fill="#fff" opacity=".35" stroke="none"/>
            </g>
            <path d="M-20 540C90 486 190 478 300 500C410 522 500 480 640 470V660H-20Z" fill="#5CCB7A" stroke="#141933" stroke-width="4"/>
        </svg>
    </div>

    {{-- Lapisan 4: anak-anak (karakter semi-realistis) --}}
    <div class="lp-layer lp-layer-kids" data-depth="0.85" aria-hidden="true">
        <svg viewBox="0 0 600 640" preserveAspectRatio="xMidYMax slice" xmlns="http://www.w3.org/2000/svg" fill="none">
            <ellipse cx="300" cy="640" rx="290" ry="40" fill="#141933" opacity=".12"/>
            <g class="lp-kid lp-kid-left"><x-character x="-12" y="318" s="1.12" skin="tan" hair="curly" hair-color="black" outfit="#FFB347" outfit-dark="#E8892B" headphones accent="#7CC8FF" mood="grin" look="2" /></g>
            <g class="lp-kid lp-kid-right"><x-character x="342" y="318" s="1.12" skin="deep" hair="short" hair-color="black" outfit="#B79CFF" outfit-dark="#8B6CFF" hearing accent="#FFD23F" mood="grin" look="-2" /></g>
            <g class="lp-kid lp-kid-center"><x-character x="150" y="262" s="1.3" skin="light" hair="hijab" outfit="#5B8DEF" outfit-dark="#3D63C9" prop="tablet" mood="grin" /></g>
        </svg>
    </div>
</div>
