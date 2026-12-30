@extends('layout')
@section('content')
<h1>Asset purchases & movements</h1>
<form method="post" action="/asset-entries" class="panel">
@csrf
<div class="fields">
<div><label>Asset</label><select name="asset_id" required><option value="">Select</option>
@foreach($assets as $id=>$name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select></div>
<div><label>Type</label><select name="type"><option>Purchase</option><option>Disposal</option></select></div>
<div><label>Date</label><input name="entry_date" type="date" value="{{ date('Y-m-d') }}" required></div>
<div><label>Quantity</label><input name="quantity" type="number" min=".001" step=".001" required></div>
<div><label>Total amount</label><input name="amount" type="number" min="0" step=".01" required></div>
<div><label>Remarks</label><input name="remarks"></div>
</div>
<p><button>Post asset movement</button></p>
</form>
@include('table')
@endsection