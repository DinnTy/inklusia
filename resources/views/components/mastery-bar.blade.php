@props(['name', 'value', 'subject' => null, 'evidence' => null])
@php [$stage, $label, $tone] = \App\Models\CompetencyMastery::stageFor((int) $value, $evidence); @endphp
<div {{ $attributes->merge(['class' => 'mastery-row']) }}>
    <div class="d-flex justify-content-between align-items-baseline gap-2">
        <span class="fw-semibold">{{ $name }}@if($subject)<span class="text-muted small fw-normal"> · {{ $subject }}</span>@endif</span>
        <span class="badge mastery-badge tone-{{ $tone }}">{{ $label }}</span>
    </div>
    <div class="progress mastery-progress tone-{{ $tone }}" role="progressbar" aria-label="Penguasaan {{ $name }}" aria-valuenow="{{ (int) $value }}" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar" style="width: {{ (int) $value }}%">{{ (int) $value }}%</div>
    </div>
    @if ($evidence !== null)
        <div class="small text-muted mt-1">Berdasarkan {{ $evidence }} bukti belajar{{ $stage === 'early' ? ' — perlu lebih banyak latihan sebelum disimpulkan' : '' }}.</div>
    @endif
</div>
