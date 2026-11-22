<?php

namespace Tests\Feature;

use App\Enums\StatusItem;
use App\Enums\StatusObjetoPerdido;
use App\Models\Categoria;
use App\Models\Item;
use App\Models\Local;
use App\Models\ObjetoPerdido;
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

    private function achei(string $nome, StatusItem $status = StatusItem::Disponivel, string $descricao = 'Encontrado no corredor.'): Item
    {
        return Item::create([
            'nome' => $nome,
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Chaves'])->id,
            'local_id' => Local::firstOrCreate(['nome' => 'Bloco B'])->id,
            'data_achado' => now()->toDateString(),
            'data_entrega' => now()->toDateString(),
            'descricao' => $descricao,
            'status' => $status,
            'usuario_cadastro_id' => $this->usuario()->id,
        ]);
    }

    private function perdi(string $nome, StatusObjetoPerdido $status = StatusObjetoPerdido::Aberto): ObjetoPerdido
    {
        return ObjetoPerdido::create([
            'usuario_id' => $this->usuario()->id,
            'nome' => $nome,
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Eletrônicos'])->id,
            'local_referencia' => 'perto da cantina',
            'descricao' => 'Perdi ontem à tarde.',
            'data_perda' => now()->toDateString(),
            'status' => $status,
        ]);
    }

    public function test_forum_e_publico_e_mostra_banner_e_relatos(): void
    {
        $this->achei('Chave com chaveiro azul');
        $this->perdi('Fone de ouvido branco');

        $this->get(route('forum.index'))
            ->assertOk()
            ->assertSee('Achou ou perdeu algum item?')
            ->assertSee('Conta pra gente!')
            ->assertSee('Chave com chaveiro azul')
            ->assertSee('Fone de ouvido branco')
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
        $this->achei('Chave com chaveiro azul');
        $this->perdi('Fone de ouvido branco');

        $this->get(route('forum.index', ['tipo' => 'perdi']))
            ->assertSee('Fone de ouvido branco')
            ->assertDontSee('Chave com chaveiro azul');

        $this->get(route('forum.index', ['tipo' => 'achei']))
            ->assertSee('Chave com chaveiro azul')
            ->assertDontSee('Fone de ouvido branco');
    }

    public function test_busca_por_palavra(): void
    {
        $this->achei('Chave com chaveiro azul');
        $this->perdi('Calculadora cientifica');

        $this->get(route('forum.index', ['q' => 'calculadora']))
            ->assertSee('Calculadora cientifica')
            ->assertDontSee('Chave com chaveiro azul');
    }

    public function test_nao_mostra_itens_devolvidos_nem_perdas_resolvidas(): void
    {
        $this->achei('Item devolvido', StatusItem::Devolvido);
        $this->perdi('Perda resolvida', StatusObjetoPerdido::Resolvido);

        $this->get(route('forum.index'))
            ->assertDontSee('Item devolvido')
            ->assertDontSee('Perda resolvida')
            ->assertSee('Nenhum relato por aqui');
    }

    public function test_nao_expoe_dados_pessoais_de_quem_relatou(): void
    {
        $dono = User::factory()->create(['name' => 'Fulana Secreta', 'email' => 'fulana@teste.local']);
        ObjetoPerdido::create([
            'usuario_id' => $dono->id,
            'nome' => 'Garrafa térmica',
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Outros'])->id,
            'descricao' => 'Garrafa preta.',
            'data_perda' => now()->toDateString(),
            'status' => StatusObjetoPerdido::Aberto,
        ]);

        $this->get(route('forum.index'))
            ->assertSee('Garrafa térmica')
            ->assertDontSee('Fulana Secreta')
            ->assertDontSee('fulana@teste.local');
    }

    public function test_card_de_achei_aponta_para_o_detalhe_do_item(): void
    {
        $item = $this->achei('Chave com chaveiro azul');

        $this->get(route('forum.index'))->assertSee(route('itens.show', $item), false);
    }

    public function test_cabecalho_aponta_para_o_forum(): void
    {
        $this->get(route('home'))->assertSee(route('forum.index'), false);
    }
}
