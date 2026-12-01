
@props([
    'name' => 'mascot',
])

@php
    $name = strtolower($name ?? 'mascot');
@endphp

<svg
    {{ $attributes->merge([
        'xmlns' => 'http://www.w3.org/2000/svg',
        'viewBox' => '0 0 320 240',
        'fill' => 'none',
        'role' => 'img',
        'aria-hidden' => 'true',
    ]) }}
>
    @switch($name)

        {{-- CLOUD --}}
        @case('cloud')
            <path d="M65 150C38 150 25 132 25 111C25 90 42 74 64 74C71 45 95 28 123 28C157 28 181 53 184 84C211 78 237 96 237 122C237 139 222 150 202 150H65Z"
                fill="#DDF3FF"/>
            <path d="M65 150C38 150 25 132 25 111C25 90 42 74 64 74C71 45 95 28 123 28C157 28 181 53 184 84C211 78 237 96 237 122C237 139 222 150 202 150H65Z"
                stroke="#8CCDEB" stroke-width="5" stroke-linejoin="round"/>
            <path d="M75 100C88 88 103 85 117 89" stroke="white" stroke-width="7" stroke-linecap="round"/>
            @break

        {{-- READER --}}
        @case('reader')
            <circle cx="160" cy="105" r="77" fill="#FFF0D9"/>
            <path d="M67 188C75 151 105 137 137 143L160 160L183 143C215 137 245 151 253 188V215H67V188Z" fill="#83C9EA"/>
            <path d="M160 160L137 143L111 151L160 205L209 151L183 143L160 160Z" fill="#FFFFFF"/>
            <path d="M160 160V207" stroke="#75B9D9" stroke-width="3"/>
            <path d="M116 70C116 45 135 34 160 34C185 34 204 45 204 70V112C204 140 185 153 160 153C135 153 116 140 116 112V70Z" fill="#F5C99D"/>
            <path d="M113 81C106 42 128 20 162 20C193 20 211 43 205 83L192 68L180 49C163 67 140 73 113 81Z" fill="#594638"/>
            <circle cx="145" cy="98" r="4" fill="#49382E"/>
            <circle cx="176" cy="98" r="4" fill="#49382E"/>
            <path d="M150 120C157 126 166 126 173 120" stroke="#B86E60" stroke-width="3" stroke-linecap="round"/>
            <path d="M99 174L130 161L160 181L190 161L221 174V215H99V174Z" fill="#FFFFFF"/>
            <path d="M130 161L160 181L190 161" stroke="#F0B85E" stroke-width="4" stroke-linecap="round"/>
            @break

        {{-- FAMILY --}}
        @case('family')
            <circle cx="160" cy="110" r="96" fill="#E7F6FF"/>
            <path d="M37 204C43 171 70 155 103 155C136 155 151 173 160 204H37Z" fill="#78C7E9"/>
            <path d="M160 204C169 173 184 155 217 155C250 155 277 171 283 204H160Z" fill="#F3B96E"/>
            <path d="M104 204C112 174 134 160 160 160C186 160 208 174 216 204H104Z" fill="#A8D9A2"/>
            <circle cx="103" cy="101" r="35" fill="#F2C49C"/>
            <circle cx="217" cy="101" r="35" fill="#E9B88E"/>
            <circle cx="160" cy="130" r="29" fill="#F5C99D"/>
            <path d="M68 91C68 54 91 43 108 48C132 52 142 70 137 91L126 76L116 65C101 81 84 87 68 91Z" fill="#594638"/>
            <path d="M183 89C180 58 201 43 225 49C246 54 254 74 249 94L237 76L222 66C210 80 196 86 183 89Z" fill="#49382E"/>
            <path d="M137 123C134 95 148 83 162 83C181 83 190 101 185 126L176 114L160 105L145 115Z" fill="#594638"/>
            <g fill="#49382E">
                <circle cx="91" cy="105" r="3"/><circle cx="115" cy="105" r="3"/>
                <circle cx="205" cy="105" r="3"/><circle cx="229" cy="105" r="3"/>
                <circle cx="151" cy="132" r="3"/><circle cx="170" cy="132" r="3"/>
            </g>
            <g stroke="#B86E60" stroke-width="3" stroke-linecap="round">
                <path d="M96 120Q103 127 110 120"/>
                <path d="M210 120Q217 127 224 120"/>
                <path d="M153 145Q160 151 168 145"/>
            </g>
            @break

        {{-- PLANE --}}
        @case('plane')
            <path d="M25 118L132 101L211 40C219 34 229 42 224 51L183 105L279 129C290 132 290 145 278 148L174 145L123 199C116 206 104 200 108 190L127 142L29 132C18 131 15 121 25 118Z"
                fill="#F7C76C" stroke="#E9A94A" stroke-width="5" stroke-linejoin="round"/>
            <path d="M129 110L181 104L151 128L127 142" fill="#FFFFFF" opacity=".8"/>
            @break

        {{-- KIDS --}}
        @case('kids')
            <circle cx="160" cy="119" r="104" fill="#FFF2D9"/>
            <path d="M34 210C40 176 67 159 100 159C133 159 151 179 160 210H34Z" fill="#75C5E6"/>
            <path d="M160 210C169 179 187 159 220 159C253 159 280 176 286 210H160Z" fill="#F2B86D"/>
            <circle cx="102" cy="111" r="39" fill="#F4C69E"/>
            <circle cx="218" cy="111" r="39" fill="#E8B68C"/>
            <path d="M63 102C62 66 83 48 108 53C133 57 144 79 137 108L124 88L111 73C96 91 78 98 63 102Z" fill="#594638"/>
            <path d="M180 101C176 67 198 49 224 54C247 59 257 82 252 107L239 88L226 75C211 90 195 97 180 101Z" fill="#49382E"/>
            <circle cx="90" cy="115" r="4" fill="#49382E"/>
            <circle cx="114" cy="115" r="4" fill="#49382E"/>
            <circle cx="206" cy="115" r="4" fill="#49382E"/>
            <circle cx="230" cy="115" r="4" fill="#49382E"/>
            <path d="M94 132Q102 140 111 132M210 132Q218 140 227 132" stroke="#B86E60" stroke-width="3" stroke-linecap="round"/>
            <path d="M160 151C143 151 132 164 132 180V210H188V180C188 164 177 151 160 151Z" fill="#A7DCA5"/>
            <circle cx="160" cy="137" r="25" fill="#F5C99D"/>
            <path d="M135 134C133 111 147 99 163 99C180 99 188 113 185 136L174 121L161 116L146 127Z" fill="#594638"/>
            <circle cx="152" cy="139" r="3" fill="#49382E"/>
            <circle cx="169" cy="139" r="3" fill="#49382E"/>
            @break

        {{-- MASCOT / INKO --}}
        @case('mascot')
            <ellipse cx="160" cy="213" rx="77" ry="12" fill="#D9EAF1"/>
            <path d="M83 112C83 60 115 28 160 28C205 28 237 60 237 112V161C237 193 204 211 160 211C116 211 83 193 83 161V112Z" fill="#8CCDEB"/>
            <path d="M108 62C89 33 99 13 121 25L147 49" fill="#8CCDEB" stroke="#63B4D9" stroke-width="5"/>
            <path d="M212 62C231 33 221 13 199 25L173 49" fill="#8CCDEB" stroke="#63B4D9" stroke-width="5"/>
            <ellipse cx="160" cy="137" rx="62" ry="58" fill="#FFFFFF"/>
            <ellipse cx="137" cy="128" rx="7" ry="10" fill="#394B5B"/>
            <ellipse cx="183" cy="128" rx="7" ry="10" fill="#394B5B"/>
            <path d="M150 149Q160 160 170 149" stroke="#E89A91" stroke-width="5" stroke-linecap="round"/>
            <circle cx="116" cy="148" r="10" fill="#F6B7B0" opacity=".8"/>
            <circle cx="204" cy="148" r="10" fill="#F6B7B0" opacity=".8"/>
            <path d="M113 190L93 205M207 190L227 205" stroke="#63B4D9" stroke-width="10" stroke-linecap="round"/>
            <path d="M137 207V222M183 207V222" stroke="#63B4D9" stroke-width="11" stroke-linecap="round"/>
            <circle cx="160" cy="83" r="8" fill="#F7C76C"/>
            @break

        {{-- SCHOOL --}}
        @case('school')
            <circle cx="160" cy="118" r="105" fill="#EAF7FF"/>
            <path d="M48 99L160 31L272 99V205H48V99Z" fill="#F7D99C" stroke="#E5B968" stroke-width="5" stroke-linejoin="round"/>
            <path d="M34 101L160 22L286 101" stroke="#E69D61" stroke-width="12" stroke-linecap="round" stroke-linejoin="round"/>
            <path d="M139 205V143C139 126 148 117 160 117C172 117 181 126 181 143V205" fill="#83C9EA"/>
            <path d="M74 117H112V153H74V117ZM208 117H246V153H208V117Z" fill="#FFFFFF" stroke="#83BBD6" stroke-width="4"/>
            <path d="M93 117V153M74 135H112M227 117V153M208 135H246" stroke="#83BBD6" stroke-width="3"/>
            <path d="M150 62H170V91H150V62Z" fill="#F3B86D"/>
            <path d="M160 24V5" stroke="#E69D61" stroke-width="5" stroke-linecap="round"/>
            <path d="M160 6L188 17L160 27" fill="#F28F83"/>
            @break

        {{-- TOPIC MAP --}}
        @case('topic-map')
            <circle cx="160" cy="120" r="104" fill="#EAF7FF"/>
            <path d="M160 117L88 66M160 117L231 66M160 117L88 183M160 117L232 183" stroke="#9CCFE4" stroke-width="6" stroke-linecap="round"/>
            <circle cx="160" cy="117" r="43" fill="#83C9EA"/>
            <circle cx="160" cy="117" r="25" fill="#FFFFFF"/>
            <path d="M148 117L157 126L175 106" stroke="#62B58B" stroke-width="7" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="78" cy="58" r="27" fill="#F7C76C"/>
            <circle cx="242" cy="58" r="27" fill="#F3A99F"/>
            <circle cx="78" cy="191" r="27" fill="#A8D9A2"/>
            <circle cx="242" cy="191" r="27" fill="#BBA8E8"/>
            <path d="M68 58H88M78 48V68" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round"/>
            <path d="M232 58H252M242 48V68" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round"/>
            <path d="M66 191H90M78 179V203" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round"/>
            <path d="M230 191H254M242 179V203" stroke="#FFFFFF" stroke-width="5" stroke-linecap="round"/>
            @break

        {{-- FALLBACK --}}
        @default
            <circle cx="160" cy="120" r="90" fill="#EAF7FF"/>
            <circle cx="160" cy="105" r="38" fill="#F5C99D"/>
            <path d="M90 210C100 160 125 145 160 145C195 145 220 160 230 210H90Z" fill="#83C9EA"/>
            <circle cx="146" cy="105" r="4" fill="#49382E"/>
            <circle cx="174" cy="105" r="4" fill="#49382E"/>
            <path d="M148 122Q160 132 172 122" stroke="#B86E60" stroke-width="4" stroke-linecap="round"/>

    @endswitch
</svg>
