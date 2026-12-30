@extends('layout')
@section('content')
<h1>{{ $definition[0] }}</h1>
<div class="toolbar"><a class="btn" href="{{ route('record.new',$module) }}">Add record</a></div>
<div class="panel tablewrap"><table><thead><tr><th>ID</th>@foreach(array_slice($definition,1) as $f)<th>{{ ucwords(str_replace('_',' ',explode(':',$f)[0])) }}</th>@endforeach<th>Actions</th></tr></thead>
<tbody>@forelse($rows as $row)<tr><td>{{ $row->id }}</td>
@foreach(array_slice($definition,1) as $f)@php $key=explode(':',$f)[0]; @endphp<td>{{ $row->$key }}</td>@endforeach
<td><a href="{{ route('record.edit',[$module,$row->id]) }}">Edit</a>
@if(in_array($module,['customers','suppliers'])) · <a href="{{ route('ledger',[$module==='customers'?'customer':'supplier',$row->id]) }}">Ledger</a>@endif</td></tr>
@empty<tr><td colspan="20">No records yet.</td></tr>@endforelse</tbody></table>{{ $rows->links() }}</div>
@endsection