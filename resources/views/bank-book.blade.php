@extends('layout')
@section('content')
<h1>Bank book</h1>
<p><a class="btn" href="{{ route('bank.statement') }}">Reconcile bank statement</a></p>
<div class="cards">
@foreach($balances as $b)
<div class="card"><a href="{{ route('bank.book',['bank'=>$b->id]) }}">{{ $b->name }}</a><div class="metric">{{ number_format($b->balance,2) }}</div></div>
@endforeach
</div>
<form method="post" action="/bank-book" class="panel">
@csrf
<h2>Post bank entry</h2>
<div class="fields">
<div><label>Account</label><select name="bank_id" required><option value="">Select</option>
@foreach($banks as $id=>$name)
<option value="{{ $id }}" @selected($selected==$id)>{{ $name }}</option>
@endforeach
</select></div>
<div><label>Date</label><input name="entry_date" type="date" value="{{ date('Y-m-d') }}" required></div>
<div><label>Deposit</label><input name="deposit" type="number" min="0" step=".01" value="0" required></div>
<div><label>Withdrawal</label><input name="withdraw" type="number" min="0" step=".01" value="0" required></div>
<div><label>Reference</label><input name="reference"></div>
<div><label>Remarks</label><input name="remarks"></div>
</div>
<label><input type="checkbox" name="initial" value="1"> Opening entry</label>
<p><button>Post entry</button></p>
</form>
@include('table')
@endsection
