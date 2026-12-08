@php
    $avisos = [
        'profile-updated' => 'Seus dados foram atualizados.',
        'password-updated' => 'Sua senha foi alterada.',
    ];
    $aviso = $avisos[session('status')] ?? null;
@endphp

<x-layouts.publico titulo="Editar conta - Sumiu&Achou">

    <section class="grupo pb-16 pt-8">
        <div class="mx-auto w-full max-w-[1240px] px-4 sm:px-6">

            {{-- Caminho --}}
            <nav class="item-anim flex flex-wrap items-center gap-2 text-xs font-bold text-[#29166F]/60" style="--i: 0;" aria-label="Você está em">
                <a href="{{ route('home') }}" class="transition hover:text-[#29166F]">Início</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('dashboard') }}" class="group inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-[#29166F] ring-1 ring-[#29166F]/15 transition hover:ring-[#00988D]">
                    <svg class="h-3 w-3 transition duration-200 group-hover:-translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"></path></svg>
                    Minha área
                </a>
                <span aria-hidden="true">/</span>
                <span class="text-[#29166F]" aria-current="page">Editar conta</span>
            </nav>

            <div class="item-anim mt-6" style="--i: 1;">
                <h1 class="text-3xl font-extrabold sm:text-4xl">Editar conta</h1>
                <svg class="mt-2 h-3 w-40 text-[#00988D]" viewBox="0 0 160 12" fill="none" aria-hidden="true">
                    <path d="M2 6Q12 0 22 6T42 6T62 6T82 6T102 6T122 6T142 6T158 6" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                </svg>
                <p class="mt-3 text-sm text-[#29166F]/70">Atualize seus dados de contato e a sua senha.</p>
            </div>

            @if ($aviso)
                <div class="item-anim mt-6 flex items-start gap-2.5 rounded-2xl border-2 border-[#00988D] bg-[#E9F6F4] px-4 py-3 text-sm font-semibold text-[#006F67]" style="--i: 2;" role="status">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"></path></svg>
                    {{ $aviso }}
                </div>
            @endif

            <div class="mt-8 grid gap-8 lg:grid-cols-2 lg:items-start">

                {{-- ============ SEUS DADOS ============ --}}
                <div class="item-anim rounded-3xl border-2 border-[#29166F] bg-white p-6 shadow-[6px_6px_0_#29166F] sm:p-7" style="--i: 3;">
                    <h2 class="flex items-center gap-3 text-lg font-extrabold">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#29166F] text-white">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
                        </span>
                        Seus dados
                    </h2>

                    <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-5"
                          x-data="{
                              enviando: false,
                              mascara(v) {
                                  v = v.replace(/\D/g, '').slice(0, 11);
                                  if (v.length > 10) return v.replace(/^(\d{2})(\d{5})(\d{0,4}).*/, '($1) $2-$3');
                                  if (v.length > 6) return v.replace(/^(\d{2})(\d{4})(\d{0,4}).*/, '($1) $2-$3');
                                  if (v.length > 2) return v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
                                  return v.length ? '(' + v : '';
                              }
                          }"
                          @submit="enviando = true" @pageshow.window="enviando = false">
                        @csrf
                        @method('PATCH')

                        <x-auth.campo name="name" label="Nome completo" :rotulo="true" icone="usuario" :valor="$user->name"
                                      placeholder="Como você se chama?" required autocomplete="name" />

                        <x-auth.campo name="email" label="E-mail" :rotulo="true" type="email" icone="email" :valor="$user->email"
                                      placeholder="nome@aluno.edu.br" required autocomplete="username" />

                        <x-auth.campo name="telefone" label="Telefone" :rotulo="true" type="tel" icone="telefone" :valor="$user->telefone"
                                      placeholder="(38) 99999-9999" ajuda="Opcional, com DDD." autocomplete="tel" inputmode="tel" maxlength="15"
                                      x-on:input="$el.value = mascara($el.value)" />

                        <x-auth.botao>Salvar alterações</x-auth.botao>

                        @if ($user->consentimento_em)
                            <p class="text-center text-[11px] font-medium text-[#29166F]/55">
                                Consentimento LGPD registrado em {{ $user->consentimento_em->format('d/m/Y') }}.
                            </p>
                        @endif
                    </form>
                </div>

                {{-- ============ ALTERAR SENHA ============ --}}
                <div class="item-anim rounded-3xl border-2 border-[#29166F] bg-white p-6 shadow-[6px_6px_0_#29166F] sm:p-7" style="--i: 4;">
                    <h2 class="flex items-center gap-3 text-lg font-extrabold">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#29166F] text-white">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="11" width="16" height="10" rx="2.5"></rect><path d="M8 11V8a4 4 0 0 1 8 0v3"></path></svg>
                        </span>
                        Alterar senha
                    </h2>

                    <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5"
                          x-data="{ enviando: false }" @submit="enviando = true" @pageshow.window="enviando = false">
                        @csrf
                        @method('PUT')

                        <x-auth.campo name="current_password" label="Senha atual" :rotulo="true" type="password" icone="cadeado" bag="updatePassword"
                                      placeholder="Sua senha atual" required autocomplete="current-password" />

                        <x-auth.campo name="password" label="Nova senha" :rotulo="true" type="password" icone="cadeado" bag="updatePassword"
                                      placeholder="Mínimo de 8 caracteres" required autocomplete="new-password" />

                        <x-auth.campo name="password_confirmation" label="Confirmar nova senha" :rotulo="true" type="password" icone="cadeado" bag="updatePassword"
                                      placeholder="Repita a nova senha" required autocomplete="new-password" />

                        <x-auth.botao>Alterar senha</x-auth.botao>
                    </form>
                </div>
            </div>
        </div>
    </section>

</x-layouts.publico>
