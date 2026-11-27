<?php

use App\Http\Controllers\AppController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\SiteController;
use Illuminate\Support\Facades\Route;

// ─── Site público (navbar + footer) ──────────────────────────
Route::get('/', [SiteController::class, 'home'])->name('home');
Route::get('/recursos', [SiteController::class, 'features'])->name('features');
Route::get('/precos', [SiteController::class, 'pricing'])->name('pricing');
Route::get('/sobre', [SiteController::class, 'about'])->name('about');
Route::get('/contato', [SiteController::class, 'contact'])->name('contact');

// ─── Autenticação (só visitante, layout em branco) ───────────
Route::middleware('guest.mock')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
    Route::get('/registro', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/registro', [AuthController::class, 'register'])->name('register.submit');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// ─── Produto (sidebar + topbar, protegido pelo auth fictício) ─
Route::middleware('auth.mock')->group(function () {
    Route::get('/app', [AppController::class, 'overview'])->name('dashboard');
    Route::get('/app/funil', [AppController::class, 'funnel'])->name('app.funnel');
    Route::get('/app/coortes', [AppController::class, 'cohorts'])->name('app.cohorts');
    Route::get('/app/eventos', [AppController::class, 'events'])->name('app.events');
    Route::get('/app/segmentos', [AppController::class, 'segments'])->name('app.segments');
    Route::get('/app/relatorios', [AppController::class, 'reports'])->name('app.reports');
    Route::get('/app/alertas', [AppController::class, 'alerts'])->name('app.alerts');
    Route::get('/app/configuracoes', [AppController::class, 'settings'])->name('app.settings');
});

// ─── Fallback 404 ────────────────────────────────────────────
Route::fallback(fn () => response()->view('pages.not-found', ['pageTitle' => '404'], 404));
