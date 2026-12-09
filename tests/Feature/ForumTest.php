<?php

namespace Tests\Feature;

use App\Enums\StatusItem;
use App\Enums\StatusRelato;
use App\Enums\TipoRelato;
use App\Models\Categoria;
use App\Models\Item;
use App\Models\Local;
use App\Models\Relato;
use App\Models\Resposta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ForumTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(): User
    {
        return User::firstOrCreate(['email' => 'ddi@teste.local'], ['name' => 'Servidor', 'password' => 'password']);
    }

    private function relato(
        string $nome,
        TipoRelato $tipo = TipoRelato::Perdi,
        StatusRelato $status = StatusRelato::Aberto,
        ?User $autor = null,
        string $descricao = 'Perdi ontem à tarde.',
    ): Relato {
        return Relato::create([
            'usuario_id' => ($autor ?? $this->usuario())->id,
            'tipo' => $tipo,
            'nome' => $nome,
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Eletrônicos'])->id,
            'local_referencia' => 'perto da cantina',
            'descricao' => $descricao,
            'data_ocorrencia' => now()->toDateString(),
            'status' => $status,
        ]);
    }

    private function responder(Relato $relato, string $texto = 'Vi algo parecido ontem.', ?User $autor = null): Resposta
    {
        return Resposta::create([
            'relato_id' => $relato->id,
            'usuario_id' => ($autor ?? $this->usuario())->id,
            'texto' => $texto,
        ]);
    }

    public function test_forum_e_publico_e_mostra_banner_e_relatos(): void
    {
        $this->relato('Fone de ouvido branco', TipoRelato::Perdi);
        $this->relato('Chave com chaveiro azul', TipoRelato::Achei);

        $this->get(route('forum.index'))
            ->assertOk()
            ->assertSee('Achou ou perdeu algum item?')
            ->assertSee('Conta pra gente!')
            ->assertSee('Fone de ouvido branco')
            ->assertSee('Chave com chaveiro azul')
            ->assertSee('Perdi')
            ->assertSee('Achei');
    }

    public function test_visitante_ve_aviso_de_login_para_novo_relato(): void
    {
        $this->get(route('forum.index'))
            ->assertSee('Novo relato')
            ->assertSee('Precisa estar logado para relatar');
    }

    public function test_usuario_logado_nao_ve_o_aviso_de_login(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('forum.index'))
            ->assertOk()
            ->assertSee('Novo relato')
            ->assertDontSee('Precisa estar logado para relatar');
    }

    public function test_filtra_por_tipo(): void
    {
        $this->relato('Chave com chaveiro azul', TipoRelato::Achei);
        $this->relato('Fone de ouvido branco', TipoRelato::Perdi);

        $this->get(route('forum.index', ['tipo' => 'perdi']))
            ->assertSee('Fone de ouvido branco')
            ->assertDontSee('Chave com chaveiro azul');

        $this->get(route('forum.index', ['tipo' => 'achei']))
            ->assertSee('Chave com chaveiro azul')
            ->assertDontSee('Fone de ouvido branco');
    }

    public function test_busca_por_palavra(): void
    {
        $this->relato('Chave com chaveiro azul', TipoRelato::Achei);
        $this->relato('Calculadora cientifica', TipoRelato::Perdi);

        $this->get(route('forum.index', ['q' => 'calculadora']))
            ->assertSee('Calculadora cientifica')
            ->assertDontSee('Chave com chaveiro azul');
    }

    public function test_nao_mostra_relatos_resolvidos_nem_cancelados(): void
    {
        $this->relato('Perda resolvida', TipoRelato::Perdi, StatusRelato::Resolvido);
        $this->relato('Achado cancelado', TipoRelato::Achei, StatusRelato::Cancelado);

        $this->get(route('forum.index'))
            ->assertDontSee('Perda resolvida')
            ->assertDontSee('Achado cancelado')
            ->assertSee('Nenhum relato por aqui');
    }

    public function test_itens_cadastrados_pela_ddi_nao_aparecem_no_forum(): void
    {
        Item::create([
            'nome' => 'Carteira cadastrada pela DDI',
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Documentos'])->id,
            'local_id' => Local::firstOrCreate(['nome' => 'CCET'])->id,
            'data_achado' => now()->toDateString(),
            'data_entrega' => now()->toDateString(),
            'status' => StatusItem::Disponivel,
            'usuario_cadastro_id' => $this->usuario()->id,
        ]);

        $this->get(route('forum.index'))
            ->assertDontSee('Carteira cadastrada pela DDI')
            ->assertSee('Nenhum relato por aqui');
    }

    public function test_nao_expoe_dados_pessoais_de_quem_relatou(): void
    {
        $dono = User::factory()->create(['name' => 'Fulana Secreta', 'email' => 'fulana@teste.local']);
        $relato = $this->relato('Garrafa térmica', TipoRelato::Perdi, autor: $dono);
        $this->responder($relato, 'Acho que vi essa garrafa.', $dono);

        $this->get(route('forum.index'))
            ->assertSee('Garrafa térmica')
            ->assertDontSee('Fulana Secreta')
            ->assertDontSee('fulana@teste.local');
    }

    public function test_mostra_a_quantidade_de_respostas_do_relato(): void
    {
        $um = $this->relato('Relato com uma resposta');
        $dois = $this->relato('Relato com duas respostas');
        $this->responder($um);
        $this->responder($dois);
        $this->responder($dois, 'Outra pista.');

        $this->get(route('forum.index'))
            ->assertSee('1 resposta')
            ->assertSee('2 respostas');
    }

    public function test_resposta_oculta_nao_conta(): void
    {
        $relato = $this->relato('Relato com resposta oculta');
        $this->responder($relato)->delete();

        $this->get(route('forum.index'))
            ->assertSee('Relato com resposta oculta')
            ->assertDontSee('1 resposta');
    }

    public function test_texto_do_relato_e_limitado_no_card(): void
    {
        $this->relato('Relato longo', descricao: str_repeat('palavra ', 60));

        $html = $this->get(route('forum.index'))->getContent();

        $this->assertStringNotContainsString(str_repeat('palavra ', 30), $html);
    }

    public function test_cabecalho_aponta_para_o_forum(): void
    {
        $this->get(route('home'))->assertSee(route('forum.index'), false);
    }
}
