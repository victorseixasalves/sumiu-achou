<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Os relatos do Fórum passam a ser escritos pelo usuário, tanto de "Perdi" (está procurando)
 * quanto de "Achei" (encontrou e deixou na DDI). A tabela objetos_perdidos vira relatos.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('objetos_perdidos', 'relatos');

        Schema::table('relatos', function (Blueprint $table) {
            $table->renameColumn('data_perda', 'data_ocorrencia');
        });

        Schema::table('relatos', function (Blueprint $table) {
            // Os registros que já existiam eram todos de perda.
            $table->string('tipo', 10)->default('perdi')->after('usuario_id');
            $table->string('foto', 255)->nullable()->after('descricao');
            $table->index(['tipo', 'status']);
        });
    }

    public function down(): void
    {
        Schema::table('relatos', function (Blueprint $table) {
            $table->dropIndex(['tipo', 'status']);
        });

        Schema::table('relatos', function (Blueprint $table) {
            $table->dropColumn(['tipo', 'foto']);
        });

        Schema::table('relatos', function (Blueprint $table) {
            $table->renameColumn('data_ocorrencia', 'data_perda');
        });

        Schema::rename('relatos', 'objetos_perdidos');
    }
};
