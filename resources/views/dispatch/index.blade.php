@extends('layouts.site')
@section('title', 'Dispatch portal')
@push('head')<meta name="robots" content="noindex,nofollow">@endpush
@section('content')
<section class="section dispatch-section">
<div class="wrap dispatch-wrap">
    <div class="dispatch-heading">
        <div><p class="eyebrow">STAFF WORKSPACE</p><h1 class="page-title">{{ $todayOnly ? "Today's Dispatch" : 'All Dispatch Loads' }}</h1><p class="lead">{{ $todayOnly ? 'Today-only dispatch board, automatically sorted by SN with a fresh daily index.' : 'Complete dispatch history with filters, invoice tracking and payment follow-up.' }} All changes are saved to the server database.</p><div class="dispatch-access-line"><span class="role-chip {{ $role }}">{{ ucfirst($role) }} access</span>@if ($role === 'dispatcher')<span class="scope-note">Showing records dated {{ today()->subDays(6)->format('M j') }} – {{ today()->format('M j, Y') }} only</span>@else<span class="scope-note">Full historical dispatch access</span>@endif</div></div>
        <div class="heading-actions">@if ($role === 'admin')<a class="btn alt small" href="{{ route('dispatch.staff.index') }}">Manage staff</a>@endif<form method="POST" action="{{ route('dispatch.logout') }}">@csrf<button class="btn alt" type="submit">Sign out</button></form></div>
    </div>

    <nav class="dispatch-view-tabs" aria-label="Dispatch views">
        <a class="{{ $todayOnly ? 'active' : '' }}" href="{{ route('dispatch.today') }}">Today's Dispatch <span>{{ number_format($todayLoadCount) }}</span></a>
        <a class="{{ !$todayOnly ? 'active' : '' }}" href="{{ route('dispatch.index') }}">All Loads <span>{{ number_format($role === 'admin' ? \App\Models\DispatchLoad::count() : $stats['All']) }}</span></a>
    </nav>

    @if ($errors->any()) <div class="flash error"><strong>Please check:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div> @endif
    @if (session('error')) <div class="flash error">{{ session('error') }}</div> @endif

    @if ($role === 'admin' && !$todayOnly)
    <div class="integration-card card">
        <div class="integration-copy"><h3>Spreadsheet workspace</h3><p class="note">Use the Laravel portal as your secure master record, or connect your existing Google Sheet to import and sync dispatch rows.</p></div>
        <div class="acts integration-actions">
            @if ($googleUrl)
                <a class="btn alt small" href="{{ route('dispatch.google.open') }}" target="_blank" rel="noopener">Open Google Sheet ↗</a>
            @else
                <span class="pill">Google Sheet not linked</span>
            @endif
            @if ($googleConfigured)
                <form method="POST" action="{{ route('dispatch.google.import') }}" data-confirm="Import rows from Google Sheets into this portal? Matching loads will be updated.">@csrf<button class="btn small" type="submit">Import from Google Sheet</button></form>
                <form method="POST" action="{{ route('dispatch.google.export') }}" data-confirm="This replaces values in the configured Google Sheet range with all active portal loads. Continue only if that range is dedicated to Rosewell dispatch.">@csrf<button class="btn alt small" type="submit">Sync portal to Sheet</button></form>
                <span class="pill ok">Connected</span>
            @else
                <span class="note">Connect by adding the Google service-account JSON file and spreadsheet ID to the server’s .env configuration. See README.md.</span>
            @endif
        </div>
    </div>

    <div class="import-grid">
        <form class="card import-card" method="POST" action="{{ route('dispatch.import.paste') }}">
            @csrf
            <h3>Paste Excel rows</h3>
            <p class="note">Copy the WORK day blocks from Excel and paste the tab-separated cells below.</p>
            <textarea name="paste_rows" rows="4" placeholder="Paste rows copied from Excel here…" required></textarea>
            <button class="btn small" type="submit">Import pasted rows</button>
        </form>
        <form class="card import-card" method="POST" action="{{ route('dispatch.import.file') }}" enctype="multipart/form-data">
            @csrf
            <h3>Upload spreadsheet</h3>
            <p class="note">Upload the Rosewell daily sales workbook here. When a workbook has a <strong>Sales</strong> tab, only that tab is imported; payment and staff tabs are ignored. Invoice no., remarks and payment flags are mapped.</p>
            <input type="file" name="sheet_file" accept=".xlsx,.xls,.ods,.csv,.txt" required>
            <button class="btn small" type="submit">Upload and import</button>
        </form>
    </div>
    @endif

    <div class="stats">
        <a class="stat {{ $group === 'All' ? 'on' : '' }}" href="{{ request()->fullUrlWithQuery(['group' => 'All', 'page' => 1]) }}"><b>{{ number_format($stats['All']) }}</b>All loads</a>
        @foreach (\App\Support\LoadStatus::GROUPS as $statusGroup)
            <a class="stat {{ $group === $statusGroup ? 'on' : '' }}" href="{{ request()->fullUrlWithQuery(['group' => $statusGroup, 'page' => 1]) }}"><b>{{ number_format($stats[$statusGroup]) }}</b>{{ $statusGroup }}</a>
        @endforeach
    </div>

    <form class="filter-tools" method="GET" action="{{ route($currentIndexRoute) }}">
        @if ($todayOnly)<span class="pill ok">Today · {{ today()->format('D, M j, Y') }}</span>@else<select name="day" aria-label="Work day"><option value="">All work days</option>@foreach ($days as $day)<option value="{{ \Carbon\Carbon::parse($day)->format('Y-m-d') }}" @selected(request('day') === \Carbon\Carbon::parse($day)->format('Y-m-d'))>{{ \Carbon\Carbon::parse($day)->format('D, M j, Y') }}</option>@endforeach</select>@endif
        <select name="driver" aria-label="Driver"><option value="">All drivers</option><option value="__unassigned__" @selected(request('driver') === '__unassigned__')>Unassigned / Return loads ({{ $unassignedLoadCount }})</option>@foreach ($drivers as $driver)<option value="{{ $driver }}" @selected(request('driver') === $driver)>{{ $driver }}</option>@endforeach</select>
        <select name="invoice_status" aria-label="Invoice status"><option value="">All invoice statuses</option>@foreach ($invoiceStatuses as $invoiceStatus)<option value="{{ $invoiceStatus }}" @selected(request('invoice_status') === $invoiceStatus)>{{ $invoiceStatus }}</option>@endforeach</select>
        <input type="search" name="search" value="{{ request('search') }}" placeholder="Search company, load no., city, invoice status…" aria-label="Search loads">
        <input type="hidden" name="group" value="{{ $group }}">
        <button class="btn small" type="submit">Filter</button>
        <a class="btn alt small" href="{{ route($currentIndexRoute) }}">Reset</a>
    </form>

    @php($exportQuery = request()->query())
    @if ($todayOnly) @php($exportQuery['day'] = today()->toDateString()) @endif
    <div class="dispatch-actions">
        <button class="btn" type="button" id="add-load">＋ Add load</button>
        <a class="btn alt small" href="{{ $summaryUrl }}" target="_blank" rel="noopener">Email day summary</a>
        <a class="btn alt small" href="{{ route('dispatch.export.xlsx', $exportQuery) }}">Export XLSX</a>
        <a class="btn alt small" href="{{ route('dispatch.export.csv', $exportQuery) }}">Export CSV</a>
        <button class="btn alt small" id="copy-excel" type="button" data-copy-url="{{ route('dispatch.export.tsv', $exportQuery) }}">Copy filtered rows for Excel</button>
        <span class="note">{{ number_format($loads->total()) }} result(s) · {{ $loads->perPage() }} per page</span>
    </div>

    <form id="bulk-form" method="POST" action="{{ route('dispatch.bulk.status') }}" class="bulk-toolbar" data-confirm-delete="Delete the selected loads? They can be restored using Undo.">
        @csrf
        <strong>Selected load actions</strong>
        <select name="status" aria-label="Set selected loads to status">
            @foreach (['Pending','AT PKUP','AT DEL','ON THE WAY TO DEL','DELIVERED','DEL TOMORROW','LOADED','NOT DONE','WAITING','HANDOVER','DROPPED'] as $option)<option value="{{ $option }}">{{ $option }}</option>@endforeach
        </select>
        <button class="btn small" type="submit" formaction="{{ route('dispatch.bulk.status') }}">Set status</button>
        <button class="btn alt small" type="submit" formaction="{{ route('dispatch.bulk.paid') }}">Mark applied for payment</button>
        @if ($role === 'admin')<button class="btn danger small" type="submit" formaction="{{ route('dispatch.bulk.delete') }}" data-delete-selected="1">Delete selected</button>@endif
        <button class="btn alt small" type="button" id="clear-selection">Clear selection</button><span class="note">Tick the first column in the table to select loads.</span>
    </form>

    @if (session('last_deleted_load_ids'))
        <div class="undo-bar"><span>Recently deleted loads are recoverable.</span><form method="POST" action="{{ route('dispatch.undo') }}">@csrf<button class="btn small" type="submit">Undo delete</button></form></div>
    @endif

    <div class="table-summary note">Showing {{ $loads->firstItem() ?? 0 }}–{{ $loads->lastItem() ?? 0 }} of {{ $loads->total() }} loads · ${{ number_format($boardTotals['amount'], 2) }} total amount · {{ $boardTotals['paid'] }} marked applied for payment.@if ($todayOnly) <strong>{{ $unassignedLoadCount }} unassigned / return loads</strong> are included below. @endif Status text is automatically grouped: e.g. “ETA TO DEL 6PM” is In transit; “100$ REVISED” is Needs attention.</div>
    <div class="table-wrap">
        <table id="load-table">
            <thead><tr>
                <th class="select-col"><input type="checkbox" id="select-all" aria-label="Select all visible loads"></th>
                @if ($todayOnly)<th>Today's #</th>@endif
                @php($columns = ['work_day' => 'Day', 'sequence' => 'SN', 'driver' => 'Driver', 'company' => 'Company', 'load_number' => 'Load no.', 'invoice_number' => 'Invoice no.', 'status_group' => 'Status', 'pickup' => 'Pickup', 'delivery' => 'Delivery', 'amount' => 'Amount', 'remarks_amount' => 'Remarks $', 'notes' => 'Notes', 'applied_for_payment' => 'Applied for payment', 'invoice_status' => 'Invoice status'])
                @foreach ($columns as $key => $label)
                    @php($nextDirection = ($sort === $key && $direction === 'asc') ? 'desc' : 'asc')
                    <th><a class="sort-link" href="{{ request()->fullUrlWithQuery(['sort' => $key, 'direction' => $nextDirection]) }}">{{ $label }} @if ($sort === $key){{ $direction === 'asc' ? '▲' : '▼' }}@endif</a></th>
                @endforeach
                <th>Actions</th>
            </tr></thead>
            <tbody>
            @forelse ($loads as $load)
                <tr data-load-row class="{{ blank($load->driver) ? 'unassigned-load-row' : '' }}" @if (blank($load->driver)) title="No driver assigned — review for return or backhaul" @endif>
                    <td class="select-col"><input type="checkbox" name="load_ids[]" value="{{ $load->id }}" form="bulk-form" class="load-select" aria-label="Select {{ $load->load_number }}"></td>
                    @if ($todayOnly)<td data-copy><strong>{{ ($loads->firstItem() ?? 1) + $loop->index }}</strong></td>@endif
                    <td data-copy>{{ $load->work_day?->format('D, M j') }}</td>
                    <td data-copy>{{ $load->sequence }}</td>
                    <td data-copy>@if (blank($load->driver))<span class="unassigned-driver-label"><strong>UNASSIGNED / RETURN</strong><small>Check for return or backhaul</small></span>@else{{ $load->driver }}@endif</td>
                    <td data-copy>{{ $load->company }}</td>
                    <td data-copy><strong>{{ $load->load_number }}</strong></td>
                    <td data-copy>{{ $load->invoice_number }}</td>
                    <td>
                        <form method="POST" action="{{ route('dispatch.loads.status', $load) }}" class="inline-status">
                            @csrf @method('PATCH')
                            <input class="status-input {{ \App\Support\LoadStatus::css($load->status) }}" name="status" list="status-options" value="{{ $load->status ?: 'Pending' }}" aria-label="Status for {{ $load->load_number }}">
                            <button class="icon-button" type="submit" title="Save status" aria-label="Save status">✓</button>
                        </form>
                    </td>
                    <td data-copy>{{ $load->pickup }}</td>
                    <td data-copy>{{ $load->delivery }}</td>
                    <td data-copy>{{ (float) $load->amount > 0 ? '$'.number_format((float) $load->amount, 2) : '–' }}</td>
                    <td data-copy>{{ (float) $load->remarks_amount > 0 ? '$'.number_format((float) $load->remarks_amount, 2) : '–' }}</td>
                    <td data-copy title="{{ $load->notes }}">{{ \Illuminate\Support\Str::limit($load->notes, 90) }}</td>
                    <td>
                        <form method="POST" action="{{ route('dispatch.loads.payment', $load) }}" class="paid-form">
                            @csrf @method('PATCH')
                            <input type="hidden" name="applied_for_payment" value="0">
                            <input type="checkbox" name="applied_for_payment" value="1" @checked($load->applied_for_payment) onchange="this.form.submit()" aria-label="Applied for payment {{ $load->load_number }}">
                        </form>
                    </td>
                    <td data-copy><span class="invoice-status-pill invoice-{{ \Illuminate\Support\Str::slug($load->invoice_status ?? 'not-invoiced') }}">{{ $load->invoice_status ?? 'Not invoiced' }}</span></td>
                    <td><div class="row-actions">
                        @if ($load->load_number)<a class="btn chain-link tiny" href="{{ \App\Support\OutlookLinks::search($load) }}" target="_blank" rel="noopener" title="Search Outlook mail for load {{ $load->load_number }}">Email chain ↗</a>@endif
                        <a class="btn tiny" href="{{ \App\Support\OutlookLinks::email($load) }}" target="_blank" rel="noopener">New email</a>
                        <a class="btn alt tiny" href="{{ \App\Support\OutlookLinks::calendar($load) }}" target="_blank" rel="noopener">Calendar</a>
                        <a class="btn alt tiny" href="{{ \App\Support\OutlookLinks::desktopEmail($load) }}">Desktop</a>
                        <button class="btn alt tiny" type="button" data-edit-load data-update-url="{{ route('dispatch.loads.update', $load) }}" data-load="{{ json_encode(['work_day' => $load->work_day?->format('Y-m-d'), 'sequence' => $load->sequence, 'driver' => $load->driver, 'company' => $load->company, 'load_number' => $load->load_number, 'invoice_number' => $load->invoice_number, 'status' => $load->status, 'pickup' => $load->pickup, 'delivery' => $load->delivery, 'amount' => $load->amount, 'remarks_amount' => $load->remarks_amount, 'notes' => $load->notes, 'applied_for_payment' => $load->applied_for_payment, 'invoice_status' => $load->invoice_status], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG) }}">Edit</button>
                        <form method="POST" action="{{ route('dispatch.loads.copy', $load) }}">@csrf<button class="btn alt tiny" type="submit">Copy</button></form>
                        <form method="POST" action="{{ route('dispatch.loads.destroy', $load) }}" data-confirm="Move this load to deleted records? You can undo it.">@csrf @method('DELETE')<button class="btn danger tiny" type="submit">Delete</button></form>
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="{{ $todayOnly ? 17 : 16 }}" class="empty-state">No loads match these filters yet. Import spreadsheet rows or choose “Add load” to get started.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <datalist id="status-options"><option>DELIVERED</option><option>AT PKUP</option><option>AT DEL</option><option>ON THE WAY TO DEL</option><option>DEL TOMORROW</option><option>LOADED</option><option>NOT DONE</option><option>WAITING</option><option>HANDOVER</option><option>DROPPED</option></datalist>
    <div class="pagination-wrap">{{ $loads->links() }}</div>

    @if ($role === 'admin' && !$todayOnly)
    <div class="danger-zone card">
        <div><h3>Clear dispatch board</h3><p class="note">Moves all active loads to deleted records. This does not permanently erase them, and Undo is available immediately after clearing.</p></div>
        <form method="POST" action="{{ route('dispatch.clear') }}" data-confirm="Move EVERY active load to deleted records? You can undo this action immediately afterward.">@csrf<button class="btn danger small" type="submit">Clear all loads</button></form>
    </div>
    @endif

    <dialog class="load-modal" id="load-modal" data-auto-open="{{ $errors->any() ? '1' : '0' }}" data-old-update-url="{{ old('_modal_update_url') }}">
        <div class="modal-shell">
            <div class="modal-top"><div><p class="eyebrow">ROSEWELL DISPATCH</p><h2 id="load-modal-title">Create a load</h2><p class="note">Keep your freight record accurate. Required fields are marked.</p></div><button class="modal-close" type="button" data-close-modal aria-label="Close dialog">×</button></div>
            <form method="POST" action="{{ route('dispatch.loads.store') }}" id="load-modal-form" class="modal-form">
                @csrf
                <input type="hidden" name="_method" id="load-modal-method" value="PUT" disabled>
                <input type="hidden" name="_modal_update_url" id="modal-update-url" value="{{ old('_modal_update_url') }}">
                <div class="form-grid modal-fields">
                    <div><label for="modal-work-day">Work day *</label><input id="modal-work-day" name="work_day" type="date" value="{{ old('work_day', today()->toDateString()) }}" required></div>
                    <div><label for="modal-sequence"># / SN</label><input id="modal-sequence" name="sequence" value="{{ old('sequence') }}" maxlength="30"></div>
                    <div><label for="modal-driver">Driver</label><input id="modal-driver" name="driver" value="{{ old('driver') }}" maxlength="160"></div>
                    <div><label for="modal-company">Company *</label><input id="modal-company" name="company" value="{{ old('company') }}" maxlength="190" required></div>
                    <div><label for="modal-load-number">Load number</label><input id="modal-load-number" name="load_number" value="{{ old('load_number') }}" maxlength="100"></div>
                    <div><label for="modal-invoice-number">Invoice number</label><input id="modal-invoice-number" name="invoice_number" value="{{ old('invoice_number') }}" maxlength="120"></div>
                    <div><label for="modal-status">Load status</label><input id="modal-status" name="status" list="status-options" value="{{ old('status', 'Pending') }}" maxlength="120"></div>
                    <div><label for="modal-invoice-status">Invoice status</label><select id="modal-invoice-status" name="invoice_status">@foreach ($invoiceStatuses as $invoiceStatus)<option value="{{ $invoiceStatus }}" @selected(old('invoice_status', 'Not invoiced') === $invoiceStatus)>{{ $invoiceStatus }}</option>@endforeach</select></div>
                    <div><label for="modal-pickup">Pickup</label><input id="modal-pickup" name="pickup" value="{{ old('pickup') }}" maxlength="190"></div>
                    <div><label for="modal-delivery">Delivery</label><input id="modal-delivery" name="delivery" value="{{ old('delivery') }}" maxlength="190"></div>
                    <div><label for="modal-amount">Amount · CAD</label><input id="modal-amount" name="amount" type="number" min="0" step="0.01" value="{{ old('amount', '0.00') }}"></div>
                    <div><label for="modal-remarks-amount">Remarks amount</label><input id="modal-remarks-amount" name="remarks_amount" type="number" min="0" step="0.01" value="{{ old('remarks_amount', '0.00') }}"></div>
                    <div class="full"><label for="modal-notes">Notes / payment remarks</label><textarea id="modal-notes" name="notes" rows="3">{{ old('notes') }}</textarea></div>
                    <div class="full"><label class="checkbox-label"><input id="modal-applied" type="checkbox" name="applied_for_payment" value="1" @checked(old('applied_for_payment'))> Applied for payment</label></div>
                </div>
                <div class="modal-footer"><span class="note">Changes are saved to the secure dispatch database.</span><div><button class="btn alt" type="button" data-close-modal>Cancel</button><button class="btn" type="submit" id="load-modal-save">Save load</button></div></div>
            </form>
        </div>
    </dialog>
</div>
</section>
@endsection
@push('scripts')<script src="{{ asset('js/dispatch.js') }}" defer></script>@endpush
