@extends('layouts.site')
@section('title', 'Services')
@section('content')
<section class="section"><div class="wrap">
    <p class="eyebrow">OUR SERVICES</p><h1 class="page-title">The right equipment for your freight.</h1>
    <p class="lead">Pick the equipment that fits the freight. Not sure? Send us the details and we will recommend one.</p>
    <div class="grid three service-grid">
        <article class="card red"><h3>FTL tri-axle</h3><p>Full truckload moves on tri-axle equipment for heavy or high-volume freight that needs its own truck.</p><a class="btn small" href="{{ route('quote.create', ['service' => 'FTL tri-axle']) }}">Quote this</a></article>
        <article class="card red"><h3>LTL</h3><p>Pay for the space you use. Less-than-truckload service for pallets and partial loads.</p><a class="btn small" href="{{ route('quote.create', ['service' => 'LTL']) }}">Quote this</a></article>
        <article class="card red"><h3>Straight truck with tailgate</h3><p>Liftgate delivery for sites with no dock: job sites, retail stores and residential addresses.</p><a class="btn small" href="{{ route('quote.create', ['service' => 'Straight truck with tailgate']) }}">Quote this</a></article>
    </div>
</div></section>
@endsection
