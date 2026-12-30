@extends('layout')
@section('content')
<div class="panel" style="max-width:420px;margin:8vh auto"><h1>Sign in</h1>
<form method="post" action="/login">@csrf
<label>Email</label><input name="email" type="email" value="{{ old('email') }}" required>
<label>Password</label><input name="password" type="password" required>
<p><button>Sign in</button></p></form></div>
@endsection