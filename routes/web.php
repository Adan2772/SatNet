<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\AvisoWhatsappController;
use App\Http\Controllers\BienvenidaController;
use App\Http\Controllers\CalendarioController;
use App\Http\Controllers\ClienteController;
use App\Http\Controllers\CobroController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EnlaceController;
use App\Http\Controllers\NegocioController;
use App\Http\Controllers\PagoController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ReciboController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('login', [LoginController::class, 'create'])->name('login');
    Route::post('login', [LoginController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('calendario', [CalendarioController::class, 'index'])->name('calendario');

    Route::get('cobrar', [CobroController::class, 'index'])->name('cobrar');
    Route::get('cobrar/{suscripcion}', [CobroController::class, 'show'])->name('cobrar.show');

    Route::get('avisar', [AvisoWhatsappController::class, 'index'])->name('avisos.index');
    Route::post('suscripciones/{suscripcion}/avisos', [AvisoWhatsappController::class, 'store'])
        ->name('avisos.store');

    Route::resource('clientes', ClienteController::class);
    Route::post('clientes/{cliente}/toggle-activo', [ClienteController::class, 'toggleActivo'])
        ->name('clientes.toggle-activo');
    Route::get('clientes/{cliente}/bienvenida', [BienvenidaController::class, 'show'])
        ->name('clientes.bienvenida');

    Route::get('negocio', [NegocioController::class, 'edit'])->name('negocio.edit');
    Route::put('negocio', [NegocioController::class, 'update'])->name('negocio.update');

    Route::resource('planes', PlanController::class)
        ->parameters(['planes' => 'plan'])
        ->except(['show']);

    Route::post('suscripciones/{suscripcion}/pagos', [PagoController::class, 'store'])
        ->name('suscripciones.pagos.store');
    Route::get('suscripciones/{suscripcion}/pagos/{pago}/edit', [PagoController::class, 'edit'])
        ->name('suscripciones.pagos.edit');
    Route::put('suscripciones/{suscripcion}/pagos/{pago}', [PagoController::class, 'update'])
        ->name('suscripciones.pagos.update');
    Route::delete('suscripciones/{suscripcion}/pagos/{pago}', [PagoController::class, 'destroy'])
        ->name('suscripciones.pagos.destroy');

    Route::get('suscripciones/{suscripcion}/enlace', [EnlaceController::class, 'edit'])
        ->name('suscripciones.enlace.edit');
    Route::put('suscripciones/{suscripcion}/enlace', [EnlaceController::class, 'update'])
        ->name('suscripciones.enlace.update');

    Route::get('recibos/{recibo}', [ReciboController::class, 'show'])->name('recibos.show');

    Route::get('reportes/pagos', [ReporteController::class, 'pagos'])->name('reportes.pagos');
    Route::get('reportes/pagos/exportar', [ReporteController::class, 'pagosCsv'])->name('reportes.pagos.exportar');

    Route::resource('usuarios', UserController::class)
        ->parameters(['usuarios' => 'usuario'])
        ->except(['show']);
});
