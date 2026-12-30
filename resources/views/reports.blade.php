@extends('layout')
@section('content')
<h1>Reports</h1>
<form class="panel no-print" method="get">
<div class="fields">
<div><label>Report</label><select name="kind">
@foreach(['sale','purchase','purchase_return','entertainment','stock','customer','supplier','finance','employee','product','profit_daily','profit_monthly','bank','production_cost','asset','reservation','kitchen'] as $k)
<option value="{{ $k }}" @selected($kind===$k)>{{ ucwords(str_replace('_',' ',$k)) }}</option>
@endforeach
</select></div>
<div><label>From</label><input type="date" name="from" value="{{ request('from') }}"></div>
<div><label>To</label><input type="date" name="to" value="{{ request('to') }}"></div>
@if($entities->isNotEmpty())
<div><label>Record</label><select name="entity"><option value="">All</option>
@foreach($entities as $id=>$name)
<option value="{{ $id }}" @selected(request('entity')==$id)>{{ $name }}</option>
@endforeach
</select></div>
@endif
</div>
<p class="toolbar"><button>Run report</button><button name="csv" value="1" class="quiet">Export CSV</button><button type="button" class="quiet" onclick="window.print()">Print</button></p>
</form>
<div class="cards">
@foreach($totals as $label=>$value)
<div class="card"><div class="muted">{{ ucfirst($label) }}</div><div class="metric">{{ number_format($value,$label==='quantity'?3:2) }}</div></div>
@endforeach
</div>
@include('table')
@endsection
