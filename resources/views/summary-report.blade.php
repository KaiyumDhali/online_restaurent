@extends('layout')
@section('content')
<h1>{{ ucwords(str_replace('_',' ',$kind)) }} report</h1>
<form method="get" class="panel">
<input type="hidden" name="kind" value="{{ $kind }}">
<div class="fields">
<div><label>From</label><input type="date" name="from" value="{{ request('from') }}"></div>
<div><label>To</label><input type="date" name="to" value="{{ request('to') }}"></div>
</div>
<p class="toolbar"><button>Run report</button><button name="csv" value="1" class="quiet">Export CSV</button>
<a href="{{ route('reports') }}">All reports</a></p>
</form>
@if($kind!=='product')
<p class="muted">Estimated profit uses recorded sales excluding VAT, outgoing stock unit cost, and income and expense entries.</p>
@endif
<div class="panel tablewrap"><table>
@if($rows->isNotEmpty())
<thead><tr>
@foreach(array_keys((array)$rows->first()) as $key)
<th>{{ ucwords(str_replace('_',' ',$key)) }}</th>
@endforeach
</tr></thead>
@endif
<tbody>
@forelse($rows as $row)
<tr>
@foreach((array)$row as $value)
<td>{{ $value }}</td>
@endforeach
</tr>
@empty
<tr><td>No records.</td></tr>
@endforelse
</tbody></table></div>
@endsection