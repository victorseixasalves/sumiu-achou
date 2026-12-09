<?php

namespace Database\Seeders;

use App\Enums\StatusRelato;
use App\Enums\TipoRelato;
use App\Models\Categoria;
use App\Models\Local;
use App\Models\Relato;
use App\Models\Resposta;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Relatos e respostas de exemplo (APENAS para desenvolvimento) para testar o Fórum.
 */
class RelatoSeeder extends Seeder
{
    public function run(): void
    {
        $aluno = User::where('email', 'aluno@teste.local')->firstOrFail();
        $servidor = User::where('email', 'ddi@teste.local')->firstOrFail();
        $admin = User::where('email', 'admin@teste.local')->firstOrFail();

        $relatos = [
            [
                'autor' => $aluno, 'tipo' => TipoRelato::Perdi, 'nome' => 'Fone de ouvido branco',
                'categoria' => 'Eletrônicos', 'local' => 'Cantina', 'referencia' => 'Cantina do CCET',
                'descricao' => 'Estava em um estojo branco. Perdi por volta das 15h.', 'dias' => 1,
                'respostas' => [
                    [$servidor, 'Vi algo parecido na secretaria hoje de manhã.'],
                    [$admin, 'Passe na DDI para conferir se é o seu.'],
                ],
            ],
            [
                'autor' => $aluno, 'tipo' => TipoRelato::Achei, 'nome' => 'Chave com chaveiro azul',
                'categoria' => 'Chaves', 'local' => 'Bloco B', 'referencia' => null,
                'descricao' => 'Encontrei no corredor e deixei na DDI hoje cedo.', 'dias' => 2,
                'respostas' => [
                    [$servidor, 'Obrigado por entregar! Já está com a gente.'],
                ],
            ],
            [
                'autor' => $servidor, 'tipo' => TipoRelato::Perdi, 'nome' => 'Calculadora científica',
                'categoria' => 'Eletrônicos', 'local' => null, 'referencia' => 'Sala 204',
                'descricao' => 'Calculadora com capa cinza, esqueci depois da prova.', 'dias' => 4,
                'respostas' => [],
            ],
            [
                'autor' => $aluno, 'tipo' => TipoRelato::Achei, 'nome' => 'Guarda-chuva preto',
                'categoria' => 'Acessórios', 'local' => 'Cantina', 'referencia' => null,
                'descricao' => 'Estava esquecido numa mesa. Deixei na DDI.', 'dias' => 6,
                'respostas' => [],
            ],
            [
                'autor' => $aluno, 'tipo' => TipoRelato::Perdi, 'nome' => 'Casaco de moletom cinza',
                'categoria' => 'Vestuário', 'local' => 'Biblioteca', 'referencia' => null,
                'descricao' => 'Tamanho M. Já recuperei, obrigado!', 'dias' => 9, 'status' => StatusRelato::Resolvido,
                'respostas' => [],
            ],
        ];

        foreach ($relatos as $dados) {
            $relato = Relato::updateOrCreate(
                ['usuario_id' => $dados['autor']->id, 'nome' => $dados['nome']],
                [
                    'tipo' => $dados['tipo'],
                    'categoria_id' => Categoria::where('nome', $dados['categoria'])->firstOrFail()->id,
                    'local_id' => $dados['local'] ? Local::where('nome', $dados['local'])->firstOrFail()->id : null,
                    'local_referencia' => $dados['referencia'],
                    'descricao' => $dados['descricao'],
                    'data_ocorrencia' => now()->subDays($dados['dias'])->toDateString(),
                    'status' => $dados['status'] ?? StatusRelato::Aberto,
                ]
            );

            // Datas escalonadas para o mural mostrar "há 1 dia", "há 4 dias"...
            $relato->created_at = now()->subDays($dados['dias']);
            $relato->save();

            foreach ($dados['respostas'] as [$autorResposta, $texto]) {
                Resposta::firstOrCreate([
                    'relato_id' => $relato->id,
                    'usuario_id' => $autorResposta->id,
                    'texto' => $texto,
                ]);
            }
        }
    }
}
