<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Só nome, e-mail e telefone podem ser alterados aqui: o perfil (tipo) e o ativo nunca vêm do formulário.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'telefone' => ['nullable', 'string', 'regex:/^[0-9()+\-\s]{8,20}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'telefone.regex' => 'Informe um telefone válido, com DDD.',
        ];
    }
}
