@extends('layout')
@section('content')
<h1>{{ $row?'Edit':'Add' }} {{ $d[0] }}</h1>
<form class="panel" method="post" enctype="multipart/form-data" action="{{ $row?route('record.update',[$module,$row->id]):route('record.save',$module) }}">@csrf
<div class="fields">
@foreach(array_slice($d,1) as $f)
@php [$key,$type]=explode(':',rtrim($f,'?'),2); $value=old($key,$row->$key??(!$row && $key==='active'?1:'')); $required=!str_ends_with($f,'?'); if($type==='dt' && $value) $value=str_replace(' ','T',substr((string)$value,0,16)); @endphp
<div><label>{{ ucwords(str_replace('_',' ',$key)) }}</label>
@if(str_starts_with($type,'ref('))
<select name="{{ $key }}" @required($required)><option value="">Select</option>@foreach($options[$key] as $id=>$name)<option value="{{ $id }}" @selected($value==$id)>{{ $name }}</option>@endforeach</select>
@elseif($type==='b')<input type="hidden" name="{{ $key }}" value="0"><input type="checkbox" name="{{ $key }}" value="1" @checked($value)>
@elseif($type==='text')<textarea name="{{ $key }}">{{ $value }}</textarea>
@else<input name="{{ $key }}" value="{{ $value }}" type="{{ in_array($type,['m','q'])?'number':($type==='dt'?'datetime-local':'text') }}" @if(in_array($type,['m','q'])) min="0" step="{{ $type==='m'?'0.01':'0.001' }}" @endif @required($required)>
@endif</div>
@endforeach
@if($module==='products')
<div><label>Product image</label><input name="image" type="file" accept="image/*">
@if(!empty($row->image_path))
<img src="{{ route('product.image',$row->id) }}" alt="Current product" style="max-width:140px;max-height:100px">
@endif
</div>
@endif
@if($module==='company')
<div><label>Company logo</label><input name="logo" type="file" accept="image/*">
@if(!empty($row->logo_path))
<img src="{{ route('company.logo',$row->id) }}" alt="Company logo" style="max-width:140px;max-height:100px">
@endif
</div>
@endif
</div><p><button>Save record</button> <a class="btn quiet" href="{{ route('records',$module) }}">Cancel</a></p></form>
@endsection
