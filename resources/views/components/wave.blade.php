@props([
    'fill' => '#ffffff',
    'flip' => false,
])

<div
    {{ $attributes->merge(['class' => 'ik-wave']) }}
    style="{{ $flip ? 'transform: scaleY(-1);' : '' }}"
    aria-hidden="true"
>
    <svg
        xmlns="http://www.w3.org/2000/svg"
        viewBox="0 0 1440 120"
        preserveAspectRatio="none"
        style="display:block;width:100%;height:80px"
    >
        <path
            d="M0,40 C180,100 360,0 540,40 C720,80 900,110 1080,55 C1260,0 1350,15 1440,45 L1440,120 L0,120 Z"
            fill="{{ $fill }}"
        />
    </svg>
</div>
