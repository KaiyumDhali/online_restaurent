@extends('layout')
@section('content')
<h1>Kitchen orders</h1>
<div class="floor">@forelse($rows as $row)
@php($next=['Pending'=>'Preparing','Preparing'=>'Ready','Ready'=>'Completed'][$row->status] ?? 'Completed')
<div class="card ticket {{ strtolower($row->status) }}"><strong>{{ (float)$row->quantity }} × {{ $row->name }}</strong>
<p>Table {{ $row->table_name ?: 'takeaway' }}, {{ $row->number }}<br>{{ $row->status }}</p>
<form method="post" action="/kitchen/{{ $row->id }}">@csrf<input type="hidden" name="status" value="{{ $next }}"><button>Mark {{ strtolower($next) }}</button></form></div>
@empty<p>No open orders.</p>@endforelse</div>{{ $rows->links() }}
@endsection
@push('scripts')<script>setTimeout(()=>location.reload(),20000)</script>@endpush
