<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Restaurant Management</title><link rel="stylesheet" href="/restaurant.css"></head>
<body><div class="shell">
<aside><div class="brand">◈ Restaurant<span>Management workspace</span></div>
@auth
<nav><a href="{{ route('home') }}">Dashboard</a>
<div class="group">Operations</div>
<a href="{{ route('documents','sale') }}">Sales / POS</a><a href="{{ route('documents','purchase') }}">Purchases</a>
<a href="{{ route('documents','purchase_return') }}">Purchase returns</a>
<a href="{{ route('documents','entertainment') }}">Entertainment</a><a href="{{ route('inventory') }}">Inventory</a><a href="{{ route('movements') }}">Stock movements</a>
<a href="{{ route('stock.form','produce') }}">Production</a><a href="{{ route('stock.form','adjust') }}">Stock adjustments</a>
<a href="{{ route('kitchen') }}">Kitchen orders</a>
<div class="group">People & finance</div><a href="{{ route('workspace.users') }}">Workspace users</a>
<a href="{{ route('records','customers') }}">Customers & ledgers</a>
<a href="{{ route('records','suppliers') }}">Suppliers & ledgers</a>
<a href="{{ route('asset.entries') }}">Asset movements</a><a href="{{ route('finance') }}">Finance & banking</a><a href="{{ route('employee.entries') }}">Employee ledger</a>
<a href="{{ route('reports') }}">Reports</a>
<a href="{{ route('legacy.issues') }}">Migration review</a>
<a href="{{ route('legacy.archive') }}">Desktop archive</a>
<a href="{{ route('bank.book') }}">Bank book</a>
<a href="{{ route('production.costs') }}">Production costs</a>
<details><summary>Master data</summary>
@foreach(config('modules') as $key=>$def)
<a href="{{ route('records',$key) }}">{{ $def[0] }}</a>
@endforeach
</details>
</nav>
<form method="post" action="{{ route('logout') }}">@csrf<button class="quiet">Sign out</button></form>
@endauth
</aside>
<main><header><span>Restaurant workspace</span>@auth <span>{{ auth()->user()->name }}</span>@endauth</header>
<section>
@if(session('message'))<div class="notice">{{ session('message') }}</div>@endif
@if($errors->any())<div class="error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@yield('content')
</section></main></div>
@stack('scripts')
</body></html>
