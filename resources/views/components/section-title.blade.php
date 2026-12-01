@props([
    'title' => '',
    'subtitle' => '',
])

<section {{ $attributes }}>
    <div class="section-heading text-center mb-4">
        <h2 class="section-title fw-bold mb-2">
            {{ $title }}
        </h2>

        @if($subtitle)
            <p class="section-subtitle text-muted mb-0">
                {{ $subtitle }}
            </p>
        @endif
    </div>
</section>
