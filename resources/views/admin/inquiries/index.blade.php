@extends('layouts.admin')

@section('title', 'Customer Inquiries & Leads')
@section('page-title', 'Customer Inquiries & Leads')

@section('content')
@if($showFormsList ?? false)
    <div class="apex-card">
        <div class="apex-card-header d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold m-0">Lead Forms</h6>
                <small class="text-muted">Click any form below to view its submitted leads.</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                @if(($counts['new'] ?? 0) > 0)
                    <form method="POST" action="{{ route('admin.inquiries.mark-all-read') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-success">
                            <i class="fa-solid fa-check-double me-1"></i> Mark All as Read ({{ $counts['new'] }})
                        </button>
                    </form>
                @endif
                @include('admin.partials.screen-options', ['screenId' => 'inquiries_forms', 'mode' => 'button'])
                <a href="{{ route('admin.inquiries.index', ['form' => 'all']) }}" class="btn btn-sm btn-outline-brand">View All Leads ({{ $counts['all'] ?? 0 }})</a>
            </div>
        </div>
        @include('admin.partials.screen-options', [
            'screenId' => 'inquiries_forms',
            'mode' => 'panel',
            'columns' => ['total' => 'Total Leads', 'new' => 'New / Unread', 'latest' => 'Last Submission'],
        ])
        <div class="apex-table-container">
        <style>
            .lead-export-bar {
                background: #f8fafc;
                border-bottom: 1px solid #e2e8f0;
                padding: 16px 20px;
            }
            .lead-export-chip {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 7px 14px;
                background: #ffffff;
                border: 1px solid #cbd5e1;
                border-radius: 999px;
                font-size: 0.84rem;
                font-weight: 500;
                color: #334155;
                cursor: pointer;
                user-select: none;
                transition: all 0.15s ease;
                margin: 0;
            }
            .lead-export-chip:hover {
                border-color: #8b3a8e;
                color: #7c2d82;
                background: #fdfaff;
            }
            .lead-export-chip:has(input:checked) {
                background: rgba(139, 58, 142, 0.08);
                border-color: #8b3a8e;
                color: #7c2d82;
                font-weight: 600;
            }
            .lead-export-chip input[type="checkbox"] {
                accent-color: #8b3a8e;
                width: 15px;
                height: 15px;
                cursor: pointer;
                margin: 0;
            }
            .lead-export-chip--all {
                background: #f1f5f9;
                border-style: dashed;
            }
        </style>
        <form action="{{ route('admin.inquiries.export') }}" method="GET" class="lead-export-bar" id="leadExportForm">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <i class="fa-solid fa-cloud-arrow-down" style="color: #8b3a8e;"></i>
                        <span class="fw-bold text-dark" style="font-size: 0.9rem;">Download Leads</span>
                        <span class="text-muted small">· Select forms to export</span>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <label class="lead-export-chip lead-export-chip--all">
                            <input type="checkbox" id="leadSelectAll"
                                   onchange="document.querySelectorAll('#leadExportForm [name=&quot;forms[]&quot;]').forEach(box => box.checked = this.checked)">
                            <span>Select all</span>
                        </label>
                        @foreach($forms as $form)
                            <label class="lead-export-chip">
                                <input type="checkbox" name="forms[]" value="{{ $form['name'] }}"
                                       onchange="const boxes = [...document.querySelectorAll('#leadExportForm [name=&quot;forms[]&quot;]')]; document.getElementById('leadSelectAll').checked = boxes.length > 0 && boxes.every(b => b.checked);">
                                <span>{{ $form['name'] }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="submit" name="format" value="csv" class="btn btn-sm btn-light border px-3 py-2 d-inline-flex align-items-center gap-2 fw-semibold text-dark">
                        <i class="fa-solid fa-file-csv text-primary"></i>
                        <span>Download CSV</span>
                    </button>
                    <button type="submit" name="format" value="xlsx" class="btn btn-sm btn-brand px-3 py-2 d-inline-flex align-items-center gap-2 fw-semibold">
                        <i class="fa-solid fa-file-excel"></i>
                        <span>Download Excel</span>
                    </button>
                </div>
            </div>
        </form>
            @if(($forms ?? collect())->isEmpty())
                <div class="text-center py-5">
                    <p class="text-muted m-0">No form submissions recorded yet.</p>
                </div>
            @else
                <table class="table apex-table" data-screen-table="inquiries_forms">
                    <thead>
                        <tr>
                            <th>Form / Enquiry Type</th>
                            <th data-screen-col="total">Total Leads</th>
                            <th data-screen-col="new">New / Unread</th>
                            <th data-screen-col="latest">Last Submission</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($forms as $f)
                            <tr>
                                <td>
                                    <a href="{{ route('admin.inquiries.index', ['form' => $f['name']]) }}" class="fw-semibold text-dark text-decoration-none">
                                        {{ $f['name'] }}
                                    </a>
                                </td>
                                <td data-screen-col="total"><span class="badge bg-light text-dark border">{{ $f['total'] }}</span></td>
                                <td data-screen-col="new">
                                    @if($f['new_count'] > 0)
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle">{{ $f['new_count'] }} New</span>
                                    @else
                                        <span class="text-muted small">0</span>
                                    @endif
                                </td>
                                <td data-screen-col="latest" class="small text-muted">{{ $f['latest_at'] ? \Illuminate\Support\Carbon::parse($f['latest_at'])->format('M j, Y g:i A') : '—' }}</td>
                                <td class="text-end">
                                    <a href="{{ route('admin.inquiries.index', ['form' => $f['name']]) }}" class="btn btn-sm btn-brand">Open Leads</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@else
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('admin.inquiries.index') }}" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1"><i class="fa-solid fa-arrow-left"></i> All Forms</a>
        @if(filled($selectedForm ?? null) && $selectedForm !== 'all')
            <span class="badge bg-brand-subtle text-brand border px-2 py-1">{{ $selectedForm }}</span>
        @endif
    </div>
</div>
<!-- rjStyle Style Filter Tabs -->
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <a href="{{ route('admin.inquiries.index', array_filter(['form' => $selectedForm, 'status' => 'all'])) }}" 
           class="btn btn-sm {{ ($status ?? 'all') === 'all' ? 'btn-brand' : 'btn-light border text-secondary' }}">
            All <span class="badge bg-white text-dark ms-1">{{ $counts['all'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.inquiries.index', array_filter(['form' => $selectedForm, 'status' => 'new'])) }}" 
           class="btn btn-sm {{ ($status ?? '') === 'new' ? 'btn-danger text-white' : 'btn-light border text-danger' }}">
            New <span class="badge {{ ($status ?? '') === 'new' ? 'bg-white text-danger' : 'bg-danger-subtle text-danger' }} ms-1">{{ $counts['new'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.inquiries.index', array_filter(['form' => $selectedForm, 'status' => 'contacted'])) }}" 
           class="btn btn-sm {{ ($status ?? '') === 'contacted' ? 'btn-brand' : 'btn-light border text-secondary' }}">
            Contacted <span class="badge bg-white text-dark ms-1">{{ $counts['contacted'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.inquiries.index', array_filter(['form' => $selectedForm, 'status' => 'closed'])) }}" 
           class="btn btn-sm {{ ($status ?? '') === 'closed' ? 'btn-brand' : 'btn-light border text-secondary' }}">
            Closed <span class="badge bg-white text-dark ms-1">{{ $counts['closed'] ?? 0 }}</span>
        </a>
        <a href="{{ route('admin.inquiries.index', array_filter(['form' => $selectedForm, 'status' => 'trash'])) }}" 
           class="btn btn-sm {{ ($status ?? '') === 'trash' ? 'btn-danger text-white' : 'btn-light border text-danger' }}">
            Trash <span class="badge {{ ($status ?? '') === 'trash' ? 'bg-white text-danger' : 'bg-danger-subtle text-danger' }} ms-1">{{ $counts['trash'] ?? 0 }}</span>
        </a>
    </div>

    <div class="d-flex gap-2">
        @include('admin.partials.screen-options', ['screenId' => 'inquiries', 'mode' => 'button'])
        @if(($status ?? '') === 'trash' && ($counts['trash'] ?? 0) > 0)
            <form method="POST" action="{{ route('admin.inquiries.empty-trash') }}" onsubmit="event.preventDefault(); showCustomConfirm('Empty Trash', 'Permanently delete all inquiries in trash?', () => this.submit());">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">Empty Trash</button>
            </form>
        @else
            <a href="{{ route('admin.inquiries.export', ['forms' => $selectedForm && $selectedForm !== 'all' ? [$selectedForm] : []]) }}" class="btn btn-sm btn-outline-secondary">Export CSV</a>
        @endif
    </div>
</div>

<div class="apex-card mb-4">
    <div class="apex-card-body p-3">
        <form method="GET" action="{{ route('admin.inquiries.index') }}" class="leads-search">
            @if(filled($selectedForm ?? null))<input type="hidden" name="form" value="{{ $selectedForm }}">@endif
            <input type="hidden" name="status" value="{{ $status ?? 'all' }}">
            <input type="search" name="search" class="form-control" aria-label="Search leads"
                   placeholder="Search by name, email, phone or message..." value="{{ request('search') }}">
            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-brand px-4">Search</button>
                <a href="{{ route('admin.inquiries.index', array_filter(['form' => $selectedForm, 'status' => $status ?? 'all'])) }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="apex-card">
    @include('admin.partials.screen-options', [
        'screenId' => 'inquiries',
        'mode' => 'panel',
        'columns' => ['id' => 'ID', 'phone' => 'Phone', 'service' => 'Service Requested', 'received' => 'Received', 'status' => 'Status'],
    ])
    <div class="apex-table-container">
        @if($inquiries->isEmpty())
            <div class="text-center py-5">
                <p class="text-muted m-0">No inquiries found matching your filters.</p>
            </div>
        @else
            <form method="POST" action="{{ route('admin.inquiries.bulk-action') }}" id="leadsBulkForm" class="d-none align-items-center justify-content-between px-3 py-2 bg-light border-bottom">
                @csrf
                <input type="hidden" name="action" id="leadsBulkActionInput" value="">
                <div id="leadsBulkIdsContainer"></div>
                <span class="small fw-semibold text-secondary"><span id="leadsBulkCount">0</span> selected</span>
                <div class="d-flex gap-2">
                    @if(($status ?? '') === 'trash')
                        <button type="button" class="btn btn-sm btn-outline-success" data-bulk-lead-action="restore">Restore Selected</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bulk-lead-action="force_delete">Delete Permanently</button>
                    @else
                        <button type="button" class="btn btn-sm btn-outline-danger" data-bulk-lead-action="trash">Move Selected to Trash</button>
                    @endif
                </div>
            </form>
            <table class="table apex-table" data-screen-table="inquiries">
                <thead>
                    <tr>
                        <th style="width: 38px;"><input type="checkbox" id="leadsSelectAll" class="form-check-input" aria-label="Select all leads"></th>
                        <th data-screen-col="id">ID</th>
                        <th>Client Details</th>
                        <th data-screen-col="phone">Phone</th>
                        <th data-screen-col="service">Service Requested</th>
                        <th data-screen-col="received">Received</th>
                        <th data-screen-col="status">Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($inquiries as $inquiry)
                        <tr>
                            <td><input type="checkbox" class="form-check-input lead-row-check" value="{{ $inquiry->id }}" aria-label="Select lead #{{ $inquiry->id }}"></td>
                            <td data-screen-col="id">#{{ $inquiry->id }}</td>
                            <td>
                                <div class="fw-bold">{{ $inquiry->name }}</div>
                                <small class="text-muted">{{ $inquiry->email }}</small>
                            </td>
                            <td data-screen-col="phone">{{ $inquiry->phone ?? '—' }}</td>
                            <td data-screen-col="service">
                                <span class="badge bg-light text-dark border">{{ ucfirst($inquiry->service) }}</span>
                            </td>
                            <td data-screen-col="received">{{ $inquiry->created_at->format('M d, Y H:i') }}</td>
                            <td data-screen-col="status">
                                @if($inquiry->trashed())
                                    <span class="status-pill closed">● Trashed</span>
                                @else
                                    <span class="status-pill {{ $inquiry->status }}">
                                        ● {{ ucfirst(str_replace('_', ' ', $inquiry->status)) }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-end pe-3">
                                <div class="action-btn-group justify-content-end">
                                    @if($inquiry->trashed())
                                        <form method="POST" action="{{ route('admin.inquiries.restore', $inquiry->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="action-btn action-btn-restore">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                                <span>Restore</span>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.inquiries.force-delete', $inquiry->id) }}" class="d-inline" onsubmit="event.preventDefault(); showCustomConfirm('Delete Inquiry', 'Permanently remove this inquiry from database?', () => this.submit());">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn action-btn-delete">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Delete</span>
                                            </button>
                                        </form>
                                    @else
                                        <a href="{{ route('admin.inquiries.show', $inquiry) }}" class="action-btn action-btn-view">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            <span>Details</span>
                                        </a>
                                        <form method="POST" action="{{ route('admin.inquiries.destroy', $inquiry) }}" class="d-inline" onsubmit="event.preventDefault(); showCustomConfirm('Move to Trash', 'Move this inquiry to Trash?', () => this.submit());">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="action-btn action-btn-delete">
                                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                <span>Trash</span>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="p-3 border-top d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div class="small text-muted">
                    Showing {{ $inquiries->firstItem() ?? 0 }} to {{ $inquiries->lastItem() ?? 0 }} of {{ $inquiries->total() }} results
                </div>
                <div>{{ $inquiries->onEachSide(1)->links('vendor.pagination.admin') }}</div>
            </div>
        @endif
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var selectAll = document.getElementById('leadsSelectAll');
    var bulkForm = document.getElementById('leadsBulkForm');
    var bulkCount = document.getElementById('leadsBulkCount');
    var actionInput = document.getElementById('leadsBulkActionInput');
    var idsContainer = document.getElementById('leadsBulkIdsContainer');
    var checks = function () { return Array.from(document.querySelectorAll('.lead-row-check')); };

    function syncBulkBar() {
        if (!bulkForm) return;
        var selected = checks().filter(function (c) { return c.checked; });
        bulkCount.textContent = selected.length;
        bulkForm.classList.toggle('d-none', selected.length === 0);
        bulkForm.classList.toggle('d-flex', selected.length > 0);
        if (selectAll) {
            var all = checks();
            selectAll.checked = all.length > 0 && selected.length === all.length;
            selectAll.indeterminate = selected.length > 0 && selected.length < all.length;
        }
    }

    selectAll?.addEventListener('change', function () {
        checks().forEach(function (c) { c.checked = selectAll.checked; });
        syncBulkBar();
    });
    document.addEventListener('change', function (e) {
        if (e.target.classList.contains('lead-row-check')) syncBulkBar();
    });
    document.querySelectorAll('[data-bulk-lead-action]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var selected = checks().filter(function (c) { return c.checked; }).map(function (c) { return c.value; });
            if (!selected.length) return;
            var act = btn.getAttribute('data-bulk-lead-action');
            var submitBulk = function () {
                actionInput.value = act;
                idsContainer.innerHTML = '';
                selected.forEach(function (id) {
                    var inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'ids[]';
                    inp.value = id;
                    idsContainer.appendChild(inp);
                });
                bulkForm.submit();
            };
            if (act === 'force_delete') {
                showCustomConfirm('Delete Permanently', 'Permanently delete ' + selected.length + ' selected lead(s)?', submitBulk);
            } else if (act === 'trash') {
                showCustomConfirm('Move to Trash', 'Move ' + selected.length + ' selected lead(s) to Trash?', submitBulk);
            } else {
                submitBulk();
            }
        });
    });
});
</script>
@endif
@endsection

