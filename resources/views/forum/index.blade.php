@php
    $rotas = \Illuminate\Support\Facades\Route::class;
    $linkNovo = $rotas::has('relatos.create') ? route('relatos.create') : null;

    // Palavras que deslizam no fundo do banner
    $palavrasBanner = ['Perdi', 'Achei', 'Contou', 'Ajudou'];

    // Foto do banner: coloque a sua em public/images/forum/relato.webp (recorte com fundo transparente)
    $fotoBanner = file_exists(public_path('images/forum/relato.webp'))
        ? asset('images/forum/relato.webp')
        : asset('images/home/estudante-duvidas.webp');

    $rotulos = ['todos' => 'Todos', 'perdi' => 'Perdi', 'achei' => 'Achei'];
@endphp

<x-layouts.publico titulo="Fórum - Sumiu&Achou">

    {{-- ===================== BANNER (faixa de ponta a ponta, como o hero da home) ===================== --}}
    <section class="relative overflow-hidden bg-[#00847A]">

        {{-- Fundo: palavras deslizando --}}
        <div class="hero-faixas compacto" aria-hidden="true">
            <div class="giro">
                @foreach (range(0, 9) as $faixa)
                    @php
                        $deslocamento = $faixa % 4;
                        $ordem = array_merge(array_slice($palavrasBanner, $deslocamento), array_slice($palavrasBanner, 0, $deslocamento));
                    @endphp
                    <div class="faixa">
                        <div class="trilha" style="--v: {{ 40 + ($faixa % 5) * 7 }}s;">
                            @foreach (range(1, 4) as $copia)
                                @foreach ($ordem as $palavra)
                                    <span>{{ $palavra }}</span><i></i>
                                @endforeach
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="relative z-10 mx-auto flex min-h-[320px] w-full max-w-[1240px] px-4 sm:px-6 md:min-h-[470px]">

            <span class="pointer-events-none absolute -bottom-[34%] right-[1%] hidden aspect-square w-[44%] rounded-full bg-white/[0.09] md:block lg:right-[4%]" aria-hidden="true"></span>
            <span class="pointer-events-none absolute right-[5%] top-[14%] hidden h-14 w-14 rounded-full bg-[#29166F] md:block lg:right-[9%]" aria-hidden="true"></span>

            {{-- Texto no mesmo estilo do hero da home: título numa linha só (container query), selo inclinado e trechos sublinhados --}}
            <div class="relative z-20 flex min-w-0 flex-col justify-center py-10 md:w-[60%] md:py-14 lg:w-[58%]" style="container-type: inline-size;">

                <h1 class="m-0" style="font-size: clamp(1.3rem, 6.1cqw, 3.6rem);">
                    <span class="entrada block whitespace-nowrap font-medium leading-[1.05] tracking-[-0.02em] text-white" style="--atraso: 150ms;">Achou ou perdeu algum item?</span>
                    <span class="entrada mt-2 block w-fit" style="--atraso: 300ms;">
                        <span class="inline-block -rotate-2 whitespace-nowrap rounded-2xl bg-[#29166F] px-5 py-1 font-extrabold leading-[1.15] tracking-tight text-white shadow-[5px_5px_0_#1B0E52]">Conta pra gente!</span>
                    </span>
                </h1>

                <p class="entrada mt-6 max-w-[500px] text-base leading-[1.7] text-white/90 sm:text-[17px]" style="--atraso: 450ms;">
                    O espaço ideal para
                    <strong class="font-semibold text-white underline decoration-[#29166F] decoration-[3px] underline-offset-[5px]">comunicar perdas</strong>,
                    descrever detalhes importantes e ajudar outras pessoas a
                    <strong class="font-semibold text-white underline decoration-[#29166F] decoration-[3px] underline-offset-[5px]">recuperarem aquilo que lhes faz falta</strong>.
                </p>
            </div>

            {{-- Foto colada embaixo, um pouco mais para o centro --}}
            <img src="{{ $fotoBanner }}" width="772" height="900" alt="Jovem sorrindo ao olhar o celular" decoding="async"
                 class="entrada pointer-events-none absolute bottom-0 right-[4%] z-20 hidden h-[96%] w-auto object-contain object-bottom md:block lg:right-[9%]" style="--atraso: 300ms;">
        </div>
    </section>


    {{--
        Busca "ao vivo" (mesma ideia da lista de itens): enquanto a pessoa digita ou escolhe Perdi/Achei,
        a lista é atualizada por fetch, sem recarregar. Sem JavaScript, o formulário funciona normalmente.
    --}}
    <section class="grupo pb-16 pt-10"
             x-data="{
                 carregando: false,
                 termo: @js($termo),
                 tipo: @js($tipo),
                 aviso: false,
                 temporizador: null,
                 controle: null,
                 buscar(imediato = false) {
                     clearTimeout(this.temporizador);
                     this.temporizador = setTimeout(() => this.carregar(), imediato ? 0 : 350);
                 },
                 async carregar(url = null) {
                     const formulario = this.$refs.form;
                     const parametros = new URLSearchParams(new FormData(formulario));
                     for (const [chave, valor] of [...parametros.entries()]) { if (valor === '') parametros.delete(chave); }
                     const consulta = parametros.toString();
                     const destino = url || (formulario.getAttribute('action') + (consulta ? '?' + consulta : ''));

                     if (this.controle) this.controle.abort();
                     this.controle = new AbortController();
                     this.carregando = true;

                     try {
                         const resposta = await fetch(destino, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, signal: this.controle.signal });
                         if (!resposta.ok) throw new Error('falha');
                         const documento = new DOMParser().parseFromString(await resposta.text(), 'text/html');
                         documento.querySelectorAll('[data-atualizar]').forEach((novo) => {
                             const atual = document.getElementById(novo.id);
                             if (atual) atual.innerHTML = novo.innerHTML;
                         });
                         history.replaceState(null, '', destino);
                     } catch (erro) {
                         if (erro.name !== 'AbortError') window.location.href = destino;
                     } finally {
                         this.carregando = false;
                     }
                 },
                 irPagina(evento) {
                     const link = evento.target.closest('a[href]');
                     if (!link || !link.closest('.paginacao-itens')) return;
                     evento.preventDefault();
                     this.carregar(link.href).then(() => this.$refs.resultados.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                 },
                 limparBusca() {
                     this.termo = '';
                     this.$refs.q.focus();
                     this.$nextTick(() => this.buscar(true));
                 }
             }">

        <div class="mx-auto w-full max-w-[1240px] px-4 sm:px-6">

            {{-- ============ NOVO RELATO ============ --}}
            <div class="item-anim" style="--i: 1;">
                @auth
                    <a href="{{ $linkNovo ?? '#' }}" @if (! $linkNovo) @click.prevent="aviso = true" @endif
                       class="group flex h-14 w-full items-center justify-center gap-3 rounded-full bg-[#00988D] text-base font-extrabold text-white shadow-[0_5px_0_#006F67] transition duration-200 hover:-translate-y-0.5 hover:bg-[#00A99D] hover:shadow-[0_7px_0_#006F67] active:translate-y-1 active:shadow-[0_1px_0_#006F67]">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white text-[#00988D] transition duration-300 group-hover:rotate-90">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
                        </span>
                        Novo relato
                    </a>
                    @unless ($linkNovo)
                        <p x-show="aviso" x-cloak x-transition class="mt-3 rounded-2xl border-2 border-[#B6A9F0] bg-[#EDE8FB] px-4 py-3 text-center text-xs font-semibold" role="status">
                            O cadastro de novos relatos será liberado em breve.
                        </p>
                    @endunless
                @else
                    <a href="{{ route('login') }}"
                       class="group flex h-14 w-full items-center justify-center gap-3 rounded-full bg-[#00988D] text-base font-extrabold text-white shadow-[0_5px_0_#006F67] transition duration-200 hover:-translate-y-0.5 hover:bg-[#00A99D] hover:shadow-[0_7px_0_#006F67] active:translate-y-1 active:shadow-[0_1px_0_#006F67]">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-white text-[#00988D] transition duration-300 group-hover:rotate-90">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.4" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"></path></svg>
                        </span>
                        Novo relato
                    </a>
                    <p class="mt-3 text-center text-xs font-medium text-[#29166F]/60">Precisa estar logado para relatar.</p>
                @endauth
            </div>

            {{-- ============ BUSCA E FILTROS ============ --}}
            <form x-ref="form" method="GET" action="{{ route('forum.index') }}" class="mt-12"
                  @submit.prevent="buscar(true)"
                  @input="buscar()"
                  @change="if ($event.target.name !== 'q') buscar(true)">

                <div class="item-anim group flex items-center gap-2 rounded-full border-2 border-[#29166F] bg-white p-1.5 shadow-[0_6px_0_#29166F] ring-4 ring-transparent transition duration-300 focus-within:-translate-y-0.5 focus-within:shadow-[0_8px_0_#29166F] focus-within:ring-[#00988D]/25 sm:gap-3 sm:p-2" style="--i: 2;">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-[#00988D] text-white transition duration-300 group-focus-within:rotate-6 group-focus-within:scale-105 sm:h-12 sm:w-12">
                        <svg x-show="!carregando" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path>
                        </svg>
                        <svg x-show="carregando" x-cloak class="h-5 w-5 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-dasharray="14 44"></circle>
                        </svg>
                    </span>

                    <label for="q" class="sr-only">Buscar no fórum</label>
                    <input id="q" name="q" type="search" x-ref="q" x-model="termo" value="{{ $termo }}" autocomplete="off" placeholder="Buscar no fórum"
                           class="h-11 min-w-0 flex-1 border-0 bg-transparent px-1 text-base font-medium text-[#29166F] shadow-none placeholder-[#29166F]/40 focus:border-0 focus:outline-none focus:ring-0 sm:h-12 sm:text-lg [&::-webkit-search-cancel-button]:hidden">

                    <button type="button" x-show="termo" x-cloak @click="limparBusca()" aria-label="Limpar a busca"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#29166F]/10 text-[#29166F] transition duration-200 hover:rotate-90 hover:bg-[#29166F] hover:text-white active:scale-90">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"></path></svg>
                    </button>

                    <button type="submit"
                            class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-full bg-[#29166F] px-4 text-sm font-bold text-white transition duration-300 hover:bg-[#1F0F5C] active:scale-95 sm:h-12 sm:px-6">
                        <span class="hidden sm:inline">Buscar</span>
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
                    </button>
                </div>

                {{-- Tipo do relato --}}
                <div class="item-anim mt-5 flex flex-wrap items-center gap-2.5" style="--i: 3;" role="radiogroup" aria-label="Tipo de relato">
                    <span class="mr-1 text-xs font-extrabold uppercase tracking-wider text-[#29166F]/55">Mostrar</span>
                    @foreach ($rotulos as $valor => $rotulo)
                        <label class="cursor-pointer">
                            <input type="radio" name="tipo" value="{{ $valor }}" x-model="tipo" class="sr-only" @checked($tipo === $valor)>
                            <span class="chip-filtro">
                                <svg class="marca h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"></path></svg>
                                {{ $rotulo }}
                                <span id="cont-{{ $valor }}" data-atualizar class="ml-1.5 opacity-60">{{ $contagens[$valor] }}</span>
                            </span>
                        </label>
                    @endforeach

                    <p id="resumo" data-atualizar class="ml-auto rounded-full bg-white/80 px-4 py-1.5 text-sm font-semibold text-[#29166F] ring-1 ring-[#29166F]/15">
                        @if ($relatos->total() > 0)
                            Mostrando <strong class="font-extrabold">{{ $relatos->firstItem() }}–{{ $relatos->lastItem() }}</strong>
                            de <strong class="font-extrabold">{{ $relatos->total() }}</strong> {{ $relatos->total() === 1 ? 'relato' : 'relatos' }}
                        @else
                            Nenhum relato encontrado
                        @endif
                    </p>
                </div>
            </form>

            {{-- ============ RELATOS ============ --}}
            <div id="resultados" data-atualizar x-ref="resultados" @click="irPagina($event)"
                 :class="carregando ? 'pointer-events-none opacity-50' : ''"
                 class="mt-8 min-w-0 scroll-mt-28 transition-opacity duration-200">

                @if ($relatos->count() > 0)
                    <div class="grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($relatos as $relato)
                            <x-forum-relato :relato="$relato" :indice="$loop->index" />
                        @endforeach
                    </div>

                    <div class="mt-10">
                        {{ $relatos->links('pagination.sumiu') }}
                    </div>
                @else
                    <div class="mx-auto max-w-[520px] rounded-3xl border-2 border-dashed border-[#29166F]/30 bg-white/80 px-6 py-12 text-center">
                        <span class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-[#EDE8FB] text-[#7B69B8]">
                            <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                        </span>
                        <h2 class="mt-4 text-xl font-extrabold">Nenhum relato por aqui</h2>
                        <p class="mt-1 text-sm text-[#29166F]/70">
                            @if ($termo !== '' || $tipo !== 'todos')
                                Tente outras palavras ou mostre todos os tipos de relato.
                            @else
                                Ainda não há relatos. Seja a primeira pessoa a contar!
                            @endif
                        </p>
                        @if ($termo !== '' || $tipo !== 'todos')
                            <a href="{{ route('forum.index') }}" class="mt-5 inline-flex h-11 items-center rounded-full border-2 border-[#29166F] bg-white px-6 text-sm font-bold text-[#29166F] shadow-[0_4px_0_#29166F] transition hover:-translate-y-0.5 active:translate-y-1 active:shadow-none">Limpar busca</a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </section>

</x-layouts.publico>
