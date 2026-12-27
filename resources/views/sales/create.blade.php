@extends('layouts.app')
@section('title','New invoice')
@section('content')
@php($today = now('Asia/Kolkata')->toDateString())
<h1>New invoice</h1>
<div class="keys">
<button type="button" id="walkShortcut">F4 Walk-in</button>
<button type="button" id="payShortcut">F2 Payment</button>
<span>Qty + / −</span><span>F8 Save</span><span>Shift + F8 Save & print</span>
</div>
@if($errors->any())
<div class="alert" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>
@endif
<form method="post" action="{{ route('sales.validate') }}" id="checkout">
@csrf
<section class="panel entry"><div class="customer-first"><label>Customer name<input autofocus required autocomplete="off" name="customer_name" maxlength="150" placeholder="Enter full name for bill lookup" value="{{ old('customer_name') }}" @disabled(old('walk_in'))></label><label><input type="checkbox" name="walk_in" value="1" @checked(old('walk_in'))> Walk-in · skip name</label></div>
<div class="row">
<label>Invoice number<input required maxlength="50" name="invoice_number" value="{{ old('invoice_number','INV-'.str_replace('-','',$today).'-'.strtoupper(bin2hex(random_bytes(3)))) }}"></label>
<label>Sale date<input required type="date" name="sale_date" max="{{ $today }}" value="{{ old('sale_date',$today) }}"></label>
</div>
<h2>Medicines</h2><a href="/stock" target="_blank">Receive stock ↗</a>
<div class="quick">
<label for="findDrug">Find medicine or batch · F3</label>
<input id="findDrug" type="search" autocomplete="off" placeholder="Type a name or batch, then press Enter" aria-controls="matches" aria-expanded="false" role="combobox" aria-autocomplete="list">
<div id="matches" role="listbox" hidden></div>
<small>↑ ↓ Choose batch · Enter Add · Esc Close · Earliest expiry first</small>
</div>
<div id="lines">
@foreach(array_merge([old()],array_values((array) old('items',[]))) as $i=>$item)
@php($prefix = $i ? 'items['.$i.']' : '')
<div class="drug">
<label class="picker">Stock batch
<select name="{{ $prefix ? $prefix.'[batch_id]' : 'batch_id' }}">
<option value="">Manual entry · untracked</option>
@foreach($batches as $batch)
<option value="{{ $batch->id }}" data-name="{{ $batch->medicine }}" data-price="{{ $batch->price_paise }}" @selected(($item['batch_id'] ?? '')==$batch->id)>{{ $batch->medicine }} · {{ $batch->batch }} · Exp {{ $batch->expiry }} · {{ $batch->stock }} left</option>
@endforeach
</select></label>
@foreach(['medicine'=>'Medicine & strength','quantity'=>'Qty','unit_price'=>'Price (₹)'] as $key=>$label)
<label>{{ $label }}
<input required name="{{ $prefix ? $prefix.'['.$key.']' : $key }}" value="{{ $item[$key] ?? ($key==='quantity' ? 1 : '') }}"
@if($key==='medicine') maxlength="150" placeholder="Medicine name" @else type="number" min="{{ $key==='quantity'?1:0.01 }}" step="{{ $key==='quantity'?1:0.01 }}" max="{{ $key==='quantity'?999999:9999999999.99 }}" @endif>
</label>
@endforeach
<button type="button" aria-label="Remove medicine" @if(!$i) hidden @endif>×</button>
</div>
@endforeach
</div>
<button type="button" id="add" class="btn btn-outline-dark">＋ Add medicine</button>
<details @if(old('prescription_reference')) open @endif>
<summary>Prescription reference (optional)</summary>
<div class="row">

<label>Prescription reference<input name="prescription_reference" maxlength="100" value="{{ old('prescription_reference') }}"></label>
</div>
</details>
</section>
<section class="panel bill">
<h2>Bill summary</h2>
<div id="preview"></div>
<label>Discount (₹)<input type="number" step="0.01" min="0" name="discount" id="discount" value="{{ old('discount',0) }}"></label>
<div class="total-box">Total <h3 id="amount" aria-live="polite"></h3></div>
<h3>Payment method</h3>
<div class="methods">
@foreach(['Cash','UPI','Card'] as $method)
<label><input type="radio" name="payment_method" required value="{{ $method }}" @checked(old('payment_method')===$method)>{{ $method }}</label>
@endforeach
</div>
<label id="tender" hidden>Cash received (₹)<input type="number" name="cash" id="cash" min="0" step="0.01" value="{{ old('cash') }}" placeholder="Exact amount"><output id="change"></output></label>
<div class="keys" id="notes" hidden>
@foreach(['Exact','100','200','500'] as $value)
<button type="button" data-note="{{ $value }}">{{ $value==='Exact' ? 'Exact' : '₹'.$value }}</button>
@endforeach
</div>
<button class="btn" type="submit">Save & view receipt</button>
<button class="btn btn-outline-dark" type="submit" name="print_bill" value="1">Save & print</button>
<a href="/">Cancel</a>
</section>
</form>
@endsection
@push('scripts')
<script>
const customer = document.querySelector('[name=customer_name]');
const walkIn = document.querySelector('[name=walk_in]');
function syncCustomer(){
    customer.disabled = walkIn.checked;
    customer.required = !walkIn.checked;
}
walkIn.onchange = syncCustomer;
window.addEventListener('pageshow', syncCustomer);
const lines = document.querySelector('#lines');
const add = document.querySelector('#add');
const money = new Intl.NumberFormat('en-IN',{style:'currency',currency:'INR'});
let index = lines.children.length;
function updateBill(){
    let total = 0;
    const preview = document.querySelector('#preview');
    preview.replaceChildren();
    for(const row of lines.children){
        const [name,qty,price] = row.querySelectorAll('input');
        const cents = Math.round(price.value * 100) * qty.value;
        total += cents;
        const line = document.createElement('div');
        line.className = 'line';
        const label = document.createElement('span');
        label.textContent = (name.value || 'Medicine') + ' × ' + qty.value;
        line.append(label, money.format(cents / 100));
        preview.append(line);
    }
    total -= Math.round(document.querySelector('#discount').value * 100);
    const cash = document.querySelector('#cash');
    const isCash = document.querySelector('[name=payment_method]:checked')?.value === 'Cash';
    document.querySelector('#tender').hidden = !isCash;
    cash.disabled = !isCash;
    document.querySelector('#notes').hidden = !isCash;
    document.querySelector('#notes').dataset.total = total;
    const balance = Math.round(cash.value * 100) - total;
    document.querySelector('#change').textContent = cash.value ? (balance < 0 ? 'Short ' : 'Change ') + money.format(Math.abs(balance)/100) : '';
    document.querySelector('#amount').textContent = money.format(total / 100);
    add.disabled = lines.children.length >= 50;
}
add.onclick = () => {
    const row = lines.firstElementChild.cloneNode(true);
    for(const input of row.querySelectorAll('input')){
        const key = input.name;
        input.name = 'items[' + index + '][' + key + ']';
        input.value = key === 'quantity' ? 1 : '';
    }
    index++;
    row.querySelector('select').name = 'items[' + (index-1) + '][batch_id]';
    row.querySelector('select').value = '';
    for(const field of row.querySelectorAll('input')) field.readOnly = false;
    row.querySelector('button').hidden = false;
    lines.append(row);
    row.querySelector('select').focus();
    updateBill();
    return row;
};
lines.onclick = event => {
    if(event.target.matches('button')){
        event.target.parentElement.remove();
        updateBill();
    }
};
lines.onchange = event => {
    if(!event.target.matches('select')) return;
    const option = event.target.selectedOptions[0];
    const [name,qty,price] = event.target.closest('.drug').querySelectorAll('input');
    name.value = option.dataset.name || '';
    price.value = option.value ? (option.dataset.price / 100).toFixed(2) : '';
    name.readOnly = price.readOnly = !!option.value;
    updateBill();
};
for(const row of lines.children){
    const select = row.querySelector('select');
    if(select.value){
        const [name,qty,price] = row.querySelectorAll('input');
        name.readOnly = price.readOnly = true;
    }
}
document.querySelector('#checkout').oninput = event => {
    const alert = document.querySelector('.alert');
    if(alert && event.target.closest('#lines') && alert.textContent.trim().startsWith('Check available quantity')){
        alert.hidden = true;
    }
    updateBill();
};
window.addEventListener('pageshow',updateBill);
updateBill();
@include('sales.shortcuts')
</script>
@endpush




