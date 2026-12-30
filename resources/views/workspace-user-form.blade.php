@extends('layout')
@section('content')
<h1>{{ $user?'Edit':'Add' }} user</h1>
<form class="panel" method="post" action="/workspace-users{{ $user?'/'.$user->id:'' }}">
@csrf
<label>Name</label><input name="name" value="{{ old('name',$user->name??'') }}" required>
<label>Email</label><input name="email" type="email" value="{{ old('email',$user->email??'') }}" required>
<label>{{ $user?'New password (optional)':'Password' }}</label><input type="password" name="password" minlength="8" @required(!$user)>
<p><button>Save user</button></p>
</form>
@endsection