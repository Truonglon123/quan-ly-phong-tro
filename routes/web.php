<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InvoicePdfController;

Route::get('/', function () {
    return view('welcome');
});

Route::redirect('/login', '/admin/login')->name('login');

Route::middleware('auth')
    ->get('/invoices/{invoice}/pdf', InvoicePdfController::class)
    ->name('invoices.pdf');
