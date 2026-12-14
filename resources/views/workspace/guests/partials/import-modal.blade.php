{{-- CSV import --}}
<div id="import-modal" data-modal class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/40 p-4 backdrop-blur-sm">
    <div class="mx-auto my-16 w-full max-w-lg rounded-2xl border border-line bg-bg shadow-2xl">
        <div class="flex items-start justify-between border-b border-line px-5 py-4">
            <div>
                <h2 class="font-serif text-lg font-bold text-ink">Import Guests from CSV</h2>
                <p class="text-[11px] text-muted">Each row is one guest; rows sharing a party name form one household.</p>
            </div>
            <button type="button" onclick="closeModal('import-modal')" class="rounded p-1 text-muted transition hover:bg-chip hover:text-ink" aria-label="Close">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form method="POST" action="{{ route('workspace.guests.import') }}" enctype="multipart/form-data" class="px-5 py-4">
            @csrf

            <label class="block">
                <span class="mb-1 block text-[10.5px] text-muted">CSV file</span>
                <input required type="file" name="csv" accept=".csv,text/csv"
                       class="w-full rounded-lg border border-line bg-white px-2.5 py-2 text-[12px] text-ink file:mr-3 file:rounded-md file:border-0 file:bg-wine file:px-3 file:py-1 file:text-[11px] file:font-semibold file:text-white">
            </label>

            <div class="mt-4 rounded-lg border border-line bg-white p-3">
                <p class="text-[11px] font-semibold text-ink">Required columns</p>
                <p class="mt-1 font-mono text-[10.5px] text-wine">party, guest_name</p>
                <p class="mt-2 text-[11px] font-semibold text-ink">Optional columns</p>
                <p class="mt-1 font-mono text-[10.5px] text-muted">side, vip, ceremonies, email, phone, address, role, age_group, rsvp_status, dietary, table</p>
                <p class="mt-2 text-[10px] text-muted">Dietary tags are pipe-separated (e.g. <span class="font-mono">jain|nut_allergy</span>). <span class="font-mono">table</span> is the table number.</p>
                <a href="{{ route('workspace.guests.export') }}" class="mt-3 inline-flex text-[11px] font-semibold text-wine hover:underline">Download a sample export &rarr;</a>
            </div>

            <div class="mt-5 flex items-center justify-end gap-2 border-t border-line pt-4">
                <button type="button" onclick="closeModal('import-modal')"
                        class="rounded-lg border border-line bg-white px-4 py-2 text-[12px] font-medium text-ink transition hover:bg-chip">
                    Cancel
                </button>
                <button type="submit"
                        class="rounded-lg bg-wine px-4 py-2 text-[12px] font-semibold text-white shadow-xs transition hover:bg-wine-hover">
                    Import CSV
                </button>
            </div>
        </form>
    </div>
</div>
