{{-- Add / edit a household invitation and its members --}}
<div id="guest-modal" data-modal class="fixed inset-0 z-50 hidden overflow-y-auto bg-black/40 p-4 backdrop-blur-sm">
    <div class="mx-auto my-8 w-full max-w-3xl rounded-2xl border border-line bg-bg shadow-2xl">
        <div class="flex items-start justify-between border-b border-line px-5 py-4">
            <div>
                <h2 id="guest-modal-title" class="font-serif text-lg font-bold text-ink">Add Guest / Party</h2>
                <p class="text-[11px] text-muted">One envelope per household; add every invited member below.</p>
            </div>
            <button type="button" onclick="closeModal('guest-modal')" class="rounded p-1 text-muted transition hover:bg-chip hover:text-ink" aria-label="Close">
                <svg class="size-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>

        <form id="guest-form" method="POST" action="{{ route('workspace.guests.store') }}" class="max-h-[75vh] overflow-y-auto px-5 py-4">
            @csrf
            <input type="hidden" name="_method" id="guest-method" value="POST">

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="sm:col-span-2">
                    <span class="mb-1 block text-[10.5px] font-semibold uppercase tracking-wider text-muted-2">Household / Party name</span>
                    <input required name="display_name" maxlength="140" placeholder="The Ratnayake Household"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink focus:border-wine focus:outline-hidden focus:ring-1 focus:ring-wine/20">
                </label>

                <label>
                    <span class="mb-1 block text-[10.5px] text-muted">Affiliation</span>
                    <select name="side" class="h-9 w-full rounded-lg border border-line bg-white px-2 text-[12px] text-ink">
                        @foreach ($sides as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span class="mb-1 block text-[10.5px] text-muted">Ceremonies</span>
                    <select name="ceremonies" class="h-9 w-full rounded-lg border border-line bg-white px-2 text-[12px] text-ink">
                        @foreach ($ceremonies as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </label>

                <label>
                    <span class="mb-1 block text-[10.5px] text-muted">Primary email</span>
                    <input type="email" name="primary_email" maxlength="255" placeholder="household@example.lk"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink">
                </label>

                <label>
                    <span class="mb-1 block text-[10.5px] text-muted">Primary phone / WhatsApp</span>
                    <input name="primary_phone" maxlength="30" placeholder="+94 77 000 0000"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink">
                </label>

                <label class="sm:col-span-2">
                    <span class="mb-1 block text-[10.5px] text-muted">Mailing address</span>
                    <input name="mailing_address" maxlength="255" placeholder="08 Queens Avenue, Colombo 07"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink">
                </label>

                <label>
                    <span class="mb-1 block text-[10.5px] text-muted">Invitation channel</span>
                    <select name="invitation_channel" class="h-9 w-full rounded-lg border border-line bg-white px-2 text-[12px] text-ink">
                        <option value="email">Email (Postmark / SES)</option>
                        <option value="whatsapp">WhatsApp Cloud API</option>
                    </select>
                </label>

                <label>
                    <span class="mb-1 block text-[10.5px] text-muted">RSVP deadline</span>
                    <input type="date" name="rsvp_deadline"
                           class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink">
                </label>

                <div class="flex items-center gap-4 sm:col-span-2">
                    <label class="inline-flex items-center gap-2 text-[11.5px] font-medium text-ink">
                        <input type="checkbox" name="is_vip" value="1" class="size-3.5 rounded border-line text-wine"> VIP household
                    </label>
                    <label class="inline-flex items-center gap-2 text-[11.5px] font-medium text-ink">
                        <input type="checkbox" name="plus_one_allowed" value="1" class="size-3.5 rounded border-line text-wine"> Plus-one allowed
                    </label>
                </div>

                <label class="sm:col-span-2">
                    <span class="mb-1 block text-[10.5px] text-muted">Internal notes</span>
                    <textarea name="notes" rows="2" maxlength="2000"
                              class="w-full resize-none rounded-lg border border-line bg-white px-2.5 py-2 text-[12px] text-ink"></textarea>
                </label>
            </div>

            <div class="mt-5 flex items-center justify-between border-t border-line pt-4">
                <p class="text-[11px] font-bold uppercase tracking-wider text-muted-2">Invited members</p>
                <button type="button" onclick="addMemberRow()"
                        class="inline-flex items-center gap-1 rounded-lg border border-line bg-white px-2.5 py-1 text-[11px] font-semibold text-wine transition hover:bg-bg-soft">
                    + Add member
                </button>
            </div>

            <div id="member-rows" class="mt-3 space-y-3"></div>

            <div class="mt-5 flex items-center justify-end gap-2 border-t border-line pt-4">
                <button type="button" onclick="closeModal('guest-modal')"
                        class="rounded-lg border border-line bg-white px-4 py-2 text-[12px] font-medium text-ink transition hover:bg-chip">
                    Cancel
                </button>
                <button type="submit"
                        class="rounded-lg bg-wine px-4 py-2 text-[12px] font-semibold text-white shadow-xs transition hover:bg-wine-hover">
                    Save household
                </button>
            </div>
        </form>
    </div>
</div>
