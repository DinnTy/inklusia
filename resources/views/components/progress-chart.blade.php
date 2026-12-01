@props(['chart', 'title' => 'Grafik perkembangan'])

{{-- Grafik perkembangan individual + tabel alternatif untuk pembaca layar. --}}
<div class="card mb-4">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h2 class="h6 mb-0">{{ $title }}</h2>
        <span class="small text-muted">Dibandingkan dengan capaian diri sendiri</span>
    </div>
    <div class="card-body">
        @if ($chart['hasData'])
            <div style="height: 300px">
                <canvas role="img" aria-label="{{ $title }}. Rincian tersedia pada tabel di bawah."
                        data-chart="{{ json_encode([
                            'labels' => $chart['labels'],
                            'datasets' => [
                                ['label' => 'Tingkat capaian (1–4)', 'data' => $chart['levels'], 'yAxisID' => 'y'],
                                ['label' => 'Skor tugas (%)', 'data' => $chart['scores'], 'yAxisID' => 'y1'],
                            ],
                            'scales' => [
                                'y' => ['min' => 0, 'max' => 4, 'ticks' => ['stepSize' => 1], 'title' => ['display' => true, 'text' => 'Capaian']],
                                'y1' => ['min' => 0, 'max' => 100, 'position' => 'right', 'grid' => ['drawOnChartArea' => false], 'title' => ['display' => true, 'text' => 'Skor %']],
                            ],
                        ]) }}"></canvas>
            </div>
            <details class="mt-3">
                <summary class="small fw-semibold">Lihat data grafik dalam tabel</summary>
                <div class="table-responsive mt-2">
                    <table class="table table-sm small mb-0">
                        <caption class="visually-hidden">{{ $title }}</caption>
                        <thead><tr><th scope="col">Tanggal</th><th scope="col">Tingkat capaian</th><th scope="col">Skor tugas (%)</th></tr></thead>
                        <tbody>
                            @foreach ($chart['labels'] as $i => $label)
                                <tr>
                                    <th scope="row">{{ $label }}</th>
                                    <td>{{ $chart['levels'][$i] !== null ? \App\Support\AchievementLevel::label((int) round($chart['levels'][$i])) : '—' }}</td>
                                    <td>{{ $chart['scores'][$i] ?? '—' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        @else
            <x-empty-state icon="bi-graph-up" title="Belum ada data perkembangan"
                message="Grafik akan muncul setelah guru menambahkan catatan perkembangan atau menilai tugas." />
        @endif
    </div>
</div>
