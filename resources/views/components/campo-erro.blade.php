@props(['name'])

{{-- Mensagem de erro de um campo de formulário (mesmo estilo do x-auth.campo). --}}
@if ($errors->has($name))
    <p class="mt-1.5 flex items-start gap-1.5 pl-4 text-xs font-semibold text-red-600" role="alert">
        <svg class="mt-px h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v6M12 16.5v.5"></path></svg>
        {{ $errors->first($name) }}
    </p>
@endif
