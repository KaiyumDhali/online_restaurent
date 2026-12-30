@extends('layout')
@section('content')
<h1>Today</h1>
<div class="toolbar"><a class="btn" href="{{ route('document.new','sale') }}">New sale</a><a class="btn quiet" href="{{ route('tables') }}">Tables</a><a class="btn quiet" href="{{ route('kitchen') }}">Kitchen ({{ $pending }})</a><a class="btn quiet" href="{{ route('document.new','purchase') }}">New purchase</a></div>
<div class="cards">@foreach($stats as $label=>$value)<div class="card"><div class="muted">{{ $label }}</div><div class="metric">{{ number_format($value,2) }}</div></div>@endforeach</div>
<div class="cards wide">
<div class="panel"><h2>Low stock</h2>@forelse($low as $p)<p>{{ $p->name }}: <strong>{{ (float)$p->balance }}</strong> left</p>@empty<p class="muted">Nothing is running low.</p>@endforelse</div>
<div class="panel"><h2>Top sellers</h2>@forelse($top as $p)<p>{{ $p->name }}: <strong>{{ (float)$p->qty }}</strong></p>@empty<p class="muted">No sales yet today.</p>@endforelse</div>
<div class="panel"><h2>Reservations</h2>@forelse($bookings as $b)<p>{{ \Illuminate\Support\Carbon::parse($b->reserved_at)->format('g:i A') }}, {{ $b->name }}, table {{ $b->table_name }}</p>@empty<p class="muted">No bookings today.</p>@endforelse</div>
</div>
@endsection
