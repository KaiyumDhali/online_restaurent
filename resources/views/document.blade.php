@extends('layout')
@section('content')
<div class="toolbar no-print"><button onclick="window.print()">Print invoice</button></div>
@if($doc->kind==='purchase')
<p class="no-print"><a class="btn quiet" href="{{ route('purchase.return',$doc->id) }}">Return purchased items</a></p>
@endif
<div class="panel">
@if($company)
<div style="text-align:center">
@if(!empty($company->logo_path))
<img src="{{ route('company.logo',$company->id) }}" alt="" style="max-height:80px;max-width:160px">
@endif
<h2>{{ $company->name }}</h2><p>{{ $company->address }}</p>
@if(!empty($company->vat_number))<p>VAT No. {{ $company->vat_number }}</p>@endif
</div>
@endif
<h1>{{ strtoupper($doc->kind) }} {{ $doc->number }}</h1><p>{{ $doc->document_date }}</p>
@if($party)<p>Account: {{ $party->name }} · {{ $party->phone }}</p>@endif
@if(str_starts_with($doc->number,'LEG-'))
<p>Original invoice number {{ $doc->reference }}</p>
@endif
<table><tr><th>Product</th><th>Quantity</th><th>Price</th><th>Total</th></tr>
@foreach($lines as $l)<tr><td>{{ $l->name }}</td><td>{{ $l->quantity }}</td><td>{{ $l->price }}</td><td>{{ $l->total }}</td></tr>@endforeach</table>
<p>Subtotal {{ $doc->subtotal }}<br>Discount {{ $doc->discount }}<br>VAT {{ $doc->vat }}<br>
<strong>Total {{ $doc->total }}</strong><br>Paid {{ $doc->paid }}<br>Due {{ number_format($doc->total-$doc->paid,2) }}</p></div>
@endsection
