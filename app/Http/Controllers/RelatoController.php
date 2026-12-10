<?php

namespace App\Http\Controllers;

use App\Enums\StatusRelato;
use App\Http\Requests\StoreRelatoRequest;
use App\Models\Categoria;
use App\Models\Local;
use App\Models\Relato;
use App\Models\Resposta;
use App\Support\TempoRelativo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RelatoController extends Controller
{
    /**
     * Formulário "Compartilhe com a gente sua situação": relato de perda ou de achado.
     */
    public function create(): View
    {
        return view('relatos.create', [
            'categorias' => Categoria::orderBy('nome')->get(),
            'locais' => Local::orderBy('nome')->get(),
        ]);
    }

    /**
     * Publica o relato. O autor é o usuário logado e o status nasce "aberto".
     */
    public function store(StoreRelatoRequest $request): RedirectResponse
    {
        $dados = $request->validated();

        // Foto opcional: disco "public" (precisa do php artisan storage:link).
        $foto = $request->file('foto')?->store('relatos', 'public');

        $relato = Relato::create([
            'usuario_id' => $request->user()->id,
            'tipo' => $dados['tipo'],
            'nome' => trim($dados['nome']),
            'categoria_id' => $dados['categoria_id'],
            'local_id' => $dados['local_id'] ?? null,
            'local_referencia' => isset($dados['local_referencia']) ? trim($dados['local_referencia']) : null,
            'descricao' => trim($dados['descricao']),
            'data_ocorrencia' => $dados['data_ocorrencia'],
            'foto' => $foto,
            'status' => StatusRelato::Aberto,
        ]);

        return redirect()->route('relatos.show', $relato)->with('status', 'relato-criado');
    }

    /**
     * Página do relato, com as respostas. Pública para relatos abertos; relatos encerrados
     * só aparecem para o autor e para a equipe (servidor da DDI e administrador).
     * Nenhum dado pessoal de quem escreveu é exibido (RN04): as respostas só mostram "Autor do relato" ou "Você".
     */
    public function show(Request $request, Relato $relato): View
    {
        $usuario = $request->user();
        $ehAutor = $usuario && (int) $usuario->id === (int) $relato->usuario_id;
        $ehEquipe = $usuario && ($usuario->ehAdministrador() || $usuario->ehServidorDdi());
        $aberto = $relato->status === StatusRelato::Aberto;

        abort_unless($aberto || $ehAutor || $ehEquipe, 404);

        $relato->load(['categoria', 'local']);

        $respostas = $relato->respostas()
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->map(fn (Resposta $resposta) => [
                'texto' => $resposta->texto,
                'quando' => TempoRelativo::de($resposta->created_at),
                'autor' => (int) $resposta->usuario_id === (int) $relato->usuario_id,
                'voce' => $usuario && (int) $resposta->usuario_id === (int) $usuario->id,
            ]);

        $outros = Relato::query()
            ->with('local')
            ->where('status', StatusRelato::Aberto->value)
            ->whereKeyNot($relato->getKey())
            ->latest()
            ->latest('id')
            ->limit(3)
            ->get()
            ->map(fn (Relato $outro) => [
                'tipo' => $outro->tipo->rotulo(),
                'titulo' => Str::limit($outro->nome, 40),
                'local' => $outro->local_referencia ?: $outro->local?->nome,
                'url' => route('relatos.show', $outro),
            ]);

        return view('relatos.show', [
            'relato' => $relato,
            'respostas' => $respostas,
            'outros' => $outros,
            'ehAutor' => $ehAutor,
            'quando' => TempoRelativo::de($relato->created_at),
        ]);
    }

    /**
     * Resposta a um relato aberto. Qualquer usuário logado pode responder (inclusive o autor).
     */
    public function responder(Request $request, Relato $relato): RedirectResponse
    {
        abort_unless($relato->status === StatusRelato::Aberto, 403, 'Este relato foi encerrado e não recebe novas respostas.');

        $dados = $request->validate([
            'texto' => ['required', 'string', 'min:2', 'max:500'],
        ], [
            'texto.required' => 'Escreva a sua resposta.',
            'texto.min' => 'Escreva a sua resposta.',
            'texto.max' => 'A resposta pode ter no máximo :max caracteres.',
        ]);

        Resposta::create([
            'relato_id' => $relato->id,
            'usuario_id' => $request->user()->id,
            'texto' => trim($dados['texto']),
        ]);

        return redirect()->to(route('relatos.show', $relato).'#respostas')->with('status', 'resposta-enviada');
    }

    /**
     * O autor marca o relato como resolvido, cancela ou reabre.
     */
    public function atualizarStatus(Request $request, Relato $relato): RedirectResponse
    {
        abort_unless((int) $relato->usuario_id === (int) $request->user()->id, 403);

        $dados = $request->validate([
            'status' => ['required', Rule::enum(StatusRelato::class)],
        ], [
            'status.required' => 'Escolha a nova situação do relato.',
            'status.enum' => 'Escolha a nova situação do relato.',
        ]);

        $relato->update(['status' => StatusRelato::from($dados['status'])]);

        return redirect()->route('relatos.show', $relato)->with('status', 'relato-atualizado');
    }
}
