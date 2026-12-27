
@extends('layouts.app')

@section('title', 'Sale Confirmation')
@section('page-heading', 'Sale Confirmation')

@section('content')

<div class="confirmation-container">

    <div class="success-icon">✓</div>

    <h2>Form Validation Successful!</h2>

    <p class="text-muted">
        Your submitted medicine sales information has passed validation.
    </p>

    <div class="content-card mt-4">

        <h4>Sales Information</h4>

        <table class="table table-bordered mt-3">

            <tr>
                <th>Invoice Number</th>
                <td>{{ $sale['invoice_number'] }}</td>
            </tr>

            <tr>
                <th>Medicine Name</th>
                <td>{{ $sale['medicine'] }}</td>
            </tr>

            <tr>
                <th>Quantity Sold</th>
                <td>{{ $sale['quantity'] }}</td>
            </tr>

            <tr>
                <th>Unit Price</th>
                <td>₹ {{ number_format($sale['unit_price'], 2) }}</td>
            </tr>

            <tr>
                <th>Sale Date</th>
                <td>{{ $sale['sale_date'] }}</td>
            </tr>

            <tr>
                <th>Customer Name</th>
                <td>{{ $sale['customer_name'] ?: 'Not provided' }}</td>
            </tr>

            <tr>
                <th>Prescription Reference</th>
                <td>{{ $sale['prescription_reference'] ?: 'Not provided' }}</td>
            </tr>

            <tr>
                <th>Total Amount</th>
                <td class="fw-bold">
                    ₹ {{ number_format($totalAmount, 2) }}
                </td>
            </tr>

        </table>

        <a href="{{ route('sales.create') }}"
           class="btn btn-dark">
            Record Another Sale
        </a>

        <a href="{{ route('dashboard') }}"
           class="btn btn-outline-secondary">
            Back to Dashboard
        </a>

    </div>

</div>

@endsection
