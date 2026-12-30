<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Restaurant Management</title><link rel="stylesheet" href="/restaurant.css?v=2"></head>
<body><div class="shell">
<aside><div class="brand">◈ Restaurant<span>Management workspace</span></div>
@auth
<nav>
<a href="{{ route('home') }}" @class(['on'=>url()->current()===route('home')])>Dashboard</a>
<div class="group">Daily work</div>
<a href="{{ route('documents','sale') }}" @class(['on'=>url()->current()===route('documents','sale')])>Sales / POS</a>
<a href="{{ route('tables') }}" @class(['on'=>url()->current()===route('tables')])>Tables</a>
<a href="{{ route('kitchen') }}" @class(['on'=>url()->current()===route('kitchen')])>Kitchen orders</a>
<a href="{{ route('records','reservations') }}" @class(['on'=>url()->current()===route('records','reservations')])>Reservations</a>
<a href="{{ route('records','products') }}" @class(['on'=>url()->current()===route('records','products')])>Menu items</a>
<details><summary>Stock and purchases</summary>
<a href="{{ route('inventory') }}" @class(['on'=>url()->current()===route('inventory')])>Inventory</a>
<a href="{{ route('documents','purchase') }}" @class(['on'=>url()->current()===route('documents','purchase')])>Purchases</a>
<a href="{{ route('documents','purchase_return') }}" @class(['on'=>url()->current()===route('documents','purchase_return')])>Purchase returns</a>
<a href="{{ route('movements') }}" @class(['on'=>url()->current()===route('movements')])>Stock movements</a>
<a href="{{ route('stock.form','produce') }}" @class(['on'=>url()->current()===route('stock.form','produce')])>Production</a>
<a href="{{ route('stock.form','adjust') }}" @class(['on'=>url()->current()===route('stock.form','adjust')])>Stock adjustments</a>
<a href="{{ route('production.costs') }}" @class(['on'=>url()->current()===route('production.costs')])>Production costs</a>
</details>
<details><summary>Money and people</summary>
<a href="{{ route('records','customers') }}" @class(['on'=>url()->current()===route('records','customers')])>Customers & ledgers</a>
<a href="{{ route('records','suppliers') }}" @class(['on'=>url()->current()===route('records','suppliers')])>Suppliers & ledgers</a>
<a href="{{ route('finance') }}" @class(['on'=>url()->current()===route('finance')])>Finance & banking</a>
<a href="{{ route('bank.book') }}" @class(['on'=>url()->current()===route('bank.book')])>Bank book</a>
<a href="{{ route('employee.entries') }}" @class(['on'=>url()->current()===route('employee.entries')])>Employee ledger</a>
<a href="{{ route('asset.entries') }}" @class(['on'=>url()->current()===route('asset.entries')])>Asset movements</a>
<a href="{{ route('documents','entertainment') }}" @class(['on'=>url()->current()===route('documents','entertainment')])>Entertainment</a>
<a href="{{ route('reports') }}" @class(['on'=>url()->current()===route('reports')])>Reports</a>
</details>
<details><summary>System</summary>
<a href="{{ route('workspace.users') }}" @class(['on'=>url()->current()===route('workspace.users')])>Workspace users</a>
<a href="{{ route('legacy.issues') }}" @class(['on'=>url()->current()===route('legacy.issues')])>Migration review</a>
<a href="{{ route('legacy.archive') }}" @class(['on'=>url()->current()===route('legacy.archive')])>Desktop archive</a>
</details>
<details><summary>Master data</summary>
@foreach(config('modules') as $key=>$def)
<a href="{{ route('records',$key) }}">{{ $def[0] }}</a>
@endforeach
</details>
</nav>
<form method="post" action="{{ route('logout') }}">@csrf<button class="quiet">Sign out</button></form>
@endauth
</aside>
<main><header><button type="button" class="quiet menu" onclick="document.body.classList.toggle('nav-open')">Menu</button><span>Restaurant workspace</span>@auth <span>{{ auth()->user()->name }}</span>@endauth</header>
<section>
@if(session('message'))<div class="notice">{{ session('message') }}</div>@endif
@if($errors->any())<div class="error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@yield('content')
</section></main></div>
@stack('scripts')
</body></html>
