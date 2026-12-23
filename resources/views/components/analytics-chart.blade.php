@props([
    'chartId',
    'title',
    'description',
    'labels' => [],
    'values' => [],
    'counts' => null,
    'valueLabel' => 'Value',
    'format' => 'count',
])

{{-- US51: one analytics chart with an equivalent table for assistive technology. --}}
<div class="col">
    <div class="card dp-card h-100">
        <div class="card-body d-flex flex-column">
            <h2 class="h5 mb-1">{{ $title }}</h2>
            <p class="dp-meta mb-3">{{ $description }}</p>

            <div class="dp-chart">
                <canvas
                    id="{{ $chartId }}"
                    role="img"
                    aria-label="{{ $title }}. {{ $description }} A data table with the same values follows the chart."
                ></canvas>
            </div>

            <details class="mt-3">
                <summary class="small">View data as a table</summary>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <caption class="visually-hidden">{{ $title }}</caption>
                        <thead>
                            <tr>
                                <th scope="col">Period or group</th>
                                <th scope="col" class="text-end">{{ $valueLabel }}</th>
                                @if ($counts !== null)
                                    <th scope="col" class="text-end">Contributions</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($labels as $index => $label)
                                @php($value = (float) ($values[$index] ?? 0))
                                <tr>
                                    <th scope="row" class="fw-normal">{{ $label }}</th>
                                    <td class="text-end">
                                        {{ $format === 'currency' ? number_format($value, 2).' EUR' : number_format($value) }}
                                    </td>
                                    @if ($counts !== null)
                                        <td class="text-end">{{ number_format($counts[$index]) }}</td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="dp-meta">No data available yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </details>
        </div>
    </div>
</div>
