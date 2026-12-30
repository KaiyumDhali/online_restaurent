@extends('layout')
@section('content')
<h1>Dashboard</h1><p class="muted">Restaurant activity at a glance.</p>
<div class="cards">@foreach($stats as $label=>$value)<div class="card"><div class="muted">{{ $label }}</div><div class="metric">{{ number_format($value,2) }}</div></div>@endforeach</div>
<div class="panel"><h2>Quick actions</h2><div class="toolbar">
<a class="btn" href="{{ route('document.new','sale') }}">New sale</a>
<a class="btn" href="{{ route('document.new','purchase') }}">New purchase</a>
<a class="btn quiet" href="{{ route('inventory') }}">View inventory</a>
</div></div>
@endsection