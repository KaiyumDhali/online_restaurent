@extends('layout')
@section('content')
<h1>Kitchen orders</h1><div class="panel tablewrap"><table><tr><th>Order</th><th>Table</th><th>Product</th><th>Qty</th><th>Status</th></tr>
@forelse($rows as $row)<tr><td>{{ $row->number }}</td><td>{{ $row->table_name }}</td><td>{{ $row->name }}</td><td>{{ $row->quantity }}</td>
<td><form class="inline" method="post" action="/kitchen/{{ $row->id }}">@csrf<select name="status">@foreach(['Pending','Preparing','Ready','Completed'] as $s)<option @selected($row->status===$s)>{{ $s }}</option>@endforeach</select><button>Update</button></form></td></tr>
@empty<tr><td colspan="5">No orders.</td></tr>@endforelse</table>{{ $rows->links() }}</div>
@endsection