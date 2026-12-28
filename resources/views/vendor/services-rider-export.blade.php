<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Technical Rider — {{ $vendor->business_name }} | WeddingSphere</title>
    <style>
        body { font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; color: #2a1a1f; background: #fff8f6; margin: 0; padding: 32px; line-height: 1.5; }
        .sheet { max-width: 920px; margin: 0 auto; background: #ffffff; border: 1px solid #eadedb; border-radius: 14px; padding: 32px; }
        h1, h2, h3 { font-family: "Playfair Display", Georgia, serif; color: #5c132e; margin: 0 0 8px; }
        h1 { font-size: 28px; }
        h2 { font-size: 19px; margin-top: 26px; padding-bottom: 6px; border-bottom: 1px solid #eadedb; }
        .meta { font-size: 12.5px; color: #6c5f63; margin-bottom: 20px; }
        .grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
        .box { background: #fbf1ef; border: 1px solid #eadedb; border-radius: 10px; padding: 12px 14px; font-size: 13px; }
        .box strong { display: block; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #732f46; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 12.5px; }
        th, td { text-align: left; padding: 8px 10px; border-bottom: 1px solid #eadedb; }
        th { background: #fbf1ef; font-size: 11px; text-transform: uppercase; letter-spacing: .05em; color: #6c5f63; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: 11px; font-weight: 600; background: #f4eae8; color: #5c132e; }
        .print-note { font-size: 11.5px; color: #6c5f63; margin-top: 24px; border-top: 1px solid #eadedb; padding-top: 12px; }
        @media print { body { background: #ffffff; padding: 0; } .sheet { border: none; padding: 0; } }
    </style>
</head>
<body>
<div class="sheet">
    <h1>{{ $vendor->business_name }} — Technical Rider &amp; Ensemble Dossier</h1>
    <p class="meta">
        Scope: <strong>{{ $scopeLabel }}</strong> &bull;
        Generated: {{ $generatedAt->format('d M Y, H:i') }} &bull;
        Contact: {{ $vendor->contact_phone ?: 'N/A' }} &bull; {{ $vendor->contact_email ?: '' }}
    </p>

    <h2>1. Stage &amp; Green Room Specifications</h2>
    @if ($requirement)
        <div class="grid">
            <div class="box"><strong>Stage Dimensions</strong>{{ $requirement->stage_dimensions ?: 'Not specified' }}</div>
            <div class="box"><strong>Electrical Power</strong>{{ $requirement->power_requirements ?: 'Not specified' }}</div>
            <div class="box"><strong>Dressing Room</strong>{{ $requirement->dressing_room_requirements ?: 'Not specified' }}</div>
            <div class="box"><strong>Green Room Facilities</strong>{{ $requirement->green_room_facilities ?: 'Not specified' }}</div>
            <div class="box"><strong>Hospitality</strong>{{ $requirement->hospitality_requirements ?: 'Not specified' }}</div>
            <div class="box"><strong>Venue Approval Status</strong><span class="badge">{{ $requirement->approvalLabel() }}</span></div>
        </div>
        @if ($requirement->notes)
            <p style="margin-top:10px;font-size:12.5px;color:#6c5f63;"><strong>Additional Notes:</strong> {{ $requirement->notes }}</p>
        @endif
    @else
        <p class="meta">No Stage &amp; Green Room specifications recorded for this scope yet.</p>
    @endif

    <h2>2. Audio Patch &amp; RF Channel List</h2>
    @if ($channels->isEmpty())
        <p class="meta">No audio patch channels recorded for this scope yet.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Ch</th>
                    <th>Instrument / Source</th>
                    <th>Microphone / DI</th>
                    <th>Wireless RF</th>
                    <th>Monitor Mix</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($channels as $ch)
                    <tr>
                        <td><strong>{{ str_pad((string) $ch->channel_number, 2, '0', STR_PAD_LEFT) }}</strong></td>
                        <td>{{ $ch->instrument_source }}</td>
                        <td>{{ $ch->microphone_requirement }}</td>
                        <td>{{ $ch->wireless_rf_details ?: '—' }}</td>
                        <td>{{ $ch->monitor_mix ?: '—' }}</td>
                        <td>{{ $ch->technical_notes ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>3. Poruwa &amp; Nekath Performance Schedule</h2>
    @if ($schedules->isEmpty())
        <p class="meta">No ceremony schedule cues recorded for this scope yet.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Timing</th>
                    <th>Category</th>
                    <th>Cue</th>
                    <th>Instructions</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($schedules as $cue)
                    <tr>
                        <td><strong>{{ $cue->timing_label }}</strong></td>
                        <td><span class="badge">{{ $cue->cueCategoryLabel() }}</span></td>
                        <td>{{ $cue->cue_title }}</td>
                        <td>{{ $cue->instructions ?: '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>4. Active Performance Packages</h2>
    @if ($packages->isEmpty())
        <p class="meta">No active performance packages configured.</p>
    @else
        <table>
            <thead>
                <tr>
                    <th>Package</th>
                    <th>Category</th>
                    <th>Cast &amp; Crew</th>
                    <th>Duration</th>
                    <th>Package Rate (LKR)</th>
                    <th>Overtime / hr</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($packages as $pkg)
                    <tr>
                        <td><strong>{{ $pkg->name }}</strong></td>
                        <td>{{ $pkg->serviceCategoryLabel() }}</td>
                        <td>{{ $pkg->artistes_count }} Artistes + {{ $pkg->crew_count }} Crew</td>
                        <td>{{ $pkg->duration_label ?: ($pkg->duration_hours ? $pkg->duration_hours.' hrs' : '—') }}</td>
                        <td>LKR {{ number_format((float) $pkg->price) }}</td>
                        <td>{{ $pkg->overtime_rate !== null ? 'LKR '.number_format((float) $pkg->overtime_rate) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <h2>5. Ensemble Roster Summary ({{ $roster->count() }} Active Members)</h2>
    @if ($roster->isNotEmpty())
        <table>
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Role / Discipline</th>
                    <th>Experience</th>
                    <th>Availability</th>
                    <th>Designated Backup</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($roster as $m)
                    <tr>
                        <td><strong>{{ $m->name }}</strong></td>
                        <td>{{ $m->primary_discipline }}</td>
                        <td>{{ $m->experience_years }} yrs</td>
                        <td>{{ $m->availabilityLabel() }}</td>
                        <td>{{ $m->defaultBackup?->name ?? 'Unassigned' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <p class="print-note">
        Exported from WeddingSphere Service &amp; Roster Management. Open in any browser and use <strong>Print → Save as PDF</strong> to share as a PDF dossier.
    </p>
</div>
</body>
</html>
