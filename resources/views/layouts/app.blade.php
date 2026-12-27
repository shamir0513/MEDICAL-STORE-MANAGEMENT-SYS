<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title') | MedCare</title>
<link rel="stylesheet" href="{{ asset('css/style.css') }}?v=12">
</head>
<body>
<header><div class="wrap bar">
<a class="brand" href="{{ route('dashboard') }}"><i></i>Med<span>Care</span></a>
<nav aria-label="Main">
<a href="{{ route('dashboard') }}" @if(request()->routeIs('dashboard')) aria-current="page" @endif>
<svg viewBox="0 0 24 24"><path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z"/></svg>Dashboard</a>
<a href="{{ route('sales.create') }}" @if(request()->routeIs('sales.create')) aria-current="page" @endif>
<svg viewBox="0 0 24 24"><path d="M4 3h16v18l-4-2-4 2-4-2-4 2zM8 9h8m-4-4v8M8 16h8"/></svg>New sale</a>
<a href="/stock" @if(request()->routeIs("stock")) aria-current="page" @endif>Stock</a></nav>
<div class="account"><b>+</b>Pharmacy counter</div>
</div></header>
<main class="wrap">
@if(session()->has('saved_invoice'))
<div class="notice" role="status">Invoice {{ session('saved_invoice') }} saved successfully.</div>
@endif
@yield('content')
</main>
@stack('scripts')
</body>
</html>




