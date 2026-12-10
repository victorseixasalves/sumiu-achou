@php
    $perdi = $relato->tipo === \App\Enums\TipoRelato::Perdi;
    $aberto = $relato->status === \App\Enums\StatusRelato::Aberto;
    $classeTipo = $perdi ? 'bg-[#7B69B8] text-white' : 'bg-[#00988D] text-white';
    $classeStatus = match ($relato->status) {
        \App\Enums\StatusRelato::Resolvido => 'bg-[#29166F] text-white',
        \App\Enums\StatusRelato::Cancelado => 'bg-[#E7E1F7] text-[#29166F]/70',
        default => 'bg-[#D6EFEB] text-[#006F67]',
    };
    $local = collect([$relato->local?->nome, $relato->local_referencia])->filter()->unique()->implode(' · ');

    $avisos = [
        'relato-criado' => 'Relato publicado! Agora é só aguardar as respostas.',
        'resposta-enviada' => 'Resposta enviada.',
        'relato-atualizado' => 'A situação do relato foi atualizada.',
    ];
    $aviso = $avisos[session('status')] ?? null;
@endphp

<x-layouts.publico :titulo="$relato->nome.' - Fórum - Sumiu&Achou'">

    <section class="grupo pb-16 pt-8">
        <div class="mx-auto w-full max-w-[1240px] px-4 sm:px-6">

            {{-- Caminho --}}
            <nav class="item-anim flex flex-wrap items-center gap-2 text-xs font-bold text-[#29166F]/60" style="--i: 0;" aria-label="Você está em">
                <a href="{{ route('home') }}" class="transition hover:text-[#29166F]">Início</a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('forum.index') }}" class="group inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 text-[#29166F] ring-1 ring-[#29166F]/15 transition hover:ring-[#00988D]">
                    <svg class="h-3 w-3 transition duration-200 group-hover:-translate-x-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"></path></svg>
                    Fórum
                </a>
                <span aria-hidden="true">/</span>
                <span class="max-w-[16ch] truncate text-[#29166F] sm:max-w-none" aria-current="page">{{ $relato->nome }}</span>
            </nav>

            @if ($aviso)
                <div class="item-anim mt-5 flex items-start gap-2.5 rounded-2xl border-2 border-[#00988D] bg-[#E9F6F4] px-4 py-3 text-sm font-semibold text-[#006F67]" style="--i: 1;" role="status">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"></path></svg>
                    {{ $aviso }}
                </div>
            @endif

            <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_340px] lg:items-start">

                {{-- ============ COLUNA PRINCIPAL ============ --}}
                <div class="min-w-0 space-y-8">

                    {{-- O relato --}}
                    <article class="item-anim rounded-3xl border-2 border-[#29166F] bg-white p-6 shadow-[6px_6px_0_#29166F] sm:p-7" style="--i: 2;">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center rounded-full {{ $classeTipo }} px-3.5 py-1 text-xs font-extrabold uppercase tracking-wide shadow-[2px_2px_0_#29166F]">{{ $relato->tipo->rotulo() }}</span>
                                @unless ($aberto)
                                    <span class="inline-flex items-center rounded-full {{ $classeStatus }} px-3 py-1 text-xs font-bold">{{ $relato->status->rotulo() }}</span>
                                @endunless
                            </div>
                            <span class="text-xs font-semibold text-[#29166F]/55">Publicado {{ $quando }}</span>
                        </div>

                        <h1 class="mt-4 break-words text-3xl font-extrabold leading-tight sm:text-4xl">{{ $relato->nome }}</h1>
                        <svg class="mt-2 h-3 w-40 text-[#00988D]" viewBox="0 0 160 12" fill="none" aria-hidden="true">
                            <path d="M2 6Q12 0 22 6T42 6T62 6T82 6T102 6T122 6T142 6T158 6" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                        </svg>

                        <dl class="mt-5 flex flex-wrap gap-x-6 gap-y-2 text-sm">
                            <div class="flex items-center gap-1.5">
                                <dt class="font-extrabold">{{ $perdi ? 'Perdido em:' : 'Encontrado em:' }}</dt>
                                <dd class="text-[#29166F]/80">{{ $relato->data_ocorrencia->format('d/m/Y') }}</dd>
                            </div>
                            @if ($local)
                                <div class="flex items-center gap-1.5">
                                    <dt class="font-extrabold">Local:</dt>
                                    <dd class="text-[#29166F]/80">{{ $local }}</dd>
                                </div>
                            @endif
                            <div class="flex items-center gap-1.5">
                                <dt class="font-extrabold">Categoria:</dt>
                                <dd class="text-[#29166F]/80">{{ $relato->categoria->nome }}</dd>
                            </div>
                        </dl>

                        @if ($relato->foto)
                            <img src="{{ asset('storage/'.$relato->foto) }}" alt="Foto enviada no relato: {{ $relato->nome }}" loading="lazy"
                                 class="mt-5 max-h-[360px] w-full rounded-2xl border-2 border-[#29166F] object-cover">
                        @endif

                        <p class="mt-5 whitespace-pre-line break-words text-base leading-relaxed text-[#29166F]/90">{{ $relato->descricao }}</p>

                        <p class="mt-6 rounded-2xl bg-[#EDE8FB] px-4 py-3 text-xs font-semibold leading-relaxed">
                            @if ($perdi)
                                Viu algo parecido? Responda abaixo. E se o item estiver em
                                <a href="{{ route('itens.index') }}" class="font-extrabold text-[#00988D] underline underline-offset-4">Todos os itens</a>, a devolução é pedida pela página dele.
                            @else
                                Perdeu algo parecido? Confira em
                                <a href="{{ route('itens.index') }}" class="font-extrabold text-[#00988D] underline underline-offset-4">Todos os itens</a>
                                ou fale com a DDI, no Prédio 4.
                            @endif
                        </p>

                        {{-- Ações do autor --}}
                        @if ($ehAutor)
                            <div class="mt-6 border-t-2 border-dashed border-[#29166F]/12 pt-5">
                                <p class="text-xs font-extrabold uppercase tracking-wider text-[#29166F]/55">Este relato é seu</p>
                                <div class="mt-3 flex flex-wrap items-center gap-3">
                                    @if ($aberto)
                                        <form method="POST" action="{{ route('relatos.status', $relato) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="resolvido">
                                            <button type="submit" class="inline-flex h-11 items-center rounded-full bg-[#00988D] px-6 text-sm font-bold text-white shadow-[0_4px_0_#006F67] transition duration-200 hover:-translate-y-0.5 hover:shadow-[0_6px_0_#006F67] active:translate-y-0.5 active:shadow-none">Marcar como resolvido</button>
                                        </form>
                                        <form method="POST" action="{{ route('relatos.status', $relato) }}" onsubmit="return confirm('Cancelar este relato? Ele deixa de aparecer no Fórum.');">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="cancelado">
                                            <button type="submit" class="inline-flex h-11 items-center rounded-full border-2 border-[#29166F] bg-white px-6 text-sm font-bold text-[#29166F] shadow-[0_3px_0_#29166F] transition duration-200 hover:-translate-y-0.5 active:translate-y-0.5 active:shadow-none">Cancelar relato</button>
                                        </form>
                                    @else
                                        <p class="text-sm font-semibold text-[#29166F]/75">Este relato está {{ mb_strtolower($relato->status->rotulo()) }} e não aparece no Fórum.</p>
                                        <form method="POST" action="{{ route('relatos.status', $relato) }}">
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="status" value="aberto">
                                            <button type="submit" class="inline-flex h-11 items-center rounded-full border-2 border-[#29166F] bg-white px-6 text-sm font-bold text-[#29166F] shadow-[0_3px_0_#29166F] transition duration-200 hover:-translate-y-0.5 active:translate-y-0.5 active:shadow-none">Reabrir relato</button>
                                        </form>
                                    @endif
                                </div>
                                <x-campo-erro name="status" />
                            </div>
                        @endif
                    </article>

                    {{-- Respostas --}}
                    <section id="respostas" class="item-anim scroll-mt-28" style="--i: 3;" aria-labelledby="titulo-respostas">
                        <h2 id="titulo-respostas" class="text-xl font-extrabold">Respostas ({{ $respostas->count() }})</h2>

                        @if ($respostas->isEmpty())
                            <p class="mt-3 rounded-2xl border-2 border-dashed border-[#29166F]/30 bg-white/80 px-5 py-6 text-center text-sm font-semibold text-[#29166F]/70">
                                Ainda não há respostas.{{ $aberto ? ' Seja a primeira pessoa a ajudar!' : '' }}
                            </p>
                        @else
                            <ul class="mt-4 space-y-3">
                                @foreach ($respostas as $resposta)
                                    <li class="rounded-2xl border-2 {{ $resposta['autor'] ? 'border-[#00988D]' : 'border-[#29166F]/25' }} bg-white px-5 py-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($resposta['voce'])
                                                <span class="rounded-full bg-[#29166F] px-2.5 py-0.5 text-[11px] font-extrabold text-white">Você</span>
                                            @endif
                                            @if ($resposta['autor'])
                                                <span class="rounded-full bg-[#00988D] px-2.5 py-0.5 text-[11px] font-extrabold text-white">Autor do relato</span>
                                            @endif
                                            @if (! $resposta['voce'] && ! $resposta['autor'])
                                                <span class="text-sm font-extrabold">Participante</span>
                                            @endif
                                            <span class="text-xs font-semibold text-[#29166F]/50">{{ $resposta['quando'] }}</span>
                                        </div>
                                        <p class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed text-[#29166F]/85">{{ $resposta['texto'] }}</p>
                                    </li>
                                @endforeach
                            </ul>
                        @endif

                        {{-- Formulário de resposta --}}
                        @if (! $aberto)
                            <p class="mt-5 rounded-2xl bg-[#EDE8FB] px-5 py-4 text-center text-sm font-semibold">Este relato foi encerrado e não recebe novas respostas.</p>
                        @else
                            @auth
                                <form method="POST" action="{{ route('relatos.responder', $relato) }}" class="mt-5"
                                      x-data="{ n: {{ mb_strlen((string) old('texto', '')) }}, enviando: false }" @submit="enviando = true" @pageshow.window="enviando = false">
                                    @csrf
                                    <label for="texto" class="sr-only">Sua resposta</label>
                                    <textarea id="texto" name="texto" rows="4" maxlength="500" required x-on:input="n = $el.value.length"
                                              placeholder="Escreva uma pista ou resposta... (não coloque telefone nem e-mail)"
                                              class="w-full resize-y rounded-3xl border-2 bg-white px-5 py-4 text-sm font-medium leading-relaxed text-[#29166F] placeholder-[#29166F]/35 transition duration-200 hover:border-[#7B69B8] focus:border-[#7B69B8] focus:ring-4 focus:ring-[#7B69B8]/20 {{ $errors->has('texto') ? 'border-red-400' : 'border-[#29166F]/25' }}">{{ old('texto') }}</textarea>
                                    <div class="mt-1.5 flex items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1"><x-campo-erro name="texto" /></div>
                                        <span class="shrink-0 pr-2 text-[11px] font-semibold text-[#29166F]/55"><span x-text="n">0</span>/500</span>
                                    </div>
                                    <div class="mt-3 flex justify-end">
                                        <x-auth.botao class="sm:!w-auto sm:px-10">Responder</x-auth.botao>
                                    </div>
                                </form>
                            @else
                                <div class="mt-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-[#29166F] px-5 py-4 text-white">
                                    <p class="text-sm font-semibold">Entre na sua conta para responder.</p>
                                    <div class="flex items-center gap-3">
                                        <a href="{{ route('login') }}" class="inline-flex h-10 items-center rounded-full bg-[#00988D] px-5 text-xs font-bold uppercase tracking-[0.06em] text-white shadow-[0_3px_0_#006F67] transition duration-200 hover:-translate-y-0.5 active:translate-y-0.5 active:shadow-none">Entrar</a>
                                        <a href="{{ route('register') }}" class="text-xs font-bold text-[#00C2B3] underline-offset-4 hover:underline">criar conta</a>
                                    </div>
                                </div>
                            @endauth
                        @endif
                    </section>
                </div>

                {{-- ============ LATERAL ============ --}}
                <aside class="item-anim space-y-4 rounded-3xl border-2 border-[#29166F] bg-white p-5 shadow-[6px_6px_0_#29166F] lg:sticky lg:top-24" style="--i: 4;">
                    <h2 class="text-base font-extrabold">Outros relatos recentes</h2>

                    @forelse ($outros as $outro)
                        <a href="{{ $outro['url'] }}" class="group block rounded-2xl border-2 border-[#29166F]/25 px-4 py-3 transition duration-200 hover:-translate-y-0.5 hover:border-[#29166F]">
                            <p class="truncate text-sm font-extrabold">{{ $outro['titulo'] }}</p>
                            <p class="mt-0.5 truncate text-xs font-semibold text-[#29166F]/65">{{ $outro['tipo'] }}{{ $outro['local'] ? ' · '.$outro['local'] : '' }}</p>
                        </a>
                    @empty
                        <p class="text-sm text-[#29166F]/65">Nenhum outro relato por enquanto.</p>
                    @endforelse

                    <a href="{{ route('forum.index') }}" class="flex h-11 w-full items-center justify-center rounded-full bg-[#29166F] text-sm font-bold text-white transition duration-200 hover:bg-[#1F0F5C] active:scale-95">Ver todo o fórum</a>
                </aside>
            </div>
        </div>
    </section>

</x-layouts.publico>
