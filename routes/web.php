<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    // the dashboard is the list of documents (Fortify sends everyone here after logging in)
    Route::livewire('dashboard', 'pages::documents.index')->name('dashboard');
    Route::livewire('documents/{document}', 'pages::documents.show')->name('documents.show');
});

require __DIR__.'/settings.php';
