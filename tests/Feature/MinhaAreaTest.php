<?php

namespace Tests\Feature;

use App\Enums\PerfilUsuario;
use App\Enums\StatusDevolucao;
use App\Enums\StatusItem;
use App\Enums\StatusRelato;
use App\Enums\TipoRelato;
use App\Models\Categoria;
use App\Models\Devolucao;
use App\Models\Item;
use App\Models\Local;
use App\Models\Relato;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Menu da conta no cabeçalho, "Minha área" e "Editar conta".
 */
class MinhaAreaTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(PerfilUsuario $tipo = PerfilUsuario::Comum, string $nome = 'Maria Teste'): User
    {
        return User::factory()->create(['name' => $nome, 'tipo' => $tipo, 'ativo' => true]);
    }

    private function item(string $nome = 'Carteira preta', StatusItem $status = StatusItem::Disponivel): Item
    {
        $servidor = User::firstOrCreate(
            ['email' => 'ddi@teste.local'],
            ['name' => 'Servidor', 'password' => 'password']
        );

        return Item::create([
            'nome' => $nome,
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Documentos'])->id,
            'local_id' => Local::firstOrCreate(['nome' => 'CCET'])->id,
            'data_achado' => '2026-05-05',
            'data_entrega' => '2026-05-05',
            'status' => $status,
            'usuario_cadastro_id' => $servidor->id,
        ]);
    }

    private function solicitar(User $usuario, Item $item, StatusDevolucao $status = StatusDevolucao::Solicitada, ?string $motivo = null): Devolucao
    {
        return Devolucao::create([
            'item_id' => $item->id,
            'solicitante_id' => $usuario->id,
            'data_solicitacao' => now(),
            'comprovacao_propriedade' => 'Tem uma foto minha dentro.',
            'status' => $status,
            'motivo_rejeicao' => $motivo,
        ]);
    }

    private function relatar(User $usuario, string $nome, TipoRelato $tipo = TipoRelato::Perdi): Relato
    {
        return Relato::create([
            'usuario_id' => $usuario->id,
            'tipo' => $tipo,
            'nome' => $nome,
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Eletrônicos'])->id,
            'local_referencia' => 'perto da cantina',
            'descricao' => 'Perdi ontem à tarde.',
            'data_ocorrencia' => now()->toDateString(),
            'status' => StatusRelato::Aberto,
        ]);
    }

    // --- Menu da conta no cabeçalho ---

    public function test_cabecalho_logado_mostra_nome_e_as_opcoes_do_menu(): void
    {
        $this->actingAs($this->usuario())
            ->get('/')
            ->assertOk()
            ->assertSee('Maria Teste')
            ->assertSee('Minha área')
            ->assertSee('Editar conta')
            ->assertSee('Sair')
            ->assertSee(route('dashboard'), false)
            ->assertSee(route('profile.edit'), false)
            ->assertSee(route('logout'), false)
            ->assertDontSee('ENTRAR')
            ->assertDontSee('Painel da DDI')
            ->assertDontSee('Painel administrativo');
    }

    public function test_servidor_da_ddi_ve_o_atalho_do_painel_da_ddi(): void
    {
        $this->actingAs($this->usuario(PerfilUsuario::ServidorDdi))
            ->get('/')
            ->assertSee('Painel da DDI')
            ->assertSee(route('ddi.painel'), false)
            ->assertDontSee('Painel administrativo');
    }

    public function test_administrador_ve_o_atalho_do_painel_administrativo(): void
    {
        $this->actingAs($this->usuario(PerfilUsuario::Administrador))
            ->get('/')
            ->assertSee('Painel administrativo')
            ->assertSee(route('admin.painel'), false);
    }

    // --- Minha área ---

    public function test_visitante_e_redirecionado_ao_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_minha_area_vazia_mostra_as_abas_e_os_convites(): void
    {
        $this->actingAs($this->usuario())
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Olá, Maria!')
            ->assertSee('Minhas solicitações')
            ->assertSee('Meus relatos')
            ->assertSee('Você ainda não fez nenhuma solicitação')
            ->assertSee('Você ainda não publicou nenhum relato');
    }

    public function test_mostra_so_as_solicitacoes_do_proprio_usuario(): void
    {
        $maria = $this->usuario();
        $outro = $this->usuario(nome: 'Outra Pessoa');
        $itemDela = $this->item('Carteira preta');
        $itemDoOutro = $this->item('Mochila azul');

        $this->solicitar($maria, $itemDela);
        $this->solicitar($outro, $itemDoOutro);

        $this->actingAs($maria)
            ->get(route('dashboard'))
            ->assertSee('Carteira preta')
            ->assertSee('Solicitada')
            ->assertSee(route('itens.show', $itemDela), false)
            ->assertDontSee('Mochila azul')
            ->assertDontSee('Você ainda não fez nenhuma solicitação');
    }

    public function test_solicitacao_rejeitada_mostra_o_motivo(): void
    {
        $maria = $this->usuario();
        $this->solicitar($maria, $this->item('Chave velha'), StatusDevolucao::Rejeitada, 'Descrição não confere com o item.');

        $this->actingAs($maria)
            ->get(route('dashboard'))
            ->assertSee('Rejeitada')
            ->assertSee('Descrição não confere com o item.');
    }

    public function test_item_ja_devolvido_aparece_na_solicitacao_sem_link_publico(): void
    {
        $maria = $this->usuario();
        $item = $this->item('Estojo vermelho', StatusItem::Devolvido);
        $this->solicitar($maria, $item, StatusDevolucao::Concluida);

        $this->actingAs($maria)
            ->get(route('dashboard'))
            ->assertSee('Estojo vermelho')
            ->assertSee('Concluída')
            ->assertDontSee(route('itens.show', $item), false);
    }

    public function test_mostra_so_os_relatos_do_proprio_usuario(): void
    {
        $maria = $this->usuario();
        $outro = $this->usuario(nome: 'Outra Pessoa');
        $this->relatar($maria, 'Fone de ouvido branco');
        $this->relatar($outro, 'Calculadora científica');

        $this->actingAs($maria)
            ->get(route('dashboard'))
            ->assertSee('Fone de ouvido branco')
            ->assertSee('Aberto')
            ->assertDontSee('Calculadora científica')
            ->assertDontSee('Você ainda não publicou nenhum relato');
    }

    public function test_relato_de_achei_aparece_com_o_selo_certo(): void
    {
        $maria = $this->usuario();
        $this->relatar($maria, 'Guarda-chuva preto', TipoRelato::Achei);

        $this->actingAs($maria)
            ->get(route('dashboard'))
            ->assertSee('Guarda-chuva preto')
            ->assertSee('>Achei</span>', false);
    }

    // --- Editar conta ---

    public function test_tela_de_editar_conta_mostra_dados_e_troca_de_senha(): void
    {
        $this->actingAs($this->usuario())
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Editar conta')
            ->assertSee('Seus dados')
            ->assertSee('Alterar senha')
            ->assertSee('name="telefone"', false)
            ->assertSee('Maria Teste');
    }

    public function test_atualiza_nome_e_telefone(): void
    {
        $usuario = $this->usuario();

        $this->actingAs($usuario)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => 'Maria Nova',
                'email' => $usuario->email,
                'telefone' => '(38) 99999-9999',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $usuario->refresh();

        $this->assertSame('Maria Nova', $usuario->name);
        $this->assertSame('(38) 99999-9999', $usuario->telefone);
    }

    public function test_telefone_invalido_e_recusado_em_portugues(): void
    {
        $usuario = $this->usuario();

        $this->actingAs($usuario)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => 'Maria Teste',
                'email' => $usuario->email,
                'telefone' => 'abc',
            ])
            ->assertSessionHasErrors(['telefone' => 'Informe um telefone válido, com DDD.']);
    }

    public function test_perfil_nao_pode_ser_alterado_pelo_formulario(): void
    {
        $usuario = $this->usuario();

        $this->actingAs($usuario)
            ->patch(route('profile.update'), [
                'name' => 'Maria Teste',
                'email' => $usuario->email,
                'tipo' => 'administrador',
                'ativo' => '0',
            ]);

        $usuario->refresh();

        $this->assertSame(PerfilUsuario::Comum, $usuario->tipo);
        $this->assertTrue($usuario->ativo);
    }
}
