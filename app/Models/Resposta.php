<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Resposta a um relato. O autor é guardado pelo id e nunca exibido com nome ou e-mail em telas públicas (RN04).
 */
class Resposta extends Model
{
    // Exclusão lógica: a DDI ou o administrador podem ocultar uma resposta sem perder o histórico.
    use SoftDeletes;

    protected $table = 'respostas';

    protected $fillable = [
        'relato_id',
        'usuario_id',
        'texto',
    ];

    public function relato(): BelongsTo
    {
        return $this->belongsTo(Relato::class, 'relato_id');
    }

    /** "Escreve": usuário autor da resposta. */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }
}
