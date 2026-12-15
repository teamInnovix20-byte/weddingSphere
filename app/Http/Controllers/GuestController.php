<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGuestPartyRequest;
use App\Http\Requests\UpdateGuestPartyRequest;
use App\Models\Guest;
use App\Models\GuestParty;
use App\Models\GuestTable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GuestController extends Controller
{
    /**
     * Guest list, household manifest and seating matrix.
     */
    public function index(Request $request): View|RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()
                ->route('workspace.weddings')
                ->with('status', 'Create a wedding before managing guests.');
        }

        $filters = $this->resolveFilters($request);

        $partyQuery = $this->filteredParties($wedding->id, $filters)
            ->with(['guests' => fn ($query) => $query
                ->with('table')
                ->orderBy('sort_order')
                ->orderBy('id')])
            ->withCount([
                'guests',
                'guests as attending_count' => fn (Builder $query) => $query->where('rsvp_status', 'attending'),
                'guests as declined_count' => fn (Builder $query) => $query->where('rsvp_status', 'declined'),
                'guests as pending_count' => fn (Builder $query) => $query->where('rsvp_status', 'pending'),
            ]);

        $this->applySort($partyQuery, (string) $request->query('sort', 'name'));

        $parties = $partyQuery->paginate(15)->withQueryString();

        $households = $this->filteredParties($wedding->id, $filters)
            ->with(['guests' => fn ($query) => $query->with('table')->orderBy('sort_order')->orderBy('id')])
            ->orderBy('display_name')
            ->get();

        $tables = $wedding->guestTables()
            ->with(['guests' => fn ($query) => $query->orderBy('sort_order')->orderBy('id')])
            ->withCount('guests')
            ->orderBy('sort_order')
            ->orderBy('number')
            ->get();

        $unseatedCount = $wedding->guests()->whereNull('guest_table_id')->count();

        $unseatedGuests = $wedding->guests()
            ->whereNull('guest_table_id')
            ->with('guestParty')
            ->orderBy('name')
            ->limit(8)
            ->get();

        $stats = $this->buildStats($wedding->id, (int) $wedding->guest_count_target);

        $tablesJson = $tables->map(fn (GuestTable $table) => [
            'id' => $table->id,
            'number' => $table->number,
            'name' => $table->name,
            'capacity' => $table->capacity,
            'zone' => $table->zone,
            'sightline_note' => $table->sightline_note,
            'sort_order' => $table->sort_order,
        ])->values()->all();

        $partiesJson = $parties->getCollection()->map(fn (GuestParty $party) => [
            'id' => $party->id,
            'display_name' => $party->display_name,
            'side' => $party->side,
            'is_vip' => (bool) $party->is_vip,
            'ceremonies' => $party->ceremonies,
            'primary_email' => $party->primary_email,
            'primary_phone' => $party->primary_phone,
            'mailing_address' => $party->mailing_address,
            'plus_one_allowed' => (bool) $party->plus_one_allowed,
            'invitation_channel' => $party->invitation_channel,
            'rsvp_deadline' => $party->rsvp_deadline?->format('Y-m-d'),
            'notes' => $party->notes,
            'guests' => $party->guests->map(fn (Guest $guest) => [
                'id' => $guest->id,
                'name' => $guest->name,
                'role' => $guest->role,
                'age_group' => $guest->age_group,
                'is_primary_contact' => (bool) $guest->is_primary_contact,
                'is_plus_one' => (bool) $guest->is_plus_one,
                'rsvp_status' => $guest->rsvp_status,
                'dietary_requirements' => $guest->dietary_requirements ?? [],
                'dietary_notes' => $guest->dietary_notes,
                'accessibility_needs' => $guest->accessibility_needs,
                'transport_preference' => $guest->transport_preference,
                'wishes' => $guest->wishes,
                'guest_table_id' => $guest->guest_table_id,
            ])->values()->all(),
        ])->values()->all();

        return view('dashboard', [
            'wedding' => $wedding,
            'parties' => $parties,
            'households' => $households,
            'tables' => $tables,
            'unseatedCount' => $unseatedCount,
            'unseatedGuests' => $unseatedGuests,
            'stats' => $stats,
            'filters' => $filters,
            'partiesJson' => $partiesJson,
            'tablesJson' => $tablesJson,
            'sides' => GuestParty::SIDES,
            'ceremonies' => GuestParty::CEREMONIES,
            'rsvpStatuses' => Guest::RSVP_STATUSES,
            'dietaryOptions' => Guest::DIETARY_OPTIONS,
            'guestRoles' => Guest::ROLES,
            'ageGroups' => Guest::AGE_GROUPS,
            'transportOptions' => Guest::TRANSPORT_OPTIONS,
            'dispatchStatuses' => GuestParty::DISPATCH_STATUSES,
        ]);
    }

    /**
     * Create a household invitation together with its members.
     */
    public function store(StoreGuestPartyRequest $request): RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        $validated = $request->validated();
        $members = $validated['guests'];
        unset($validated['guests']);

        $party = DB::transaction(function () use ($wedding, $validated, $members) {
            $party = $wedding->guestParties()->create($validated);

            $this->syncGuests($party, $members);

            return $party;
        });

        return redirect()
            ->route('workspace.guests')
            ->with('status', "Invitation for {$party->display_name} created with ".count($members).' guest(s).');
    }

    /**
     * Update a household and reconcile its member list.
     */
    public function update(UpdateGuestPartyRequest $request, GuestParty $party): RedirectResponse
    {
        $this->authorize('update', $party);

        $validated = $request->validated();
        $members = $validated['guests'];
        unset($validated['guests']);

        DB::transaction(function () use ($party, $validated, $members) {
            $party->update($validated);
            $this->syncGuests($party, $members, removeMissing: true);
        });

        return redirect()
            ->route('workspace.guests')
            ->with('status', "{$party->display_name} updated.");
    }

    /**
     * Remove a household and all of its guests.
     */
    public function destroy(GuestParty $party): RedirectResponse
    {
        $this->authorize('delete', $party);

        $name = $party->display_name;
        $party->delete();

        return redirect()
            ->route('workspace.guests')
            ->with('status', "{$name} removed from the guest list.");
    }

    /**
     * Bulk-mark every selected household as attending.
     */
    public function bulkAttending(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'party_ids' => ['required', 'array', 'min:1'],
            'party_ids.*' => ['integer', Rule::exists('guest_parties', 'id')->where('wedding_id', $this->activeWedding()?->id)],
        ]);

        $updated = Guest::whereIn('guest_party_id', $validated['party_ids'])
            ->update([
                'rsvp_status' => 'attending',
                'responded_at' => now(),
                'updated_at' => now(),
            ]);

        return back()->with('status', "{$updated} guest(s) marked as attending.");
    }

    /**
     * Bulk-assign (or clear) a seating table for the selected households.
     */
    public function bulkAssignTable(Request $request): RedirectResponse
    {
        $wedding = $this->activeWedding();

        $validated = $request->validate([
            'party_ids' => ['required', 'array', 'min:1'],
            'party_ids.*' => ['integer', Rule::exists('guest_parties', 'id')->where('wedding_id', $wedding?->id)],
            'guest_table_id' => [
                'nullable',
                'integer',
                Rule::exists('guest_tables', 'id')->where('wedding_id', $wedding?->id),
            ],
        ]);

        $partyIds = $validated['party_ids'];
        $table = isset($validated['guest_table_id'])
            ? $wedding?->guestTables()->find($validated['guest_table_id'])
            : null;

        if ($table) {
            $alreadySeated = $table->guests()->whereNotIn('guest_party_id', $partyIds)->count();
            $incoming = Guest::whereIn('guest_party_id', $partyIds)->count();

            if ($alreadySeated + $incoming > $table->capacity) {
                return back()->withErrors([
                    'guest_table_id' => "{$table->displayLabel()} only has {$table->remainingSeats()} seat(s) free.",
                ]);
            }
        }

        $updated = Guest::whereIn('guest_party_id', $partyIds)
            ->update([
                'guest_table_id' => $table?->id,
                'updated_at' => now(),
            ]);

        return back()->with(
            'status',
            $table
                ? "{$updated} guest(s) seated at {$table->displayLabel()}."
                : "{$updated} guest(s) moved back to the unseated list."
        );
    }

    /**
     * Bulk re-dispatch the digital invitation (telemetry only until a mailer is wired).
     */
    public function bulkResend(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'party_ids' => ['required', 'array', 'min:1'],
            'party_ids.*' => ['integer', Rule::exists('guest_parties', 'id')->where('wedding_id', $this->activeWedding()?->id)],
        ]);

        $updated = GuestParty::whereIn('id', $validated['party_ids'])
            ->update([
                'dispatch_status' => 'sent',
                'sent_at' => now(),
                'bounce_type' => null,
                'bounce_reason' => null,
                'updated_at' => now(),
            ]);

        return back()->with('status', "{$updated} digital invitation(s) re-dispatched.");
    }

    /**
     * Re-send a single invitation.
     */
    public function resend(GuestParty $party): RedirectResponse
    {
        $this->authorize('update', $party);

        $party->update([
            'dispatch_status' => 'sent',
            'sent_at' => now(),
            'bounce_type' => null,
            'bounce_reason' => null,
        ]);

        return back()->with('status', "Invitation re-sent to {$party->display_name}.");
    }

    /**
     * Invitation dispatch & delivery monitor.
     */
    public function dispatch(Request $request): View|RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        $status = $request->query('status', 'all');
        $allowed = ['all', 'delivered', 'opened', 'bounced', 'drafts', 'sent'];

        if (! in_array($status, $allowed, true)) {
            $status = 'all';
        }

        $query = $wedding->guestParties()
            ->with(['guests' => fn ($q) => $q->orderBy('sort_order')->orderBy('id')])
            ->withCount('guests');

        match ($status) {
            'delivered' => $query->whereIn('dispatch_status', ['delivered', 'opened']),
            'opened' => $query->where(fn (Builder $q) => $q->where('opened_count', '>', 0)->orWhere('dispatch_status', 'opened')),
            'bounced' => $query->where('dispatch_status', 'bounced'),
            'drafts' => $query->where('dispatch_status', 'draft'),
            'sent' => $query->where('dispatch_status', 'sent'),
            default => null,
        };

        $parties = $query->orderByDesc('sent_at')->orderBy('display_name')->paginate(20)->withQueryString();

        $stats = $this->buildStats($wedding->id, (int) $wedding->guest_count_target);

        $statusCounts = [
            'all' => $wedding->guestParties()->count(),
            'delivered' => $wedding->guestParties()->whereIn('dispatch_status', ['delivered', 'opened'])->count(),
            'opened' => $wedding->guestParties()->where(fn (Builder $q) => $q->where('opened_count', '>', 0)->orWhere('dispatch_status', 'opened'))->count(),
            'bounced' => $wedding->guestParties()->where('dispatch_status', 'bounced')->count(),
            'drafts' => $wedding->guestParties()->where('dispatch_status', 'draft')->count(),
            'sent' => $wedding->guestParties()->where('dispatch_status', 'sent')->count(),
        ];

        return view('workspace.guests.dispatch', [
            'wedding' => $wedding,
            'parties' => $parties,
            'stats' => $stats,
            'status' => $status,
            'statusCounts' => $statusCounts,
        ]);
    }

    /**
     * Import households and guests from a CSV upload.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:4096'],
        ]);

        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        /** @var UploadedFile $file */
        $file = $request->file('csv');
        $handle = fopen($file->getRealPath(), 'r');

        if ($handle === false) {
            return back()->withErrors(['csv' => 'The uploaded file could not be read.']);
        }

        $header = fgetcsv($handle);
        $header = array_map(fn ($column) => Str::snake(trim((string) $column)), $header ?: []);

        $required = ['party', 'guest_name'];
        $missing = array_diff($required, $header);

        if ($missing !== []) {
            fclose($handle);

            return back()->withErrors([
                'csv' => 'CSV is missing required column(s): '.implode(', ', $missing).'.',
            ]);
        }

        $tablesByNumber = $wedding->guestTables()->pluck('id', 'number');
        $rows = [];
        $skipped = 0;

        while (($line = fgetcsv($handle)) !== false) {
            if ($line === [null] || $line === []) {
                continue;
            }

            $row = array_combine($header, array_pad($line, count($header), null));

            if (! $row || blank($row['party']) || blank($row['guest_name'])) {
                $skipped++;

                continue;
            }

            $partyName = trim((string) $row['party']);
            $rows[$partyName][] = $row;
        }

        fclose($handle);

        if ($rows === []) {
            return back()->withErrors(['csv' => 'No valid rows were found in the CSV.']);
        }

        $createdParties = 0;
        $createdGuests = 0;

        DB::transaction(function () use ($rows, $wedding, $tablesByNumber, &$createdParties, &$createdGuests) {
            foreach ($rows as $partyName => $partyRows) {
                $first = $partyRows[0];

                $party = $wedding->guestParties()->firstOrNew(['display_name' => $partyName]);
                $party->fill([
                    'side' => in_array(mb_strtolower((string) ($first['side'] ?? 'bride')), ['bride', 'groom'], true)
                        ? mb_strtolower((string) $first['side'])
                        : 'bride',
                    'is_vip' => $this->truthy($first['vip'] ?? false),
                    'ceremonies' => in_array(($first['ceremonies'] ?? 'both'), ['both', 'poruwa', 'gala'], true)
                        ? $first['ceremonies']
                        : 'both',
                    'primary_email' => filled($first['email'] ?? null) ? trim((string) $first['email']) : null,
                    'primary_phone' => filled($first['phone'] ?? null) ? trim((string) $first['phone']) : null,
                    'mailing_address' => filled($first['address'] ?? null) ? trim((string) $first['address']) : null,
                ]);
                $party->save();
                $createdParties++;

                foreach ($partyRows as $index => $row) {
                    $tags = collect(explode('|', (string) ($row['dietary'] ?? '')))
                        ->map(fn ($tag) => Str::snake(trim($tag)))
                        ->filter(fn ($tag) => array_key_exists($tag, Guest::DIETARY_OPTIONS))
                        ->values()
                        ->all();

                    $tableNumber = trim((string) ($row['table'] ?? ''));
                    $tableId = $tableNumber !== '' ? ($tablesByNumber[$tableNumber] ?? null) : null;

                    $party->guests()->create([
                        'wedding_id' => $wedding->id,
                        'guest_table_id' => $tableId,
                        'name' => trim((string) $row['guest_name']),
                        'role' => array_key_exists(Str::snake((string) ($row['role'] ?? 'primary')), Guest::ROLES)
                            ? Str::snake((string) $row['role'])
                            : 'primary',
                        'age_group' => Str::snake((string) ($row['age_group'] ?? 'adult')) === 'child' ? 'child' : 'adult',
                        'rsvp_status' => array_key_exists(Str::snake((string) ($row['rsvp_status'] ?? 'pending')), Guest::RSVP_STATUSES)
                            ? Str::snake((string) $row['rsvp_status'])
                            : 'pending',
                        'dietary_requirements' => $tags === [] ? null : $tags,
                        'sort_order' => $index,
                    ]);

                    $createdGuests++;
                }
            }
        });

        $message = "Imported {$createdGuests} guest(s) across {$createdParties} household(s).";

        if ($skipped > 0) {
            $message .= " {$skipped} row(s) skipped.";
        }

        return redirect()->route('workspace.guests')->with('status', $message);
    }

    /**
     * Export the currently filtered guest list as CSV.
     */
    public function export(Request $request): StreamedResponse
    {
        $wedding = $this->activeWedding();
        abort_unless($wedding, 403);

        $filters = $this->resolveFilters($request);

        $parties = $this->filteredParties($wedding->id, $filters)
            ->with(['guests' => fn ($query) => $query->with('table')->orderBy('sort_order')->orderBy('id')])
            ->orderBy('display_name')
            ->get();

        $filename = 'wedding-guests-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($parties) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'party', 'side', 'vip', 'ceremonies', 'email', 'phone', 'address',
                'guest_name', 'role', 'age_group', 'rsvp_status', 'dietary', 'table',
            ]);

            foreach ($parties as $party) {
                $table = $party->allocatedTable();

                foreach ($party->guests as $guest) {
                    fputcsv($handle, [
                        $party->display_name,
                        $party->side,
                        $party->is_vip ? '1' : '0',
                        $party->ceremonies,
                        $party->primary_email,
                        $party->primary_phone,
                        $party->mailing_address,
                        $guest->name,
                        $guest->role,
                        $guest->age_group,
                        $guest->rsvp_status,
                        implode('|', $guest->dietary_requirements ?? []),
                        $table?->number ?? ($guest->table?->number ?? ''),
                    ]);
                }
            }

            fclose($handle);
        }, $filename, ['Content-Type' => 'text/csv']);
    }

    /**
     * Fresh query builder for the active wedding's parties with filters applied.
     */
    private function filteredParties(int $weddingId, array $filters): Builder
    {
        $query = GuestParty::query()
            ->where('wedding_id', $weddingId)
            ->search($filters['q']);

        if ($filters['side'] !== 'all') {
            $query->where('side', $filters['side']);
        }

        if ($filters['vip'] === '1') {
            $query->where('is_vip', true);
        }

        if ($filters['ceremonies'] !== 'all') {
            $query->where('ceremonies', $filters['ceremonies']);
        }

        if ($filters['dispatch'] !== 'all') {
            $query->where('dispatch_status', $filters['dispatch']);
        }

        if ($filters['dietary'] !== 'all') {
            $query->whereHas('guests', fn (Builder $guest) => $guest
                ->whereJsonContains('dietary_requirements', $filters['dietary']));
        }

        match ($filters['rsvp']) {
            'attending' => $query->whereHas('guests', fn (Builder $q) => $q->where('rsvp_status', 'attending')),
            'declined' => $query
                ->whereHas('guests', fn (Builder $q) => $q->where('rsvp_status', 'declined'))
                ->whereDoesntHave('guests', fn (Builder $q) => $q->where('rsvp_status', 'attending')),
            'awaiting' => $query->whereHas('guests', fn (Builder $q) => $q->where('rsvp_status', 'pending')),
            default => null,
        };

        return $query;
    }

    /**
     * Validate/normalise the filter bag from the query string.
     *
     * @return array<string, string>
     */
    private function resolveFilters(Request $request): array
    {
        $side = (string) $request->query('side', 'all');
        $ceremonies = (string) $request->query('ceremonies', 'all');
        $rsvp = (string) $request->query('rsvp', 'all');
        $dietary = (string) $request->query('dietary', 'all');
        $dispatch = (string) $request->query('dispatch', 'all');

        return [
            'q' => trim((string) $request->query('q', '')),
            'side' => array_key_exists($side, GuestParty::SIDES) ? $side : 'all',
            'vip' => $request->query('vip') === '1' ? '1' : '0',
            'ceremonies' => array_key_exists($ceremonies, GuestParty::CEREMONIES) ? $ceremonies : 'all',
            'rsvp' => in_array($rsvp, ['attending', 'declined', 'awaiting'], true) ? $rsvp : 'all',
            'dietary' => array_key_exists($dietary, Guest::DIETARY_OPTIONS) ? $dietary : 'all',
            'dispatch' => array_key_exists($dispatch, GuestParty::DISPATCH_STATUSES) ? $dispatch : 'all',
        ];
    }

    /**
     * Apply a whitelisted sort.
     */
    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'party_size' => $query->withCount('guests')->orderByDesc('guests_count'),
            'pending' => $query->orderByDesc('pending_count'),
            'recent' => $query->orderByDesc('created_at'),
            default => $query->orderBy('display_name'),
        };
    }

    /**
     * Create/update members and (optionally) remove the ones no longer submitted.
     *
     * @param  array<int, array<string, mixed>>  $members
     */
    private function syncGuests(GuestParty $party, array $members, bool $removeMissing = false): void
    {
        $keptIds = [];

        foreach (array_values($members) as $index => $data) {
            $id = $data['id'] ?? null;
            unset($data['id']);

            $data['wedding_id'] = $party->wedding_id;
            $data['sort_order'] = $index;
            $data['dietary_requirements'] = collect($data['dietary_requirements'] ?? [])
                ->filter(fn ($tag) => array_key_exists($tag, Guest::DIETARY_OPTIONS))
                ->unique()
                ->values()
                ->all() ?: null;

            if ($id) {
                $guest = $party->guests()->find($id);

                if ($guest) {
                    $guest->update($data);
                    $keptIds[] = $guest->id;
                }
            } else {
                $guest = $party->guests()->create($data);
                $keptIds[] = $guest->id;
            }
        }

        if ($removeMissing) {
            $party->guests()->whereNotIn('id', $keptIds)->delete();
        }
    }

    /**
     * KPI + telemetry counters for the dashboard.
     *
     * @return array<string, int|float>
     */
    private function buildStats(int $weddingId, int $target = 0): array
    {
        $guests = Guest::query()->where('wedding_id', $weddingId);
        $parties = GuestParty::query()->where('wedding_id', $weddingId);

        $totalGuests = (clone $guests)->count();
        $attending = (clone $guests)->where('rsvp_status', 'attending')->count();
        $declined = (clone $guests)->where('rsvp_status', 'declined')->count();
        $pending = (clone $guests)->where('rsvp_status', 'pending')->count();

        $dispatched = (clone $parties)->whereIn('dispatch_status', ['sent', 'delivered', 'opened'])->count();
        $delivered = (clone $parties)->whereIn('dispatch_status', ['delivered', 'opened'])->count();
        $opened = (clone $parties)->where('opened_count', '>', 0)->count();
        $bounced = (clone $parties)->where('dispatch_status', 'bounced')->count();

        $pct = fn (int $value): float => $totalGuests > 0 ? round(($value / $totalGuests) * 100, 1) : 0.0;

        return [
            'guests_total' => $totalGuests,
            'parties_total' => (clone $parties)->count(),
            'attending' => $attending,
            'declined' => $declined,
            'pending' => $pending,
            'adults_attending' => (clone $guests)->where('rsvp_status', 'attending')->where('age_group', 'adult')->count(),
            'children_attending' => (clone $guests)->where('rsvp_status', 'attending')->where('age_group', 'child')->count(),
            'attending_pct' => $pct($attending),
            'declined_pct' => $pct($declined),
            'pending_pct' => $pct($pending),
            'target' => $target,

            'dispatched' => $dispatched,
            'delivered' => $delivered,
            'opened' => $opened,
            'bounced' => $bounced,
            'deliverability' => $dispatched > 0 ? round(($delivered / $dispatched) * 100, 1) : 0.0,

            'seated' => Guest::query()->where('wedding_id', $weddingId)->whereNotNull('guest_table_id')->count(),
            'unseated' => Guest::query()->where('wedding_id', $weddingId)->whereNull('guest_table_id')->count(),
            'tables_total' => GuestTable::query()->where('wedding_id', $weddingId)->count(),
            'overdue_pending' => (clone $parties)
                ->whereHas('guests', fn (Builder $q) => $q->where('rsvp_status', 'pending'))
                ->whereNotNull('sent_at')
                ->where('sent_at', '<', now()->subDays(7))
                ->count(),
        ];
    }

    /**
     * Loose truthy parsing for CSV imports.
     */
    private function truthy(mixed $value): bool
    {
        return in_array(mb_strtolower(trim((string) $value)), ['1', 'yes', 'y', 'true', 'vip'], true);
    }
}
