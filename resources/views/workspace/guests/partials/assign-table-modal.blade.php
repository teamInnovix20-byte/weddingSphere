{{-- Bulk assign the selected households to a table --}}
<div id="assign-modal" data-modal class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/40 p-4 backdrop-blur-sm">
    <div class="mx-auto my-16 w-full max-w-md rounded-2xl border border-line bg-bg shadow-2xl">
        <div class="flex items-start justify-between border-b border-line px-5 py-4">
            <div>
                <h2 class="font-serif text-lg font-bold text-ink">Assign Seating Table</h2>
                <p class="text-[11px] text-muted"><span id="assign-count">0</span> household(s) selected.</p>
            </div>
            <button type="button" onclick="closeModal('assign-modal')" class="rounded p-1 text-muted transition hover:bg-chip hover:text-ink" aria-label="Close">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('workspace.guests.bulk.table') }}" class="px-5 py-4">
            @csrf
            @method('PATCH')

            <div id="assign-party-ids"></div>

            <label class="block">
                <span class="mb-1 block text-[10.5px] text-muted">Target table</span>
                <select name="guest_table_id" class="h-9 w-full rounded-lg border border-line bg-white px-2 text-[12px] text-ink">
                    <option value="">Unseat / clear table</option>
                    @foreach ($tables as $table)
                        <option value="{{ $table->id }}">{{ $table->displayLabel() }} — {{ $table->remainingSeats() }} seat(s) free</option>
                    @endforeach
                </select>
            </label>

            <div class="mt-5 flex items-center justify-end gap-2 border-t border-line pt-4">
                <button type="button" onclick="closeModal('assign-modal')"
                        class="rounded-lg border border-line bg-white px-4 py-2 text-[12px] font-medium text-ink transition hover:bg-chip">
                    Cancel
                </button>
                <button type="submit"
                        class="rounded-lg bg-wine px-4 py-2 text-[12px] font-semibold text-white shadow-xs transition hover:bg-wine-hover">
                    Apply seating
                </button>
            </div>
        </form>
    </div>
</div>
