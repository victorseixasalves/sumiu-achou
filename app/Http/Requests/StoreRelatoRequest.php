<?php

namespace App\Http\Requests;

use App\Enums\TipoRelato;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRelatoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * O autor e o status nunca vêm do formulário: o controller usa o usuário logado e "aberto".
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::enum(TipoRelato::class)],
            'nome' => ['required', 'string', 'min:3', 'max:150'],
            'categoria_id' => ['required', 'integer', 'exists:categorias,id'],
            'local_id' => ['nullable', 'integer', 'exists:locais,id'],
            'local_referencia' => ['nullable', 'string', 'max:150'],
            'data_ocorrencia' => ['required', 'date', 'before_or_equal:today'],
            'descricao' => ['required', 'string', 'min:10', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tipo' => 'tipo',
            'nome' => 'item',
            'categoria_id' => 'categoria',
            'local_id' => 'local',
            'local_referencia' => 'ponto de referência',
            'data_ocorrencia' => 'data',
            'descricao' => 'detalhes',
            'foto' => 'foto',
        ];
    }

    public function messages(): array
    {
        return [
            'tipo.required' => 'Escolha se você perdeu ou achou o item.',
            'tipo.enum' => 'Escolha se você perdeu ou achou o item.',
            'nome.required' => 'Informe qual item foi perdido ou achado.',
            'categoria_id.required' => 'Escolha uma categoria.',
            'data_ocorrencia.required' => 'Informe quando aconteceu.',
            'data_ocorrencia.before_or_equal' => 'A data não pode ser no futuro.',
            'descricao.required' => 'Conte os detalhes do que aconteceu.',
            'descricao.min' => 'Conte um pouco mais: use pelo menos :min caracteres.',
            'foto.image' => 'Envie uma imagem (JPG, PNG ou WebP).',
            'foto.mimes' => 'Envie uma imagem (JPG, PNG ou WebP).',
            'foto.max' => 'A foto pode ter no máximo 4 MB.',
        ];
    }
}
