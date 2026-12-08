<?php

use App\Http\Controllers\MinhaAreaController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', [\App\Http\Controllers\HomeController::class, 'index'])->name('home');

// "Minha área": o nome da rota (dashboard) e o endereço (/dashboard) continuam os mesmos do Breeze.
Route::get('/dashboard', [MinhaAreaController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php'; require __DIR__.'/areas.php'; require __DIR__.'/itens.php';
