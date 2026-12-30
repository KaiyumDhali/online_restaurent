@extends('layout')
@section('content')
<h1>Tables</h1><p><a class="btn quiet" href="{{ route('records','dining_tables') }}">Manage tables</a></p>
<div class="floor">@forelse($tables as $t)
@php($state=in_array($t->name,$busy)?'busy':(in_array($t->name,$booked)?'booked':'free'))
<a class="seat {{ $state }}" href="{{ route('document.new','sale') }}?table={{ urlencode($t->name) }}"><strong>{{ $t->name }}</strong>
<span>{{ ['busy'=>'Order in kitchen','booked'=>'Booked today','free'=>'Free'][$state] }}</span></a>
@empty<p>No tables yet. Use “Manage tables” to add your first one.</p>@endforelse</div>
@endsection
