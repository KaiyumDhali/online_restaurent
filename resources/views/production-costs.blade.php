@extends('layout')
@section('content')
<h1>Production costs</h1>
<form method="post" action="/production-costs" class="panel">
@csrf
<div class="fields">
<div><label>Cost title</label><select name="title_id" required><option value="">Select</option>
@foreach($titles as $id=>$name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select></div>
<div><label>Date</label><input name="entry_date" type="date" value="{{ date('Y-m-d') }}" required></div>
<div><label>Batch number</label><input name="batch_no"></div>
<div><label>Amount</label><input name="amount" type="number" min=".01" step=".01" required></div>
</div>
<p><button>Post cost</button></p>
</form>
@include('table')
@endsection