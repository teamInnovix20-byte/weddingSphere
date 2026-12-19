{{--
    Shared Vendor Application decision dialogs.

    Uses the approved shared <x-admin.dialog> component for all three states.
    Include once per page and pass the current application values when known:

        @include('admin.partials.vendor-application-decision-popup', [
            'applicationName' => $businessName,
            'approveUrl' => route('admin.vendor-applications.approve', $application),
            'rejectUrl' => route('admin.vendor-applications.reject', $application),
            'requestDocumentsUrl' => route('admin.vendor-applications.documents.request', $application),
        ])

    Triggers on the page open a state with:
        data-decision-open="approve|documents|reject"
        data-business="Business Name" (optional; updates the dialog summary)
        data-category="Category" (optional)
        data-district="District" (optional)
        data-approve-url / data-documents-url / data-reject-url (optional per-trigger form action)

    All three dialogs submit real POST forms protected by CSRF. Document
    requests and rejections require a non-empty note.
--}}
@php
    $decisionApplicationName = $applicationName ?? '';
    $decisionApplicationMeta = implode(' · ', array_filter(
        [$applicationCategory ?? null, $applicationDistrict ?? null],
        fn ($value) => is_string($value) && trim($value) !== ''
    ));
    $approveAction = $approveUrl ?? '';
    $requestDocumentsAction = $requestDocumentsUrl ?? '';
    $rejectAction = $rejectUrl ?? '';
@endphp

{{-- Approve application --}}
<x-admin.dialog
    id="approvalDecisionDialog"
    title="Approve application?"
    description="Confirm that this application should move to Approved – Awaiting Activation."
    :width="460">
    <x-slot:body>
        <form id="approveDecisionForm" method="POST" action="{{ $approveAction }}" data-decision-form="approve">
            @csrf
            <div class="rounded-lg bg-field px-3.5 py-2.5 ring-1 ring-line/60">
                <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Application</p>
                <p class="mt-0.5 break-words text-[11.5px] font-semibold leading-snug text-ink" data-decision-business>{{ $decisionApplicationName }}</p>
                <p class="mt-0.5 text-[10px] leading-snug text-muted" data-decision-meta @if ($decisionApplicationMeta === '') hidden @endif>{{ $decisionApplicationMeta }}</p>
            </div>

            <div class="mt-3">
                <label for="approvalNote" class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Approval note (optional)</label>
                <textarea id="approvalNote" name="note" rows="3" maxlength="2000"
                          placeholder="Optional internal note about this approval."
                          class="mt-1.5 w-full resize-y rounded-lg bg-field px-3 py-2 text-[11.5px] leading-relaxed text-ink outline-none ring-1 ring-line/60 transition placeholder:text-muted-2 focus:ring-2 focus:ring-wine/30"></textarea>
            </div>

            <ul class="mt-3 space-y-1.5 text-[11px] leading-relaxed text-muted">
                <li class="flex items-start gap-2">
                    <x-admin.icon name="circle-check" :size="13" class="mt-px shrink-0 text-[#3b7a52]" />
                    <span>Moves the application to <strong class="font-semibold text-ink">Approved &ndash; Awaiting Activation</strong>.</span>
                </li>
                <li class="flex items-start gap-2">
                    <x-admin.icon name="x" :size="13" class="mt-px shrink-0 text-[#b3303f]" />
                    <span>Does <strong class="font-semibold text-ink">not</strong> activate the vendor account.</span>
                </li>
                <li class="flex items-start gap-2">
                    <x-admin.icon name="x" :size="13" class="mt-px shrink-0 text-[#b3303f]" />
                    <span>Does <strong class="font-semibold text-ink">not</strong> publish the vendor publicly.</span>
                </li>
                <li class="flex items-start gap-2">
                    <x-admin.icon name="clock" :size="13" class="mt-px shrink-0 text-gold-ink" />
                    <span>Vendor activation is a separate later step.</span>
                </li>
            </ul>

            <p class="mt-3 rounded-lg bg-chip px-3 py-2 text-[10.5px] leading-relaxed text-[#5d4a50]">
                Approval is final and will be recorded in the application history and Admin audit log.
            </p>
        </form>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="submit" form="approveDecisionForm" data-decision-confirm="approve"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            <x-admin.icon name="check" :size="14" :stroke="2.5" /> Confirm Approval
        </button>
    </x-slot:actions>
</x-admin.dialog>

{{-- Request additional documents --}}
<x-admin.dialog
    id="documentsDecisionDialog"
    title="Request additional documents?"
    description="Explain what the vendor needs to provide or correct. Their application will move to Documents Requested."
    :width="460">
    <x-slot:body>
        <form id="documentsRequestForm" method="POST" action="{{ $requestDocumentsAction }}" data-decision-form="documents">
            @csrf
            <div class="rounded-lg bg-field px-3.5 py-2.5 ring-1 ring-line/60">
                <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Application</p>
                <p class="mt-0.5 break-words text-[11.5px] font-semibold leading-snug text-ink" data-decision-business>{{ $decisionApplicationName }}</p>
                <p class="mt-0.5 text-[10px] leading-snug text-muted" data-decision-meta @if ($decisionApplicationMeta === '') hidden @endif>{{ $decisionApplicationMeta }}</p>
            </div>

            <div class="mt-3">
                <label for="documentsRequestMessage" class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Explanation (required)</label>
                <textarea id="documentsRequestMessage" name="note" rows="3" maxlength="2000" required
                          placeholder="Explain which document is missing or what needs to be corrected."
                          class="mt-1.5 w-full resize-y rounded-lg bg-field px-3 py-2 text-[11.5px] leading-relaxed text-ink outline-none ring-1 ring-line/60 transition placeholder:text-muted-2 focus:ring-2 focus:ring-wine/30"></textarea>
                <p class="mt-1.5 text-[10px] leading-relaxed text-muted-2">The note is recorded in the application history, and the action is recorded in the Admin audit log.</p>
            </div>

            <ul class="mt-3 space-y-1.5 text-[11px] leading-relaxed text-muted">
                <li class="flex items-start gap-2">
                    <x-admin.icon name="file-text" :size="13" class="mt-px shrink-0 text-gold-ink" />
                    <span>Moves the application to <strong class="font-semibold text-ink">Documents Requested</strong> until the vendor responds.</span>
                </li>
                <li class="flex items-start gap-2">
                    <x-admin.icon name="shield" :size="13" class="mt-px shrink-0 text-[#3b7a52]" />
                    <span>Does <strong class="font-semibold text-ink">not</strong> activate or publish the vendor.</span>
                </li>
            </ul>

            <p class="mt-3 rounded-lg bg-chip px-3 py-2 text-[10.5px] leading-relaxed text-[#5d4a50]">
                The explanation is recorded in the application history, and the request action and administrator are recorded in the Admin audit log.
            </p>
        </form>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="submit" form="documentsRequestForm" data-decision-confirm="documents"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-[#b0701a] px-4 text-[11.5px] font-semibold text-white transition hover:bg-[#965e15] hover:shadow-md">
            <x-admin.icon name="mail-plus" :size="14" /> Request Documents
        </button>
    </x-slot:actions>
</x-admin.dialog>

{{-- Reject application --}}
<x-admin.dialog
    id="rejectionDecisionDialog"
    title="Reject application?"
    description="Confirm that this application should not proceed. A rejection reason is required."
    :width="460">
    <x-slot:body>
        <form id="rejectDecisionForm" method="POST" action="{{ $rejectAction }}" data-decision-form="reject">
            @csrf
            <div class="rounded-lg bg-field px-3.5 py-2.5 ring-1 ring-line/60">
                <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Application</p>
                <p class="mt-0.5 break-words text-[11.5px] font-semibold leading-snug text-ink" data-decision-business>{{ $decisionApplicationName }}</p>
                <p class="mt-0.5 text-[10px] leading-snug text-muted" data-decision-meta @if ($decisionApplicationMeta === '') hidden @endif>{{ $decisionApplicationMeta }}</p>
            </div>

            <div class="mt-3">
                <label for="rejectionReason" class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Reason (required)</label>
                <textarea id="rejectionReason" name="note" rows="3" maxlength="2000" required
                          placeholder="Explain why this application is being rejected."
                          class="mt-1.5 w-full resize-y rounded-lg bg-field px-3 py-2 text-[11.5px] leading-relaxed text-ink outline-none ring-1 ring-line/60 transition placeholder:text-muted-2 focus:ring-2 focus:ring-wine/30"></textarea>
            </div>

            <p class="mt-3 rounded-lg bg-chip px-3 py-2 text-[10.5px] leading-relaxed text-[#5d4a50]">
                Rejection is final and will be recorded in the application history and Admin audit log.
            </p>
        </form>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="submit" form="rejectDecisionForm" data-decision-confirm="reject"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-[#b3303f] px-4 text-[11.5px] font-semibold text-white transition hover:bg-[#992833] hover:shadow-md">
            <x-admin.icon name="x" :size="14" /> Confirm Rejection
        </button>
    </x-slot:actions>
</x-admin.dialog>

@push('scripts')
<script>
(function () {
    var dialogIds = {
        approve: 'approvalDecisionDialog',
        documents: 'documentsDecisionDialog',
        reject: 'rejectionDecisionDialog'
    };
    var formIds = {
        approve: 'approveDecisionForm',
        documents: 'documentsRequestForm',
        reject: 'rejectDecisionForm'
    };

    function clearFields(dialog) {
        dialog.querySelectorAll('textarea').forEach(function (field) { field.value = ''; });
    }

    document.addEventListener('click', function (event) {
        var opener = event.target.closest('[data-decision-open]');
        if (opener) {
            var key = opener.getAttribute('data-decision-open');
            var dialog = document.getElementById(dialogIds[key]);
            if (!dialog || dialog.open) return;

            var business = opener.getAttribute('data-business') || '';
            if (business) {
                dialog.querySelectorAll('[data-decision-business]').forEach(function (el) {
                    el.textContent = business;
                });
            }

            var metaParts = [opener.getAttribute('data-category'), opener.getAttribute('data-district')]
                .map(function (value) { return (value || '').trim(); })
                .filter(function (value) { return value !== ''; });
            var metaText = metaParts.join(' · ');
            dialog.querySelectorAll('[data-decision-meta]').forEach(function (el) {
                el.textContent = metaText;
                el.hidden = metaText === '';
            });

            if (formIds[key]) {
                var form = document.getElementById(formIds[key]);
                var action = opener.getAttribute('data-' + key + '-url');
                if (form && action) form.action = action;
            }

            clearFields(dialog);
            dialog.showModal();
            return;
        }

        var closer = event.target.closest('[data-dialog-close]');
        if (closer) {
            var ownerDialog = closer.closest('dialog');
            if (ownerDialog && ownerDialog.open) ownerDialog.close();
        }
    });

    Object.keys(dialogIds).forEach(function (key) {
        var dialog = document.getElementById(dialogIds[key]);
        if (!dialog) return;
        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) dialog.close();
        });
        dialog.addEventListener('close', function () { clearFields(dialog); });
    });
})();
</script>
@endpush
