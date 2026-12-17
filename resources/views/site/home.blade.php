@extends('layouts.site')
@section('title', 'Trucking from Georgetown, Ontario')
@section('content')
<section class="hero">
    <div class="wrap hero-inner">
        <div>
            <p class="eyebrow">ROSEWELL LOGISTICS INC. · GEORGETOWN, ONTARIO</p>
            <h1>Freight on time, <span>every time.</span></h1>
            <p>Rosewell Logistics moves full truckloads, partial loads and tailgate deliveries from our base in Georgetown, Ontario. Call dispatch and talk to a person who knows where your load is.</p>
            <div class="hero-actions"><a class="btn" href="{{ route('quote.create') }}">Request a quote</a><a class="btn alt" href="tel:+19057669401">905 766 9401</a></div>
        </div>
        <div class="logistics-scene" aria-label="Animated 3D logistics scene with warehouse, freight containers and a transport truck" role="img">
            <div class="scene-orbit orbit-one"></div><div class="scene-orbit orbit-two"></div>
            <div class="warehouse-3d"><div class="warehouse-roof"></div><div class="warehouse-front"><span></span><span></span><span></span><b>ROSEWELL<br>LOGISTICS</b></div><div class="warehouse-side"></div></div>
            <div class="container-stack"><i></i><i></i><i></i><i></i></div>
            <div class="truck-3d"><div class="truck-trailer"><span>ROSEWELL</span></div><div class="truck-cab"></div><b class="wheel wheel-a"></b><b class="wheel wheel-b"></b><b class="wheel wheel-c"></b></div>
            <div class="scene-road"><span></span></div>
            <div class="scene-label label-air">GLOBAL REACH</div><div class="scene-label label-ground">FREIGHT · STORAGE · DELIVERY</div>
        </div>
    </div>
</section>
<div class="band"><div class="wrap band-inner">
    <div><b>FTL tri-axle</b><span>Full truckloads</span></div>
    <div><b>LTL</b><span>Less-than-truckload</span></div>
    <div><b>Straight truck</b><span>With tailgate</span></div>
    <div><b>CVOR 214-937-338</b><span>WSIB 9636622</span></div>
</div></div>
<section class="section"><div class="wrap">
    <h2>Why shippers call us back</h2>
    <div class="grid three">
        <article class="card red"><h3>Direct dispatch</h3><p>Phone or email dispatch and get a confirmed load, not a ticket number.</p></article>
        <article class="card red"><h3>Confirmations in writing</h3><p>Every confirmed load can be sent by email with pickup, delivery and rate details, plus a calendar entry for the work date.</p></article>
        <article class="card red"><h3>Licensed and insured</h3><p>Operating under CVOR 214-937-338 with WSIB coverage, so your freight is in compliant hands.</p></article>
    </div>
</div></section>
@endsection
