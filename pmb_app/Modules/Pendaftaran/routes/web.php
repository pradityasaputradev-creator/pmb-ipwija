<?php

use Illuminate\Support\Facades\Route;
use Modules\Pendaftaran\Http\Controllers\PendaftaranController;

Route::resource('pendaftarans', PendaftaranController::class)->names('pendaftaran');

Route::middleware(['auth'])->prefix('pendaftaran')->name('pendaftaran.')->group(function () {
    Route::get('/jalur-pendaftaran', function () {
        return view('pendaftaran::jalur-pendaftaran.index');
    })->name('jalur-pendaftaran.preview');
});

