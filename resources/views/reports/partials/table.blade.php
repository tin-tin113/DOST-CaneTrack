@if($type === 'summary')
    <div class="p-3 border-bottom bg-light">
        <div class="row g-3 small">
            <div class="col-md-3">
                <div class="text-muted">Direct Production Expenses</div>
                <div class="fw-bold fs-6">PHP {{ number_format((float) $reportData['expense_summary']['direct_expenses'], 2) }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Agricultural Input Costs</div>
                <div class="fw-bold fs-6">PHP {{ number_format((float) $reportData['expense_summary']['agricultural_input_costs'], 2) }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Total Expenses (No Duplication)</div>
                <div class="fw-bold fs-6 text-primary-ct">PHP {{ number_format((float) $reportData['expense_summary']['total_recorded_expenses'], 2) }}</div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Total Harvest Output</div>
                <div class="fw-bold fs-6 text-success">{{ number_format((float) $reportData['harvest_summary']['total_metric_tons'], 3) }} MT ({{ number_format((float) $reportData['harvest_summary']['total_kg'], 1) }} kg)</div>
            </div>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Cycle</th>
                    <th>Farm Plot / Farmer</th>
                    <th>Status</th>
                    <th class="text-end">Activities</th>
                    <th class="text-end">Input Costs</th>
                    <th class="text-end">Direct Expenses</th>
                    <th class="text-end">Total Expenses</th>
                    <th class="text-end">Harvest (kg)</th>
                    <th class="text-end">Harvest (MT)</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reportData['rows'] as $row)
                    <tr>
                        <td class="small">
                            <div class="fw-semibold">{{ $row['cycle_code'] }}</div>
                            <div class="text-muted">{{ $row['cycle_name'] }}</div>
                        </td>
                        <td class="small">
                            <div class="fw-medium">{{ $row['plot_name'] }}</div>
                            <div class="text-muted">{{ $row['farm_name'] }} &middot; {{ $row['farmer_name'] }}</div>
                        </td>
                        <td class="small">{{ $row['status'] }}</td>
                        <td class="text-end small">{{ $row['activities_count'] }}</td>
                        <td class="text-end small">PHP {{ number_format((float) $row['input_costs'], 2) }}</td>
                        <td class="text-end small">PHP {{ number_format((float) $row['direct_expenses'], 2) }}</td>
                        <td class="text-end small fw-semibold">PHP {{ number_format((float) $row['total_expenses'], 2) }}</td>
                        <td class="text-end small">{{ number_format((float) $row['harvest_kg'], 1) }}</td>
                        <td class="text-end small fw-semibold text-success">{{ number_format((float) $row['harvest_mt'], 3) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center py-4 text-muted">No production summary records matched the selected filters.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@elseif($type === 'farmers')
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Farmer Code</th><th>Full Name</th><th>Contact</th><th>Address / Barangay</th><th>Registered</th><th>Farms</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($reportData['rows'] as $f)
                    <tr>
                        <td class="fw-semibold">{{ $f->farmer_code }}</td>
                        <td>{{ $f->full_name }}</td>
                        <td class="small">{{ $f->contact_number ?: '—' }}</td>
                        <td class="small">{{ $f->address_barangay ?: '—' }}</td>
                        <td class="small">{{ $f->registration_date->format('Y-m-d') }}</td>
                        <td>{{ $f->farms_count }}</td>
                        <td>{{ $f->statusLabel() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">No farmer records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@elseif($type === 'plots')
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Plot Code</th><th>Plot Name</th><th>Farm</th><th>Farmer</th><th>Location</th><th class="text-end">Area (ha)</th><th>Variety</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($reportData['rows'] as $p)
                    <tr>
                        <td class="fw-semibold">{{ $p->plot_code }}</td>
                        <td>{{ $p->name }}</td>
                        <td class="small">{{ $p->farm?->name }}</td>
                        <td class="small">{{ $p->farm?->farmer?->full_name }}</td>
                        <td class="small">{{ $p->farm?->location }}</td>
                        <td class="text-end">{{ number_format((float) $p->area_hectares, 2) }}</td>
                        <td class="small">{{ $p->sugarcane_variety ?: '—' }}</td>
                        <td>{{ $p->statusLabel() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">No farm plot records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@elseif($type === 'cycles')
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Cycle Code</th><th>Cycle Name</th><th>Plot</th><th>Farm</th><th>Crop Type</th><th>Planting</th><th>Expected Harvest</th><th>Actual Harvest</th><th>Status</th></tr></thead>
            <tbody>
                @forelse($reportData['rows'] as $c)
                    <tr>
                        <td class="fw-semibold">{{ $c->cycle_code }}</td>
                        <td>{{ $c->cycle_name }}</td>
                        <td class="small">{{ $c->farmPlot?->name }}</td>
                        <td class="small">{{ $c->farmPlot?->farm?->name }}</td>
                        <td class="small">{{ $c->cropTypeLabel() ?: '—' }}</td>
                        <td class="small">{{ $c->planting_date->format('Y-m-d') }}</td>
                        <td class="small">{{ $c->expected_harvest_date->format('Y-m-d') }}</td>
                        <td class="small">{{ $c->actual_harvest_date?->format('Y-m-d') ?: '—' }}</td>
                        <td>{{ $c->statusLabel() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center py-4 text-muted">No cropping cycles found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@elseif($type === 'activities')
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Date</th><th>Plot</th><th>Cycle</th><th>Activity Type</th><th>Description</th><th>Responsible Person</th><th>Remarks</th></tr></thead>
            <tbody>
                @forelse($reportData['rows'] as $a)
                    <tr>
                        <td class="small text-nowrap">{{ $a->activity_date->format('Y-m-d') }}</td>
                        <td class="small">{{ $a->farmPlot?->name }}</td>
                        <td class="small">{{ $a->croppingCycle?->cycle_code }}</td>
                        <td class="small">{{ $a->activityTypeLabel() }}</td>
                        <td class="small">{{ $a->description }}</td>
                        <td class="small">{{ $a->responsible_person }}</td>
                        <td class="small text-muted">{{ $a->remarks ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">No cultivation activities found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@elseif($type === 'inputs')
    <div class="p-3 border-bottom bg-light small">
        <strong>Total Agricultural Input Cost:</strong> PHP {{ number_format((float) $reportData['total_cost'], 2) }}
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Date Used</th><th>Plot</th><th>Cycle</th><th>Input Name</th><th>Category</th><th class="text-end">Qty</th><th class="text-end">Unit Cost</th><th class="text-end">Total Cost</th><th>Remarks</th></tr></thead>
            <tbody>
                @forelse($reportData['rows'] as $i)
                    <tr>
                        <td class="small text-nowrap">{{ $i->date_used->format('Y-m-d') }}</td>
                        <td class="small">{{ $i->farmPlot?->name }}</td>
                        <td class="small">{{ $i->croppingCycle?->cycle_code }}</td>
                        <td class="small fw-medium">{{ $i->input_name }}</td>
                        <td class="small">{{ $i->categoryLabel() }}</td>
                        <td class="text-end small">{{ \App\Models\AgriculturalInput::formatDecimal($i->quantity) }} {{ $i->unit }}</td>
                        <td class="text-end small">PHP {{ number_format((float) $i->unit_cost, 2) }}</td>
                        <td class="text-end small fw-semibold">PHP {{ number_format((float) $i->total_cost, 2) }}</td>
                        <td class="small text-muted">{{ $i->remarks ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="text-center py-4 text-muted">No agricultural inputs found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@elseif($type === 'expenses')
    <div class="p-3 border-bottom bg-light small d-flex flex-wrap gap-4 align-items-center">
        <span><strong>Direct Expenses:</strong> PHP {{ number_format((float) $reportData['summary']['direct_expenses'], 2) }}</span>
        <span>
            <strong>Agricultural Inputs:</strong> PHP {{ number_format((float) $reportData['summary']['agricultural_input_costs'], 2) }}
            @if(!empty($filters['category']))
                <span class="text-muted">(Category filter applies to direct expenses only)</span>
            @endif
        </span>
        <span class="text-primary-ct"><strong>Combined Total (No Duplication):</strong> PHP {{ number_format((float) $reportData['summary']['total_recorded_expenses'], 2) }}</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Date</th><th>Plot</th><th>Cycle</th><th>Category</th><th>Description</th><th>Cost Source</th><th class="text-end">Amount (PHP)</th><th>Remarks</th></tr></thead>
            <tbody>
                @forelse($reportData['rows'] as $e)
                    <tr>
                        <td class="small text-nowrap">{{ $e->expense_date->format('Y-m-d') }}</td>
                        <td class="small">{{ $e->farmPlot?->name }}</td>
                        <td class="small">{{ $e->croppingCycle?->cycle_code }}</td>
                        <td class="small">{{ $e->categoryLabel() }}</td>
                        <td class="small">{{ $e->description }}</td>
                        <td class="small">{{ $e->isLinkedToInput() ? 'Linked to Input (Excluded)' : 'Direct Expense' }}</td>
                        <td class="text-end small fw-semibold">PHP {{ number_format((float) $e->amount, 2) }}</td>
                        <td class="small text-muted">{{ $e->remarks ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">No production expenses found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@elseif($type === 'harvests')
    <div class="p-3 border-bottom bg-light small d-flex flex-wrap gap-4">
        <span><strong>Total Harvest (kg):</strong> {{ number_format((float) $reportData['summary']['total_kg'], 1) }} kg</span>
        <span class="text-success"><strong>Total Harvest (MT):</strong> {{ number_format((float) $reportData['summary']['total_metric_tons'], 3) }} MT</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead><tr><th>Harvest Date</th><th>Plot</th><th>Cycle</th><th class="text-end">Recorded Qty</th><th class="text-end">Base (kg)</th><th class="text-end">Metric Tons</th><th>Remarks</th></tr></thead>
            <tbody>
                @forelse($reportData['rows'] as $h)
                    <tr>
                        <td class="small text-nowrap">{{ $h->harvest_date->format('Y-m-d') }}</td>
                        <td class="small">{{ $h->farmPlot?->name }}</td>
                        <td class="small">{{ $h->croppingCycle?->cycle_code }}</td>
                        <td class="text-end small">{{ \App\Models\HarvestRecord::formatDecimal($h->quantity) }} {{ $h->unit }}</td>
                        <td class="text-end small fw-semibold">{{ number_format((float) $h->quantity_kg, 1) }}</td>
                        <td class="text-end small text-success fw-semibold">{{ number_format((float) \App\Models\HarvestRecord::kilogramsToMetricTons($h->quantity_kg), 3) }}</td>
                        <td class="small text-muted">{{ $h->remarks ?: '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center py-4 text-muted">No harvest records found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endif

