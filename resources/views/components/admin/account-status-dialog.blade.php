{{--
    Shared account-status confirmation dialog for Admin account administration.

    Openers use the existing data attributes:
      data-status-open
      data-status="suspended|deactivated|active"
      data-current="active|suspended|deactivated"
      data-user="Account name"
      data-action="Status update form action URL"

    The form posts status + reason to the opener's data-action.
--}}
<x-admin.dialog
    id="accountStatusDialog"
    title="Change account status?"
    description="Confirm the new account status. A reason is required and will be recorded."
    :width="460">
    <x-slot:body>
        <form id="accountStatusForm" method="POST" action="">
            @csrf
            <input type="hidden" name="status" id="accountStatusValue" value="">

            <div class="rounded-lg bg-field px-3.5 py-2.5 ring-1 ring-line/60">
                <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Account</p>
                <p id="accountStatusUser" class="mt-0.5 break-words text-[11.5px] font-semibold leading-snug text-ink"></p>
                <p id="accountStatusSummary" class="mt-0.5 text-[10px] leading-snug text-muted"></p>
            </div>

            <p id="accountStatusHelp" class="mt-3 rounded-lg bg-chip px-3 py-2 text-[10.5px] leading-relaxed text-[#5d4a50]"></p>

            <div class="mt-3">
                <label for="accountStatusReason" class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Reason (required)</label>
                <textarea id="accountStatusReason" name="reason" rows="3" maxlength="1000" required
                          placeholder="Explain why this account status is changing."
                          class="mt-1.5 w-full resize-y rounded-lg bg-field px-3 py-2 text-[11.5px] leading-relaxed text-ink outline-none ring-1 ring-line/60 transition placeholder:text-muted-2 focus:ring-2 focus:ring-wine/30"></textarea>
                <p class="mt-1.5 text-[10px] leading-relaxed text-muted-2">The reason is saved in account status history and the Admin audit log.</p>
            </div>
        </form>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="submit" form="accountStatusForm" id="accountStatusConfirm"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            Confirm
        </button>
    </x-slot:actions>
</x-admin.dialog>

@once
    @push('scripts')
    <script>
    (function () {
        var dialog = document.getElementById('accountStatusDialog');
        if (!dialog) return;

        var formEl = document.getElementById('accountStatusForm');
        var statusInput = document.getElementById('accountStatusValue');
        var reasonInput = document.getElementById('accountStatusReason');
        var userEl = document.getElementById('accountStatusUser');
        var summaryEl = document.getElementById('accountStatusSummary');
        var helpEl = document.getElementById('accountStatusHelp');
        var titleEl = document.getElementById('accountStatusDialog-title');
        var confirmEl = document.getElementById('accountStatusConfirm');

        var labels = { active: 'Active', suspended: 'Suspended', deactivated: 'Deactivated' };

        function copyFor(status, current, accountKind) {
            var isVendor = accountKind === 'vendor';
            var subject = isVendor ? 'vendor account owner' : 'user';
            var scopeNote = isVendor
                ? ' Vendor Applications, verification status and business listings are not changed.'
                : '';

            if (status === 'suspended') {
                return {
                    title: isVendor ? 'Suspend vendor account?' : 'Suspend account?',
                    confirm: isVendor ? 'Suspend Vendor Account' : 'Suspend Account',
                    help: 'Suspending signs the ' + subject + ' out and blocks sign-in until the account is reactivated.' + scopeNote
                };
            }
            if (status === 'deactivated') {
                return {
                    title: isVendor ? 'Deactivate vendor account?' : 'Deactivate account?',
                    confirm: isVendor ? 'Deactivate Vendor Account' : 'Deactivate Account',
                    help: 'Deactivating signs the ' + subject + ' out and blocks sign-in until the account is activated.' + scopeNote
                };
            }
            return current === 'suspended'
                ? {
                    title: isVendor ? 'Reactivate vendor account?' : 'Reactivate account?',
                    confirm: isVendor ? 'Reactivate Vendor Account' : 'Reactivate Account',
                    help: 'Reactivating restores account access and allows the ' + subject + ' to sign in again.' + scopeNote
                }
                : {
                    title: isVendor ? 'Activate vendor account?' : 'Activate account?',
                    confirm: isVendor ? 'Activate Vendor Account' : 'Activate Account',
                    help: 'Activating restores account access and allows the ' + subject + ' to sign in again.' + scopeNote
                };
        }

        document.addEventListener('click', function (event) {
            var opener = event.target.closest('[data-status-open]');
            if (opener) {
                var status = opener.getAttribute('data-status');
                var current = opener.getAttribute('data-current');
                var copy = copyFor(status, current, opener.getAttribute('data-account-kind'));

                formEl.setAttribute('action', opener.getAttribute('data-action') || '');
                statusInput.value = status;
                reasonInput.value = '';
                userEl.textContent = opener.getAttribute('data-user') || '';
                titleEl.textContent = copy.title;
                confirmEl.textContent = copy.confirm;
                helpEl.textContent = copy.help;
                summaryEl.textContent = 'Status change: ' + (labels[current] || current) + ' to ' + (labels[status] || status) + '.';
                if (!dialog.open) dialog.showModal();
                reasonInput.focus();
                return;
            }

            var closer = event.target.closest('[data-dialog-close]');
            if (closer) {
                var owner = closer.closest('dialog');
                if (owner && owner.open) owner.close();
            }
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) dialog.close();
        });
    })();
    </script>
    @endpush
@endonce
