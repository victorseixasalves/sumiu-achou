<?php

namespace Tests\Feature;

use App\Enums\PerfilUsuario;
use App\Enums\StatusRelato;
use App\Enums\TipoRelato;
use App\Models\Categoria;
use App\Models\Local;
use App\Models\Relato;
use App\Models\Resposta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Telas do relato: formulário, página com respostas e atualização da situação.
 */
class RelatosTelasTest extends TestCase
{
    use RefreshDatabase;

    private function usuario(string $nome = 'Maria Teste', PerfilUsuario $tipo = PerfilUsuario::Comum): User
    {
        return User::factory()->create(['name' => $nome, 'tipo' => $tipo, 'ativo' => true]);
    }

    private function relato(User $autor, string $nome = 'Fone de ouvido branco', TipoRelato $tipo = TipoRelato::Perdi, StatusRelato $status = StatusRelato::Aberto): Relato
    {
        return Relato::create([
            'usuario_id' => $autor->id,
            'tipo' => $tipo,
            'nome' => $nome,
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Eletrônicos'])->id,
            'local_referencia' => 'perto da cantina',
            'descricao' => 'Estava em um estojo branco. Perdi por volta das 15h.',
            'data_ocorrencia' => now()->toDateString(),
            'status' => $status,
        ]);
    }

    private function responder(Relato $relato, User $autor, string $texto = 'Vi algo parecido hoje de manhã.'): Resposta
    {
        return Resposta::create(['relato_id' => $relato->id, 'usuario_id' => $autor->id, 'texto' => $texto]);
    }

    private function dados(array $extras = []): array
    {
        return array_merge([
            'tipo' => 'perdi',
            'nome' => 'Garrafa azul',
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Acessórios'])->id,
            'local_id' => Local::firstOrCreate(['nome' => 'Cantina'])->id,
            'local_referencia' => 'perto do caixa',
            'data_ocorrencia' => now()->toDateString(),
            'descricao' => 'Garrafa térmica azul, com adesivo na tampa.',
        ], $extras);
    }

    // --- Formulário ---

    public function test_visitante_vai_para_o_login(): void
    {
        $relato = $this->relato($this->usuario());

        $this->get(route('relatos.create'))->assertRedirect(route('login'));
        $this->post(route('relatos.store'), $this->dados())->assertRedirect(route('login'));
        $this->post(route('relatos.responder', $relato), ['texto' => 'Oi'])->assertRedirect(route('login'));
        $this->patch(route('relatos.status', $relato), ['status' => 'resolvido'])->assertRedirect(route('login'));
    }

    public function test_formulario_mostra_os_campos(): void
    {
        $this->actingAs($this->usuario())
            ->get(route('relatos.create'))
            ->assertOk()
            ->assertSee('Compartilhe com a gente sua situação')
            ->assertSee('name="tipo"', false)
            ->assertSee('name="nome"', false)
            ->assertSee('name="data_ocorrencia"', false)
            ->assertSee('name="local_id"', false)
            ->assertSee('name="categoria_id"', false)
            ->assertSee('name="descricao"', false)
            ->assertSee('name="foto"', false)
            ->assertSee('enctype="multipart/form-data"', false);
    }

    public function test_formulario_abre_com_o_tipo_pedido_na_url(): void
    {
        $this->actingAs($this->usuario())
            ->get(route('relatos.create', ['tipo' => 'achei']))
            ->assertSee("tipo: 'achei'", false);
    }

    public function test_publica_relato_de_perda(): void
    {
        $maria = $this->usuario();

        $resposta = $this->actingAs($maria)->post(route('relatos.store'), $this->dados());

        $relato = Relato::firstOrFail();
        $resposta->assertRedirect(route('relatos.show', $relato));

        $this->assertSame($maria->id, $relato->usuario_id);
        $this->assertSame(TipoRelato::Perdi, $relato->tipo);
        $this->assertSame(StatusRelato::Aberto, $relato->status);
        $this->assertSame('Garrafa azul', $relato->nome);
    }

    public function test_publica_relato_de_achado(): void
    {
        $this->actingAs($this->usuario())->post(route('relatos.store'), $this->dados(['tipo' => 'achei']));

        $this->assertSame(TipoRelato::Achei, Relato::firstOrFail()->tipo);
    }

    public function test_autor_e_status_nao_vem_do_formulario(): void
    {
        $maria = $this->usuario();
        $outra = $this->usuario('Outra Pessoa');

        $this->actingAs($maria)->post(route('relatos.store'), $this->dados([
            'usuario_id' => $outra->id,
            'status' => 'resolvido',
        ]));

        $relato = Relato::firstOrFail();

        $this->assertSame($maria->id, $relato->usuario_id);
        $this->assertSame(StatusRelato::Aberto, $relato->status);
    }

    public function test_valida_os_campos_obrigatorios(): void
    {
        $this->actingAs($this->usuario())
            ->from(route('relatos.create'))
            ->post(route('relatos.store'), [])
            ->assertSessionHasErrors(['tipo', 'nome', 'categoria_id', 'data_ocorrencia', 'descricao']);

        $this->assertSame(0, Relato::count());
    }

    public function test_recusa_data_futura_tipo_invalido_e_categoria_inexistente(): void
    {
        $this->actingAs($this->usuario())
            ->from(route('relatos.create'))
            ->post(route('relatos.store'), $this->dados([
                'tipo' => 'roubei',
                'categoria_id' => 9999,
                'data_ocorrencia' => now()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors(['tipo', 'categoria_id', 'data_ocorrencia']);
    }

    public function test_envia_a_foto_do_relato(): void
    {
        if (! extension_loaded('gd')) {
            $this->markTestSkipped('A extensão GD do PHP não está ativa.');
        }

        Storage::fake('public');

        $this->actingAs($this->usuario())->post(route('relatos.store'), $this->dados([
            'foto' => UploadedFile::fake()->image('garrafa.jpg', 600, 400),
        ]));

        $relato = Relato::firstOrFail();

        $this->assertNotNull($relato->foto);
        Storage::disk('public')->assertExists($relato->foto);
    }

    public function test_recusa_arquivo_que_nao_e_imagem(): void
    {
        Storage::fake('public');

        $this->actingAs($this->usuario())
            ->from(route('relatos.create'))
            ->post(route('relatos.store'), $this->dados([
                'foto' => UploadedFile::fake()->create('documento.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('foto');
    }

    // --- Página do relato ---

    public function test_pagina_do_relato_e_publica_e_mostra_os_dados(): void
    {
        $relato = $this->relato($this->usuario());

        $this->get(route('relatos.show', $relato))
            ->assertOk()
            ->assertSee('Fone de ouvido branco')
            ->assertSee('Perdi')
            ->assertSee('Perdido em:')
            ->assertSee('perto da cantina')
            ->assertSee('Eletrônicos')
            ->assertSee('Estava em um estojo branco.')
            ->assertSee('Respostas (0)')
            ->assertSee('Outros relatos recentes');
    }

    public function test_relato_de_achado_mostra_encontrado_em(): void
    {
        $relato = $this->relato($this->usuario(), 'Guarda-chuva preto', TipoRelato::Achei);

        $this->get(route('relatos.show', $relato))
            ->assertSee('Encontrado em:')
            ->assertSee('Achei');
    }

    public function test_pagina_nao_expoe_nome_nem_email_de_quem_escreveu(): void
    {
        $autor = User::factory()->create(['name' => 'Fulana Secreta', 'email' => 'fulana@teste.local']);
        $vizinho = User::factory()->create(['name' => 'Beltrano Oculto', 'email' => 'beltrano@teste.local']);
        $relato = $this->relato($autor);
        $this->responder($relato, $autor, 'Resposta do autor.');
        $this->responder($relato, $vizinho, 'Resposta de outra pessoa.');

        $this->get(route('relatos.show', $relato))
            ->assertSee('Resposta do autor.')
            ->assertSee('Resposta de outra pessoa.')
            ->assertSee('Autor do relato')
            ->assertSee('Participante')
            ->assertDontSee('Fulana Secreta')
            ->assertDontSee('fulana@teste.local')
            ->assertDontSee('Beltrano Oculto')
            ->assertDontSee('beltrano@teste.local');
    }

    public function test_marca_as_respostas_do_proprio_usuario_como_voce(): void
    {
        $autor = $this->usuario('Autora');
        $maria = $this->usuario();
        $relato = $this->relato($autor);
        $this->responder($relato, $maria, 'Minha pista.');

        $this->actingAs($maria)
            ->get(route('relatos.show', $relato))
            ->assertSee('Minha pista.')
            ->assertSee('>Você</span>', false);
    }

    public function test_resposta_oculta_nao_aparece(): void
    {
        $relato = $this->relato($this->usuario());
        $this->responder($relato, $this->usuario('Outra'), 'Resposta ofensiva.')->delete();

        $this->get(route('relatos.show', $relato))
            ->assertDontSee('Resposta ofensiva.')
            ->assertSee('Respostas (0)');
    }

    public function test_visitante_ve_convite_para_entrar_em_vez_do_formulario(): void
    {
        $relato = $this->relato($this->usuario());

        $this->get(route('relatos.show', $relato))
            ->assertSee('Entre na sua conta para responder.')
            ->assertDontSee('name="texto"', false);
    }

    public function test_usuario_logado_ve_o_formulario_de_resposta(): void
    {
        $relato = $this->relato($this->usuario());

        $this->actingAs($this->usuario('Outra'))
            ->get(route('relatos.show', $relato))
            ->assertSee('name="texto"', false)
            ->assertDontSee('Entre na sua conta para responder.');
    }

    public function test_relato_encerrado_responde_404_para_visitante_mas_o_autor_e_a_equipe_veem(): void
    {
        $autor = $this->usuario();
        $relato = $this->relato($autor, status: StatusRelato::Resolvido);

        $this->get(route('relatos.show', $relato))->assertNotFound();
        $this->actingAs($this->usuario('Outra'))->get(route('relatos.show', $relato))->assertNotFound();

        $this->actingAs($autor)->get(route('relatos.show', $relato))->assertOk()->assertSee('Resolvido');
        $this->actingAs($this->usuario('Servidor', PerfilUsuario::ServidorDdi))->get(route('relatos.show', $relato))->assertOk();
    }

    public function test_relato_inexistente_responde_404(): void
    {
        $this->get('/forum/9999')->assertNotFound();
    }

    public function test_lista_outros_relatos_recentes_sem_repetir_o_atual(): void
    {
        $autor = $this->usuario();
        $atual = $this->relato($autor, 'Relato atual');
        $outro = $this->relato($autor, 'Outro relato aberto');
        $this->relato($autor, 'Relato encerrado', status: StatusRelato::Cancelado);

        $html = $this->get(route('relatos.show', $atual))->getContent();

        $this->assertStringContainsString(route('relatos.show', $outro), $html);
        $this->assertStringNotContainsString('Relato encerrado', $html);
    }

    // --- Responder ---

    public function test_usuario_logado_responde_o_relato(): void
    {
        $relato = $this->relato($this->usuario());
        $maria = $this->usuario('Maria Responde');

        $this->actingAs($maria)
            ->post(route('relatos.responder', $relato), ['texto' => 'Achei um estojo branco perto da cantina.'])
            ->assertRedirect(route('relatos.show', $relato).'#respostas');

        $resposta = Resposta::firstOrFail();

        $this->assertSame($relato->id, $resposta->relato_id);
        $this->assertSame($maria->id, $resposta->usuario_id);
        $this->assertSame('Achei um estojo branco perto da cantina.', $resposta->texto);
    }

    public function test_autor_tambem_pode_responder_o_proprio_relato(): void
    {
        $autor = $this->usuario();
        $relato = $this->relato($autor);

        $this->actingAs($autor)->post(route('relatos.responder', $relato), ['texto' => 'Atualizando: era um fone da marca X.']);

        $this->assertSame(1, $relato->respostas()->count());
    }

    public function test_valida_o_texto_da_resposta(): void
    {
        $relato = $this->relato($this->usuario());
        $maria = $this->usuario('Maria');

        $this->actingAs($maria)->from(route('relatos.show', $relato))
            ->post(route('relatos.responder', $relato), ['texto' => ''])
            ->assertSessionHasErrors('texto');

        $this->actingAs($maria)->from(route('relatos.show', $relato))
            ->post(route('relatos.responder', $relato), ['texto' => str_repeat('a', 501)])
            ->assertSessionHasErrors('texto');

        $this->assertSame(0, Resposta::count());
    }

    public function test_nao_responde_relato_encerrado(): void
    {
        $relato = $this->relato($this->usuario(), status: StatusRelato::Resolvido);

        $this->actingAs($this->usuario('Maria'))
            ->post(route('relatos.responder', $relato), ['texto' => 'Tarde demais.'])
            ->assertForbidden();

        $this->assertSame(0, Resposta::count());
    }

    // --- Situação do relato ---

    public function test_autor_marca_como_resolvido_e_reabre(): void
    {
        $autor = $this->usuario();
        $relato = $this->relato($autor);

        $this->actingAs($autor)
            ->patch(route('relatos.status', $relato), ['status' => 'resolvido'])
            ->assertRedirect(route('relatos.show', $relato));

        $this->assertSame(StatusRelato::Resolvido, $relato->fresh()->status);

        $this->actingAs($autor)->patch(route('relatos.status', $relato), ['status' => 'aberto']);

        $this->assertSame(StatusRelato::Aberto, $relato->fresh()->status);
    }

    public function test_so_o_autor_muda_a_situacao(): void
    {
        $relato = $this->relato($this->usuario());

        $this->actingAs($this->usuario('Outra'))
            ->patch(route('relatos.status', $relato), ['status' => 'cancelado'])
            ->assertForbidden();

        $this->assertSame(StatusRelato::Aberto, $relato->fresh()->status);
    }

    public function test_recusa_situacao_invalida(): void
    {
        $autor = $this->usuario();
        $relato = $this->relato($autor);

        $this->actingAs($autor)->from(route('relatos.show', $relato))
            ->patch(route('relatos.status', $relato), ['status' => 'qualquer'])
            ->assertSessionHasErrors('status');

        $this->assertSame(StatusRelato::Aberto, $relato->fresh()->status);
    }

    public function test_so_o_autor_ve_os_botoes_de_situacao(): void
    {
        $autor = $this->usuario();
        $relato = $this->relato($autor);

        $this->actingAs($autor)->get(route('relatos.show', $relato))
            ->assertSee('Marcar como resolvido')
            ->assertSee('Cancelar relato');

        $this->actingAs($this->usuario('Outra'))->get(route('relatos.show', $relato))
            ->assertDontSee('Marcar como resolvido');
    }

    // --- Ligações com o resto do sistema ---

    public function test_card_do_forum_aponta_para_a_pagina_do_relato(): void
    {
        $relato = $this->relato($this->usuario());

        $this->get(route('forum.index'))->assertSee(route('relatos.show', $relato), false);
    }

    public function test_novo_relato_do_forum_leva_ao_formulario_para_quem_esta_logado(): void
    {
        $this->actingAs($this->usuario())
            ->get(route('forum.index'))
            ->assertSee(route('relatos.create'), false)
            ->assertDontSee('será liberado em breve', false);
    }

    public function test_minha_area_liga_cada_relato_a_sua_pagina(): void
    {
        $maria = $this->usuario();
        $relato = $this->relato($maria);

        $this->actingAs($maria)
            ->get(route('dashboard'))
            ->assertSee(route('relatos.show', $relato), false)
            ->assertSee('Ver relato');
    }
}
