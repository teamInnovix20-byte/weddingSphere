{{--
    Message composer shared by threads and new-chat drafts.
    Variables: $action, $portal, $hiddenFields (optional).
--}}
@php
    $hiddenFields = $hiddenFields ?? [];
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="border-t border-line/70 bg-white p-3" data-chat-form novalidate>
    @csrf
    @foreach ($hiddenFields as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach

    <div data-chat-attachment-chips class="mb-2 hidden flex-wrap gap-1.5"></div>
    @php
        $formError = $errors->first();
    @endphp
    <p data-chat-form-error class="mb-2 text-[11px] font-medium text-[#b3302f] {{ $formError ? '' : 'hidden' }}">{{ $formError }}</p>

    <div class="flex items-end gap-2">
        <label class="flex size-9 shrink-0 cursor-pointer items-center justify-center rounded-xl border border-line bg-white text-muted transition hover:border-wine/30 hover:bg-chip hover:text-wine"
               title="Attach files (JPG, PNG, WebP or PDF, up to 3, 10 MB each)">
            <input type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="sr-only" data-chat-file-input>
            <x-ws.icon name="paperclip" :size="16" />
        </label>

        <textarea name="body" rows="1" maxlength="4000" data-chat-body placeholder="Write a message..."
                  class="max-h-28 min-h-[38px] flex-1 resize-none rounded-xl border border-line bg-field px-3 py-2 text-[12px] leading-relaxed text-ink outline-none transition placeholder:text-muted-2 focus:border-wine focus:bg-white focus:ring-[3px] focus:ring-wine/10">{{ old('body') }}</textarea>

        <button type="submit" data-chat-submit
                class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-wine text-white transition hover:bg-wine-hover focus:outline-none focus-visible:ring-2 focus-visible:ring-wine/40 disabled:cursor-not-allowed disabled:opacity-60"
                title="Send message" aria-label="Send message">
            <x-ws.icon name="send" :size="16" />
        </button>
    </div>
    <p class="mt-1.5 text-[9.5px] text-muted-2">JPG, PNG, WebP or PDF &bull; up to 3 files &bull; 10 MB each</p>
</form>
