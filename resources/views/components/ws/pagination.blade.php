{{-- Static "Previous 1 2 3 Next" control (frontend only).  Usage: <x-ws.pagination :pages="3" :current="1" /> --}}
@props(['pages' => 3, 'current' => 1])
<nav class="flex items-center gap-1 text-[11.5px]" aria-label="Pagination">
    <button type="button" class="rounded-md px-2.5 py-1 text-muted-2 disabled:opacity-60" disabled>Previous</button>
    @for ($i = 1; $i <= $pages; $i++)
        <button type="button" class="size-7 rounded-md font-medium {{ $i === $current ? 'bg-wine-dark text-white' : 'text-ink hover:bg-chip' }}">{{ $i }}</button>
    @endfor
    <button type="button" class="rounded-md px-2.5 py-1 font-medium text-ink hover:bg-chip">Next</button>
</nav>
