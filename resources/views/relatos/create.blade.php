@php
    $tipoPedido = request('tipo');
    $tipoInicial = old('tipo', in_array($tipoPedido, ['perdi', 'achei'], true) ? $tipoPedido : 'perdi');
    $borda = fn (string $campo) => $errors->has($campo) ? 'border-red-400' : 'border-[#29166F]/20';
    $classeCampo = 'h-12 w-full rounded-full border-2 bg-white px-5 text-sm font-semibold text-[#29166F] placeholder-[#29166F]/35 transition duration-200 hover:border-[#7B69B8] focus:border-[#7B69B8] focus:ring-4 focus:ring-[#7B69B8]/20';
    $classeRotulo = 'mb-1.5 block pl-4 text-xs font-extrabold text-[#29166F]/70';
@endphp

<x-layouts.publico titulo="Novo relato - Sumiu&Achou">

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
                <span class="text-[#29166F]" aria-current="page">Novo relato</span>
            </nav>

            <div class="item-anim mt-6 rounded-[2rem] border-2 border-[#29166F] bg-white p-6 shadow-[8px_8px_0_#29166F] sm:p-9" style="--i: 1;">

                <h1 class="text-2xl font-extrabold sm:text-3xl">Compartilhe com a gente sua situação:</h1>
                <svg class="mt-2 h-3 w-40 text-[#00988D]" viewBox="0 0 160 12" fill="none" aria-hidden="true">
                    <path d="M2 6Q12 0 22 6T42 6T62 6T82 6T102 6T122 6T142 6T158 6" stroke="currentColor" stroke-width="3" stroke-linecap="round"></path>
                </svg>

                <form method="POST" action="{{ route('relatos.store') }}" enctype="multipart/form-data" class="mt-8"
                      x-data="{
                          tipo: @js($tipoInicial),
                          enviando: false,
                          previa: null,
                          arquivo: '',
                          escolher(evento) {
                              const f = evento.target.files[0];
                              if (this.previa) { URL.revokeObjectURL(this.previa); }
                              this.previa = f ? URL.createObjectURL(f) : null;
                              this.arquivo = f ? f.name : '';
                          },
                          tirarFoto() {
                              this.$refs.foto.value = '';
                              if (this.previa) { URL.revokeObjectURL(this.previa); }
                              this.previa = null;
                              this.arquivo = '';
                          },
                          caracteres: {{ mb_strlen((string) old('descricao', '')) }}
                      }"
                      @submit="enviando = true" @pageshow.window="enviando = false">
                    @csrf

                    <div class="grid gap-8 lg:grid-cols-2">

                        {{-- ============ COLUNA ESQUERDA ============ --}}
                        <div class="space-y-5">

                            {{-- Perdi ou achei --}}
                            <div>
                                <p class="{{ $classeRotulo }}" id="rotulo-tipo">Você...</p>
                                <div class="flex flex-wrap items-center gap-2.5" role="radiogroup" aria-labelledby="rotulo-tipo">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="tipo" value="perdi" x-model="tipo" class="sr-only" @checked($tipoInicial === 'perdi')>
                                        <span class="chip-filtro">
                                            <svg class="marca h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"></path></svg>
                                            Perdi algo
                                        </span>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="tipo" value="achei" x-model="tipo" class="sr-only" @checked($tipoInicial === 'achei')>
                                        <span class="chip-filtro">
                                            <svg class="marca h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"></path></svg>
                                            Achei algo
                                        </span>
                                    </label>
                                </div>
                                <x-campo-erro name="tipo" />

                                <p x-show="tipo === 'perdi'" class="mt-3 rounded-2xl bg-[#EDE8FB] px-4 py-3 text-xs font-semibold leading-relaxed">
                                    Procure também em <a href="{{ route('itens.index') }}" class="font-extrabold text-[#00988D] underline underline-offset-4">Todos os itens</a>: pode ser que o seu já esteja na DDI.
                                </p>
                                <p x-show="tipo === 'achei'" x-cloak class="mt-3 rounded-2xl bg-[#D6EFEB] px-4 py-3 text-xs font-semibold leading-relaxed text-[#006F67]">
                                    Encontrou algo? Deixe o item na DDI, no Prédio 4, para que o dono possa retirar. Aqui você avisa a comunidade.
                                </p>
                            </div>

                            <div>
                                <label for="nome" class="{{ $classeRotulo }}">Qual item?</label>
                                <input id="nome" name="nome" type="text" value="{{ old('nome') }}" maxlength="150" required placeholder="Ex.: garrafa azul"
                                       class="{{ $classeCampo }} {{ $borda('nome') }}">
                                <x-campo-erro name="nome" />
                            </div>

                            <div class="grid gap-5 sm:grid-cols-2">
                                <div>
                                    <label for="data_ocorrencia" class="{{ $classeRotulo }}">Quando?</label>
                                    <input id="data_ocorrencia" name="data_ocorrencia" type="date" value="{{ old('data_ocorrencia') }}" max="{{ now()->toDateString() }}" required
                                           class="{{ $classeCampo }} {{ $borda('data_ocorrencia') }}">
                                    <x-campo-erro name="data_ocorrencia" />
                                </div>

                                <div>
                                    <label for="local_id" class="{{ $classeRotulo }}">Onde?</label>
                                    <select id="local_id" name="local_id" class="{{ $classeCampo }} {{ $borda('local_id') }}">
                                        <option value="">Escolher local</option>
                                        @foreach ($locais as $local)
                                            <option value="{{ $local->id }}" @selected((string) old('local_id') === (string) $local->id)>{{ $local->nome }}</option>
                                        @endforeach
                                    </select>
                                    <x-campo-erro name="local_id" />
                                </div>
                            </div>

                            <div>
                                <label for="local_referencia" class="{{ $classeRotulo }}">Ponto de referência (opcional)</label>
                                <input id="local_referencia" name="local_referencia" type="text" value="{{ old('local_referencia') }}" maxlength="150" placeholder="Ex.: perto da cantina"
                                       class="{{ $classeCampo }} {{ $borda('local_referencia') }}">
                                <x-campo-erro name="local_referencia" />
                            </div>

                            <div>
                                <label for="categoria_id" class="{{ $classeRotulo }}">Categoria</label>
                                <select id="categoria_id" name="categoria_id" required class="{{ $classeCampo }} {{ $borda('categoria_id') }}">
                                    <option value="">Escolher categoria</option>
                                    @foreach ($categorias as $categoria)
                                        <option value="{{ $categoria->id }}" @selected((string) old('categoria_id') === (string) $categoria->id)>{{ $categoria->nome }}</option>
                                    @endforeach
                                </select>
                                <x-campo-erro name="categoria_id" />
                            </div>

                            {{-- Foto (opcional) --}}
                            <div>
                                <p class="{{ $classeRotulo }}">Foto (opcional)</p>

                                <label for="foto" x-show="!previa"
                                       class="flex min-h-[120px] cursor-pointer flex-col items-center justify-center gap-2 rounded-3xl border-2 border-dashed {{ $errors->has('foto') ? 'border-red-400' : 'border-[#29166F]/30' }} bg-[#F7F4FE] px-4 py-6 text-center text-sm font-bold text-[#29166F]/70 transition duration-200 hover:border-[#00988D] hover:bg-[#E9F6F4] hover:text-[#006F67]">
                                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"></rect><circle cx="9" cy="11" r="2"></circle><path d="m21 16-5-5-8 8"></path></svg>
                                    + adicionar foto
                                    <span class="text-[11px] font-medium text-[#29166F]/55">JPG, PNG ou WebP, até 4 MB</span>
                                </label>

                                <div x-show="previa" x-cloak class="relative overflow-hidden rounded-3xl border-2 border-[#29166F]">
                                    <img :src="previa" alt="Prévia da foto escolhida" class="h-48 w-full object-cover">
                                    <div class="flex items-center justify-between gap-3 bg-white px-4 py-2.5">
                                        <span class="min-w-0 truncate text-xs font-bold" x-text="arquivo"></span>
                                        <button type="button" @click="tirarFoto()" class="shrink-0 rounded-full bg-[#29166F]/10 px-3 py-1 text-xs font-bold transition hover:bg-[#29166F] hover:text-white">Remover</button>
                                    </div>
                                </div>

                                <input id="foto" name="foto" type="file" accept="image/jpeg,image/png,image/webp" x-ref="foto" @change="escolher($event)" class="sr-only">
                                <x-campo-erro name="foto" />
                            </div>
                        </div>

                        {{-- ============ COLUNA DIREITA ============ --}}
                        <div class="flex flex-col">
                            <label for="descricao" class="{{ $classeRotulo }}">Detalhes</label>
                            <textarea id="descricao" name="descricao" rows="12" maxlength="1000" required x-on:input="caracteres = $el.value.length"
                                      placeholder="Conte como é o item, onde e quando aconteceu. Não coloque telefone nem e-mail."
                                      class="min-h-[280px] w-full flex-1 resize-y rounded-3xl border-2 bg-white px-5 py-4 text-sm font-medium leading-relaxed text-[#29166F] placeholder-[#29166F]/35 transition duration-200 hover:border-[#7B69B8] focus:border-[#7B69B8] focus:ring-4 focus:ring-[#7B69B8]/20 {{ $borda('descricao') }}">{{ old('descricao') }}</textarea>
                            <div class="mt-1.5 flex items-start justify-between gap-3">
                                <div class="min-w-0 flex-1"><x-campo-erro name="descricao" /></div>
                                <span class="shrink-0 pr-2 text-[11px] font-semibold text-[#29166F]/55"><span x-text="caracteres">0</span>/1000</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-8 flex flex-wrap items-center justify-end gap-4">
                        <a href="{{ route('forum.index') }}" class="text-sm font-bold text-[#29166F]/60 underline-offset-4 hover:text-[#29166F] hover:underline">Cancelar</a>
                        <x-auth.botao class="sm:!w-auto sm:px-12">Enviar relato</x-auth.botao>
                    </div>
                </form>
            </div>
        </div>
    </section>

</x-layouts.publico>
