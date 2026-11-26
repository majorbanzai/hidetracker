<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\TagLookupController;
use App\Livewire;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', Livewire\Scan::class)->name('scan');
    Route::get('/tags/{tag}', TagLookupController::class)->name('tags.lookup');
    Route::get('/board', Livewire\Board::class)->name('board');
    Route::get('/ready', Livewire\Ready::class)->name('ready');
    Route::get('/intake', Livewire\Intake::class)->name('intake');
    Route::get('/customers', Livewire\Customers::class)->name('customers.index');
    Route::get('/customers/{customer}', Livewire\CustomerShow::class)->name('customers.show');
    Route::get('/batches/{batch}', Livewire\BatchShow::class)->name('batches.show');
    Route::get('/items/{item}', Livewire\ItemShow::class)->name('items.show');
    Route::get('/settings', Livewire\Settings::class)->name('settings');
    Route::get('/photos/{photo}', [PhotoController::class, 'show'])->name('photos.show');
});
