<?php

namespace App\Models;

use App\Enums\StatusRelato;
use App\Enums\TipoRelato;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Relato do Fórum, escrito pelo usuário: "Perdi" (está procurando algo) ou "Achei" (encontrou e deixou na DDI).
 * Não tem vínculo com os itens cadastrados pela DDI. O autor nunca é exibido em telas públicas (RN04).
 */
class Relato extends Model
{
    protected $table = 'relatos';

    protected $fillable = [
        'usuario_id',
        'tipo',
        'nome',
        'categoria_id',
        'local_id',
        'local_referencia',
        'descricao',
        'data_ocorrencia',
        'foto',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'data_ocorrencia' => 'date',
            'tipo' => TipoRelato::class,
            'status' => StatusRelato::class,
        ];
    }

    /** "Publica": usuário autor do relato. */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    /** "Situa": local aproximado (opcional). */
    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class, 'local_id');
    }

    /** "Recebe": respostas de outros usuários. */
    public function respostas(): HasMany
    {
        return $this->hasMany(Resposta::class, 'relato_id');
    }

    public function scopeAbertos(Builder $query): Builder
    {
        return $query->where('status', StatusRelato::Aberto);
    }
}
