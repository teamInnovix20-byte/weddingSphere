{{-- Add / edit a seating table --}}
<div id="table-modal" data-modal class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/40 p-4 backdrop-blur-sm">
    <div class="mx-auto my-16 w-full max-w-md rounded-2xl border border-line bg-bg shadow-2xl">
        <div class="flex items-start justify-between border-b border-line px-5 py-4">
            <div>
                <h2 id="table-modal-title" class="font-serif text-lg font-bold text-ink">Add Seating Table</h2>
                <p class="text-[11px] text-muted">Configure capacity and venue zone.</p>
            </div>
            <button type="button" onclick="closeModal('table-modal')" class="rounded p-1 text-muted transition hover:bg-chip hover:text-ink" aria-label="Close">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="table-form" method="POST" action="{{ route('workspace.guest-tables.store') }}" class="px-5 py-4">
            @csrf
            <input type="hidden" name="_method" id="table-method" value="POST">

            <div class="grid gap-3 sm:grid-cols-2">
                <label>
                    <span class="mb-1 block text-[10.5px] text-muted">Table number</span>
                    <input required type="number" min="1" max="999" name="number"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink">
                </label>

                <label>
                    <span class="mb-1 block text-[10.5px] text-muted">Capacity</span>
                    <input required type="number" min="1" max="60" name="capacity" value="10"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink">
                </label>

                <label class="sm:col-span-2">
                    <span class="mb-1 block text-[10.5px] text-muted">Table name</span>
                    <input required name="name" maxlength="80" placeholder="Presidential"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink">
                </label>

                <label class="sm:col-span-2">
                    <span class="mb-1 block text-[10.5px] text-muted">Zone</span>
                    <input name="zone" maxlength="80" placeholder="Grand Heritage Pavilion"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink">
                </label>

                <label>
                    <span class="mb-1 block text-[10.5px] text-muted">Sightline note</span>
                    <input name="sightline_note" maxlength="120" placeholder="Poruwa sightline"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink">
                </label>

                <label>
                    <span class="mb-1 block text-[10.5px] text-muted">Sort order</span>
                    <input type="number" min="0" max="999" name="sort_order" value="0"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink">
                </label>
            </div>

            <div class="mt-5 flex items-center justify-end gap-2 border-t border-line pt-4">
                <button type="button" onclick="closeModal('table-modal')"
                        class="rounded-lg border border-line bg-white px-4 py-2 text-[12px] font-medium text-ink transition hover:bg-chip">
                    Cancel
                </button>
                <button type="submit"
                        class="rounded-lg bg-wine px-4 py-2 text-[12px] font-semibold text-white shadow-xs transition hover:bg-wine-hover">
                    Save table
                </button>
            </div>
        </form>
    </div>
</div>
