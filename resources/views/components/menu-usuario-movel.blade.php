{{--
    Menu da conta dentro do menu do celular (cabeçalho). Mesmas opções do menu do desktop.
    Uso: <x-menu-usuario-movel /> (só dentro de @auth)
--}}
@php
    $usuario = auth()->user();

    $iconePainel = '<path d="M12 3 4.5 6v5.5c0 4.6 3.1 8 7.5 9.5 4.4-1.5 7.5-4.9 7.5-9.5V6L12 3Z"></path>';
    $links = [];

    if ($usuario->ehAdministrador()) {
        $links[] = ['Painel administrativo', route('admin.painel'), $iconePainel];
    } elseif ($usuario->ehServidorDdi()) {
        $links[] = ['Painel da DDI', route('ddi.painel'), $iconePainel];
    }

    $links[] = ['Minha área', route('dashboard'), '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"></path>'];
    $links[] = ['Editar conta', route('profile.edit'), '<path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"></path>'];
@endphp

<div class="space-y-2 sm:col-span-2">
    <div class="flex items-center gap-3 rounded-2xl border-2 border-white/15 px-4 py-3 text-white">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-[#00988D]">
            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
        </span>
        <div class="min-w-0">
            <p class="truncate text-sm font-extrabold">{{ $usuario->name }}</p>
            <p class="truncate text-xs font-medium text-white/65">{{ $usuario->email }}</p>
        </div>
    </div>

    @foreach ($links as [$rotulo, $destino, $icone])
        <a href="{{ $destino }}"
           class="flex h-12 items-center gap-3 rounded-2xl bg-white/[0.07] px-4 text-sm font-bold text-white transition duration-200 hover:bg-white/[0.14] active:scale-[0.98]">
            <svg class="h-5 w-5 text-[#00C2B3]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icone !!}</svg>
            {{ $rotulo }}
        </a>
    @endforeach

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit"
                class="flex h-12 w-full items-center justify-center gap-2 rounded-full border-2 border-white/30 text-[12px] font-bold uppercase tracking-[0.06em] text-white transition duration-300 hover:border-white hover:bg-white/10 active:scale-95">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="m16 17 5-5-5-5M21 12H9"></path></svg>
            Sair
        </button>
    </form>
</div>
