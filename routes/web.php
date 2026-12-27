<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SaleController;

// Dashboard page
Route::get('/', [SaleController::class, 'dashboard'])->name('dashboard');

// Display medicine sales form
Route::get('/sales/create', [SaleController::class, 'create'])
    ->name('sales.create');

// Validate submitted sales information
Route::post('/sales/validate', [SaleController::class, 'validateSale'])
    ->name('sales.validate');

Route::get("/receipts/{id}", [SaleController::class, "receipt"])->whereNumber("id")->name("receipt");

Route::get('/stock', [App\Http\Controllers\StockController::class,'index'])->name('stock');
Route::post('/stock', [App\Http\Controllers\StockController::class,'receive']);
Route::post("/receipts/{id}/whatsapp", [App\Http\Controllers\WhatsAppController::class,"send"])->whereNumber("id")->middleware("throttle:5,1")->name("receipt.send");
