@extends('layout')
@section('content')
<h1>Finance & banking</h1>
<form method="post" action="/finance" class="panel">@csrf
<div class="fields"><div><label>Type</label><select name="type">@foreach(['Income','Expense','Deposit','Withdraw','Reconciliation','AssetPurchase'] as $t)<option>{{ $t }}</option>@endforeach</select></div>
<div><label>Date</label><input name="entry_date" type="date" value="{{ date('Y-m-d') }}" required></div>
<div><label>Amount</label><input name="amount" type="number" min=".01" step=".01" required></div>
<div><label>Bank account</label><select name="bank_id"><option value="">None</option>@foreach($banks as $id=>$name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></div>
<div><label>Title</label><select name="title_id"><option value="">None</option>@foreach($expenses as $id=>$name)<option value="{{ $id }}">{{ $name }} (expense)</option>@endforeach
@foreach($income as $id=>$name)<option value="{{ $id }}">{{ $name }} (income)</option>@endforeach</select></div>
<div><label>Remarks</label><input name="remarks"></div></div><p><button>Save entry</button></p></form>
@include('table')
@endsection