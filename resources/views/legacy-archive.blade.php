@extends('layout')
@section('content')
<h1>Desktop archive</h1>
<p class="muted">Original exported records are preserved here. Image data and payment identifiers are omitted from this view.</p>
<form class="panel" method="get">
<label>Source table</label>
<select name="source" onchange="this.form.submit()">
@foreach($sources as $table)
<option value="{{ $table }}" @selected($source===$table)>{{ $table }}</option>
@endforeach
</select>
</form>
@forelse($rows as $row)
<div class="panel">
<h2>{{ $source }} · record {{ $row->row_number }}</h2>
<div class="tablewrap"><table>
@foreach($row->fields as $key=>$value)
<tr><th>{{ $key }}</th><td>{{ is_scalar($value)?$value:'—' }}</td></tr>
@endforeach
</table></div></div>
@empty
<div class="panel">No archived records.</div>
@endforelse
{{ $rows->links() }}
@endsection