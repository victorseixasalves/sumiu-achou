<?php

namespace App\Http\Controllers;

use App\Enums\StatusItem;
use App\Enums\StatusObjetoPerdido;
use App\Models\Item;
use App\Models\ObjetoPerdido;
use Carbon\CarbonInterface;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class ForumController extends Controller
{
    private const POR_PAGINA = 9;

    /** Limite de cada fonte antes de juntar e paginar (suficiente para o piloto). */
    private const LIMITE_POR_FONTE = 200;

    /**
     * Fórum: mural público com os relatos da comunidade.
     *
     *  - "Achei": itens achados e entregues à DDI (tabela itens, só disponíveis/reservados);
     *  - "Perdi": objetos que alguém reportou como perdidos (tabela objetos_perdidos, só abertos, RF18).
     *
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

        $achei = $this->consultaAchei($palavras);
        $perdi = $this->consultaPerdi($palavras);

        // Contagens para os chips (respeitam a busca, mas não o tipo escolhido).
        $contagens = [
            'achei' => (clone $achei)->count(),
            'perdi' => (clone $perdi)->count(),
        ];
        $contagens['todos'] = $contagens['achei'] + $contagens['perdi'];

        $relatos = new Collection();

        if ($tipo !== 'perdi') {
            $relatos = $relatos->concat(
                $achei->latest()->limit(self::LIMITE_POR_FONTE)->get()->map(fn (Item $item) => [
                    'tipo' => 'achei',
                    'titulo' => $item->nome,
                    'texto' => $item->descricao ?: 'Item entregue na DDI.',
                    'local' => $item->local?->nome,
                    'categoria' => $item->categoria?->nome,
                    'quando' => $this->tempo($item->created_at),
                    'momento' => $item->created_at,
                    'url' => route('itens.show', $item),
                ])
            );
        }

        if ($tipo !== 'achei') {
            $relatos = $relatos->concat(
                $perdi->latest()->limit(self::LIMITE_POR_FONTE)->get()->map(fn (ObjetoPerdido $objeto) => [
                    'tipo' => 'perdi',
                    'titulo' => $objeto->nome,
                    'texto' => $objeto->descricao,
                    'local' => $objeto->local_referencia ?: $objeto->local?->nome,
                    'categoria' => $objeto->categoria?->nome,
                    'quando' => $this->tempo($objeto->created_at),
                    'momento' => $objeto->created_at,
                    // A página do relato de perda chega com o cadastro de objetos perdidos (RF18).
                    'url' => \Illuminate\Support\Facades\Route::has('objetos-perdidos.show')
                        ? route('objetos-perdidos.show', $objeto)
                        : null,
                ])
            );
        }

        $relatos = $relatos
            ->map(fn (array $r) => $r + ['texto' => Str::limit(trim((string) $r['texto']), 130)])
            ->sortByDesc('momento')
            ->values();

        $pagina = LengthAwarePaginator::resolveCurrentPage();
        $paginador = (new LengthAwarePaginator(
            $relatos->forPage($pagina, self::POR_PAGINA)->values(),
            $relatos->count(),
            self::POR_PAGINA,
            $pagina,
            ['path' => route('forum.index')]
        ))->withQueryString();

        return view('forum.index', [
            'relatos' => $paginador,
            'termo' => $termo,
            'tipo' => $tipo,
            'contagens' => $contagens,
        ]);
    }

    private function consultaAchei(array $palavras)
    {
        $consulta = Item::query()
            ->with(['categoria', 'local'])
            ->whereIn('status', [StatusItem::Disponivel->value, StatusItem::Reservado->value]);

        foreach ($palavras as $palavra) {
            $like = '%'.$palavra.'%';
            $consulta->where(function ($busca) use ($like) {
                $busca->where('nome', 'like', $like)
                    ->orWhere('descricao', 'like', $like)
                    ->orWhereHas('categoria', fn ($c) => $c->where('nome', 'like', $like))
                    ->orWhereHas('local', fn ($l) => $l->where('nome', 'like', $like));
            });
        }

        return $consulta;
    }

    private function consultaPerdi(array $palavras)
    {
        $consulta = ObjetoPerdido::query()
            ->with(['categoria', 'local'])
            ->where('status', StatusObjetoPerdido::Aberto->value);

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
