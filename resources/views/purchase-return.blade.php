@extends('layout')
@section('content')
<h1>Purchase return · {{ $doc->number }}</h1>
<form class="panel" method="post" action="/purchases/{{ $doc->id }}/return">
@csrf
<input type="hidden" name="request_key" value="{{ (string) \Illuminate\Support\Str::uuid() }}">
<div class="fields">
<div><label>Return date</label><input name="date" type="date" min="{{ $doc->document_date }}" value="{{ date('Y-m-d') }}" required></div>
<div><label>Stock location</label><select name="location_id"><option value="">All locations</option>
@foreach($locations as $id=>$name)
<option value="{{ $id }}">{{ $name }}</option>
@endforeach
</select></div>
</div>
<div class="tablewrap"><table>
<thead><tr><th>Product</th><th>Purchased</th><th>Already returned</th><th>Unit price</th><th>Return quantity</th></tr></thead>
<tbody>
@forelse($lines as $line)
<tr>
<td>{{ $line->name }}<input type="hidden" name="lines[{{ $loop->index }}][source_line_id]" value="{{ $line->id }}"></td>
<td>{{ $line->quantity }}</td><td>{{ $line->returned }}</td><td>{{ $line->price }}</td>
<td><input type="number" min="0" max="{{ $line->quantity-$line->returned }}" step=".001" name="lines[{{ $loop->index }}][quantity]" value="0" required></td>
</tr>
@empty
<tr><td colspan="5">No linked purchase lines are available for return.</td></tr>
@endforelse
</tbody></table></div>
<label>Remarks</label><textarea name="remarks"></textarea>
<p><button>Post purchase return</button></p>
</form>
@endsection