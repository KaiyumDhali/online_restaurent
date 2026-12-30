@extends('layout')
@section('content')
<h1>Bank statement reconciliation</h1>
<form method="get" class="panel">
<label>Bank account</label>
<select name="bank" onchange="this.form.submit()">
@foreach($banks as $id=>$name)
<option value="{{ $id }}" @selected($bank==$id)>{{ $name }}</option>
@endforeach
</select>
</form>
<form method="post" action="/bank-statement/import" enctype="multipart/form-data" class="panel">
@csrf
<input type="hidden" name="bank_id" value="{{ $bank }}">
<h2>Import statement CSV</h2>
<p class="muted">Use the columns date,deposit,withdraw,reference,description. Dates use YYYY-MM-DD.</p>
<input type="file" name="file" accept=".csv,text/csv" required>
<p><button>Import statement</button></p>
</form>
<div class="panel tablewrap"><table>
<thead><tr><th>Date</th><th>Reference</th><th>Description</th><th>Deposit</th><th>Withdrawal</th><th>Match</th></tr></thead>
<tbody>
@forelse($rows as $row)
<tr>
<td>{{ $row->entry_date }}</td><td>{{ $row->reference }}</td><td>{{ $row->description }}</td>
<td>{{ $row->deposit }}</td><td>{{ $row->withdraw }}</td>
<td>
@if($row->matched_entry_id)
<form method="post" action="/bank-statement/{{ $row->id }}/unmatch">
@csrf
Matched #{{ $row->matched_entry_id }} <button class="quiet">Unmatch</button>
</form>
@else
<form method="post" action="/bank-statement/{{ $row->id }}/match">
@csrf
<select name="entry_id" required>
<option value="">Choose book entry</option>
@foreach($entries as $entry)
@if(number_format((float)$entry->deposit,2,'.','')===number_format((float)$row->deposit,2,'.','') && number_format((float)$entry->withdraw,2,'.','')===number_format((float)$row->withdraw,2,'.',''))
<option value="{{ $entry->id }}">#{{ $entry->id }} · {{ $entry->entry_date }} · {{ $entry->reference }}</option>
@endif
@endforeach
</select>
<button>Match</button>
</form>
@endif
</td>
</tr>
@empty
<tr><td colspan="6">No statement lines imported.</td></tr>
@endforelse
</tbody></table>{{ $rows->links() }}</div>
@endsection