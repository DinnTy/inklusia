@props([
    'title' => '',
    'tag' => '',
    'subtitle' => null,
    'illus' => 'mascot',
    'tone' => 'sky',
])

@php
    $tones = [
        'mint' => '#e8faf1',
        'sun' => '#fff5dc',
        'peach' => '#fff0e8',
        'sky' => '#e8f5ff',
        'lilac' => '#f2edff',
        'pink' => '#ffeef3',
    ];

    $background = $tones[$tone] ?? $tones['sky'];

    $role = auth()->user()?->role?->slug;
@endphp

<section
    {{ $attributes->merge(['class' => 'hello-banner rounded-4 p-4 p-lg-5 mb-4 position-relative overflow-hidden']) }}
    style="background: {{ $background }};"
>
    <div class="row align-items-center position-relative">
        <div class="col-md-8">
            @if ($tag)
                <span class="badge rounded-pill bg-white text-primary px-3 py-2 mb-3">
                    {{ $tag }}
                </span>
            @endif

            <h1 class="fw-bold mb-2 text-dark">{{ $title }}</h1>

            @if ($subtitle)
                <p class="text-secondary mb-3">{{ $subtitle }}</p>
            @endif

            @if (trim($slot))
                <div class="d-flex flex-wrap gap-2">
                    {{ $slot }}
                </div>
            @endif
        </div>

        <div class="col-md-4 text-center mt-3 mt-md-0">
            @if ($role)
                <x-role-photo
                    :role="$role"
                    alt="Ilustrasi {{ $role }} INKLUSIA"
                    style="width:100%;max-width:190px;height:auto;object-fit:contain;"
                />
            @else
                <x-illus :name="$illus" style="width:100%;max-width:190px;height:auto;" />
            @endif
        </div>
    </div>
</section>
