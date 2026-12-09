@extends('layouts.app')

@section('title', 'Audit Logs')
@section('page_title', 'Audit Logs')
@section('page_subtitle', 'Track system changes, record modifications, deletions, and authentication events')

@section('content')
    <div class="ct-card mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('audit-logs.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="search" class="form-label small fw-medium">Search</label>
                    <input type="text" id="search" name="search" value="{{ $filters['search'] }}" class="form-control" placeholder="User, record, or IP...">
                </div>
                <div class="col-md-2">
                    <label for="event" class="form-label small fw-medium">Event</label>
                    <select id="event" name="event" class="form-select">
                        <option value="">All Events</option>
                        @foreach(\App\Models\AuditLog::EVENTS as $key => $label)
                            <option value="{{ $key }}" @selected($filters['event'] === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="module" class="form-label small fw-medium">Module</label>
                    <select id="module" name="module" class="form-select">
                        <option value="">All Modules</option>
                        @foreach(\App\Models\AuditLog::AUDITABLE_MODELS as $class => $label)
                            <option value="{{ $class }}" @selected($filters['module'] === $class)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label for="user_id" class="form-label small fw-medium">User</label>
                    <select id="user_id" name="user_id" class="form-select">
                        <option value="">All Users</option>
                        @foreach($users as $actor)
                            <option value="{{ $actor->id }}" @selected($filters['userId'] === (string) $actor->id)>{{ $actor->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <div class="row g-2">
                        <div class="col-6">
                            <label for="date_from" class="form-label small fw-medium">From</label>
                            <input type="date" id="date_from" name="date_from" value="{{ $filters['dateFrom'] }}" class="form-control">
                        </div>
                        <div class="col-6">
                            <label for="date_to" class="form-label small fw-medium">To</label>
                            <input type="date" id="date_to" name="date_to" value="{{ $filters['dateTo'] }}" class="form-control">
                        </div>
                    </div>
                </div>
                <div class="col-12 d-flex justify-content-end gap-2 mt-3">
                    <a href="{{ route('audit-logs.index') }}" class="btn btn-outline-secondary btn-sm">Reset</a>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="bi bi-funnel me-1"></i>Filter Logs
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="ct-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Activity Trail ({{ number_format($logs->total()) }})</span>
            <span class="small text-muted">Immutable system log — Administrator access only</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover mb-0 align-middle">
                <thead>
                    <tr>
                        <th>Timestamp</th>
                        <th>User</th>
                        <th>Event</th>
                        <th>Module</th>
                        <th>Record</th>
                        <th>IP Address</th>
                        <th class="text-end">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                        <tr>
                            <td class="small text-nowrap">
                                <div class="fw-medium">{{ $log->created_at?->format('M d, Y') }}</div>
                                <div class="text-muted">{{ $log->created_at?->format('h:i:s A') }}</div>
                            </td>
                            <td class="small">
                                <div class="fw-semibold">{{ $log->actorName() }}</div>
                                @if($log->user?->email)
                                    <div class="text-muted">{{ $log->user->email }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $log->eventBadgeClass() }}">
                                    {{ $log->eventLabel() }}
                                </span>
                            </td>
                            <td class="small">{{ $log->modelLabel() }}</td>
                            <td class="small">
                                <div class="fw-medium">{{ $log->auditable_label ?: '—' }}</div>
                                @php
                                    $changedCount = count($log->changedKeys());
                                @endphp
                                @if($changedCount > 0)
                                    <div class="text-muted">{{ $changedCount }} {{ \Illuminate\Support\Str::plural('field', $changedCount) }} logged</div>
                                @endif
                            </td>
                            <td class="small text-muted text-nowrap">{{ $log->ip_address ?: '—' }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('audit-logs.show', $log) }}" class="btn btn-sm btn-outline-secondary" title="Inspect log entry">
                                    <i class="bi bi-eye me-1"></i>Inspect
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">No audit log entries matched your filters.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
            <div class="card-footer bg-white">{{ $logs->links() }}</div>
        @endif
    </div>
@endsection

