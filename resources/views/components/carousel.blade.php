
@props([
    'label' => 'Daftar materi',
])

<div {{ $attributes->merge(['class' => 'ik-carousel-wrapper']) }}>
    <div class="d-flex align-items-center justify-content-between mb-3">
        <span class="fw-semibold text-dark">
            {{ $label }}
        </span>

        <div class="d-flex gap-2">
            <button
                type="button"
                class="btn btn-sm btn-outline-primary rounded-circle ik-carousel-prev"
                aria-label="Geser ke kiri"
            >
                <i class="bi bi-chevron-left"></i>
            </button>

            <button
                type="button"
                class="btn btn-sm btn-outline-primary rounded-circle ik-carousel-next"
                aria-label="Geser ke kanan"
            >
                <i class="bi bi-chevron-right"></i>
            </button>
        </div>
    </div>

    <div
        class="ik-carousel-track d-flex gap-3 overflow-auto pb-3"
        style="scroll-behavior:smooth;scroll-snap-type:x mandatory;"
        tabindex="0"
        aria-label="{{ $label }}"
    >
        {{ $slot }}
    </div>
</div>

@once
    <style>
        .ik-carousel-track > * {
            flex: 0 0 300px;
            max-width: 85%;
            scroll-snap-align: start;
        }

        .ik-carousel-track::-webkit-scrollbar {
            height: 7px;
        }

        .ik-carousel-track::-webkit-scrollbar-thumb {
            background: #b9d9e9;
            border-radius: 20px;
        }

        @media (max-width: 576px) {
            .ik-carousel-track > * {
                flex-basis: 260px;
            }
        }
    </style>

    <script>
        document.addEventListener('click', function (event) {
            const wrapper = event.target.closest('.ik-carousel-wrapper');

            if (!wrapper) return;

            const track = wrapper.querySelector('.ik-carousel-track');

            if (event.target.closest('.ik-carousel-next')) {
                track.scrollBy({ left: 320, behavior: 'smooth' });
            }

            if (event.target.closest('.ik-carousel-prev')) {
                track.scrollBy({ left: -320, behavior: 'smooth' });
            }
        });
    </script>
@endonce
