<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// ─── Site público ────────────────────────────────────────────
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/areas', [SiteController::class, 'areas'])->name('areas');
Route::get('/avisos', [SiteController::class, 'notices'])->name('notices');
Route::get('/documentos', [SiteController::class, 'documents'])->name('documents');
Route::get('/contato', [SiteController::class, 'contact'])->name('contact');

// ─── Autenticação (só visitante, layout em branco) ───────────
Route::middleware('guest.mock')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ─── Administração (sidebar + topbar, auth-gated mock) ───────
Route::middleware('auth.mock')->group(function () {
    Route::get('/app', [AppController::class, 'dashboard'])->name('dashboard');
    Route::get('/app/unidades', [AppController::class, 'units'])->name('app.units');
    Route::get('/app/unidades/{id}', [AppController::class, 'unit'])->name('app.unit');
    Route::get('/app/cotas', [AppController::class, 'dues'])->name('app.dues');
    Route::get('/app/reservas', [AppController::class, 'bookings'])->name('app.bookings');
    Route::get('/app/assembleias', [AppController::class, 'assemblies'])->name('app.assemblies');
    Route::get('/app/ocorrencias', [AppController::class, 'tickets'])->name('app.tickets');
    Route::get('/app/prestacao', [AppController::class, 'ledger'])->name('app.ledger');
    Route::get('/app/configuracoes', [AppController::class, 'settings'])->name('app.settings');
});

// ─── Fallback 404 ────────────────────────────────────────────
Route::fallback(fn () => response()->view('pages.not-found', ['pageTitle' => '404'], 404));
