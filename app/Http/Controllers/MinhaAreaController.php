<?php

namespace App\Http\Controllers;

use App\Enums\StatusItem;
use App\Models\Devolucao;
use App\Models\Relato;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MinhaAreaController extends Controller
{
    /**
     * Minha área: o que a pessoa logada pediu (devoluções) e o que ela publicou (relatos).
     * Só aparecem dados do próprio usuário.
     */
    public function index(Request $request): View
    {
        $usuario = $request->user();

        $solicitacoes = $usuario->devolucoesSolicitadas()
            ->with(['item.categoria', 'item.local'])
            ->latest('data_solicitacao')
            ->get()
            ->map(function (Devolucao $devolucao) {
                $item = $devolucao->item;

                // O detalhe do item só é público para Disponível e Reservado (RF16).
                $publico = $item
                    && ! $item->trashed()
                    && in_array($item->status, [StatusItem::Disponivel, StatusItem::Reservado], true);

                return [
                    'status' => $devolucao->status,
                    'item' => $item?->nome ?? 'Item removido',
                    'categoria' => $item?->categoria?->nome,
                    'local' => $item?->local?->nome,
                    'data' => $devolucao->data_solicitacao,
                    'motivo' => $devolucao->motivo_rejeicao,
                    'termo' => $devolucao->numero_termo,
                    'url' => $publico ? route('itens.show', $item) : null,
                ];
            });

        $relatos = $usuario->relatos()
            ->with(['categoria', 'local'])
            ->latest()
            ->get()
            ->map(fn (Relato $relato) => [
                'tipo' => $relato->tipo->value,
                'status' => $relato->status,
                'titulo' => $relato->nome,
                'texto' => Str::limit(trim((string) $relato->descricao), 120),
                'local' => $relato->local_referencia ?: $relato->local?->nome,
                'categoria' => $relato->categoria?->nome,
                'data' => $relato->data_ocorrencia,
                'url' => Route::has('relatos.show') ? route('relatos.show', $relato) : null,
            ]);

        return view('minha-area', [
            'primeiroNome' => Str::of($usuario->name)->trim()->before(' ')->toString(),
            'solicitacoes' => $solicitacoes,
            'relatos' => $relatos,
        ]);
    }
}
