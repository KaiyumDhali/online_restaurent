@extends('layout')
@section('content')
<h1>{{ ucfirst($kind) }}</h1>
@if($kind!=='purchase_return')
<div class="toolbar"><a class="btn" href="{{ route('document.new',$kind) }}">New {{ $kind }}</a></div>
@endif
<div class="panel tablewrap"><table><tr><th>Number</th><th>Date</th><th>Total</th><th>Paid</th><th>Balance</th></tr>
@forelse($rows as $r)<tr><td><a href="{{ route('document.show',$r->id) }}">{{ $r->number }}</a></td><td>{{ $r->document_date }}</td><td>{{ $r->total }}</td><td>{{ $r->paid }}</td><td>{{ number_format($r->total-$r->paid,2) }}</td></tr>
@empty<tr><td colspan="5">No documents yet.</td></tr>@endforelse</table>{{ $rows->links() }}</div>
@endsection
