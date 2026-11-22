<?php

use App\Http\Controllers\ItemController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Consulta pública de itens (RF14 a RF17) e página de detalhe do item (RF16)
|--------------------------------------------------------------------------
*/

Route::get('/itens', [ItemController::class, 'index'])->name('itens.index');
Route::get('/itens/{item}', [ItemController::class, 'show'])->whereNumber('item')->name('itens.show');

// O Fórum fica em arquivo próprio; é carregado aqui para não precisar editar o routes/web.php.
require __DIR__.'/forum.php';
