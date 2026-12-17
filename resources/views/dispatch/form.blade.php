@extends('layouts.site')
@section('title', $load->exists ? 'Edit load' : 'Add load')
@push('head')<meta name="robots" content="noindex,nofollow">@endpush
@section('content')
<section class="section"><div class="wrap dispatch-wrap">
    <p class="eyebrow">DISPATCH PORTAL</p>
    <h1 class="page-title">{{ $load->exists ? 'Edit load '.$load->load_number : 'Add load' }}</h1>
    <p class="lead">Update the details below. The load will be saved in the Rosewell dispatch database.</p>
    @if ($errors->any())<div class="flash error"><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @if ($load->quoteRequest)
        <div class="result-card"><strong>Created from public quote request</strong><p>{{ $load->quoteRequest->contact_name }} · {{ $load->quoteRequest->email }} · {{ $load->quoteRequest->service }}</p><p>{{ $load->quoteRequest->freight_details }}</p></div>
    @endif
    <form method="POST" action="{{ $load->exists ? route('dispatch.loads.update', $load) : route('dispatch.loads.store') }}" class="card form-card">
        @csrf
        @if ($load->exists) @method('PUT') @endif
        <div class="form-grid">
            <div><label for="work_day">Work day</label><input id="work_day" name="work_day" type="date" value="{{ old('work_day', $load->work_day?->format('Y-m-d') ?? now()->toDateString()) }}" required></div>
            <div><label for="sequence"># / SN</label><input id="sequence" name="sequence" value="{{ old('sequence', $load->sequence) }}" maxlength="30"></div>
            <div><label for="driver">Driver</label><input id="driver" name="driver" value="{{ old('driver', $load->driver) }}" maxlength="160" list="driver-options"><datalist id="driver-options">@foreach ($driverOptions as $driver)<option value="{{ $driver }}">@endforeach</datalist></div>
            <div><label for="company">Company</label><input id="company" name="company" value="{{ old('company', $load->company) }}" maxlength="190" required></div>
            <div><label for="load_number">Load no.</label><input id="load_number" name="load_number" value="{{ old('load_number', $load->load_number) }}" maxlength="100"></div>
            <div><label for="invoice_number">Invoice no.</label><input id="invoice_number" name="invoice_number" value="{{ old('invoice_number', $load->invoice_number) }}" maxlength="120"></div>
            <div><label for="status">Load status</label><input id="status" name="status" value="{{ old('status', $load->status ?: 'Pending') }}" maxlength="120" list="status-options"><datalist id="status-options"><option>DELIVERED</option><option>AT PKUP</option><option>AT DEL</option><option>ON THE WAY TO DEL</option><option>DEL TOMORROW</option><option>LOADED</option><option>NOT DONE</option><option>WAITING</option><option>HANDOVER</option><option>DROPPED</option></datalist></div>
            <div><label for="invoice_status">Invoice status</label><select id="invoice_status" name="invoice_status">@foreach (\App\Models\DispatchLoad::INVOICE_STATUSES as $invoiceStatus)<option value="{{ $invoiceStatus }}" @selected(old('invoice_status', $load->invoice_status ?? 'Not invoiced') === $invoiceStatus)>{{ $invoiceStatus }}</option>@endforeach</select></div>
            <div><label for="pickup">Pickup</label><input id="pickup" name="pickup" value="{{ old('pickup', $load->pickup) }}" maxlength="190"></div>
            <div><label for="delivery">Delivery</label><input id="delivery" name="delivery" value="{{ old('delivery', $load->delivery) }}" maxlength="190"></div>
            <div><label for="amount">Amount $ CAD</label><input id="amount" name="amount" inputmode="decimal" type="number" min="0" step="0.01" value="{{ old('amount', $load->amount ?? 0) }}"></div>
            <div><label for="remarks_amount">Remarks $</label><input id="remarks_amount" name="remarks_amount" inputmode="decimal" type="number" min="0" step="0.01" value="{{ old('remarks_amount', $load->remarks_amount ?? 0) }}"></div>
            <div class="full"><label for="notes">Notes / payment remarks</label><textarea id="notes" name="notes" rows="4">{{ old('notes', $load->notes) }}</textarea></div>
            <div class="full"><label class="checkbox-label"><input type="checkbox" name="applied_for_payment" value="1" @checked(old('applied_for_payment', $load->applied_for_payment))> Applied for payment</label></div>
            <div class="full form-actions"><button class="btn" type="submit">Save load</button><a class="btn alt" href="{{ route('dispatch.index') }}">Cancel</a></div>
        </div>
    </form>
</div></section>
@endsection
