@extends('layout')
@section('content')
<h1>Workspace users</h1>
<p><a class="btn" href="/workspace-users/new">Add user</a></p>
<div class="panel tablewrap"><table><tr><th>Name</th><th>Email</th><th></th></tr>
@foreach($rows as $user)
<tr><td>{{ $user->name }}</td><td>{{ $user->email }}</td><td><a href="/workspace-users/{{ $user->id }}/edit">Edit</a></td></tr>
@endforeach
</table>{{ $rows->links() }}</div>
@endsection