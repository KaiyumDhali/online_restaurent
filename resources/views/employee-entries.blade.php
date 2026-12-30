@extends('layout')
@section('content')
<h1>Employee ledger</h1>
<form method="post" action="/employee-entries" class="panel">@csrf
<div class="fields"><div><label>Employee</label><select name="employee_id" required><option value="">Select</option>@foreach($employees as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
<div><label>Date</label><input type="date" name="entry_date" value="{{ date('Y-m-d') }}" required></div>
<div><label>Type</label><select name="type">@foreach(['Salary','Bonus','Advance','Payment','Opening'] as $t)<option>{{ $t }}</option>@endforeach</select></div>
@foreach(['debit','credit'] as $k)<div><label>{{ ucfirst($k) }}</label><input name="{{ $k }}" type="number" min="0" step=".01" value="0" required></div>@endforeach
<div><label>Remarks</label><input name="remarks"></div></div><p><button>Post entry</button></p></form>
@include('table')
@endsection