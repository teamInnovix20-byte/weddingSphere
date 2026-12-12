<footer class="bg-white pb-8 pt-10">
    <div class="ws-container">
        <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-[1.25fr_1fr_1fr_1fr]">
            <div>
                <a href="{{ route('home') }}" class="inline-block transition duration-200 hover:opacity-80" aria-label="WeddingSphere home">
                    <img src="{{ asset('images/logo.png') }}" alt="WeddingSphere" class="h-9 w-auto">
                </a>
                <p class="mt-3 max-w-[260px] text-[12px] leading-relaxed text-muted">
                    Sri Lanka's curated wedding vendor &amp; venue directory. Helping couples discover and compare trusted local professionals with ease.
                </p>
                <div class="mt-3.5 flex flex-wrap gap-2">
                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-[#f4eae8] px-2.5 py-1 text-[10px] font-bold leading-none text-wine-dark">
                        <x-icon name="shield-check" :size="11" /> Verified Vendors
                    </span>
                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full bg-[#fde7a8] px-2.5 py-1 text-[10px] font-bold leading-none text-[#6b4c0a]">
                        <x-icon name="award" :size="11" /> Islandwide Curated
                    </span>
                </div>
            </div>

            <div>
                <h4 class="mb-3.5 text-[11px] font-bold uppercase tracking-[.06em] text-wine-dark">Planning Tools</h4>
                <a href="{{ route('vendors.explore') }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Vendor Matrix Comparison</a>
                <a href="{{ route('vendors.explore') }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Saved Shortlists &amp; Quotes</a>
                <a href="{{ route('workspace.budget') }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">LKR Budget Calculator</a>
                <a href="{{ route('workspace.guests') }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Seating &amp; RSVP Suite</a>
                <a href="{{ route('workspace.overview') }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Day-of Poruwa Schedule</a>
            </div>

            <div>
                <h4 class="mb-3.5 text-[11px] font-bold uppercase tracking-[.06em] text-wine-dark">Key Categories</h4>
                <a href="{{ route('vendors.explore', ['category' => 'wedding-halls']) }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Heritage &amp; Beach Venues</a>
                <a href="{{ route('vendors.explore', ['category' => 'photography']) }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Photography &amp; Cinema</a>
                <a href="{{ route('vendors.explore', ['category' => 'bridal-dressing']) }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Kandyan &amp; Western Bridal</a>
                <a href="{{ route('vendors.explore', ['category' => 'poruwa-suppliers']) }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Floral &amp; Poruwa Stylists</a>
                <a href="{{ route('vendors.explore', ['category' => 'music-bands']) }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Live Bands &amp; Traditional Drummers</a>
            </div>

            <div>
                <h4 class="mb-3.5 text-[11px] font-bold uppercase tracking-[.06em] text-wine-dark">For Vendors &amp; Partners</h4>
                <a href="{{ route('vendor.register') }}" class="mb-2.5 block text-[12px] font-semibold leading-snug text-wine-dark transition hover:translate-x-1 hover:text-wine">Apply as a Verified Vendor</a>
                <a href="{{ route('login') }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Vendor Hub Login</a>
                <a href="{{ route('vendors.explore') }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Featured Placements</a>
                <a href="{{ route('workspace.messages') }}" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Bridal Concierge Support</a>
                <a href="{{ route('home') }}#how-it-works" class="mb-2.5 block text-[12px] leading-snug text-muted transition hover:translate-x-1 hover:text-wine">Frequently Asked Questions</a>
            </div>
        </div>

        <div class="mt-10 flex flex-col gap-3 rounded-xl bg-[#f8f6f1] px-4 py-3.5 text-[10.5px] text-muted lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                <strong class="font-semibold text-ink">Sri Lanka Destinations Covered:</strong>
                <a href="{{ route('vendors.explore', ['location' => 'colombo']) }}" class="inline-flex items-center gap-4 transition hover:text-wine">
                    Colombo &amp; Suburbs <span class="hidden size-[3px] rounded-full bg-muted-2 sm:inline-block"></span>
                </a>
                <a href="{{ route('vendors.explore', ['location' => 'galle']) }}" class="inline-flex items-center gap-4 transition hover:text-wine">
                    Bentota &amp; Galle Coast <span class="hidden size-[3px] rounded-full bg-muted-2 sm:inline-block"></span>
                </a>
                <a href="{{ route('vendors.explore', ['location' => 'kandy']) }}" class="inline-flex items-center gap-4 transition hover:text-wine">
                    Kandy &amp; Cultural Triangle <span class="hidden size-[3px] rounded-full bg-muted-2 sm:inline-block"></span>
                </a>
                <a href="{{ route('vendors.explore', ['location' => 'nuwara-eliya']) }}" class="inline-flex items-center gap-4 transition hover:text-wine">
                    Nuwara Eliya Tea Country <span class="hidden size-[3px] rounded-full bg-muted-2 sm:inline-block"></span>
                </a>
                <a href="{{ route('vendors.explore', ['location' => 'galle']) }}" class="inline-flex items-center gap-4 transition hover:text-wine">
                    Tangalle &amp; Mirissa
                </a>
            </div>
            <div class="flex gap-5 font-semibold">
                <a href="#" class="transition hover:text-wine">Privacy Policy</a>
                <a href="#" class="transition hover:text-wine">Terms of Service</a>
                <a href="#" class="transition hover:text-wine">Editorial Standards</a>
            </div>
        </div>

        <p class="mt-6 text-center text-[10.5px] text-muted">&copy; 2026 WeddingSphere (Pvt) Ltd. Engineered with bridal elegance for celebratory moments across Sri Lanka.</p>
    </div>
</footer>
