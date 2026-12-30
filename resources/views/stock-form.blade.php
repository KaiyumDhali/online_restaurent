@extends('layout')
@section('content')
<h1>{{ $action==='produce'?'Record production':'Stock adjustment' }}</h1>
<form method="post" action="{{ route('stock.save',$action) }}" class="panel">@csrf
<div class="fields"><div><label>Product</label><select name="product_id" required><option value="">Select</option>@foreach($products as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
<div><label>Quantity</label><input name="quantity" type="number" min=".001" step=".001" required></div>
<div><label>Date</label><input name="date" type="date" value="{{ date('Y-m-d') }}" required></div>
@if($action==='adjust')
<div><label>Movement type</label><select name="type">@foreach(['Opening','AdjustmentIn','Damage','ByProductIn'] as $type)<option>{{ $type }}</option>@endforeach</select></div>
<div><label>Unit cost</label><input name="cost" type="number" min="0" step=".01" value="0"></div>
@endif
<div><label>Location</label><select name="location_id"><option value="">Unspecified</option>
@foreach($locations as $id=>$name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select></div>
</div><p><button>Post movement</button></p></form>
@endsection
