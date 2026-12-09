<?php

namespace Tests\Feature;

use App\Enums\StatusRelato;
use App\Enums\TipoRelato;
use App\Models\Categoria;
use App\Models\Relato;
use App\Models\Resposta;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Entidades Relato e Resposta (MER v4).
 */
class RelatoTest extends TestCase
{
    use RefreshDatabase;

    private function relato(?User $autor = null, TipoRelato $tipo = TipoRelato::Achei): Relato
    {
        return Relato::create([
            'usuario_id' => ($autor ?? User::factory()->create())->id,
            'tipo' => $tipo,
            'nome' => 'Guarda-chuva preto',
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Acessórios'])->id,
            'descricao' => 'Deixei na DDI.',
            'data_ocorrencia' => '2026-05-05',
            'status' => StatusRelato::Aberto,
        ]);
    }

    public function test_tabelas_e_colunas_do_novo_modelo(): void
    {
        $this->assertTrue(Schema::hasTable('relatos'));
        $this->assertFalse(Schema::hasTable('objetos_perdidos'));
        $this->assertTrue(Schema::hasColumns('relatos', ['usuario_id', 'tipo', 'nome', 'categoria_id', 'local_id', 'local_referencia', 'descricao', 'data_ocorrencia', 'foto', 'status']));
        $this->assertFalse(Schema::hasColumn('relatos', 'data_perda'));
        $this->assertTrue(Schema::hasColumns('respostas', ['relato_id', 'usuario_id', 'texto', 'deleted_at']));
    }

    public function test_relato_guarda_tipo_status_e_data_como_objetos(): void
    {
        $relato = $this->relato()->fresh();

        $this->assertSame(TipoRelato::Achei, $relato->tipo);
        $this->assertSame(StatusRelato::Aberto, $relato->status);
        $this->assertSame('2026-05-05', $relato->data_ocorrencia->toDateString());
    }

    public function test_relato_sem_tipo_informado_e_de_perda(): void
    {
        $autor = User::factory()->create();

        $relato = Relato::create([
            'usuario_id' => $autor->id,
            'nome' => 'Mochila azul',
            'categoria_id' => Categoria::firstOrCreate(['nome' => 'Bolsas e mochilas'])->id,
            'descricao' => 'Perdi no bloco B.',
            'data_ocorrencia' => '2026-05-05',
        ])->fresh();

        $this->assertSame(TipoRelato::Perdi, $relato->tipo);
        $this->assertSame(StatusRelato::Aberto, $relato->status);
    }

    public function test_usuario_tem_relatos_e_respostas(): void
    {
        $autor = User::factory()->create();
        $outro = User::factory()->create();
        $relato = $this->relato($autor);

        Resposta::create(['relato_id' => $relato->id, 'usuario_id' => $outro->id, 'texto' => 'Vi isso ontem.']);

        $this->assertCount(1, $autor->relatos);
        $this->assertCount(0, $autor->respostas);
        $this->assertCount(1, $outro->respostas);
        $this->assertCount(1, $relato->respostas);
        $this->assertTrue($relato->respostas->first()->usuario->is($outro));
    }

    public function test_resposta_tem_exclusao_logica(): void
    {
        $relato = $this->relato();
        $resposta = Resposta::create(['relato_id' => $relato->id, 'usuario_id' => $relato->usuario_id, 'texto' => 'Ofensiva.']);

        $resposta->delete();

        $this->assertCount(0, $relato->fresh()->respostas);
        $this->assertDatabaseHas('respostas', ['id' => $resposta->id]);
        $this->assertSoftDeleted('respostas', ['id' => $resposta->id]);
    }
}
