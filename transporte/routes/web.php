<?php

use Illuminate\Support\Facades\Route;

require __DIR__.'/site.php';
require __DIR__.'/auth.php';

Route::middleware(['auth', 'perfil.acesso'])->group(function () {
    require __DIR__.'/administrativo.php';
    require __DIR__.'/transporte.php';
});