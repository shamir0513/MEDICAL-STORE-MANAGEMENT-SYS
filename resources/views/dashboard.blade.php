@extends('layouts.app')
@section('title','Dashboard')
@section('content')
<section class="hero">
    <div><div class="date">{{ $now->format('l, j F Y') }}</div>
    <h1>{{ request('day') && request('day') !== $today ? 'Sales for '.date('d M Y',strtotime(request('day'))) : 'Daily sales overview' }}</h1>
    <a class="btn" href="{{ route('sales.create') }}"><span>＋</span> New invoice</a></div>
    <div class="art" aria-hidden="true">
        <div class="pack">@for($i=0;$i<8;$i++)<i></i>@endfor</div>
        <div class="bottle"><b>+</b></div>
        <div class="capsule"></div><div class="tablet"></div>
    </div>
</section>
<section class="stats" aria-label="Daily totals">
    @foreach([['Total sales','₹ '.number_format($summary->revenue ?? 0,2),'M3 6h18v14H3zM3 7V4l14-2v4M21 11h-7v5h7'],['Total invoices',$summary->invoices,'M5 3h14v18l-3-2-4 2-4-2-3 2zM9 8h6M9 12h6M9 16h3'],['Medicines sold',$summary->units ?? 0,'M4 12l8-8a5.66 5.66 0 0 1 8 8l-8 8a5.66 5.66 0 0 1-8-8zM8 8l8 8']] as [$label,$value,$path])
    <article><div class="icon"><svg viewBox="0 0 24 24"><path d="{{ $path }}"/></svg></div>
    <div>{{ $label }}<strong>{{ $value }}</strong></div></article>
    @endforeach
</section>
<div class="till">
<a href="/?day={{ $today }}">Today’s sales</a>
@forelse($payments as $payment)
<span>{{ $payment->payment_method ?? 'Unspecified' }} · <b>₹ {{ number_format($payment->amount,2) }}</b></span>
@empty
<span>₹ 0.00 · No sales today</span>
@endforelse
<a href="/stock">{{ $low }} low or empty · {{ $expiring }} expired or due within 90 days ↗</a>
</div>
<section class="panel">
<div class="tools">
<div><h2>Sales records</h2><small>{{ request('day') ?: 'All dates' }} · Overview totals cover {{ request('day') ?: 'today' }}</small></div>
<form role="search">
<input type="date" aria-label="Sale date" name="day" value="{{ request('day') }}">
<select aria-label="Search by" name="scope"><option value="all">All fields</option><option value="customer" @selected(request('scope')==='customer')>Customer name</option></select>
<input type="search" aria-label="Search customer, invoice or medicine" name="q" placeholder="Customer, invoice or medicine" value="{{ request('q') }}">
<button class="btn">Search</button>
@if(request()->filled('q') || request()->filled('day'))<a href="{{ route('dashboard') }}">Clear</a>@endif
</form>
</div>
<div class="scroll">
<table>
<thead><tr><th>Customer</th><th>Invoice</th><th>Sale date</th><th>Medicine</th><th>Quantity</th><th>Payment</th><th>Total</th></tr></thead>
<tbody>
@forelse($sales as $sale)
<tr>
<td>{{ $sale->customer_name ?: 'Walk-in' }}</td>
<td><a href="{{ route('receipt', $sale->id) }}">{{ $sale->invoice_number }} ↗</a></td>
<td>{{ date('d M Y',strtotime($sale->sale_date)) }}</td>
<td><svg viewBox="0 0 24 24"><path d="M4 12l8-8a5.66 5.66 0 0 1 8 8l-8 8a5.66 5.66 0 0 1-8-8zM8 8l8 8"/></svg>{{ $sale->medicine }} @if($sale->additional_items && count(json_decode($sale->additional_items))) +{{ count(json_decode($sale->additional_items)) }} more @endif</td>
<td>{{ $sale->quantity + array_sum(array_column(json_decode($sale->additional_items ?? "[]",true),"quantity")) }}</td>
<td>{{ $sale->payment_method ?? "—" }}</td>
<td>₹ {{ number_format($sale->total_amount,2) }}</td>
</tr>
@empty
<tr><td colspan="7">{{ request()->filled('q') || request()->filled('day') ? 'No matching sales.' : 'No sales recorded yet.' }}</td></tr>
@endforelse
</tbody></table>
</div>
<div class="pages">
Showing {{ $sales->firstItem() ?? 0 }}–{{ $sales->lastItem() ?? 0 }} of {{ $sales->total() }}
@if($sales->previousPageUrl())<a href="{{ $sales->previousPageUrl() }}">Previous</a>@endif
@if($sales->nextPageUrl())<a href="{{ $sales->nextPageUrl() }}">Next</a>@endif
</div>
</section>
@endsection
@push('scripts')
<script>
(() => {
    const renderedDay = @json($today);
    const india = new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Asia/Kolkata', year: 'numeric', month: '2-digit', day: '2-digit'
    });
    const serverTime = {{ $now->getTimestamp() * 1000 }};
    const opened = Date.now();
    function checkDate(){
        if (india.format(new Date(serverTime + Date.now() - opened)) === renderedDay) return;
        const url = new URL(location.href);
        if (url.searchParams.get('day') === renderedDay) {
            url.searchParams.delete('day');
            url.searchParams.delete('page');
        }
        location.replace(url);
    }
    const midnight = {{ $now->copy()->addDay()->startOfDay()->getTimestamp() * 1000 }};
    setTimeout(checkDate, midnight - serverTime + 500);
    window.addEventListener('pageshow', checkDate);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) checkDate();
    });
})();
</script>
@endpush
