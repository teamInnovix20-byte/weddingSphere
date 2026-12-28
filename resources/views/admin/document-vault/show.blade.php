@extends('layouts.admin')

@section('title', $document['title'].' - Document Vault - WeddingSphere Admin')

@section('content')
@php
    $formatBytes = static function (int|float|null $bytes): string {
        $b = max(0, (int) $bytes);
        if ($b >= 1048576) {
            return number_format($b / 1048576, 1).' MB';
        }
        if ($b >= 1024) {
            return number_format($b / 1024, 0).' KB';
        }
        return $b.' B';
    };

    $statusBadgeMap = [
        'pending_verification' => ['label' => 'Pending Verification', 'cls' => 'bg-gold-bg text-gold-ink'],
        'verified' => ['label' => 'Verified', 'cls' => 'bg-[#e4efe6] text-[#2f7544]'],
        'changes_requested' => ['label' => 'Changes Requested', 'cls' => 'bg-[#fde3e3] text-[#b3303f]'],
        'expiring_soon' => ['label' => 'Expiring Soon', 'cls' => 'bg-gold-bg text-gold-ink'],
        'expired' => ['label' => 'Expired', 'cls' => 'bg-[#fde3e3] text-[#b3303f]'],
        'flagged' => ['label' => 'Flagged / Non-Compliant', 'cls' => 'bg-[#fde3e3] text-[#b3303f]'],
        'superseded' => ['label' => 'Superseded Version', 'cls' => 'bg-chip text-muted'],
        'archived' => ['label' => 'Archived', 'cls' => 'bg-chip text-muted'],
    ];

    $st = $statusBadgeMap[$document['effective_status']] ?? ['label' => ucwords(str_replace('_', ' ', (string) $document['effective_status'])), 'cls' => 'bg-chip text-muted'];
    $clsMeta = $classifications[$document['classification']] ?? ['label' => ucfirst((string) $document['classification'])];
    $isPdf = $document['mime'] === 'application/pdf';
@endphp

<div>
    <x-admin.page-header
        crumb="Document Vault / {{ $document['doc_key'] }}"
        :title="$document['title']"
        :description="$document['source_label'].' · Version '.$document['version'].' · '.$document['organization_name']">
        <x-slot:badge>
            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $st['cls'] }}">
                {{ $st['label'] }}
            </span>
        </x-slot:badge>

        <a href="{{ route('admin.document-vault') }}"
           class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
            &larr; Back to Vault
        </a>
        @if (! empty($document['vendor_application_id']))
            <a href="{{ route('admin.vendor-applications.show', $document['vendor_application_id']) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3.5 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                <x-admin.icon name="external-link" :size="13" class="text-muted" /> Application Review
            </a>
        @endif
        @if ($document['file_exists'])
            <a href="{{ route('admin.document-vault.download', $document['doc_key']) }}"
               class="inline-flex h-9 items-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine">
                <x-admin.icon name="download" :size="14" /> Download File
            </a>
        @endif
    </x-admin.page-header>

    @if (session('status'))
        <div role="status" class="mt-4 rounded-xl border border-[#cfe3d4] bg-[#e8efe9] px-4 py-3 text-[11.5px] font-medium text-[#2f7544]">
            {{ session('status') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-xl border border-[#f5c2c7] bg-[#fde3e3] px-4 py-3 text-[11.5px] font-medium text-[#b3303f]">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="mt-5 grid gap-5 xl:grid-cols-[1.45fr_1fr]">

        {{-- Left Column: Secure Preview + File Specs + History --}}
        <div class="space-y-5">

            {{-- Private Preview Card --}}
            <section class="overflow-hidden rounded-2xl bg-white shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line/60 px-5 py-3.5">
                    <div>
                        <h2 class="font-serif text-[16px] font-semibold text-wine-dark">Secure Private Preview</h2>
                        <p class="text-[10px] text-muted">Served inline from private storage with <code class="font-mono">nosniff</code> and sandboxed CSP headers.</p>
                    </div>
                    @if ($document['previewable'])
                        <a href="{{ route('admin.document-vault.preview', $document['doc_key']) }}" target="_blank" rel="noopener"
                           class="inline-flex h-8 items-center gap-1.5 rounded-lg bg-[#f2ede5] px-3 text-[10.5px] font-semibold text-ink hover:bg-[#ebe4d9]">
                            <x-admin.icon name="eye" :size="12" class="text-muted" /> Open in New Tab
                        </a>
                    @endif
                </div>
                <div class="bg-[#f6f3ec] p-4">
                    @if ($document['previewable'])
                        @if ($isPdf)
                            <iframe src="{{ route('admin.document-vault.preview', $document['doc_key']) }}"
                                    title="Preview of {{ $document['title'] }}"
                                    class="h-[460px] w-full rounded-xl border border-line/60 bg-white"></iframe>
                        @else
                            <div class="flex justify-center rounded-xl border border-line/60 bg-white p-3">
                                <img src="{{ route('admin.document-vault.preview', $document['doc_key']) }}"
                                     alt="{{ $document['title'] }}"
                                     class="max-h-[460px] w-auto rounded-lg object-contain">
                            </div>
                        @endif
                    @else
                        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-line bg-white px-6 py-14 text-center">
                            <span class="inline-flex size-11 items-center justify-center rounded-full bg-chip text-wine">
                                <x-admin.icon name="file-x" :size="18" />
                            </span>
                            <p class="mt-3 text-[12.5px] font-semibold text-ink">
                                {{ $document['file_exists'] ? 'Inline preview unavailable for this file type' : 'Private file is currently unavailable on disk' }}
                            </p>
                            <p class="mt-1 max-w-[380px] text-[11px] text-muted">
                                {{ $document['file_exists'] ? 'Use the Download File button to inspect this document securely.' : 'The database record is preserved, but the expected private file could not be verified inside its scoped storage directory.' }}
                            </p>
                        </div>
                    @endif
                </div>
            </section>

            {{-- Metadata & Integrity Summary --}}
            <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <h2 class="font-serif text-[16px] font-semibold text-wine-dark">Document Identity &amp; Integrity</h2>
                <dl class="mt-3.5 grid gap-3 text-[11.5px] sm:grid-cols-2">
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Typed Key</dt>
                        <dd class="mt-0.5 font-mono text-ink">{{ $document['doc_key'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Originating Source</dt>
                        <dd class="mt-0.5 text-ink">{{ $document['source_label'] }} @if ($document['application_is_demo']) <span class="ml-1 rounded bg-gold-bg px-1.5 py-px text-[9px] font-bold text-gold-ink">Demo</span> @endif</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Original Filename</dt>
                        <dd class="mt-0.5 break-all text-ink">{{ $document['original_name'] }}</dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">MIME &amp; File Size</dt>
                        <dd class="mt-0.5 text-ink">{{ $document['mime'] }} &middot; {{ $formatBytes($document['size']) }}</dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">SHA-256 Checksum</dt>
                        <dd class="mt-0.5 break-all rounded-lg bg-bg-soft px-3 py-1.5 font-mono text-[10.5px] text-ink">
                            {{ $document['checksum_sha256'] ?: 'Unavailable (file missing or not yet verified)' }}
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Vendor / Organization</dt>
                        <dd class="mt-0.5 text-ink">
                            {{ $document['organization_name'] }}
                            @if ($document['br_number'])
                                <span class="ml-1 font-mono text-[10px] text-muted">({{ $document['br_number'] }})</span>
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-[9.5px] font-bold uppercase tracking-[.06em] text-muted">Classification</dt>
                        <dd class="mt-0.5 text-ink">{{ $clsMeta['label'] }}</dd>
                    </div>
                    @if (! $document['is_vault_managed'])
                        <div class="sm:col-span-2 rounded-xl border border-[#f5d9a8] bg-[#fffaf0] px-3.5 py-2.5 text-[11px] text-gold-ink">
                            <strong>Ownership notice:</strong> This file belongs to Vendor Applications (source status:
                            <strong class="font-semibold">{{ ucwords(str_replace('_', ' ', $document['source_review_status'])) }}</strong>).
                            Vault metadata overlays never modify application review decisions, source files, or version history.
                        </div>
                    @endif
                </dl>
            </section>

            {{-- Version History --}}
            <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <h2 class="font-serif text-[16px] font-semibold text-wine-dark">Version History</h2>
                <ul class="mt-3 divide-y divide-line/60">
                    @foreach ($document['versions'] as $ver)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2.5 text-[11.5px]">
                            <div class="min-w-0">
                                <span class="font-semibold text-ink">v{{ $ver['version'] }}</span>
                                <span class="ml-1.5 text-muted">{{ $ver['original_name'] }}</span>
                                @if ($ver['is_current'])
                                    <span class="ml-1.5 rounded-full bg-wine-dark px-2 py-px text-[9px] font-bold text-white">Viewing</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 text-[10.5px] text-muted">
                                <span class="rounded-full bg-bg-soft px-2 py-0.5 font-semibold text-[#4a3a3f]">{{ ucwords(str_replace('_', ' ', $ver['review_status'])) }}</span>
                                <span>{{ $ver['created_at']?->format('M j, Y') }}</span>
                                @if (! $ver['is_current'])
                                    <a href="{{ route('admin.document-vault.show', $ver['doc_key']) }}" class="font-semibold text-wine hover:underline">Open</a>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Append-Only Vault Event Timeline --}}
            <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <h2 class="font-serif text-[16px] font-semibold text-wine-dark">Vault Event Timeline</h2>
                @if ($document['events']->isEmpty())
                    <p class="mt-3 text-[11.5px] text-muted">No Vault compliance events have been recorded yet for this document.</p>
                @else
                    <ol class="mt-3 space-y-3 border-l border-line pl-4">
                        @foreach ($document['events'] as $event)
                            <li class="relative text-[11.5px]">
                                <span class="absolute -left-[21px] top-1.5 size-2.5 rounded-full bg-wine"></span>
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <strong class="font-semibold text-ink">{{ $event->label() }}</strong>
                                    <span class="text-[10px] text-muted">{{ $event->created_at?->format('M j, Y H:i') }}</span>
                                </div>
                                <p class="text-[10.5px] text-muted">By {{ $event->actor_name }}</p>
                                @if ($event->note)
                                    <p class="mt-1 rounded-lg bg-bg-soft/70 px-3 py-1.5 text-[11px] text-ink">{{ $event->note }}</p>
                                @endif
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        {{-- Right Column: Metadata Management + Standalone Version Upload & Archive --}}
        <div class="space-y-5">

            {{-- Metadata Form --}}
            <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                <h2 class="font-serif text-[16px] font-semibold text-wine-dark">
                    {{ $document['is_vault_managed'] ? 'Manage Document Metadata' : 'Vault Compliance Overlay' }}
                </h2>
                <p class="mt-1 text-[10.5px] text-muted">
                    {{ $document['is_vault_managed'] ? 'Update classification, authority, region, expiry date, or compliance flag.' : 'Adds Vault-only compliance metadata without changing the originating application record or review status.' }}
                </p>

                <form method="POST" action="{{ route('admin.document-vault.metadata.update', $document['doc_key']) }}" class="mt-4 space-y-3">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="metaTitle" class="block text-[10.5px] font-semibold text-ink">Display Title *</label>
                        <input id="metaTitle" name="title" type="text" required maxlength="200"
                               value="{{ old('title', $document['title']) }}"
                               class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    </div>

                    <div>
                        <label for="metaCategory" class="block text-[10.5px] font-semibold text-ink">Category *</label>
                        <select id="metaCategory" name="category" required
                                class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                            @foreach ($categories as $cKey => $cMeta)
                                <option value="{{ $cKey }}" @selected(old('category', $document['category']) === $cKey)>{{ $cMeta['label'] }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="metaAuthority" class="block text-[10.5px] font-semibold text-ink">Regulatory Authority</label>
                        <input id="metaAuthority" name="regulatory_authority" list="metaAuthorities" maxlength="120"
                               value="{{ old('regulatory_authority', $document['regulatory_authority']) }}"
                               class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        <datalist id="metaAuthorities">
                            @foreach ($authorities as $auth)
                                <option value="{{ $auth }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="metaDistrict" class="block text-[10.5px] font-semibold text-ink">District</label>
                            <select id="metaDistrict" name="district"
                                    class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                                <option value="">Unassigned</option>
                                @foreach ($districts as $dKey => $dLabel)
                                    <option value="{{ $dKey }}" @selected(old('district', $document['district']) === $dKey)>{{ $dLabel }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="metaProvince" class="block text-[10.5px] font-semibold text-ink">Province</label>
                            <select id="metaProvince" name="province"
                                    class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                                <option value="">Unassigned</option>
                                @foreach ($provinces as $pKey => $pLabel)
                                    <option value="{{ $pKey }}" @selected(old('province', $document['province']) === $pKey)>{{ $pLabel }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label for="metaClassification" class="block text-[10.5px] font-semibold text-ink">Classification *</label>
                            <select id="metaClassification" name="classification" required
                                    class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                                @foreach ($classifications as $clKey => $clMeta)
                                    <option value="{{ $clKey }}" @selected(old('classification', $document['classification']) === $clKey)>{{ $clMeta['label'] }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="metaExpiry" class="block text-[10.5px] font-semibold text-ink">Expiry Date</label>
                            <input id="metaExpiry" name="expiry_date" type="date"
                                   value="{{ old('expiry_date', $document['expiry_date']?->toDateString()) }}"
                                   class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        </div>
                    </div>

                    <div>
                        <label for="metaStatus" class="block text-[10.5px] font-semibold text-ink">Vault Compliance Status *</label>
                        <select id="metaStatus" name="compliance_status" required
                                class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                            @foreach ($complianceOptions as $optKey => $optLabel)
                                <option value="{{ $optKey }}" @selected(old('compliance_status', $document['overlay_compliance_status']) === $optKey)>{{ $optLabel }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="metaNote" class="block text-[10.5px] font-semibold text-ink">Private Compliance Note</label>
                        <textarea id="metaNote" name="compliance_note" rows="3" maxlength="2000"
                                  placeholder="Internal compliance note (never copied into central Audit Logs or CSV/ZIP exports)"
                                  class="mt-1 w-full rounded-lg border border-line/80 bg-[#f6f3ec] p-2.5 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">{{ old('compliance_note', $document['compliance_note']) }}</textarea>
                    </div>

                    <button type="submit" @disabled($document['is_superseded'])
                            class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-wine-dark px-4 text-[11.5px] font-semibold text-white transition hover:bg-wine disabled:cursor-not-allowed disabled:opacity-50">
                        <x-admin.icon name="save" :size="14" /> Save Metadata
                    </button>
                </form>
            </section>

            {{-- Standalone Admin Version Upload & Archive --}}
            @if ($document['is_vault_managed'] && ! $document['is_archived'] && ! $document['is_superseded'])
                <section class="rounded-2xl bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                    <h2 class="font-serif text-[16px] font-semibold text-wine-dark">Upload Replacement Version</h2>
                    <p class="mt-1 text-[10.5px] text-muted">Creates v{{ $document['version'] + 1 }} and retains v{{ $document['version'] }} privately in the version history.</p>

                    <form method="POST" action="{{ route('admin.document-vault.versions.store', $document['doc_key']) }}" enctype="multipart/form-data" class="mt-3 space-y-3">
                        @csrf
                        <div>
                            <label for="verFile" class="block text-[10.5px] font-semibold text-ink">New File (max {{ $maxUploadMb }} MB) *</label>
                            <input id="verFile" name="file" type="file" required accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                                   class="mt-1 block w-full rounded-lg border border-line/80 bg-[#f6f3ec] p-2 text-[11px] text-ink file:mr-2 file:rounded-md file:border-0 file:bg-wine-dark file:px-2.5 file:py-1 file:text-[10.5px] file:font-semibold file:text-white">
                        </div>
                        <div>
                            <label for="verExpiry" class="block text-[10.5px] font-semibold text-ink">Updated Expiry Date (optional)</label>
                            <input id="verExpiry" name="expiry_date" type="date" value="{{ $document['expiry_date']?->toDateString() }}"
                                   class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        </div>
                        <div>
                            <label for="verNote" class="block text-[10.5px] font-semibold text-ink">Revision Note (optional)</label>
                            <input id="verNote" name="note" type="text" maxlength="1000" placeholder="Summary of revision"
                                   class="mt-1 h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        </div>
                        <button type="submit"
                                class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-[#f2ede5] px-4 text-[11.5px] font-semibold text-ink transition hover:bg-[#ebe4d9]">
                            Upload Version {{ $document['version'] + 1 }}
                        </button>
                    </form>
                </section>

                <section class="rounded-2xl border border-[#f5c2c7]/70 bg-white p-5 shadow-[0_1px_3px_rgba(92,19,46,.06)]">
                    <h2 class="font-serif text-[16px] font-semibold text-[#b3303f]">Archive Document</h2>
                    <p class="mt-1 text-[10.5px] text-muted">Removes this document from the default active directory while retaining the private file, database row, and history.</p>
                    <form method="POST" action="{{ route('admin.document-vault.archive', $document['doc_key']) }}" class="mt-3 space-y-2.5">
                        @csrf
                        <input name="note" type="text" maxlength="1000" placeholder="Optional reason for archiving"
                               class="h-9 w-full rounded-lg border border-line/80 bg-[#f6f3ec] px-3 text-[11.5px] text-ink outline-none focus:border-[#b3303f] focus:bg-white">
                        <button type="submit"
                                class="inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-lg bg-[#fde3e3] px-4 text-[11.5px] font-semibold text-[#b3303f] transition hover:bg-[#f9cfcf]">
                            <x-admin.icon name="archive" :size="13" /> Archive Document
                        </button>
                    </form>
                </section>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
(function () {
    var map = @json($districtToProvince);
    var districtSelect = document.getElementById('metaDistrict');
    var provinceSelect = document.getElementById('metaProvince');
    if (districtSelect && provinceSelect) {
        districtSelect.addEventListener('change', function () {
            var val = districtSelect.value;
            if (val && map[val]) {
                provinceSelect.value = map[val];
            }
        });
    }
})();
</script>
@endpush
