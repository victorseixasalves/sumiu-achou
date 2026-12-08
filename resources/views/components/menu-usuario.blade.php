{{--
    Menu da conta no cabeçalho (desktop): ícone de pessoa + nome; ao clicar abre as opções.
    Uso: <x-menu-usuario /> (só dentro de @auth)
--}}
@php
    $usuario = auth()->user();

    $iconePainel = '<path d="M12 3 4.5 6v5.5c0 4.6 3.1 8 7.5 9.5 4.4-1.5 7.5-4.9 7.5-9.5V6L12 3Z"></path>';
    $links = [];

    if ($usuario->ehAdministrador()) {
        $links[] = ['Painel administrativo', route('admin.painel'), $iconePainel, 'admin.*', true];
    } elseif ($usuario->ehServidorDdi()) {
        $links[] = ['Painel da DDI', route('ddi.painel'), $iconePainel, 'ddi.*', true];
    }

    $links[] = ['Minha área', route('dashboard'), '<path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"></path>', 'dashboard', false];
    $links[] = ['Editar conta', route('profile.edit'), '<path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"></path>', 'profile.*', false];

    $perfil = match (true) {
        $usuario->ehAdministrador() => 'Administrador',
        $usuario->ehServidorDdi() => 'Servidor da DDI',
        default => 'Usuário',
    };
@endphp

<div class="relative" x-data="{ menu: false }" @click.outside="menu = false" @keydown.escape.window="menu = false">

    <button type="button" @click="menu = !menu" :aria-expanded="menu" aria-haspopup="menu" aria-label="Menu da conta de {{ $usuario->name }}"
            :class="menu ? 'border-white bg-white/10' : 'border-white/30'"
            class="group inline-flex h-10 max-w-[260px] items-center gap-2.5 rounded-full border-2 pl-1 pr-3.5 text-white transition duration-300 hover:border-white hover:bg-white/10 active:scale-95">
        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#00988D] transition duration-300 group-hover:scale-105">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
        </span>
        <span class="min-w-0 truncate text-[13px] font-bold">{{ $usuario->name }}</span>
        <svg class="h-3.5 w-3.5 shrink-0 transition duration-300" :class="menu ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"></path></svg>
    </button>

    <div x-show="menu" x-cloak role="menu"
         x-transition:enter="transition ease-out duration-200" x-transition:enter-start="-translate-y-2 scale-95 opacity-0" x-transition:enter-end="translate-y-0 scale-100 opacity-100"
         x-transition:leave="transition ease-in duration-150" x-transition:leave-start="translate-y-0 scale-100 opacity-100" x-transition:leave-end="-translate-y-2 scale-95 opacity-0"
         class="absolute right-0 top-full z-50 mt-4 w-72 origin-top-right rounded-3xl border-2 border-[#29166F] bg-white p-2 text-[#29166F] shadow-[6px_6px_0_#29166F]">

        {{-- Quem está logado --}}
        <div class="flex items-center gap-3 px-3 pb-3 pt-2">
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#29166F] text-white">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="4"></circle><path d="M4 21a8 8 0 0 1 16 0"></path></svg>
            </span>
            <div class="min-w-0">
                <p class="truncate text-sm font-extrabold">{{ $usuario->name }}</p>
                <p class="truncate text-xs font-medium text-[#29166F]/60">{{ $usuario->email }}</p>
                <p class="mt-1 inline-block rounded-full bg-[#D6EFEB] px-2 py-0.5 text-[10px] font-bold text-[#006F67]">{{ $perfil }}</p>
            </div>
        </div>

        <div class="border-t-2 border-dashed border-[#29166F]/15 pt-1">
            @foreach ($links as [$rotulo, $destino, $icone, $rota, $destaque])
                <a href="{{ $destino }}" role="menuitem" @if (request()->routeIs($rota)) aria-current="page" @endif
                   class="group flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-bold transition duration-200 hover:bg-[#EDE8FB] {{ request()->routeIs($rota) ? 'bg-[#EDE8FB]' : '' }}">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl transition duration-300 group-hover:-rotate-6 group-hover:bg-[#29166F] group-hover:text-white {{ $destaque ? 'bg-[#D6EFEB] text-[#00988D]' : 'bg-[#EDE8FB] text-[#7B69B8]' }}">
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $icone !!}</svg>
                    </span>
                    {{ $rotulo }}
                </a>
            @endforeach
        </div>

        <div class="mt-1 border-t-2 border-dashed border-[#29166F]/15 pt-1">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" role="menuitem"
                        class="group flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-left text-sm font-bold transition duration-200 hover:bg-[#EDE8FB]">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#EDE8FB] text-[#7B69B8] transition duration-300 group-hover:-rotate-6 group-hover:bg-[#29166F] group-hover:text-white">
                        <svg class="h-[18px] w-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><path d="m16 17 5-5-5-5M21 12H9"></path></svg>
                    </span>
                    Sair
                </button>
            </form>
        </div>
    </div>
</div>
