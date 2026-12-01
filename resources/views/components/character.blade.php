{{--
    Karakter semi-realistis INKLUSIA (setengah badan) untuk dipakai di dalam <svg>.
    Kotak lokal 240 x 290. Contoh:
    <x-character x="10" y="40" s=".8" skin="medium" hair="hijab" outfit="#5b8def" prop="tablet" />

    Semua karakter dekoratif: SVG induk sudah aria-hidden / memiliki label sendiri.
--}}
@props([
    'x' => 0,
    'y' => 0,
    's' => 1,
    'skin' => 'light',        // light | medium | tan | deep
    'hair' => 'short',        // short | curly | hijab | bob | bun | long
    'hairColor' => 'brown',   // brown | black | auburn
    'outfit' => '#4f7cff',
    'outfitDark' => null,
    'accent' => '#ffd23f',
    'hijab' => '#ff8fb8',
    'glasses' => false,
    'hearing' => false,
    'headphones' => false,
    'prop' => null,           // book | tablet | null
    'mood' => 'smile',        // smile | grin
    'flip' => false,
    'look' => 0,              // geser pupil (-2..2) agar karakter "melihat" ke arah tertentu
])

@php
    $u = 'ch' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(7));
    $skins = [
        'light'  => ['#FBDCC1', '#F5C6A2', '#E2A27C', '#C27D5A', '#F3958A', '#CC6E64'],
        'medium' => ['#F0C29A', '#E3AA7D', '#C98A5F', '#A1653F', '#E6826D', '#B65A4B'],
        'tan'    => ['#DDA073', '#C98A5C', '#AB6B41', '#83492A', '#D46F57', '#9C4636'],
        'deep'   => ['#A9714B', '#8F5A38', '#744328', '#552C17', '#B4604A', '#7A3326'],
    ];
    [$skHi, $sk, $skSh, $skDeep, $blush, $lip] = $skins[$skin] ?? $skins['light'];
    $hairs = [
        'brown'  => ['#7B5437', '#4A3022', '#2C1B12'],
        'black'  => ['#4C4552', '#25202A', '#110E14'],
        'auburn' => ['#B5673B', '#7C3A1E', '#4E220F'],
    ];
    [$hHi, $hc, $hDk] = $hairs[$hairColor] ?? $hairs['brown'];
    $outfitDark = $outfitDark ?? $outfit;
    $look = (float) $look;
    $transform = "translate($x $y) scale($s)" . ($flip ? ' translate(240 0) scale(-1 1)' : '');
@endphp

<g transform="{{ $transform }}" class="ik-char" fill="none">
    <defs>
        <radialGradient id="{{ $u }}-skin" cx="42%" cy="36%" r="72%">
            <stop offset="0" stop-color="{{ $skHi }}"/>
            <stop offset=".55" stop-color="{{ $sk }}"/>
            <stop offset="1" stop-color="{{ $skSh }}"/>
        </radialGradient>
        <linearGradient id="{{ $u }}-neck" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="{{ $skDeep }}"/>
            <stop offset=".45" stop-color="{{ $skSh }}"/>
            <stop offset="1" stop-color="{{ $sk }}"/>
        </linearGradient>
        <linearGradient id="{{ $u }}-cloth" x1="0" y1="0" x2=".35" y2="1">
            <stop offset="0" stop-color="{{ $outfit }}"/>
            <stop offset="1" stop-color="{{ $outfitDark }}"/>
        </linearGradient>
        <linearGradient id="{{ $u }}-hair" x1=".2" y1="0" x2=".8" y2="1">
            <stop offset="0" stop-color="{{ $hHi }}"/>
            <stop offset=".45" stop-color="{{ $hc }}"/>
            <stop offset="1" stop-color="{{ $hDk }}"/>
        </linearGradient>
        <linearGradient id="{{ $u }}-hijab" x1=".1" y1="0" x2=".9" y2="1">
            <stop offset="0" stop-color="#fff" stop-opacity=".35"/>
            <stop offset=".25" stop-color="{{ $hijab }}" stop-opacity="1"/>
            <stop offset="1" stop-color="{{ $hijab }}"/>
        </linearGradient>
        <radialGradient id="{{ $u }}-iris" cx="45%" cy="40%" r="60%">
            <stop offset="0" stop-color="#9A6A45"/>
            <stop offset=".6" stop-color="#4E2F1C"/>
            <stop offset="1" stop-color="#1E120B"/>
        </radialGradient>
        <filter id="{{ $u }}-soft" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="3.2"/></filter>
        <filter id="{{ $u }}-softer" x="-30%" y="-30%" width="160%" height="160%"><feGaussianBlur stdDeviation="6"/></filter>
    </defs>

    {{-- Rambut bagian belakang --}}
    @if ($hair === 'long')
        <path d="M62 120C52 68 84 36 120 36C156 36 188 68 178 120C186 170 192 214 178 262L62 262C48 214 54 170 62 120Z" fill="url(#{{ $u }}-hair)"/>
    @elseif ($hair === 'bob')
        <path d="M64 120C58 72 86 40 120 40C154 40 182 72 176 120C180 150 180 178 172 198C150 206 90 206 68 198C60 178 60 150 64 120Z" fill="url(#{{ $u }}-hair)"/>
    @elseif ($hair === 'bun')
        <circle cx="120" cy="36" r="24" fill="url(#{{ $u }}-hair)"/>
        <path d="M104 30C112 22 128 20 138 28" stroke="{{ $hHi }}" stroke-width="3" stroke-linecap="round" opacity=".7"/>
    @elseif ($hair === 'curly')
        @foreach ([[78, 96, 20], [82, 70, 21], [100, 52, 23], [124, 44, 23], [148, 52, 22], [164, 72, 20], [170, 98, 17], [72, 120, 13], [172, 122, 12]] as [$cx, $cy, $r])
            <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $r }}" fill="url(#{{ $u }}-hair)"/>
        @endforeach
    @endif

    {{-- Tubuh & pakaian --}}
    <path d="M22 292C24 234 56 204 102 192C110 202 130 202 138 192C184 204 216 234 218 292Z" fill="url(#{{ $u }}-cloth)"/>
    <path d="M48 236C60 216 80 204 100 198" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".22"/>
    <path d="M70 246C78 262 80 278 78 292M170 246C162 262 160 278 162 292" stroke="#000" stroke-width="3" stroke-linecap="round" opacity=".12"/>

    {{-- Leher dengan bayangan dagu --}}
    <path d="M102 148L102 190C110 201 130 201 138 190L138 148Z" fill="url(#{{ $u }}-neck)"/>
    <path d="M100 192C108 205 132 205 140 192" stroke="{{ $accent }}" stroke-width="7" stroke-linecap="round"/>

    {{-- Kerudung (bagian jatuh) --}}
    @if ($hair === 'hijab')
        <path d="M120 32C171 32 196 72 194 122C192 162 184 190 210 220C188 244 52 244 30 220C56 190 48 162 46 122C44 72 69 32 120 32Z" fill="url(#{{ $u }}-hijab)"/>
        <path d="M58 194C72 212 90 222 112 226M182 194C168 212 150 222 128 226" stroke="#000" stroke-width="3" stroke-linecap="round" opacity=".12"/>
        <path d="M64 92C70 64 92 44 120 42" stroke="#fff" stroke-width="5" stroke-linecap="round" opacity=".3"/>
    @else
        {{-- Telinga --}}
        <ellipse cx="72" cy="114" rx="9.5" ry="14" fill="{{ $sk }}"/>
        <ellipse cx="168" cy="114" rx="9.5" ry="14" fill="{{ $skSh }}"/>
        <path d="M70 106C66 112 67 120 72 124M170 106C174 112 173 120 168 124" stroke="{{ $skDeep }}" stroke-width="2" stroke-linecap="round" opacity=".55"/>
    @endif

    {{-- Kepala --}}
    <path d="M120 50C152 50 170 76 169 110C168 142 150 168 120 170C90 168 72 142 71 110C70 76 88 50 120 50Z" fill="url(#{{ $u }}-skin)"/>
    <path d="M150 70C166 90 170 118 160 146C152 160 138 168 120 170C146 158 160 130 158 104C157 88 154 78 150 70Z" fill="{{ $skDeep }}" opacity=".18"/>
    <ellipse cx="104" cy="80" rx="20" ry="11" fill="#fff" opacity=".18" filter="url(#{{ $u }}-soft)"/>

    {{-- Pipi merona --}}
    <ellipse cx="92" cy="134" rx="11" ry="7" fill="{{ $blush }}" opacity=".45" filter="url(#{{ $u }}-soft)"/>
    <ellipse cx="148" cy="134" rx="11" ry="7" fill="{{ $blush }}" opacity=".45" filter="url(#{{ $u }}-soft)"/>

    {{-- Mata --}}
    <g class="ik-blink">
        <path d="M89 114C94 106 108 106 113 114C108 119.5 94 119.5 89 114Z" fill="#fff"/>
        <path d="M127 114C132 106 146 106 151 114C146 119.5 132 119.5 127 114Z" fill="#fff"/>
        <circle cx="{{ 101 + $look }}" cy="113.2" r="5.4" fill="url(#{{ $u }}-iris)"/>
        <circle cx="{{ 139 + $look }}" cy="113.2" r="5.4" fill="url(#{{ $u }}-iris)"/>
        <circle cx="{{ 101 + $look }}" cy="113.4" r="2.5" fill="#120A06"/>
        <circle cx="{{ 139 + $look }}" cy="113.4" r="2.5" fill="#120A06"/>
        <circle cx="{{ 102.9 + $look }}" cy="111.3" r="1.6" fill="#fff"/>
        <circle cx="{{ 140.9 + $look }}" cy="111.3" r="1.6" fill="#fff"/>
        <path d="M88 114C93 104.5 108 104.5 114 113M126 113C132 104.5 147 104.5 152 114" stroke="{{ $hDk }}" stroke-width="2.8" stroke-linecap="round" fill="none"/>
        <path d="M86.5 112L89.5 113.5M153.5 112L150.5 113.5" stroke="{{ $hDk }}" stroke-width="2" stroke-linecap="round"/>
    </g>
    <path d="M93 119C99 122 105 122 110 118.5M130 118.5C135 122 141 122 147 119" stroke="{{ $skDeep }}" stroke-width="1.2" stroke-linecap="round" opacity=".4" fill="none"/>

    {{-- Alis --}}
    <path d="M88 99C95 93.5 105 93 112 96.5M128 96.5C135 93 145 93.5 152 99" stroke="{{ $hc }}" stroke-width="4.2" stroke-linecap="round" fill="none"/>

    {{-- Hidung --}}
    <path d="M120.5 116C119 125 115.5 131 117 134.5C119 137 123.5 137 125.5 134.5" stroke="{{ $skDeep }}" stroke-width="2" stroke-linecap="round" fill="none" opacity=".7"/>
    <ellipse cx="122" cy="125" rx="2" ry="5" fill="#fff" opacity=".28"/>

    {{-- Mulut --}}
    @if ($mood === 'grin')
        <path d="M105 146C111 159 129 159 135 146C127 149.5 113 149.5 105 146Z" fill="#7A2E2A"/>
        <path d="M109 147.6C115 150.4 125 150.4 131 147.6L130 150.4C123.5 152.6 116.5 152.6 110 150.4Z" fill="#fff"/>
        <path d="M113 155.4C117.5 157.6 122.5 157.6 127 155.4" stroke="{{ $blush }}" stroke-width="2.2" stroke-linecap="round" opacity=".9"/>
    @else
        <path d="M107 147C113 154.5 127 154.5 133 147" stroke="{{ $lip }}" stroke-width="3.4" stroke-linecap="round" fill="none"/>
        <path d="M105.5 145.5L107.5 147.5M134.5 145.5L132.5 147.5" stroke="{{ $skDeep }}" stroke-width="1.6" stroke-linecap="round" opacity=".5"/>
    @endif

    {{-- Rambut bagian depan / kerudung bingkai wajah --}}
    @switch($hair)
        @case('hijab')
            <path fill-rule="evenodd" d="M120 42C160 42 180 74 179 110C178 148 157 180 120 182C83 180 62 148 61 110C60 74 80 42 120 42ZM120 52C152 52 169 78 168 110C167 142 149 168 120 170C91 168 73 142 72 110C71 78 88 52 120 52Z" fill="{{ $hijab }}"/>
            <path d="M74 94C82 66 102 54 120 54C138 54 158 66 166 94C150 79 136 73 120 73C104 73 90 79 74 94Z" fill="{{ $accent }}"/>
            <path d="M62 112C62 150 84 178 120 182" stroke="#000" stroke-width="2.5" opacity=".1" fill="none"/>
            <circle cx="154" cy="176" r="4.5" fill="{{ $accent }}" stroke="#141933" stroke-width="1.5"/>
            @break
        @case('short')
            <path d="M70 112C63 70 86 40 122 40C157 40 179 66 171 112C168 97 164 86 156 78C149 87 135 91 119 88C103 86 92 81 86 76C78 86 72 98 70 112Z" fill="url(#{{ $u }}-hair)"/>
            <path d="M94 78C103 71 113 69 124 72M130 62C143 60 155 67 161 78M86 64C94 54 106 48 118 47" stroke="{{ $hHi }}" stroke-width="3" stroke-linecap="round" opacity=".7" fill="none"/>
            @break
        @case('curly')
            @foreach ([[92, 74, 13], [108, 66, 14], [126, 64, 14], [143, 70, 13], [156, 80, 10], [82, 84, 10]] as [$cx, $cy, $r])
                <circle cx="{{ $cx }}" cy="{{ $cy }}" r="{{ $r }}" fill="url(#{{ $u }}-hair)"/>
                <path d="M{{ $cx - $r * .5 }} {{ $cy - $r * .2 }}C{{ $cx - $r * .2 }} {{ $cy - $r * .6 }} {{ $cx + $r * .3 }} {{ $cy - $r * .6 }} {{ $cx + $r * .5 }} {{ $cy - $r * .2 }}" stroke="{{ $hHi }}" stroke-width="2.4" stroke-linecap="round" opacity=".75" fill="none"/>
            @endforeach
            @break
        @case('bob')
        @case('long')
            <path d="M70 116C66 74 90 44 124 44C157 44 177 72 170 118C166 92 156 76 140 68C124 84 98 94 76 99C72 104 71 110 70 116Z" fill="url(#{{ $u }}-hair)"/>
            <path d="M98 62C110 54 126 52 140 56M146 70C158 80 164 94 166 108" stroke="{{ $hHi }}" stroke-width="3" stroke-linecap="round" opacity=".7" fill="none"/>
            @break
        @case('bun')
            <path d="M70 114C64 72 88 46 120 46C152 46 176 72 170 114C166 92 158 80 146 72C132 78 108 78 92 72C82 80 74 94 70 114Z" fill="url(#{{ $u }}-hair)"/>
            <path d="M92 60C104 52 118 50 132 52M144 62C154 70 162 82 166 96" stroke="{{ $hHi }}" stroke-width="3" stroke-linecap="round" opacity=".7" fill="none"/>
            @break
    @endswitch

    {{-- Aksesori --}}
    @if ($glasses)
        <g fill="none" stroke="#1E2240" stroke-width="3">
            <rect x="85" y="102.5" width="31" height="22" rx="9" fill="#fff" fill-opacity=".14"/>
            <rect x="124" y="102.5" width="31" height="22" rx="9" fill="#fff" fill-opacity=".14"/>
            <path d="M116 111C118.5 108.5 121.5 108.5 124 111M85 110L74 106M155 110L166 106" stroke-linecap="round"/>
        </g>
        <path d="M90 106L97 104" stroke="#fff" stroke-width="2" stroke-linecap="round" opacity=".8"/>
    @endif
    @if ($hearing)
        <path d="M172 100C183 103 184 122 174 129" stroke="{{ $accent }}" stroke-width="6" stroke-linecap="round" fill="none"/>
        <path d="M172 100C183 103 184 122 174 129" stroke="#141933" stroke-width="1.5" stroke-linecap="round" fill="none" opacity=".5"/>
        <circle cx="172" cy="129" r="3.4" fill="#141933"/>
    @endif
    @if ($headphones)
        <path d="M64 118C58 60 90 30 120 30C150 30 182 60 176 118" stroke="#141933" stroke-width="9" stroke-linecap="round" fill="none"/>
        <path d="M70 92C72 64 92 40 120 37" stroke="#fff" stroke-width="2.5" stroke-linecap="round" fill="none" opacity=".35"/>
        <rect x="55" y="100" width="20" height="36" rx="9" fill="{{ $accent }}" stroke="#141933" stroke-width="3"/>
        <rect x="165" y="100" width="20" height="36" rx="9" fill="{{ $accent }}" stroke="#141933" stroke-width="3"/>
    @endif

    {{-- Benda yang dipegang --}}
    @if ($prop === 'book')
        <g transform="rotate(-4 120 250)">
            <path d="M70 226L120 234L170 226L170 284L120 292L70 284Z" fill="#fff" stroke="#141933" stroke-width="3" stroke-linejoin="round"/>
            <path d="M120 234V292" stroke="#141933" stroke-width="2.5"/>
            <path d="M80 242L110 246M80 252L110 256M80 262L104 265M130 246L160 242M130 256L160 252M130 265L154 262" stroke="#8B93B5" stroke-width="2.4" stroke-linecap="round"/>
            <path d="M66 222L120 230L174 222L174 228L120 236L66 228Z" fill="{{ $accent }}" stroke="#141933" stroke-width="2.5" stroke-linejoin="round"/>
        </g>
        <ellipse cx="66" cy="256" rx="13" ry="17" fill="url(#{{ $u }}-skin)"/>
        <ellipse cx="174" cy="252" rx="13" ry="17" fill="url(#{{ $u }}-skin)"/>
    @elseif ($prop === 'tablet')
        <g transform="rotate(5 120 254)">
            <rect x="76" y="220" width="88" height="64" rx="10" fill="#1E2240" stroke="#141933" stroke-width="3"/>
            <rect x="83" y="227" width="74" height="50" rx="5" fill="#BFE6FF"/>
            <circle cx="100" cy="244" r="8" fill="{{ $accent }}" stroke="#141933" stroke-width="1.8"/>
            <path d="M114 240H148M114 248H140M90 262H150M90 269H132" stroke="#141933" stroke-width="2.6" stroke-linecap="round" opacity=".55"/>
        </g>
        <ellipse cx="72" cy="258" rx="12.5" ry="17" fill="url(#{{ $u }}-skin)"/>
        <ellipse cx="168" cy="262" rx="12.5" ry="17" fill="url(#{{ $u }}-skin)"/>
    @endif
</g>
