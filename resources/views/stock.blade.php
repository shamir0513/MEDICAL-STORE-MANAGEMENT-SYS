@extends('layouts.app')
@section('title','Stock')
@section('content')
<h1>Medicine stock</h1>
@if(session('stock_message'))<div class="notice">{{ session('stock_message') }}</div>@endif
@foreach($errors->all() as $error)<div class="alert">{{ $error }}</div>@endforeach
<section class="panel entry">
<h2>Receive stock</h2>
<p>Use the same medicine name and batch to add units. The new price and reorder threshold apply to the entire batch.</p>
<form method="post" class="receive">
@csrf
@foreach(['medicine'=>'Medicine, strength & pack','batch'=>'Batch number','expiry'=>'Expiry date','stock'=>'Units received','price'=>'Selling price per unit (₹)','minimum'=>'Reorder at'] as $key=>$label)
<label>{{ $label }}<input required name="{{ $key }}" value="{{ old($key,$key==='minimum'?5:'') }}"
@if($key==='expiry') type="date" min="{{ now('Asia/Kolkata')->toDateString() }}"
@elseif(in_array($key,['stock','price','minimum'])) type="number" min="{{ $key==='price'?0.01:($key==='stock'?1:0) }}" step="{{ $key==='price'?0.01:1 }}"
@else maxlength="{{ $key==='batch'?50:150 }}" @endif></label>
@endforeach
<button class="btn">Receive stock</button>
</form>
</section>
<section class="panel">
<div class="tools"><h2>Batch register</h2><input type="search" placeholder="Find medicine or batch" aria-label="Find medicine or batch" oninput="for(const row of document.querySelectorAll('tbody tr')) row.hidden=!row.textContent.toLowerCase().includes(this.value.toLowerCase())"></div>
<div class="scroll"><table><thead><tr><th>Medicine</th><th>Batch</th><th>Expiry</th><th>In stock</th><th>Unit price</th><th>Status</th></tr></thead>
<tbody>
@forelse($batches as $b)
<tr><td>{{ $b->medicine }}</td><td>{{ $b->batch }}</td><td>{{ $b->expiry }}</td><td>{{ $b->stock }}</td><td>₹ {{ number_format($b->price_paise/100,2) }}</td>
<td>
@if($b->expiry < now('Asia/Kolkata')->toDateString()) <em>Expired</em>
@elseif($b->expiry <= now('Asia/Kolkata')->addDays(90)->toDateString()) <em>Expires within 90 days</em>
@elseif($b->stock > $b->minimum) Available @endif
@if($b->stock <= $b->minimum)<em>{{ $b->stock ? 'Reorder' : 'Out of stock' }}</em>@endif
</td></tr>
@empty
<tr><td colspan="6">Receive your first batch above.</td></tr>
@endforelse
</tbody></table></div></section>
@endsection
