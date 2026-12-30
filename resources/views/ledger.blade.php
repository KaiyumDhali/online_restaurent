@extends('layout')
@section('content')
<h1>{{ ucfirst($type) }} ledger · {{ $party->name }}</h1><div class="card"><div class="muted">Balance (credit less debit)</div><div class="metric">{{ number_format($balance,2) }}</div></div>
<form class="panel" method="post" action="{{ route('payment',[$type,$id]) }}">@csrf
<h2>Record payment</h2><div class="fields"><div><label>Date</label><input type="date" name="date" value="{{ date('Y-m-d') }}" required></div>
<div><label>Amount</label><input type="number" name="amount" min=".01" step=".01" required></div>
<div><label>Method</label><select name="payment_type">@foreach(['Cash','Card','Cheque','bKash','Bank'] as $method)<option>{{ $method }}</option>@endforeach</select></div></div>
<div class="fields">
<div><label>Payment reference</label><input name="reference"></div>
<div><label>Bank name</label><input name="bank_name"></div>
<div><label>Cheque date</label><input name="cheque_date" type="date"></div>
<div><label>Remarks</label><input name="remarks"></div>
</div>
<p><button>Post payment</button></p></form>
<details class="panel">
<summary>Post opening balance</summary>
<form method="post" action="/ledger/{{ $type }}/{{ $id }}/opening">
@csrf
<div class="fields">
<div><label>Date</label><input type="date" name="date" value="{{ date('Y-m-d') }}" required></div>
<div><label>Amount</label><input type="number" min=".01" step=".01" name="amount" required></div>
<div><label>Direction</label><select name="direction"><option>Credit</option><option>Debit</option></select></div>
<div><label>Remarks</label><input name="remarks"></div>
</div><p><button>Post opening balance</button></p>
</form>
</details>
@include('table')
@endsection