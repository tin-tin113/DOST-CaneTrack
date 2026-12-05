<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $reportTitle }} — CaneTrack Report</title>
    @vite(['resources/css/app.css'])
    <style>
        body { background: #ffffff; color: #111827; padding: 1.5rem; }
        .report-header { border-bottom: 2px solid #1b4d3e; padding-bottom: 1rem; margin-bottom: 1.25rem; }
        @media print {
            body { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="no-print d-flex justify-content-between align-items-center mb-3 p-3 bg-light border rounded">
            <span class="small text-muted">Print-friendly report generated directly from live CaneTrack database records.</span>
            <div class="d-flex gap-2">
                <button type="button" onclick="window.print()" class="btn btn-primary btn-sm">
                    <i class="bi bi-printer me-1"></i>Print / Save PDF
                </button>
                <a href="{{ route('reports.index', array_merge($filters, ['type' => $type])) }}" class="btn btn-outline-secondary btn-sm">Back to Reports</a>
            </div>
        </div>

        <div class="report-header d-flex justify-content-between align-items-start flex-wrap gap-2">
            <div>
                <h1 class="h4 fw-bold mb-1" style="color: #1b4d3e;">CaneTrack &mdash; {{ $reportTitle }}</h1>
                <div class="small text-muted">Sugarcane Production and Harvest Monitoring System &middot; Brgy. Matab-ang, Talisay City, Negros Occidental</div>
            </div>
            <div class="text-end small">
                <div><strong>Generated:</strong> {{ $generatedAt->format('F d, Y h:i A') }}</div>
                <div><strong>Prepared By:</strong> {{ $generatedBy->name }} ({{ $generatedBy->roleLabel() }})</div>
            </div>
        </div>

        @include('reports.partials.table', ['type' => $type, 'reportData' => $reportData, 'filters' => $filters])

        <div class="mt-4 pt-3 border-top small text-muted d-flex justify-content-between">
            <span>CaneTrack Official Record Report</span>
            <span>Total Records Shown: {{ $reportData['rows']->count() }}</span>
        </div>
    </div>
</body>
</html>

