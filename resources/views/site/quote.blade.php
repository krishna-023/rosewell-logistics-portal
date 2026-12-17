@extends('layouts.site')
@section('title', 'Request a quote')
@section('content')
<section class="section"><div class="wrap narrow">
    <p class="eyebrow">FREIGHT QUOTE</p><h1 class="page-title">Request a quote</h1>
    <p class="lead">Tell us about the load. Your request is saved securely and appears in the dispatch portal with status QUOTED.</p>

    @if ($errors->any())
        <div class="flash error"><strong>Please check the form:</strong><ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    @if (session('quote_reference'))
        <div class="result-card">
            <h3>Quote {{ session('quote_reference') }} saved.</h3>
            <p>Your request has been added to the dispatch portal. @if (session('quote_email_sent')) A notification email was sent to dispatch. @else The request was saved, but the dispatch notification email could not be sent through the current mail configuration. @endif</p>
            <div class="hero-actions"><a class="btn small" href="{{ session('quote_outlook_url') }}" target="_blank" rel="noopener">Send in Outlook</a><a class="btn alt small" href="{{ session('quote_mailto_url') }}">Open desktop app</a><a class="btn alt small" href="{{ route('dispatch.index') }}">View in portal</a></div>
        </div>
    @endif

    <form method="POST" action="{{ route('quote.store') }}" class="card form-card">
        @csrf
        <div class="form-grid">
            <div><label for="contact_name">Your name</label><input id="contact_name" name="contact_name" value="{{ old('contact_name') }}" required maxlength="160" autocomplete="name"></div>
            <div><label for="company_name">Company</label><input id="company_name" name="company_name" value="{{ old('company_name') }}" maxlength="160" autocomplete="organization"></div>
            <div><label for="email">Email</label><input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email"></div>
            <div><label for="phone">Phone</label><input id="phone" type="tel" name="phone" value="{{ old('phone') }}" maxlength="50" autocomplete="tel"></div>
            <div><label for="service">Service</label><select id="service" name="service" required>
                @foreach (['FTL tri-axle', 'LTL', 'Straight truck with tailgate'] as $service)
                    <option value="{{ $service }}" @selected(old('service', request('service', 'FTL tri-axle')) === $service)>{{ $service }}</option>
                @endforeach
            </select></div>
            <div><label for="pickup_date">Pickup date</label><input id="pickup_date" type="date" name="pickup_date" value="{{ old('pickup_date') }}" min="{{ now()->toDateString() }}" required></div>
            <div><label for="pickup_city">Pickup city</label><input id="pickup_city" name="pickup_city" value="{{ old('pickup_city') }}" required maxlength="160"></div>
            <div><label for="delivery_city">Delivery city</label><input id="delivery_city" name="delivery_city" value="{{ old('delivery_city') }}" required maxlength="160"></div>
            <div class="full"><label for="freight_details">Freight details</label><textarea id="freight_details" name="freight_details" rows="4" maxlength="5000" placeholder="Commodity, weight, pallets, dimensions, special handling">{{ old('freight_details') }}</textarea></div>
            <div class="full"><button class="btn" type="submit">Save quote request</button></div>
        </div>
    </form>
</div></section>
@endsection
