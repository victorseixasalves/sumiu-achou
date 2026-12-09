<?php

namespace App\Http\Controllers;

use App\Enums\StatusRelato;
use App\Enums\TipoRelato;
use App\Models\Relato;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ForumController extends Controller
{
    private const POR_PAGINA = 9;

    /**
     * Fórum: mural público com os relatos escritos pela comunidade.
     *
     *  - "Perdi": a pessoa perdeu algo e está procurando;
     *  - "Achei": a pessoa encontrou algo e deixou na DDI.
     *
     * Os relatos não têm vínculo com os itens cadastrados pela DDI (que ficam em "Todos os itens").
     * Nenhum dado pessoal aparece no mural (RN04): não mostramos quem escreveu o relato.
     */
    public function index(Request $request): View
    {
        $validos = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'tipo' => ['nullable', 'in:todos,perdi,achei'],
        ])->valid();

        // Remove curingas do LIKE para o termo digitado ser tratado como texto comum.
        $termo = trim(str_replace(['%', '_', '\\'], '', (string) ($validos['q'] ?? '')));
        $tipo = $validos['tipo'] ?? 'todos';
        $palavras = preg_split('/\s+/', $termo, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $base = $this->consulta($palavras);

        // Contagens para os chips (respeitam a busca, mas não o tipo escolhido).
        $contagens = [
            'achei' => (clone $base)->where('tipo', TipoRelato::Achei->value)->count(),
            'perdi' => (clone $base)->where('tipo', TipoRelato::Perdi->value)->count(),
        ];
        $contagens['todos'] = $contagens['achei'] + $contagens['perdi'];

        $consulta = clone $base;

        if ($tipo !== 'todos') {
            $consulta->where('tipo', $tipo);
        }

        $relatos = $consulta
            ->withCount('respostas')
            ->latest()
            ->latest('id')
            ->paginate(self::POR_PAGINA)
            ->withQueryString()
            ->through(fn (Relato $relato) => [
                'tipo' => $relato->tipo->value,
                'titulo' => $relato->nome,
                'texto' => Str::limit(trim((string) $relato->descricao), 130),
                'local' => $relato->local_referencia ?: $relato->local?->nome,
                'categoria' => $relato->categoria?->nome,
                'quando' => $this->tempo($relato->created_at),
                'respostas' => $relato->respostas_count,
                // A página do relato chega na etapa seguinte (rota relatos.show).
                'url' => Route::has('relatos.show') ? route('relatos.show', $relato) : null,
            ]);

        return view('forum.index', [
            'relatos' => $relatos,
            'termo' => $termo,
            'tipo' => $tipo,
            'contagens' => $contagens,
        ]);
    }

    private function consulta(array $palavras): Builder
    {
        $consulta = Relato::query()
            ->with(['categoria', 'local'])
            ->where('status', StatusRelato::Aberto->value);

        foreach ($palavras as $palavra) {
            $like = '%'.$palavra.'%';
            $consulta->where(function ($busca) use ($like) {
                $busca->where('nome', 'like', $like)
                    ->orWhere('descricao', 'like', $like)
                    ->orWhere('local_referencia', 'like', $like)
                    ->orWhereHas('categoria', fn ($c) => $c->where('nome', 'like', $like))
                    ->orWhereHas('local', fn ($l) => $l->where('nome', 'like', $like));
            });
        }

        return $consulta;
    }

    /** "agora", "há 2 h", "há 1 dia", "há 3 dias"... */
    private function tempo(?CarbonInterface $momento): string
    {
        if (! $momento) {
            return '';
        }

        $minutos = (int) abs($momento->diffInMinutes(now()));

        return match (true) {
            $minutos < 1 => 'agora',
            $minutos < 60 => 'há '.$minutos.' min',
            $minutos < 1440 => 'há '.intdiv($minutos, 60).' h',
            $minutos < 43200 => ($d = intdiv($minutos, 1440)) === 1 ? 'há 1 dia' : 'há '.$d.' dias',
            default => ($m = intdiv($minutos, 43200)) === 1 ? 'há 1 mês' : 'há '.$m.' meses',
        };
    }
}
