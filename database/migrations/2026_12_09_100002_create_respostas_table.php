<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respostas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('relato_id')->constrained('relatos')->restrictOnDelete();
            $table->foreignId('usuario_id')->constrained('users')->restrictOnDelete();
            // O limite de 500 caracteres é validado na aplicação.
            $table->text('texto');
            // Exclusão lógica: permite ocultar uma resposta ofensiva sem perder o histórico.
            $table->softDeletes();
            $table->timestamps();

            $table->index(['relato_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('respostas');
    }
};
