@extends('layouts.app')
@section('title','Sales receipt')
@section('content')
<section class="form-container slip">
<h2>MedCare · Sales receipt</h2>
<h1>{{ $sale->invoice_number }}</h1>
<p>{{ $sale->sale_date }} · {{ $sale->payment_method ?? 'Payment method unspecified' }}</p>
@if($sale->customer_name)<p>Customer · {{ $sale->customer_name }}</p>@endif
@if($sale->prescription_reference)<p>Prescription · {{ $sale->prescription_reference }}</p>@endif
@foreach($items as $item)
<div class="line"><div><b>{{ $item->medicine }}</b>@if(isset($item->batch_id))<br>Batch {{ $batches[$item->batch_id]->batch }} · Exp {{ $batches[$item->batch_id]->expiry }}@endif<br>{{ $item->quantity }} × ₹ {{ number_format($item->unit_price,2) }}</div>
<b>₹ {{ number_format($item->quantity * $item->unit_price,2) }}</b></div>
@endforeach
@if($sale->discount_paise)<div class="line">Subtotal <b>₹ {{ number_format($sale->total_amount+$sale->discount_paise/100,2) }}</b></div><div class="line">Discount <b>− ₹ {{ number_format($sale->discount_paise/100,2) }}</b></div>@endif
<div class="total-box">Total <h3>₹ {{ number_format($sale->total_amount,2) }}</h3></div>
@if(isset($sale->cash_paise))<p>Received ₹ {{ number_format($sale->cash_paise/100,2) }} · Change ₹ {{ number_format($sale->cash_paise/100-$sale->total_amount,2) }}</p>@endif
<div class="form-buttons"><a class="btn btn-outline-secondary" href="/">Dashboard</a><button class="btn btn-outline-dark" onclick="window.print()">Print</button><a class="btn" href="/sales/create">New sale</a></div>
@include('whatsapp')
@include('print-once')
</section>
@endsection




