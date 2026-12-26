<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\Request;

class AccountActivityLog extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'email',
        'event',
        'title',
        'device',
        'ip_address',
        'status',
        'tone',
        'occurred_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'occurred_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Record a security or sign-in activity row for the given request context.
     */
    public static function recordForRequest(
        Request $request,
        ?User $user,
        string $event,
        string $title,
        string $status = 'Success',
        string $tone = 'green',
        ?string $email = null,
    ): self {
        $ip = $request->ip();

        return self::create([
            'user_id' => $user?->id,
            'email' => $email ?? $user?->email,
            'event' => $event,
            'title' => $title,
            'device' => self::describeDevice($request->userAgent(), $ip),
            'ip_address' => $ip,
            'status' => $status,
            'tone' => $tone,
            'occurred_at' => now(),
        ]);
    }

    /**
     * Turn a raw HTTP User-Agent and IP into a concise device + browser summary.
     */
    public static function describeDevice(?string $userAgent, ?string $ip = null): string
    {
        $ua = (string) $userAgent;

        $os = match (true) {
            str_contains($ua, 'iPhone') => 'iPhone',
            str_contains($ua, 'iPad') => 'iPad',
            str_contains($ua, 'Android') => 'Android Device',
            str_contains($ua, 'Macintosh') || str_contains($ua, 'Mac OS') => 'Mac',
            str_contains($ua, 'Windows') => 'Windows PC',
            str_contains($ua, 'Linux') => 'Linux PC',
            default => 'Web Session',
        };

        $browser = match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'Chrome/') && ! str_contains($ua, 'Chromium') => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/') && ! str_contains($ua, 'Chrome/') => 'Safari',
            default => 'Browser',
        };

        $label = $os.' • '.$browser;

        return $ip ? $label.' ('.$ip.')' : $label;
    }
}
