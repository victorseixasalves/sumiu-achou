<?php

use App\Http\Controllers\ForumController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Fórum: mural público com os relatos de itens achados e perdidos
|--------------------------------------------------------------------------
*/

Route::get('/forum', [ForumController::class, 'index'])->name('forum.index');

// Relatos (criar, ver, responder e atualizar a situação): arquivo próprio.
require __DIR__.'/relatos.php';
