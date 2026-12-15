@php
    $seated = $table->seatedCount();
    $pct = $table->capacity > 0 ? min(100, (int) round(($seated / $table->capacity) * 100)) : 0;
    $remaining = $table->remainingSeats();
    $guests = $table->guests->take(3);
@endphp

<div class="rounded-xl border {{ $seated > 0 ? 'border-wine/40' : 'border-dashed border-line' }} bg-[#fffcfb] p-4 shadow-xs transition hover:border-wine hover:shadow-md">
    <div class="flex items-start justify-between">
        <div class="flex items-center gap-2">
            <span class="flex size-8 items-center justify-center rounded-lg {{ $seated > 0 ? 'bg-wine text-white' : 'bg-[#f0deda] text-muted' }} text-xs font-bold">
                {{ str_pad((string) $table->number, 2, '0', STR_PAD_LEFT) }}
            </span>
            <div>
                <h4 class="font-serif text-sm font-bold leading-tight text-ink">{{ $table->name }}</h4>
                <span class="text-[10.5px] text-muted">{{ $table->zone ?: 'Grand Heritage Pavilion' }} &bull; {{ $table->capacity }} Max</span>
            </div>
        </div>
        <span class="rounded-full {{ $seated > 0 ? 'bg-[#eaf4ec] text-[#2f7544]' : 'bg-chip text-muted' }} px-2 py-0.5 text-[10.5px] font-bold">
            {{ $seated }} / {{ $table->capacity }}
        </span>
    </div>

    <div class="mt-3 h-1.5 w-full overflow-hidden rounded-full bg-[#f0deda]">
        <div class="h-full rounded-full {{ $seated >= $table->capacity ? 'bg-[#a53648]' : 'bg-wine' }}" style="width: {{ $pct }}%"></div>
    </div>

    <div class="mt-3.5 space-y-1.5 text-[11px] text-ink">
        @forelse ($guests as $guest)
            <div class="flex items-center justify-between border-b border-line/40 py-1 last:border-0">
                <span class="max-w-[150px] truncate">{{ $guest->name }}</span>
                <span class="max-w-[120px] truncate text-[10px] {{ $guest->dietary_requirements ? 'font-semibold text-wine' : 'text-muted' }}">
                    {{ $guest->dietary_requirements ? $guest->dietarySummary() : $guest->rsvpLabel() }}
                </span>
            </div>
        @empty
            <div class="rounded-lg border border-line/60 bg-white py-2 text-center text-[10.5px] italic text-muted">
                No guests seated yet
            </div>
        @endforelse

        @if ($seated > $guests->count())
            <div class="text-[10.5px] italic text-muted">+ {{ $seated - $guests->count() }} more seated</div>
        @endif

        <div class="text-[10.5px] italic text-muted">
            {{ $remaining > 0 ? $remaining.' seats remaining' : 'Table is full' }}
        </div>
    </div>

    <div class="mt-3 flex items-center justify-between border-t border-line/40 pt-2 text-[10.5px]">
        <button type="button" onclick="openTableModal({{ $table->id }})" class="font-semibold text-wine transition hover:underline">Edit table</button>
        <form method="POST" action="{{ route('workspace.guest-tables.destroy', $table) }}"
              onsubmit="return confirm('Remove {{ $table->displayLabel() }}? Its guests become unseated.')">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-muted transition hover:text-[#a53648]">Remove</button>
        </form>
    </div>
</div>
