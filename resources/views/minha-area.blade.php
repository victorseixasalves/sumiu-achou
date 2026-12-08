@php
    $rotas = \Illuminate\Support\Facades\Route::class;
    $linkNovoRelato = $rotas::has('relatos.create') ? route('relatos.create') : route('forum.index');
    $usuario = auth()->user();

    // [rótulo, classes do selo]
    $estiloSolicitacao = [
        'solicitada' => ['Solicitada', 'bg-[#B6A9F0] text-[#29166F]'],
        'aprovada'   => ['Aprovada', 'bg-[#00988D] text-white'],
        'rejeitada'  => ['Rejeitada', 'bg-[#FDE8E8] text-[#B42318]'],
        'concluida'  => ['Concluída', 'bg-[#29166F] text-white'],
    ];
    $estiloRelato = [
        'aberto'    => ['Aberto', 'bg-[#D6EFEB] text-[#006F67]'],
        'resolvido' => ['Resolvido', 'bg-[#29166F] text-white'],
        'cancelado' => ['Cancelado', 'bg-[#E7E1F7] text-[#29166F]/70'],
    ];
    $estiloTipo = [
        'perdi' => ['Perdi', 'bg-[#7B69B8] text-white'],
        'achei' => ['Achei', 'bg-[#00988D] text-white'],
    ];
@endphp

<x-layouts.publico titulo="Minha área - Sumiu&Achou">

    <section class="grupo pb-16 pt-10"
             x-data="{ aba: location.hash === '#relatos' ? 'relatos' : 'solicitacoes' }"
             x-init="$watch('aba', valor => history.replaceState(null, '', valor === 'relatos' ? '#relatos' : location.pathname + location.search))">
        <div class="mx-auto w-full max-w-[1240px] px-4 sm:px-6">

            {{-- ============ TÍTULO ============ --}}
            <div class="item-anim flex flex-wrap items-end justify-between gap-4" style="--i: 0;">
                <div class="min-w-0">
                    <h1 class="break-words text-3xl font-extrabold leading-tight sm:text-4xl">Olá, {{ $primeiroNome }}!</h1>
                    <svg class="mt-2 h-3 w-40 text-[#00988D]" viewBox="0 0 160 12" fill="none" aria-hidden="true">
                        <path d="M2 6Q12 0 22 6T42 6T62 6T82 6T102 6T122 6T142 6T158 6" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                    </svg>
                    <p class="mt-3 max-w-[520px] text-sm text-[#29166F]/70">Acompanhe seus pedidos de devolução e os relatos que você publicou.</p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if ($usuario->ehAdministrador() || $usuario->ehServidorDdi())
                        <a href="{{ $usuario->ehAdministrador() ? route('admin.painel') : route('ddi.painel') }}"
                           class="inline-flex h-11 items-center gap-2 rounded-full bg-[#00988D] px-5 text-sm font-bold text-white shadow-[0_3px_0_#006F67] transition duration-200 hover:-translate-y-0.5 hover:bg-[#00A99D] hover:shadow-[0_5px_0_#006F67] active:translate-y-0.5 active:shadow-none">
                            {{ $usuario->ehAdministrador() ? 'Painel administrativo' : 'Painel da DDI' }}
                        </a>
                    @endif
                    <a href="{{ route('profile.edit') }}"
                       class="inline-flex h-11 items-center gap-2 rounded-full border-2 border-[#29166F] bg-white px-5 text-sm font-bold text-[#29166F] shadow-[0_3px_0_#29166F] transition duration-200 hover:-translate-y-0.5 hover:shadow-[0_5px_0_#29166F] active:translate-y-0.5 active:shadow-none">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>
                        Editar conta
                    </a>
                </div>
            </div>

            {{-- ============ ABAS ============ --}}
            <div class="item-anim mt-8 flex flex-wrap items-center gap-2.5" style="--i: 1;" role="tablist" aria-label="Seções da minha área">
                <button type="button" role="tab" :aria-selected="aba === 'solicitacoes'" @click="aba = 'solicitacoes'"
                        :class="aba === 'solicitacoes' ? 'ativo' : ''" class="chip-filtro cursor-pointer">
                    <svg class="marca h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"></path></svg>
                    Minhas solicitações
                    <span class="ml-1.5 opacity-60">{{ $solicitacoes->count() }}</span>
                </button>
                <button type="button" role="tab" :aria-selected="aba === 'relatos'" @click="aba = 'relatos'"
                        :class="aba === 'relatos' ? 'ativo' : ''" class="chip-filtro cursor-pointer">
                    <svg class="marca h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"></path></svg>
                    Meus relatos
                    <span class="ml-1.5 opacity-60">{{ $relatos->count() }}</span>
                </button>
            </div>

            {{-- ============ MINHAS SOLICITAÇÕES ============ --}}
            <div class="mt-8" x-show="aba === 'solicitacoes'" role="tabpanel">
                @if ($solicitacoes->isEmpty())
                    <div class="item-anim mx-auto flex max-w-[520px] flex-col items-center gap-3 rounded-3xl border-2 border-dashed border-[#29166F]/30 bg-white/80 px-6 py-12 text-center" style="--i: 2;">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EDE8FB] text-[#7B69B8]">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2.5"></rect><path d="M9 8h6M9 12h6M9 16h3"></path></svg>
                        </span>
                        <h2 class="text-xl font-extrabold">Você ainda não fez nenhuma solicitação</h2>
                        <p class="text-sm text-[#29166F]/70">Encontrou seu item na lista? Abra a página dele e peça a devolução.</p>
                        <a href="{{ route('itens.index') }}"
                           class="mt-2 inline-flex h-11 items-center rounded-full bg-[#00988D] px-6 text-sm font-bold text-white shadow-[0_4px_0_#006F67] transition duration-200 hover:-translate-y-0.5 hover:shadow-[0_6px_0_#006F67] active:translate-y-0.5 active:shadow-none">
                            Procurar um item
                        </a>
                    </div>
                @else
                    <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($solicitacoes as $s)
                            @php
                                [$rotuloStatus, $classeStatus] = $estiloSolicitacao[$s['status']?->value] ?? ['—', 'bg-[#E7E1F7] text-[#29166F]'];
                                $mensagem = match ($s['status']?->value) {
                                    'solicitada' => 'Aguardando a análise de um servidor da DDI.',
                                    'aprovada' => 'Pedido aprovado. Retire o item na DDI, no Prédio 4.',
                                    'rejeitada' => 'Motivo: '.($s['motivo'] ?: 'não informado').'.',
                                    'concluida' => 'Item entregue'.($s['termo'] ? ' (termo nº '.$s['termo'].').' : '.'),
                                    default => '',
                                };
                            @endphp
                            <article class="item-anim flex h-full flex-col rounded-3xl border-2 border-[#29166F] bg-white p-5 shadow-[6px_6px_0_#29166F]" style="--i: {{ $loop->index + 2 }};">
                                <div class="flex items-center justify-between gap-3">
                                    <span class="inline-flex items-center rounded-full {{ $classeStatus }} px-3.5 py-1 text-xs font-extrabold shadow-[2px_2px_0_#29166F]">{{ $rotuloStatus }}</span>
                                    <span class="text-xs font-semibold text-[#29166F]/55">{{ $s['data']?->format('d/m/y') }}</span>
                                </div>

                                <h3 class="mt-4 break-words text-lg font-extrabold leading-snug">{{ $s['item'] }}</h3>
                                @if ($s['categoria'] || $s['local'])
                                    <p class="mt-1 text-xs font-semibold text-[#29166F]/60">{{ collect([$s['categoria'], $s['local']])->filter()->implode(' · ') }}</p>
                                @endif
                                <p class="mt-3 flex-1 text-sm leading-relaxed text-[#29166F]/75">{{ $mensagem }}</p>

                                @if ($s['url'])
                                    <div class="mt-4 border-t-2 border-dashed border-[#29166F]/12 pt-4">
                                        <a href="{{ $s['url'] }}" class="group inline-flex items-center gap-1.5 text-xs font-bold text-[#00988D] hover:text-[#29166F]">
                                            Ver item
                                            <svg class="h-3.5 w-3.5 transition duration-200 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                                        </a>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- ============ MEUS RELATOS ============ --}}
            <div class="mt-8" x-show="aba === 'relatos'" x-cloak role="tabpanel">
                @if ($relatos->isEmpty())
                    <div class="item-anim mx-auto flex max-w-[520px] flex-col items-center gap-3 rounded-3xl border-2 border-dashed border-[#29166F]/30 bg-white/80 px-6 py-12 text-center" style="--i: 2;">
                        <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EDE8FB] text-[#7B69B8]">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-8 8H6l-3 3V12a8 8 0 0 1 8-8h2a8 8 0 0 1 8 8Z"></path></svg>
                        </span>
                        <h2 class="text-xl font-extrabold">Você ainda não publicou nenhum relato</h2>
                        <p class="text-sm text-[#29166F]/70">Perdeu ou achou algo? Conte no Fórum para a comunidade ajudar.</p>
                        <a href="{{ $linkNovoRelato }}"
                           class="mt-2 inline-flex h-11 items-center rounded-full bg-[#00988D] px-6 text-sm font-bold text-white shadow-[0_4px_0_#006F67] transition duration-200 hover:-translate-y-0.5 hover:shadow-[0_6px_0_#006F67] active:translate-y-0.5 active:shadow-none">
                            {{ $rotas::has('relatos.create') ? 'Novo relato' : 'Ir para o Fórum' }}
                        </a>
                    </div>
                @else
                    <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($relatos as $r)
                            @php
                                [$rotuloTipo, $classeTipo] = $estiloTipo[$r['tipo']] ?? $estiloTipo['perdi'];
                                [$rotuloStatus, $classeStatus] = $estiloRelato[$r['status']?->value] ?? ['—', 'bg-[#E7E1F7] text-[#29166F]'];
                            @endphp
                            <article class="item-anim flex h-full flex-col rounded-3xl border-2 border-[#29166F] bg-white p-5 shadow-[6px_6px_0_#29166F]" style="--i: {{ $loop->index + 2 }};">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center rounded-full {{ $classeTipo }} px-3.5 py-1 text-xs font-extrabold shadow-[2px_2px_0_#29166F]">{{ $rotuloTipo }}</span>
                                        <span class="inline-flex items-center rounded-full {{ $classeStatus }} px-3 py-1 text-xs font-bold">{{ $rotuloStatus }}</span>
                                    </div>
                                    <span class="text-xs font-semibold text-[#29166F]/55">{{ $r['data']?->format('d/m/y') }}</span>
                                </div>

                                <h3 class="mt-4 break-words text-lg font-extrabold leading-snug">{{ $r['titulo'] }}</h3>
                                @if ($r['categoria'] || $r['local'])
                                    <p class="mt-1 text-xs font-semibold text-[#29166F]/60">{{ collect([$r['categoria'], $r['local']])->filter()->implode(' · ') }}</p>
                                @endif
                                <p class="mt-3 flex-1 text-sm leading-relaxed text-[#29166F]/75">{{ $r['texto'] }}</p>

                                @if ($r['url'])
                                    <div class="mt-4 border-t-2 border-dashed border-[#29166F]/12 pt-4">
                                        <a href="{{ $r['url'] }}" class="group inline-flex items-center gap-1.5 text-xs font-bold text-[#00988D] hover:text-[#29166F]">
                                            Ver relato
                                            <svg class="h-3.5 w-3.5 transition duration-200 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                                        </a>
                                    </div>
                                @endif
                            </article>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </section>

</x-layouts.publico>
