{{--
    Shared Vendor Application decision popup (UI preview only).

    Uses the approved shared <x-admin.dialog> component for all three decision
    states. Include once per page and pass the current business name when it is
    already known:

        @include('admin.partials.vendor-application-decision-popup', [
            'applicationName' => $vendorApplication['business_name'],
        ])

    Any trigger on the page can open a state with:
        data-decision-open="approve|documents|reject"
        data-business="Business Name" (optional; updates the dialog summary)

    Confirming never saves or changes anything. The script only closes the
    dialog and shows a preview-only notice.
--}}
@php
    $decisionApplicationName = $applicationName ?? '';
    $decisionApplicationMeta = implode(' · ', array_filter(
        [$applicationCategory ?? null, $applicationDistrict ?? null],
        fn ($value) => is_string($value) && trim($value) !== ''
    ));
@endphp

{{-- Approve application --}}
<x-admin.dialog
    id="approvalDecisionDialog"
    title="Approve application?"
    description="Confirm that this application should move to Approved – Awaiting Activation."
    :width="460">
    <x-slot:body>
        <div class="rounded-lg bg-field px-3.5 py-2.5 ring-1 ring-line/60">
            <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Application</p>
            <p class="mt-0.5 break-words text-[11.5px] font-semibold leading-snug text-ink" data-decision-business>{{ $decisionApplicationName }}</p>
            <p class="mt-0.5 text-[10px] leading-snug text-muted" data-decision-meta @if ($decisionApplicationMeta === '') hidden @endif>{{ $decisionApplicationMeta }}</p>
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
            Preview only &mdash; confirming does not save a decision or change the application status.
        </p>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="button" data-decision-confirm="approve"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine hover:shadow-lg hover:shadow-wine/25">
            <x-admin.icon name="check" :size="14" :stroke="2.5" /> Confirm Approval
        </button>
    </x-slot:actions>
</x-admin.dialog>

{{-- Request additional documents --}}
<x-admin.dialog
    id="documentsDecisionDialog"
    title="Request additional documents?"
    description="Ask the applicant for any additional information that is still needed."
    :width="460">
    <x-slot:body>
        <div class="rounded-lg bg-field px-3.5 py-2.5 ring-1 ring-line/60">
            <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Application</p>
            <p class="mt-0.5 break-words text-[11.5px] font-semibold leading-snug text-ink" data-decision-business>{{ $decisionApplicationName }}</p>
            <p class="mt-0.5 text-[10px] leading-snug text-muted" data-decision-meta @if ($decisionApplicationMeta === '') hidden @endif>{{ $decisionApplicationMeta }}</p>
        </div>

        <div class="mt-3">
            <label for="documentsRequestMessage" class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Message to applicant (optional)</label>
            <textarea id="documentsRequestMessage" rows="3" maxlength="500"
                      placeholder="Explain what additional information is needed."
                      class="mt-1.5 w-full resize-y rounded-lg bg-field px-3 py-2 text-[11.5px] leading-relaxed text-ink outline-none ring-1 ring-line/60 transition placeholder:text-muted-2 focus:ring-2 focus:ring-wine/30"></textarea>
            <p class="mt-1.5 text-[10px] leading-relaxed text-muted-2">No specific document is assumed missing; describe only what the review requires.</p>
        </div>

        <p class="mt-3 rounded-lg bg-chip px-3 py-2 text-[10.5px] leading-relaxed text-[#5d4a50]">
            Preview only &mdash; confirming does not send a message or change the application status.
        </p>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="button" data-decision-confirm="documents"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-[#fdebc9] px-4 text-[11.5px] font-semibold text-[#7a5a14] ring-1 ring-[#f0d9a6] transition hover:bg-[#fbe0ad] hover:shadow-md">
            <x-admin.icon name="mail-plus" :size="14" /> Send Document Request
        </button>
    </x-slot:actions>
</x-admin.dialog>

{{-- Reject application --}}
<x-admin.dialog
    id="rejectionDecisionDialog"
    title="Reject application?"
    description="Confirm that this application should not proceed."
    :width="460">
    <x-slot:body>
        <div class="rounded-lg bg-field px-3.5 py-2.5 ring-1 ring-line/60">
            <p class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Application</p>
            <p class="mt-0.5 break-words text-[11.5px] font-semibold leading-snug text-ink" data-decision-business>{{ $decisionApplicationName }}</p>
            <p class="mt-0.5 text-[10px] leading-snug text-muted" data-decision-meta @if ($decisionApplicationMeta === '') hidden @endif>{{ $decisionApplicationMeta }}</p>
        </div>

        <div class="mt-3">
            <label for="rejectionReason" class="text-[9px] font-bold uppercase tracking-[.1em] text-muted-2">Reason (optional)</label>
            <textarea id="rejectionReason" rows="3" maxlength="500"
                      placeholder="Optional note explaining the rejection."
                      class="mt-1.5 w-full resize-y rounded-lg bg-field px-3 py-2 text-[11.5px] leading-relaxed text-ink outline-none ring-1 ring-line/60 transition placeholder:text-muted-2 focus:ring-2 focus:ring-wine/30"></textarea>
        </div>

        <p class="mt-3 rounded-lg bg-chip px-3 py-2 text-[10.5px] leading-relaxed text-[#5d4a50]">
            Preview only &mdash; confirming does not record a rejection or change the application status.
        </p>
    </x-slot:body>

    <x-slot:actions>
        <button type="button" data-dialog-close
                class="inline-flex h-9 items-center justify-center rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink shadow-[0_1px_2px_rgba(92,19,46,.10)] transition hover:bg-[#ebe4d9]">
            Cancel
        </button>
        <button type="button" data-decision-confirm="reject"
                class="inline-flex h-9 items-center justify-center gap-1.5 rounded-lg bg-[#b3303f] px-4 text-[11.5px] font-semibold text-white transition hover:bg-[#992833] hover:shadow-md">
            <x-admin.icon name="x" :size="14" /> Confirm Rejection
        </button>
    </x-slot:actions>
</x-admin.dialog>

<div id="decisionPreviewToast" role="status" aria-live="polite"
     class="pointer-events-none fixed bottom-4 left-1/2 z-[70] max-w-[92vw] -translate-x-1/2 translate-y-3 rounded-lg bg-wine-dark px-4 py-2.5 text-center text-[12px] font-medium text-white opacity-0 shadow-xl shadow-wine/30 transition duration-300"></div>

@push('scripts')
<script>
(function () {
    var dialogIds = {
        approve: 'approvalDecisionDialog',
        documents: 'documentsDecisionDialog',
        reject: 'rejectionDecisionDialog'
    };
    var previewMessages = {
        approve: 'Preview only \u2014 no approval was saved.',
        documents: 'Preview only \u2014 no document request was sent.',
        reject: 'Preview only \u2014 no rejection was recorded.'
    };
    var toastEl = document.getElementById('decisionPreviewToast');
    var toastTimer;

    function showPreviewToast(message) {
        if (!toastEl) return;
        toastEl.textContent = message;
        toastEl.classList.remove('opacity-0', 'translate-y-3');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toastEl.classList.add('opacity-0', 'translate-y-3');
        }, 2800);
    }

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
                document.querySelectorAll('[data-decision-business]').forEach(function (el) {
                    el.textContent = business;
                });
            }

            var metaParts = [opener.getAttribute('data-category'), opener.getAttribute('data-district')]
                .map(function (value) { return (value || '').trim(); })
                .filter(function (value) { return value !== ''; });
            var metaText = metaParts.join(' \u00b7 ');
            document.querySelectorAll('[data-decision-meta]').forEach(function (el) {
                el.textContent = metaText;
                el.hidden = metaText === '';
            });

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

    document.querySelectorAll('[data-decision-confirm]').forEach(function (button) {
        button.addEventListener('click', function () {
            var dialog = button.closest('dialog');
            var key = button.getAttribute('data-decision-confirm');
            if (dialog && dialog.open) dialog.close();
            showPreviewToast(previewMessages[key] || 'Preview only \u2014 no decision was saved.');
        });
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
