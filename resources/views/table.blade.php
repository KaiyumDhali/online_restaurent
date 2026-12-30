<div class="panel tablewrap">
<table>
<thead><tr>
@if($rows->isNotEmpty())
    @foreach(array_keys((array)$rows->first()) as $key)
    <th>{{ ucwords(str_replace('_',' ',$key)) }}</th>
    @endforeach
@endif
</tr></thead>
<tbody>
@forelse($rows as $row)
<tr>
    @foreach((array)$row as $value)
    <td>{{ $value }}</td>
    @endforeach
</tr>
@empty
<tr><td>No records yet.</td></tr>
@endforelse
</tbody>
</table>
{{ $rows->links() }}
</div>