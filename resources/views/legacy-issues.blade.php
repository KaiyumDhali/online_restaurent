@extends('layout')
@section('content')
<h1>Migration review</h1>
<p class="muted">Historical records remain in the legacy archive. Review missing and ambiguous links before using the staging data for live operations.</p>
<form method="get" class="panel">
<label>Source table</label>
<select name="source" onchange="this.form.submit()">
<option value="">All tables</option>
@foreach($sources as $source)
<option value="{{ $source }}" @selected(request('source')===$source)>{{ $source }}</option>
@endforeach
</select>
</form>
<div class="panel tablewrap"><table>
<thead><tr><th>Source table</th><th>Source ID</th><th>Review reason</th><th>Review note</th></tr></thead>
<tbody>
@forelse($rows as $row)
<tr><td>{{ $row->source_table }}</td><td><a href="{{ route('legacy.issue',$row->id) }}">{{ $row->source_id }}</a></td><td>{{ $row->reason }}</td>
<td><form method="post" action="/legacy-issues/{{ $row->id }}">
@csrf
<input name="review_note" value="{{ $row->review_note }}" placeholder="Record review outcome" required>
<button>{{ $row->reviewed_at?'Update note':'Save note' }}</button>
</form></td></tr>
@empty
<tr><td colspan="3">No review items.</td></tr>
@endforelse
</tbody></table>
{{ $rows->links() }}
</div>
@endsection
