<?php

use Illuminate\Support\Facades\Route;
use Modules\Pendaftaran\Http\Controllers\PendaftaranController;

Route::resource('pendaftarans', PendaftaranController::class)->names('pendaftaran');
