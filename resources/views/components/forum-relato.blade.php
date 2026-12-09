@props(['relato', 'indice' => 0])

@php
    $perdi = $relato['tipo'] === 'perdi';
    $tag = $perdi ? 'bg-[#7B69B8] text-white' : 'bg-[#00988D] text-white';
    $tem = ! empty($relato['url']);
    $tagHtml = $tem ? 'a' : 'div';
    $respostas = (int) ($relato['respostas'] ?? 0);
@endphp

<{{ $tagHtml }} @if ($tem) href="{{ $relato['url'] }}" @endif
    class="item-anim group relative flex h-full flex-col rounded-3xl border-2 border-[#29166F] bg-white p-5 shadow-[6px_6px_0_#29166F] transition duration-300 {{ $tem ? 'hover:-translate-y-1 hover:shadow-[9px_9px_0_#29166F]' : '' }}"
    style="--i: {{ $indice }};">

    <div class="flex items-center justify-between gap-3">
        <span class="inline-flex items-center gap-1.5 rounded-full {{ $tag }} px-3.5 py-1 text-xs font-extrabold uppercase tracking-wide shadow-[2px_2px_0_#29166F]">
            @if ($perdi)
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-3.5-3.5"></path></svg>
                Perdi
            @else
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 5 5 9-10"></path></svg>
                Achei
            @endif
        </span>
        <span class="text-xs font-semibold text-[#29166F]/55">{{ $relato['quando'] }}</span>
    </div>

    <h3 class="mt-4 break-words text-lg font-extrabold leading-snug">{{ $relato['titulo'] }}</h3>
    <p class="mt-1.5 line-clamp-3 flex-1 text-sm leading-relaxed text-[#29166F]/75">{{ $relato['texto'] }}</p>

    <div class="mt-4 flex flex-wrap items-center gap-x-3 gap-y-2 border-t-2 border-dashed border-[#29166F]/12 pt-4 text-xs font-bold text-[#29166F]/70">
        @if ($relato['local'])
            <span class="inline-flex min-w-0 items-center gap-1.5">
                <svg class="h-4 w-4 shrink-0 text-[#7B69B8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s7-6.5 7-12a7 7 0 1 0-14 0c0 5.5 7 12 7 12Z"></path><circle cx="12" cy="10" r="2.5"></circle></svg>
                <span class="truncate">{{ $relato['local'] }}</span>
            </span>
        @endif
        @if ($relato['categoria'])
            <span class="rounded-full bg-[#EDE8FB] px-2.5 py-0.5 text-[11px] text-[#29166F]">{{ $relato['categoria'] }}</span>
        @endif
        @if ($respostas > 0)
            <span class="inline-flex items-center gap-1.5 text-[#29166F]">
                <svg class="h-4 w-4 shrink-0 text-[#00988D]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-8 8H6l-3 3V12a8 8 0 0 1 8-8h2a8 8 0 0 1 8 8Z"></path></svg>
                {{ $respostas }} {{ $respostas === 1 ? 'resposta' : 'respostas' }}
            </span>
        @endif
        @if ($tem)
            <span class="ml-auto inline-flex items-center gap-1 text-[#00988D]">
                Ver relato
                <svg class="h-3.5 w-3.5 transition duration-200 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"></path></svg>
            </span>
        @endif
    </div>
</{{ $tagHtml }}>
