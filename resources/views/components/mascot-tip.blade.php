
@props([
    'tips' => [],
])

@php
    if (is_string($tips)) {
        $tips = [$tips];
    }

    $tips = is_array($tips) ? $tips : [];
@endphp

<div {{ $attributes->merge(['class' => 'd-flex align-items-center gap-3']) }}>
    <div class="flex-shrink-0">
        <div class="rounded-circle d-flex align-items-center justify-content-center"
             style="width:52px;height:52px;background:#e4f5ff;">
            <span style="font-size:28px;" aria-hidden="true">🐻</span>
        </div>
    </div>

    <div class="flex-grow-1">
        @if(count($tips))
            <div class="d-flex flex-column gap-2">
                @foreach($tips as $tip)
                    <div class="rounded-3 p-3"
                         style="background:#f0f8ff;border-left:4px solid #83c9ea;">
                        <span class="text-dark">
                            @if(is_array($tip))
                                {{ $tip['text'] ?? $tip['title'] ?? json_encode($tip) }}
                            @else
                                {{ $tip }}
                            @endif
                        </span>
                    </div>
                @endforeach
            </div>
        @else
            <div class="rounded-3 p-3" style="background:#f0f8ff;">
                Semangat belajar dan terus berkembang bersama INKLUSIA!
            </div>
        @endif
    </div>
</div>
