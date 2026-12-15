<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreGuestTableRequest;
use App\Models\GuestTable;
use Illuminate\Http\RedirectResponse;

class GuestTableController extends Controller
{
    /**
     * Add a seating table to the venue floor plan.
     */
    public function store(StoreGuestTableRequest $request): RedirectResponse
    {
        $wedding = $this->activeWedding();

        if (! $wedding) {
            return redirect()->route('workspace.weddings');
        }

        $table = $wedding->guestTables()->create($request->validated());

        return back()->with('status', "{$table->displayLabel()} added to the floor plan.");
    }

    /**
     * Rename, resize or re-zone an existing table.
     */
    public function update(StoreGuestTableRequest $request, GuestTable $table): RedirectResponse
    {
        $this->authorize('update', $table);

        $table->update($request->validated());

        return back()->with('status', "{$table->displayLabel()} updated.");
    }

    /**
     * Remove a table, leaving its guests unseated.
     */
    public function destroy(GuestTable $table): RedirectResponse
    {
        $this->authorize('delete', $table);

        $label = $table->displayLabel();
        $table->delete();

        return back()->with('status', "{$label} removed. Its guests are now unseated.");
    }
}
