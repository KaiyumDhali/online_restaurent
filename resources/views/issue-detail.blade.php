@extends('layout')
@section('content')
<h1>Review {{ $issue->source_table }} · {{ $issue->source_id }}</h1>
<div class="panel">
<p>{{ $issue->reason }}</p>
<table>
@foreach($details as $key=>$value)
<tr><th>{{ $key }}</th><td>{{ $value }}</td></tr>
@endforeach
</table>
</div>
@if($targets->isNotEmpty() && !$issue->reviewed_at)
<form class="panel" method="post" action="/legacy-issues/{{ $issue->id }}/resolve">
@csrf
<h2>Link the original posting</h2>
<p>Choose the matching record after checking the source details.</p>
<label>{{ $label }}</label>
<select name="target" required>
<option value="">Select</option>
@foreach($targets as $target)
<option value="{{ $target->id }}">{{ $target->name??($target->number.' · '.$target->reference.' · '.$target->document_date.' · '.$target->total) }}</option>
@endforeach
</select>
@if(in_array($issue->source_table,['CustomerLedger','SupplierLedger']))
<label>Posting date</label><input type="date" name="date" value="{{ substr($details['CustomerLedgerDate']??$details['SupplierLedgerDate']??'',0,10) }}">
@endif
<label>Review explanation</label><textarea name="note" required></textarea>
<p><button>Apply reviewed link</button></p>
</form>
@endif
@if($issue->reviewed_at)
<div class="panel"><strong>Reviewed</strong><p>{{ $issue->review_note }}</p></div>
@endif
<a href="{{ route('legacy.issues') }}">Back to migration review</a>
@endsection