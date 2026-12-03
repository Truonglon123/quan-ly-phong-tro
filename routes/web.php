<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InvoicePdfController;
use App\Http\Controllers\ContractPdfController;

Route::get('/', function () {
    return view('welcome');
});

Route::redirect('/login', '/admin/login')->name('login');

Route::middleware('auth')->group(function () {
    Route::get('/invoices/{invoice}/pdf', InvoicePdfController::class)
        ->withTrashed()
        ->name('invoices.pdf');

    Route::get('/contracts/{contract}/pdf', ContractPdfController::class)
        ->withTrashed()
        ->name('contracts.pdf');
});
