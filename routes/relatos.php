<?php

use App\Http\Controllers\RelatoController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Relatos do Fórum (RF18, RF36): a pessoa conta o que perdeu ou o que achou e deixou na DDI
|--------------------------------------------------------------------------
*/

// "novo" vem antes de "{relato}" para não ser confundido com um id.
Route::get('/forum/novo', [RelatoController::class, 'create'])->middleware('auth')->name('relatos.create');
Route::post('/forum', [RelatoController::class, 'store'])->middleware(['auth', 'throttle:10,1'])->name('relatos.store');

Route::get('/forum/{relato}', [RelatoController::class, 'show'])->whereNumber('relato')->name('relatos.show');

Route::post('/forum/{relato}/respostas', [RelatoController::class, 'responder'])
    ->whereNumber('relato')->middleware(['auth', 'throttle:20,1'])->name('relatos.responder');

Route::patch('/forum/{relato}/status', [RelatoController::class, 'atualizarStatus'])
    ->whereNumber('relato')->middleware('auth')->name('relatos.status');
