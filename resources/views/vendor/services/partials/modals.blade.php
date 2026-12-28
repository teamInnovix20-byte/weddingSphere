{{-- =========================================================================
     SERVICE & ROSTER MANAGEMENT MODALS
     1. Create / Edit Performance Package
     2. View Package Details
     3. Configure Setlist / Run of Show
     4. Archive / Delete Package
     5. Add / Edit Artiste & Crew Member
     6. View Artiste Assignment Schedule
     7. Schedule Event Assignment (with Booking / Calendar Sync & Overtime)
     8. Replace Unavailable Performer with Verified Standby Backup
     9. Edit Stage & Green Room Technical Requirements
     10. Add / Edit Audio Patch Channel
     11. Add / Edit Poruwa & Nekath Schedule Cue
     ========================================================================= --}}

{{-- 1. CREATE / EDIT PERFORMANCE PACKAGE MODAL --}}
<div id="servicePackageModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="svcPkgModalTitle">
    <div class="max-h-[92vh] w-full max-w-[660px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-line/70 bg-bg-soft/95 px-5 py-4 backdrop-blur-xs">
            <h3 id="svcPkgModalTitle" class="font-serif text-[20px] font-semibold text-ink">Create New Service Package</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink cursor-pointer" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <form id="servicePackageForm" method="POST" action="{{ route('vendor.services.packages.store') }}" enctype="multipart/form-data" class="space-y-4 p-5 text-[12.5px]">
            @csrf
            <input type="hidden" name="_method" id="svcPkgFormMethod" value="POST">
            <input type="hidden" name="roster_member_ids_present" value="1">

            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="spkg-name" class="block text-[11.5px] font-semibold text-ink">Package name <span class="text-[#c43d4b]">*</span></label>
                    <input id="spkg-name" name="name" type="text" required maxlength="120" placeholder="e.g. Royal Kandyan Magul Bera & Jayamangala Troupe"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="spkg-category" class="block text-[11.5px] font-semibold text-ink">Performance category <span class="text-[#c43d4b]">*</span></label>
                    <select id="spkg-category" name="service_category" required class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        @foreach ($serviceCategories as $slug => $meta)
                            <option value="{{ $slug }}">{{ $meta['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="spkg-status" class="block text-[11.5px] font-semibold text-ink">Package status</label>
                    <select id="spkg-status" name="package_status" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        @foreach ($packageStatuses as $stKey => $stLabel)
                            <option value="{{ $stKey }}">{{ $stLabel }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="sm:col-span-2">
                    <label for="spkg-summary" class="block text-[11.5px] font-semibold text-ink">Description <span class="text-[#c43d4b]">*</span></label>
                    <textarea id="spkg-summary" name="short_summary" rows="2" required maxlength="280" placeholder="Describe ceremonial choreography, repertoire, attire, and live wedding experience..."
                              class="mt-1 w-full rounded-lg border border-line bg-field px-3 py-2 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white"></textarea>
                </div>

                <div>
                    <label for="spkg-artistes" class="block text-[11.5px] font-semibold text-ink">Number of artistes <span class="text-[#c43d4b]">*</span></label>
                    <input id="spkg-artistes" name="artistes_count" type="number" min="1" max="200" value="5" required
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="spkg-crew" class="block text-[11.5px] font-semibold text-ink">Technical crew members</label>
                    <input id="spkg-crew" name="crew_count" type="number" min="0" max="100" value="1"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="spkg-duration-hours" class="block text-[11.5px] font-semibold text-ink">Duration (hours)</label>
                    <input id="spkg-duration-hours" name="duration_hours" type="number" min="0.5" max="48" step="0.5" placeholder="e.g. 4.0"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="spkg-duration-label" class="block text-[11.5px] font-semibold text-ink">Duration label</label>
                    <input id="spkg-duration-label" name="duration_label" type="text" maxlength="100" placeholder="e.g. 4.0 Hours Continuous"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div class="sm:col-span-2">
                    <label for="spkg-repertoire" class="block text-[11.5px] font-semibold text-ink">Performance type / repertoire</label>
                    <input id="spkg-repertoire" name="repertoire_type" type="text" maxlength="160" placeholder="e.g. Bossa, Pop & Soul Covers or Poruwa Nekath Rituals"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="spkg-price" class="block text-[11.5px] font-semibold text-ink">Package price (LKR) <span class="text-[#c43d4b]">*</span></label>
                    <input id="spkg-price" name="price" type="number" min="0" max="100000000" step="500" required placeholder="145000"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="spkg-overtime" class="block text-[11.5px] font-semibold text-ink">Overtime rate / hour (LKR)</label>
                    <input id="spkg-overtime" name="overtime_rate" type="number" min="0" max="100000000" step="500" placeholder="35000"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div class="sm:col-span-2">
                    <label for="spkg-equipment" class="block text-[11.5px] font-semibold text-ink">Included instruments, costumes &amp; equipment</label>
                    <textarea id="spkg-equipment" name="included_equipment_text" rows="2" maxlength="3000" placeholder="Separate items by comma or new line (e.g. 12x Regal Mul Anduma Costumes, Handcrafted Geta Bera Drums, 4x Shure Wireless Mics)"
                              class="mt-1 w-full rounded-lg border border-line bg-field px-3 py-2 text-[12px] text-ink outline-none focus:border-wine focus:bg-white"></textarea>
                </div>

                @if ($allActiveRoster->isNotEmpty())
                    <div class="sm:col-span-2">
                        <span class="block text-[11.5px] font-semibold text-ink">Assigned ensemble artistes &amp; crew (optional)</span>
                        <div class="mt-1.5 grid max-h-32 grid-cols-1 gap-1.5 overflow-y-auto rounded-lg border border-line bg-field p-2.5 sm:grid-cols-2">
                            @foreach ($allActiveRoster as $rm)
                                <label class="flex cursor-pointer items-center gap-2 text-[11.5px] text-ink">
                                    <input type="checkbox" name="roster_member_ids[]" value="{{ $rm->id }}" data-spkg-roster-cb class="size-3.5 accent-wine">
                                    <span class="truncate">{{ $rm->name }} <span class="text-muted">({{ $rm->primary_discipline }})</span></span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <label for="spkg-image" class="block text-[11.5px] font-semibold text-ink">Performance photograph (JPG, PNG, WebP &bull; max 5 MB)</label>
                    <input id="spkg-image" name="image" type="file" accept="image/jpeg,image/png,image/webp"
                           class="mt-1 block w-full cursor-pointer rounded-lg border border-line bg-white px-3 py-2 text-[12px] text-ink file:mr-3 file:rounded-md file:border-0 file:bg-chip file:px-3 file:py-1 file:text-[11px] file:font-semibold file:text-wine-dark">
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-line/70 pt-4">
                <x-ws.btn variant="outline" size="md" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="md" id="svcPkgFormSubmit">Save Package</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 2. VIEW PACKAGE DETAILS MODAL --}}
<div id="viewServicePackageModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="viewSpkgTitle">
    <div class="max-h-[90vh] w-full max-w-[600px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <div>
                <span id="viewSpkgCategory" class="text-[10.5px] font-bold uppercase tracking-wider text-wine"></span>
                <h3 id="viewSpkgTitle" class="font-serif text-[20px] font-semibold text-ink">Package Details</h3>
            </div>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink cursor-pointer" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>
        <div class="space-y-4 p-5 text-[12.5px]">
            <div class="aspect-[16/9] w-full overflow-hidden rounded-xl border border-line bg-bg-soft">
                <img id="viewSpkgImage" src="{{ asset(\App\Models\VendorPackage::FALLBACK_SERVICE_IMAGE) }}" alt="" class="size-full object-cover">
            </div>
            <div class="grid grid-cols-3 gap-2.5 rounded-xl border border-line/70 bg-bg-soft/60 p-3 text-center">
                <div><span class="block text-[10.5px] text-muted">Cast &amp; Crew</span><strong id="viewSpkgCast" class="text-[12.5px] text-ink"></strong></div>
                <div><span class="block text-[10.5px] text-muted">Duration</span><strong id="viewSpkgDuration" class="text-[12.5px] text-ink"></strong></div>
                <div><span class="block text-[10.5px] text-muted">Package Rate</span><strong id="viewSpkgPrice" class="font-serif text-[14px] text-wine-dark"></strong></div>
            </div>
            <p id="viewSpkgSummary" class="leading-relaxed text-muted"></p>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Included instruments, costumes &amp; equipment</p>
                <div id="viewSpkgGear" class="mt-1.5 flex flex-wrap gap-1.5"></div>
            </div>
            <div>
                <p class="text-[11px] font-semibold uppercase tracking-wide text-muted">Configured setlist / run-of-show cues</p>
                <ul id="viewSpkgSetlist" class="mt-1.5 space-y-1.5 text-[12px]"></ul>
            </div>
        </div>
        <div class="flex justify-end border-t border-line/70 bg-[#fcf7f5] px-5 py-3.5">
            <x-ws.btn variant="outline" size="sm" data-close-modal>Close</x-ws.btn>
        </div>
    </div>
</div>

{{-- 3. CONFIGURE SETLIST / RUN OF SHOW MODAL --}}
<div id="setlistModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="setlistModalTitle">
    <div class="max-h-[90vh] w-full max-w-[640px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <div>
                <span class="text-[10.5px] font-bold uppercase tracking-wider text-wine">Setlist &amp; Run of Show</span>
                <h3 id="setlistModalTitle" class="font-serif text-[20px] font-semibold text-ink">Configure Setlist</h3>
            </div>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink cursor-pointer" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>
        <form id="setlistForm" method="POST" action="" class="space-y-4 p-5 text-[12.5px]">
            @csrf
            @method('PATCH')
            <div class="flex items-center justify-between">
                <span class="text-[11.5px] font-semibold text-ink">Performance cues &amp; song sets</span>
                <button type="button" id="addSetlistRowBtn" class="text-[11.5px] font-semibold text-wine-dark hover:underline cursor-pointer">+ Add cue / song</button>
            </div>
            <div id="setlistRows" class="space-y-2.5"></div>
            <div class="flex justify-end gap-2 border-t border-line/70 pt-4">
                <x-ws.btn variant="outline" size="sm" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="sm" icon="check">Save Setlist</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 4. ARCHIVE / DELETE PACKAGE MODAL --}}
<div id="deleteServicePackageModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="delSpkgTitle">
    <div class="w-full max-w-[440px] overflow-hidden rounded-2xl border border-line bg-white shadow-2xl">
        <div class="border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="delSpkgTitle" class="font-serif text-[19px] font-semibold text-ink">Archive or delete package</h3>
        </div>
        <form id="deleteServicePackageForm" method="POST" action="" class="space-y-4 p-5 text-[12.5px]">
            @csrf
            @method('DELETE')
            <p class="text-muted">Choose how to remove <strong id="delSpkgName" class="text-ink"></strong>. Packages linked to historical events are archived automatically.</p>
            <div class="space-y-2">
                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line bg-bg-soft/50 p-3">
                    <input type="radio" name="mode" value="archive" checked class="mt-0.5 accent-wine">
                    <span><strong class="block text-ink">Archive package</strong><span class="text-[11.5px] text-muted">Hides from booking engine while retaining historical booking data.</span></span>
                </label>
                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-line bg-white p-3">
                    <input type="radio" name="mode" value="delete" class="mt-0.5 accent-wine">
                    <span><strong class="block text-[#b3262f]">Permanently delete</strong><span class="text-[11.5px] text-muted">Only deletes if no historical event bookings reference this package.</span></span>
                </label>
            </div>
            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="sm" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="sm">Confirm</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 5. ADD / EDIT ARTISTE & CREW ROSTER MEMBER MODAL --}}
<div id="rosterMemberModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="rosterModalTitle">
    <div class="max-h-[92vh] w-full max-w-[600px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-line/70 bg-bg-soft/95 px-5 py-4 backdrop-blur-xs">
            <h3 id="rosterModalTitle" class="font-serif text-[20px] font-semibold text-ink">Add Artiste to Roster</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink cursor-pointer" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <form id="rosterMemberForm" method="POST" action="{{ route('vendor.services.roster.store') }}" enctype="multipart/form-data" class="space-y-4 p-5 text-[12.5px]">
            @csrf
            <input type="hidden" name="_method" id="rosterFormMethod" value="POST">
            <input type="hidden" name="package_ids_present" value="1">

            <div class="grid grid-cols-1 gap-3.5 sm:grid-cols-2">
                <div>
                    <label for="rm-name" class="block text-[11.5px] font-semibold text-ink">Full name <span class="text-[#c43d4b]">*</span></label>
                    <input id="rm-name" name="name" type="text" required maxlength="140" placeholder="e.g. Master Chinthaka Wickramasinghe"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="rm-discipline" class="block text-[11.5px] font-semibold text-ink">Primary discipline / role <span class="text-[#c43d4b]">*</span></label>
                    <input id="rm-discipline" name="primary_discipline" type="text" required maxlength="160" placeholder="e.g. Lead Magul Bera Master & Choreographer"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="rm-type" class="block text-[11.5px] font-semibold text-ink">Roster type <span class="text-[#c43d4b]">*</span></label>
                    <select id="rm-type" name="member_type" required class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        @foreach ($memberTypes as $tKey => $tLabel)
                            <option value="{{ $tKey }}">{{ $tLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="rm-exp" class="block text-[11.5px] font-semibold text-ink">Experience (years) <span class="text-[#c43d4b]">*</span></label>
                    <input id="rm-exp" name="experience_years" type="number" min="0" max="80" value="5" required
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div class="sm:col-span-2">
                    <label for="rm-credentials" class="block text-[11.5px] font-semibold text-ink">Qualifications &amp; credentials</label>
                    <input id="rm-credentials" name="credentials" type="text" maxlength="255" placeholder="e.g. University of Visual & Performing Arts (UVPA) / Toastmasters DTM"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="rm-status" class="block text-[11.5px] font-semibold text-ink">Availability status <span class="text-[#c43d4b]">*</span></label>
                    <select id="rm-status" name="availability_status" required class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        @foreach ($availabilityStatuses as $aKey => $aLabel)
                            <option value="{{ $aKey }}">{{ $aLabel }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="rm-backup" class="block text-[11.5px] font-semibold text-ink">Designated backup performer</label>
                    <select id="rm-backup" name="default_backup_member_id" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        <option value="">None assigned yet</option>
                        @foreach ($allActiveRoster as $candidate)
                            <option value="{{ $candidate->id }}">{{ $candidate->name }} ({{ $candidate->availabilityLabel() }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="rm-phone" class="block text-[11.5px] font-semibold text-ink">Phone</label>
                    <input id="rm-phone" name="phone" type="text" maxlength="40" placeholder="+94 77 123 4567"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="rm-email" class="block text-[11.5px] font-semibold text-ink">Email</label>
                    <input id="rm-email" name="email" type="email" maxlength="160" placeholder="artiste@ensemble.lk"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                @if ($allActivePackages->isNotEmpty())
                    <div class="sm:col-span-2">
                        <span class="block text-[11.5px] font-semibold text-ink">Assign to performance packages</span>
                        <div class="mt-1.5 grid max-h-28 grid-cols-1 gap-1.5 overflow-y-auto rounded-lg border border-line bg-field p-2.5 sm:grid-cols-2">
                            @foreach ($allActivePackages as $pkgOpt)
                                <label class="flex cursor-pointer items-center gap-2 text-[11.5px] text-ink">
                                    <input type="checkbox" name="package_ids[]" value="{{ $pkgOpt->id }}" data-rm-pkg-cb class="size-3.5 accent-wine">
                                    <span class="truncate">{{ $pkgOpt->name }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endif
                <div class="sm:col-span-2">
                    <label for="rm-photo" class="block text-[11.5px] font-semibold text-ink">Profile photograph (JPG, PNG, WebP &bull; max 5 MB)</label>
                    <input id="rm-photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
                           class="mt-1 block w-full cursor-pointer rounded-lg border border-line bg-white px-3 py-2 text-[12px] text-ink file:mr-3 file:rounded-md file:border-0 file:bg-chip file:px-3 file:py-1 file:text-[11px] file:font-semibold file:text-wine-dark">
                </div>
            </div>

            <div class="flex justify-end gap-2 border-t border-line/70 pt-4">
                <x-ws.btn variant="outline" size="md" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="md" id="rosterFormSubmit">Save Artiste</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 6. VIEW ARTISTE SCHEDULE MODAL --}}
<div id="rosterScheduleModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="rsModalTitle">
    <div class="max-h-[88vh] w-full max-w-[540px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <div>
                <span id="rsModalDiscipline" class="text-[10.5px] font-bold uppercase tracking-wider text-wine"></span>
                <h3 id="rsModalTitle" class="font-serif text-[20px] font-semibold text-ink">Performer Schedule</h3>
            </div>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink cursor-pointer" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>
        <div class="space-y-3 p-5 text-[12.5px]">
            <p id="rsModalMeta" class="text-muted"></p>
            <div id="rsModalList" class="space-y-2"></div>
        </div>
        <div class="flex justify-end border-t border-line/70 bg-[#fcf7f5] px-5 py-3.5">
            <x-ws.btn variant="outline" size="sm" data-close-modal>Close</x-ws.btn>
        </div>
    </div>
</div>

{{-- 7. SCHEDULE EVENT ASSIGNMENT MODAL (WITH OVERLAP VALIDATION, OVERTIME & CALENDAR SYNC) --}}
<div id="eventAssignmentModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="evAssignTitle">
    <div class="max-h-[92vh] w-full max-w-[660px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-line/70 bg-bg-soft/95 px-5 py-4 backdrop-blur-xs">
            <h3 id="evAssignTitle" class="font-serif text-[20px] font-semibold text-ink">Assign Performers to Event</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink cursor-pointer" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>

        <form method="POST" action="{{ route('vendor.services.assignments.store') }}" class="space-y-4 p-5 text-[12.5px]">
            @csrf

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                @if ($vendorInquiries->isNotEmpty())
                    <div class="sm:col-span-2">
                        <label for="ev-inquiry" class="block text-[11.5px] font-semibold text-ink">Link to existing booking inquiry (optional)</label>
                        <select id="ev-inquiry" name="vendor_inquiry_id" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                            <option value="">Standalone event booking</option>
                            @foreach ($vendorInquiries as $inq)
                                <option value="{{ $inq->id }}">{{ $inq->reference_code ?: '#'.$inq->id }} — {{ $inq->couple_name }} ({{ $inq->wedding_date?->format('d M Y') ?? 'Flexible' }})</option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="sm:col-span-2">
                    <label for="ev-name" class="block text-[11.5px] font-semibold text-ink">Event name <span class="text-[#c43d4b]">*</span></label>
                    <input id="ev-name" name="event_name" type="text" required maxlength="160" placeholder="e.g. Heritance Nuwara Eliya Poruwa & Gala"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="ev-client" class="block text-[11.5px] font-semibold text-ink">Couple / client name</label>
                    <input id="ev-client" name="client_name" type="text" maxlength="140" placeholder="e.g. Dilini & Shehan"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="ev-venue" class="block text-[11.5px] font-semibold text-ink">Venue</label>
                    <input id="ev-venue" name="venue" type="text" maxlength="180" placeholder="e.g. Cinnamon Grand, Colombo"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="ev-package" class="block text-[11.5px] font-semibold text-ink">Service package</label>
                    <select id="ev-package" name="vendor_package_id" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                        <option value="">Custom engagement (no package)</option>
                        @foreach ($allActivePackages as $pkg)
                            <option value="{{ $pkg->id }}">{{ $pkg->name }} — LKR {{ number_format((float) $pkg->price) }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="ev-overtime" class="block text-[11.5px] font-semibold text-ink">Estimated overtime hours</label>
                    <input id="ev-overtime" name="overtime_hours" type="number" min="0" max="24" step="0.5" value="0"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div>
                    <label for="ev-date" class="block text-[11.5px] font-semibold text-ink">Event date <span class="text-[#c43d4b]">*</span></label>
                    <input id="ev-date" name="event_date" type="date" required value="{{ now()->addDays(7)->toDateString() }}"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="ev-start" class="block text-[11.5px] font-semibold text-ink">Start time *</label>
                        <input id="ev-start" name="start_time" type="time" required value="08:30"
                               class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-2.5 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    </div>
                    <div>
                        <label for="ev-end" class="block text-[11.5px] font-semibold text-ink">End time *</label>
                        <input id="ev-end" name="end_time" type="time" required value="12:30"
                               class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-2.5 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    </div>
                </div>

                <div>
                    <label for="ev-status" class="block text-[11.5px] font-semibold text-ink">Assignment status</label>
                    <select id="ev-status" name="status" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                        <option value="confirmed">Confirmed</option>
                        <option value="assigned">Assigned (Pending Confirmation)</option>
                        <option value="on_standby">On Standby</option>
                    </select>
                </div>

                <div class="flex items-end pb-2">
                    <label class="flex cursor-pointer items-center gap-2 text-[11.5px] font-medium text-ink">
                        <input type="checkbox" name="sync_calendar" value="1" checked class="size-4 accent-wine">
                        <span>Sync date block to Master Calendar when confirmed</span>
                    </label>
                </div>
            </div>

            {{-- Performers + Backup Selector Rows --}}
            <div>
                <div class="flex items-center justify-between">
                    <span class="text-[11.5px] font-semibold text-ink">Assigned artistes / crew &amp; backups <span class="text-[#c43d4b]">*</span></span>
                    <button type="button" id="addEventPerformerRowBtn" class="text-[11.5px] font-semibold text-wine-dark hover:underline cursor-pointer">+ Add performer</button>
                </div>
                <div id="eventPerformerRows" class="mt-2 space-y-2">
                    <div class="grid grid-cols-1 gap-2 rounded-lg border border-line/80 bg-bg-soft/45 p-2.5 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto]" data-ev-perf-row>
                        <select name="performers[0][member_id]" required class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink outline-none focus:border-wine">
                            <option value="">Select lead artiste / crew...</option>
                            @foreach ($allActiveRoster as $rm)
                                <option value="{{ $rm->id }}">{{ $rm->name }} ({{ $rm->availabilityLabel() }})</option>
                            @endforeach
                        </select>
                        <select name="performers[0][backup_member_id]" class="h-9 w-full rounded-lg border border-line bg-white px-2.5 text-[12px] text-ink outline-none focus:border-wine">
                            <option value="">Designated backup (optional)...</option>
                            @foreach ($allActiveRoster as $rm)
                                <option value="{{ $rm->id }}">{{ $rm->name }} ({{ $rm->availabilityLabel() }})</option>
                            @endforeach
                        </select>
                        <button type="button" data-remove-ev-row class="inline-flex size-9 items-center justify-center rounded-lg border border-line bg-white text-muted hover:text-[#b3262f] cursor-pointer" aria-label="Remove performer row">
                            <x-ws.icon name="x" :size="14" />
                        </button>
                    </div>
                </div>
                <p class="mt-1.5 text-[11px] text-muted">Server-side validation prevents overlapping bookings and unavailable backups.</p>
            </div>

            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="md" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="md" :disabled="$allActiveRoster->isEmpty()">Confirm Assignment</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 8. REPLACE PERFORMER WITH VERIFIED BACKUP MODAL --}}
<div id="replacePerformerModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="replacePerfTitle">
    <div class="w-full max-w-[480px] overflow-hidden rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="replacePerfTitle" class="font-serif text-[19px] font-semibold text-ink">Replace Performer with Standby Backup</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink cursor-pointer" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>
        <form id="replacePerformerForm" method="POST" action="" class="space-y-4 p-5 text-[12.5px]">
            @csrf
            <p id="replacePerfMeta" class="rounded-lg border border-line/80 bg-bg-soft/60 px-3 py-2 text-[12px] text-ink"></p>
            <div>
                <label for="replace-member-select" class="block text-[11.5px] font-semibold text-ink">Select available backup performer <span class="text-[#c43d4b]">*</span></label>
                <select id="replace-member-select" name="replacement_member_id" required class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    <option value="">Choose replacement performer...</option>
                    @foreach ($allActiveRoster as $rm)
                        <option value="{{ $rm->id }}">{{ $rm->name }} — {{ $rm->primary_discipline }} ({{ $rm->availabilityLabel() }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="replace-reason" class="block text-[11.5px] font-semibold text-ink">Replacement reason <span class="text-[#c43d4b]">*</span></label>
                <input id="replace-reason" name="replacement_reason" type="text" required maxlength="255" placeholder="e.g. Medical leave — standby performer confirmed"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="sm" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="sm" icon="check">Confirm Replacement</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 9. STAGE & GREEN ROOM TECHNICAL REQUIREMENTS MODAL --}}
<div id="techReqModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="techReqTitle">
    <div class="max-h-[90vh] w-full max-w-[580px] overflow-y-auto rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <div>
                <span class="text-[10.5px] font-bold uppercase tracking-wider text-wine">{{ $techScopeLabel }}</span>
                <h3 id="techReqTitle" class="font-serif text-[20px] font-semibold text-ink">Stage &amp; Green Room Specifications</h3>
            </div>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink cursor-pointer" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>
        <form method="POST" action="{{ route('vendor.services.technical.save') }}" class="space-y-3.5 p-5 text-[12.5px]">
            @csrf
            @method('PUT')
            <input type="hidden" name="tech_scope" value="{{ $techScope }}">
            <div>
                <label for="tr-stage" class="block text-[11.5px] font-semibold text-ink">Stage dimensions</label>
                <input id="tr-stage" name="stage_dimensions" type="text" maxlength="255" value="{{ $technicalRequirement?->stage_dimensions }}" placeholder="e.g. Minimum 16ft wide x 12ft depth, 1.5ft elevation with black skirting"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div>
                <label for="tr-power" class="block text-[11.5px] font-semibold text-ink">Electrical power requirements</label>
                <input id="tr-power" name="power_requirements" type="text" maxlength="255" value="{{ $technicalRequirement?->power_requirements }}" placeholder="e.g. 3x isolated 13A outlets (phase-isolated from kitchen/chillers)"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div>
                <label for="tr-dressing" class="block text-[11.5px] font-semibold text-ink">Dressing room requirements</label>
                <input id="tr-dressing" name="dressing_room_requirements" type="text" maxlength="255" value="{{ $technicalRequirement?->dressing_room_requirements }}" placeholder="e.g. Lockable changing room with full-length mirrors & garment racks"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div>
                <label for="tr-green" class="block text-[11.5px] font-semibold text-ink">Green room facilities</label>
                <input id="tr-green" name="green_room_facilities" type="text" maxlength="255" value="{{ $technicalRequirement?->green_room_facilities }}" placeholder="e.g. Air-conditioned private room for 12 artistes with seating"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div>
                <label for="tr-hosp" class="block text-[11.5px] font-semibold text-ink">Hospitality requirements</label>
                <input id="tr-hosp" name="hospitality_requirements" type="text" maxlength="255" value="{{ $technicalRequirement?->hospitality_requirements }}" placeholder="e.g. Bottled water, Ceylon tea, light refreshments prior to soundcheck"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div>
                <label for="tr-approval" class="block text-[11.5px] font-semibold text-ink">Venue approval / confirmation status</label>
                <select id="tr-approval" name="venue_approval_status" class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                    @foreach ($approvalStatuses as $apKey => $apLabel)
                        <option value="{{ $apKey }}" @selected(($technicalRequirement?->venue_approval_status ?? 'pending') === $apKey)>{{ $apLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="sm" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="sm" icon="check">Save Specifications</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 10. ADD / EDIT AUDIO CHANNEL MODAL --}}
<div id="audioChannelModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="audioChModalTitle">
    <div class="w-full max-w-[500px] overflow-hidden rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="audioChModalTitle" class="font-serif text-[19px] font-semibold text-ink">Add Audio Patch / RF Channel</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink cursor-pointer" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>
        <form id="audioChannelForm" method="POST" action="{{ route('vendor.services.audio.store') }}" class="space-y-3.5 p-5 text-[12.5px]">
            @csrf
            <input type="hidden" name="_method" id="audioChMethod" value="POST">
            <input type="hidden" name="tech_scope" value="{{ $techScope }}">
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label for="ac-num" class="block text-[11.5px] font-semibold text-ink">Channel # *</label>
                    <input id="ac-num" name="channel_number" type="number" min="1" max="128" value="{{ ($audioChannels->max('channel_number') ?? 0) + 1 }}" required
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div class="col-span-2">
                    <label for="ac-source" class="block text-[11.5px] font-semibold text-ink">Instrument / source *</label>
                    <input id="ac-source" name="instrument_source" type="text" required maxlength="140" placeholder="e.g. Geta Bera (Lead Acoustic)"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
            </div>
            <div>
                <label for="ac-mic" class="block text-[11.5px] font-semibold text-ink">Microphone / DI requirement *</label>
                <input id="ac-mic" name="microphone_requirement" type="text" required maxlength="160" placeholder="e.g. Shure Beta 98A Clip / Radial DI"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label for="ac-rf" class="block text-[11.5px] font-semibold text-ink">Wireless RF band / channel</label>
                    <input id="ac-rf" name="wireless_rf_details" type="text" maxlength="160" placeholder="e.g. Sennheiser EW-D 520MHz"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="ac-mon" class="block text-[11.5px] font-semibold text-ink">Monitor / IEM mix</label>
                    <input id="ac-mon" name="monitor_mix" type="text" maxlength="140" placeholder="e.g. Aux 1 Stereo IEM"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
            </div>
            <div>
                <label for="ac-notes" class="block text-[11.5px] font-semibold text-ink">Technical notes</label>
                <input id="ac-notes" name="technical_notes" type="text" maxlength="255" placeholder="e.g. Keep 6ft clearance from oil lamp"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="sm" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="sm" id="audioChSubmit">Save Channel</x-ws.btn>
            </div>
        </form>
    </div>
</div>

{{-- 11. ADD / EDIT PORUWA & NEKATH SCHEDULE CUE MODAL --}}
<div id="scheduleCueModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-black/45 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="schedCueModalTitle">
    <div class="w-full max-w-[500px] overflow-hidden rounded-2xl border border-line bg-white shadow-2xl">
        <div class="flex items-center justify-between border-b border-line/70 bg-bg-soft/75 px-5 py-4">
            <h3 id="schedCueModalTitle" class="font-serif text-[19px] font-semibold text-ink">Add Poruwa &amp; Nekath Cue</h3>
            <button type="button" data-close-modal class="rounded-lg p-1.5 text-muted hover:bg-white hover:text-ink cursor-pointer" aria-label="Close modal">
                <x-ws.icon name="x" :size="16" />
            </button>
        </div>
        <form id="scheduleCueForm" method="POST" action="{{ route('vendor.services.schedules.store') }}" class="space-y-3.5 p-5 text-[12.5px]">
            @csrf
            <input type="hidden" name="_method" id="schedCueMethod" value="POST">
            <input type="hidden" name="tech_scope" value="{{ $techScope }}">
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label for="sc-timing" class="block text-[11.5px] font-semibold text-ink">Timing / Nekath offset *</label>
                    <input id="sc-timing" name="timing_label" type="text" required maxlength="60" placeholder="e.g. T-15m or 09:14 AM"
                           class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
                </div>
                <div>
                    <label for="sc-cat" class="block text-[11.5px] font-semibold text-ink">Ceremony stage *</label>
                    <select id="sc-cat" name="cue_category" required class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12px] text-ink outline-none focus:border-wine focus:bg-white">
                        @foreach ($cueCategories as $catK => $catV)
                            <option value="{{ $catK }}">{{ $catV }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label for="sc-title" class="block text-[11.5px] font-semibold text-ink">Cue title *</label>
                <input id="sc-title" name="cue_title" type="text" required maxlength="160" placeholder="e.g. First Hakgediya Call & Drum Crescendo"
                       class="mt-1 h-10 w-full rounded-lg border border-line bg-field px-3 text-[12.5px] text-ink outline-none focus:border-wine focus:bg-white">
            </div>
            <div>
                <label for="sc-instr" class="block text-[11.5px] font-semibold text-ink">Coordination instructions</label>
                <textarea id="sc-instr" name="instructions" rows="2" maxlength="1500" placeholder="e.g. Magul Bera ensemble positioned at Poruwa entrance; Jayamangala Gatha begins right after step-up."
                          class="mt-1 w-full rounded-lg border border-line bg-field px-3 py-2 text-[12px] text-ink outline-none focus:border-wine focus:bg-white"></textarea>
            </div>
            <div class="flex justify-end gap-2 border-t border-line/70 pt-3.5">
                <x-ws.btn variant="outline" size="sm" data-close-modal>Cancel</x-ws.btn>
                <x-ws.btn type="submit" variant="primary" size="sm" id="schedCueSubmit">Save Cue</x-ws.btn>
            </div>
        </form>
    </div>
</div>
