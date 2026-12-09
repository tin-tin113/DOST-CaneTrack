@extends('layouts.app')

@section('title', 'Audit Log Entry #' . $log->id)
@section('page_title', 'Audit Log Details')
@section('page_subtitle', 'Detailed before-and-after record inspection')

@section('content')
    <div class="mb-3">
        <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i>Back to Audit Logs
        </a>
    </div>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="ct-card h-100">
                <div class="card-header fw-semibold">Event Metadata</div>
                <div class="card-body">
                    <dl class="row mb-0 small">
                        <dt class="col-5 text-muted">Log ID</dt>
                        <dd class="col-7 fw-semibold">#{{ $log->id }}</dd>

                        <dt class="col-5 text-muted">Event</dt>
                        <dd class="col-7">
                            <span class="badge {{ $log->eventBadgeClass() }}">{{ $log->eventLabel() }}</span>
                        </dd>

                        <dt class="col-5 text-muted">Timestamp</dt>
                        <dd class="col-7">{{ $log->created_at?->format('M d, Y h:i:s A') }}</dd>

                        <dt class="col-5 text-muted">Performed By</dt>
                        <dd class="col-7">
                            <div class="fw-semibold">{{ $log->actorName() }}</div>
                            @if($log->user?->email)
                                <div class="text-muted">{{ $log->user->email }}</div>
                            @endif
                        </dd>

                        <dt class="col-5 text-muted">Module</dt>
                        <dd class="col-7">{{ $log->modelLabel() }}</dd>

                        <dt class="col-5 text-muted">Record</dt>
                        <dd class="col-7">
                            {{ $log->auditable_label ?: '—' }}
                            @if($log->auditable_id)
                                <span class="text-muted">(ID #{{ $log->auditable_id }})</span>
                            @endif
                        </dd>

                        <dt class="col-5 text-muted">IP Address</dt>
                        <dd class="col-7">{{ $log->ip_address ?: '—' }}</dd>

                        <dt class="col-5 text-muted">User Agent</dt>
                        <dd class="col-7 text-break text-muted mb-0">{{ $log->user_agent ?: '—' }}</dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="ct-card h-100">
                <div class="card-header fw-semibold">Recorded Field Changes</div>
                @php
                    $keys = $log->changedKeys();
                @endphp
                @if(empty($keys))
                    <div class="card-body text-muted small">
                        No field-level changes were captured for this event.
                    </div>
                @else
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 small align-middle">
                            <thead>
                                <tr>
                                    <th style="width: 24%;">Field</th>
                                    <th style="width: 38%;">Previous Value</th>
                                    <th style="width: 38%;">New Value</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($keys as $field)
                                    @php
                                        $oldVal = is_array($log->old_values) && array_key_exists($field, $log->old_values) ? $log->old_values[$field] : null;
                                        $newVal = is_array($log->new_values) && array_key_exists($field, $log->new_values) ? $log->new_values[$field] : null;
                                    @endphp
                                    <tr>
                                        <td class="fw-semibold text-nowrap">{{ \Illuminate\Support\Str::headline($field) }}</td>
                                        <td class="{{ $oldVal !== null ? 'text-danger-emphasis bg-danger-subtle bg-opacity-25' : 'text-muted' }} text-break">
                                            {{ \App\Models\AuditLog::formatValue($oldVal) }}
                                        </td>
                                        <td class="{{ $newVal !== null ? 'text-success-emphasis bg-success-subtle bg-opacity-25' : 'text-muted' }} text-break">
                                            {{ \App\Models\AuditLog::formatValue($newVal) }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection

