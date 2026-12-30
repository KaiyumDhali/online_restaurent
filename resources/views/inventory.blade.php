@extends('layout')
@section('content')
<h1>Inventory balances</h1><div class="toolbar"><a class="btn" href="{{ route('stock.form','adjust') }}">Adjust stock</a><a class="btn quiet" href="{{ route('movements') }}">Movement history</a></div>
<form method="get" class="panel">
<label>Location</label><select name="location" onchange="this.form.submit()">
<option value="">All locations</option>
@foreach($locations as $id=>$name)
<option value="{{ $id }}" @selected($location==$id)>{{ $name }}</option>
@endforeach
</select>
</form>
@include('table')
@endsection
