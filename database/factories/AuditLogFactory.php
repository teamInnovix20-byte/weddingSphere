<?php

namespace Database\Factories;

use App\Exceptions\ImmutableAuditLogException;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Builds realistic audit event attributes for tests and the demo seeder.
 *
 * The factory never persists records. App\Services\AuditLogger is the only
 * writer and owns event_id, previous_hash and hash, so the generated payload
 * deliberately omits those columns. Hand the result of eventAttributes() to
 * AuditLogger::record():
 *
 *     $logger->record(AuditLog::factory()->eventAttributes());
 *
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    /**
     * The model this factory builds attributes for.
     *
     * @var class-string<AuditLog>
     */
    protected $model = AuditLog::class;

    /**
     * Administrator identities from the admin audit design.
     *
     * @var list<array{ref: string, name: string, role: string}>
     */
    public const ADMIN_SNAPSHOTS = [
        ['ref' => 'ADM-001', 'name' => 'Dr. Lasantha Alwis', 'role' => 'Administrator'],
        ['ref' => 'ADM-003', 'name' => 'M. Fernando', 'role' => 'Finance Controller'],
        ['ref' => 'ADM-004', 'name' => 'S. Perera', 'role' => 'Compliance Officer'],
        ['ref' => 'ADM-006', 'name' => 'Nirmani Jayawardena', 'role' => 'Verification Lead'],
        ['ref' => 'ADM-009', 'name' => 'R. Gunaratne', 'role' => 'Security Officer'],
    ];

    /**
     * Automated services that write to the ledger.
     *
     * @var array<string, array{name: string, role: string, node: string}>
     */
    public const SYSTEM_ACTORS = [
        'SRV-ESCROW' => [
            'name' => 'Automated Payment Service',
            'role' => 'Automated service',
            'node' => 'Colombo-CBSL-01',
        ],
        'SRV-PAYOUT' => [
            'name' => 'Automated Vendor Payout Service',
            'role' => 'Automated service',
            'node' => 'Colombo-CBSL-02',
        ],
        'WAF-02' => [
            'name' => 'Security Monitoring System',
            'role' => 'Automated service',
            'node' => 'WAF-02',
        ],
        'SRV-AUDIT' => [
            'name' => 'Audit Record Storage Service',
            'role' => 'Automated service',
            'node' => 'Welisara-BACKUP-01',
        ],
    ];

    /** @var list<string> */
    private const COUPLES = [
        'Claire & Julian',
        'Nadeesha & Kasun',
        'Priya & Arjun',
        'Hiruni & Sandun',
        'Amaya & Dilan',
        'Sarah & Michael',
        'Ishara & Tharindu',
        'Anjali & Rohan',
    ];

    /** @var list<string> */
    private const VENDORS = [
        'Golden Moments',
        'OceanBreeze Luxury Marquees',
        'SkyView Ceylon',
        'Araliya Nuptial Mandaps',
        'Heritage Poruwa Ensemble',
        'Grand Cinnamon Ballroom',
        'Seranadi Bridal Studio',
        'Ruhunu Royal Catering',
        'Nilwala Wedding Cakes',
        'Negombo Lagoon Pavilion',
    ];

    /** @var list<string> */
    private const CATEGORIES = [
        'Cinematography • Kandy Region',
        'Floral & Mandap • Galle Region',
        'Catering • Matara Region',
        'Venues • Colombo Region',
        'Bridal Couture • Kandy Region',
        'Poruwa Rites • Kandy Region',
    ];

    /** @var list<string> */
    private const CITIES = [
        'Kurunegala',
        'Colombo',
        'Kandy',
        'Galle',
        'Jaffna',
        'Matara',
        'Negombo',
        'Anuradhapura',
    ];

    /** @var list<string> */
    private const ENDPOINTS = [
        '/api/v1/bookings',
        '/api/v1/vendors/search',
        '/admin/escrow/release',
        '/api/v1/auth/session',
    ];

    /**
     * Define a complete, realistic audit event.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $archetypes = $this->archetypes();
        $archetype = $archetypes[array_rand($archetypes)];

        $actor = $archetype['actor'] === 'human'
            ? $this->faker->randomElement(self::ADMIN_SNAPSHOTS)
            : $this->systemActor($archetype['actor_ref']);

        $values = $this->eventValues();
        $values['node'] = $actor['node'] ?? null;

        [$subjectType, $subjectId, $subjectLabel] = ($archetype['subject'])($values);

        return [
            'occurred_at' => Carbon::now()->subSeconds(random_int(0, 30 * 86400))->startOfSecond(),
            'actor_type' => $archetype['actor'],
            'actor_name' => $actor['name'],
            'actor_role' => $actor['role'],
            'actor_ref' => $actor['ref'],
            'ip_address' => $archetype['actor'] === 'human'
                ? '192.241.140.'.random_int(2, 40)
                : '10.24.'.random_int(1, 20).'.'.random_int(2, 240),
            'domain' => $archetype['domain'],
            'severity' => $archetype['severity'],
            'action' => $archetype['action'],
            'title' => $archetype['title'],
            'summary' => ($archetype['summary'])($values),
            'description' => ($archetype['description'])($values),
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel,
            'context' => ($archetype['context'])($values),
            'metadata' => ($archetype['metadata'])($values),
        ];
    }

    /**
     * The decoded attribute array for one event, ready for AuditLogger.
     *
     * Metadata is returned as an array (the model cast stores it as JSON)
     * so the logger hashes the same structure it later reads back.
     *
     * @return array<string, mixed>
     */
    public function eventAttributes(): array
    {
        $model = $this->make();

        $attributes = $model->getAttributes();
        $attributes['metadata'] = $model->metadata;

        return $attributes;
    }

    /**
     * Force a single activity category.
     */
    public function domain(string $domain): static
    {
        if (! array_key_exists($domain, AuditLog::DOMAINS)) {
            throw new InvalidArgumentException('Unknown audit domain: '.$domain);
        }

        return $this->state(fn (array $attributes): array => ['domain' => $domain]);
    }

    /**
     * Force a single severity level.
     */
    public function severity(string $severity): static
    {
        if (! array_key_exists($severity, AuditLog::SEVERITIES)) {
            throw new InvalidArgumentException('Unknown audit severity: '.$severity);
        }

        return $this->state(fn (array $attributes): array => ['severity' => $severity]);
    }

    /**
     * Pin the event timestamp (normalised to whole seconds, UTC).
     */
    public function occurredAt(Carbon|string $moment): static
    {
        return $this->state(fn (array $attributes): array => [
            'occurred_at' => Carbon::parse($moment)->utc()->startOfSecond(),
        ]);
    }

    /**
     * Place the event at a random moment inside the last N days.
     */
    public function backdated(int $days = 30): static
    {
        return $this->state(fn (array $attributes): array => [
            'occurred_at' => Carbon::now()
                ->subSeconds(random_int(0, max(1, $days) * 86400))
                ->utc()
                ->startOfSecond(),
        ]);
    }

    /**
     * Snapshot a human administrator as the actor.
     */
    public function forHumanActor(string $name, ?string $role = null, ?string $ref = null): static
    {
        return $this->state(fn (array $attributes): array => [
            'actor_type' => 'human',
            'actor_name' => $name,
            'actor_role' => $role,
            'actor_ref' => $ref,
        ]);
    }

    /**
     * Snapshot an automated service as the actor.
     */
    public function forSystemActor(string $name, ?string $ref = null, ?string $role = 'Automated service'): static
    {
        return $this->state(fn (array $attributes): array => [
            'actor_type' => 'system',
            'actor_name' => $name,
            'actor_role' => $role,
            'actor_ref' => $ref,
        ]);
    }

    /**
     * Audit rows are append-only: the factory may build attributes, never rows.
     *
     * Overriding create() also covers callers that disable model events, which
     * would otherwise slip past the model's creating guard.
     */
    public function create($attributes = [], ?Model $parent = null)
    {
        throw new ImmutableAuditLogException(
            'AuditLogFactory cannot persist records. Pass eventAttributes() to App\\Services\\AuditLogger::record().'
        );
    }

    /**
     * @return array{ref: string, name: string, role: string, node: string}
     */
    private function systemActor(string $ref): array
    {
        $service = self::SYSTEM_ACTORS[$ref] ?? throw new InvalidArgumentException('Unknown system actor: '.$ref);

        return ['ref' => $ref] + $service;
    }

    /**
     * Values shared by the archetype copy and metadata closures.
     *
     * @return array<string, mixed>
     */
    private function eventValues(): array
    {
        $amount = random_int(5, 90) * 10000;

        return [
            'couple' => $this->faker->randomElement(self::COUPLES),
            'vendor' => $this->faker->randomElement(self::VENDORS),
            'category' => $this->faker->randomElement(self::CATEGORIES),
            'city' => $this->faker->randomElement(self::CITIES),
            'ip' => $this->faker->ipv4(),
            'endpoint' => $this->faker->randomElement(self::ENDPOINTS),
            'amount' => $amount,
            'amount_text' => number_format($amount),
            'payout_amount' => random_int(20, 480) * 10000,
            'payout_amount_text' => number_format(random_int(20, 480) * 10000),
            'vendor_count' => random_int(3, 18),
            'booking_ref' => 'WS-BK-'.random_int(8000, 9999),
            'tx_ref' => 'TX-LK-'.random_int(80000, 99999),
            'review_ref' => 'REV-'.random_int(300, 699),
            'user_ref' => 'USR-'.random_int(1000, 4999),
            'vendor_ref' => 'VND-'.random_int(4000, 5999),
            'payout_ref' => 'PO-'.random_int(2000, 2999),
            'fee_ref' => 'FR-'.random_int(10, 99),
            'session_ref' => 'WSL-'.random_int(80000, 89999),
            'admin_ref' => 'ADM-00'.random_int(2, 9),
            'advance_pct' => $this->faker->randomElement([20, 30, 40, 50]),
            'audit_block' => number_format(random_int(1400, 1490)),
            'fee_from' => $this->faker->randomElement(['8.0%', '8.5%', '9.0%']),
            'fee_to' => $this->faker->randomElement(['7.0%', '7.5%', '8.0%']),
            'fee_category' => $this->faker->randomElement(['Decor & Floral', 'Venues', 'Catering', 'Photography']),
            'node' => null,
        ];
    }

    /**
     * Event templates mirroring the admin audit page.
     *
     * @return list<array<string, mixed>>
     */
    private function archetypes(): array
    {
        return [
            [
                'domain' => 'esc',
                'severity' => 'high',
                'actor' => 'human',
                'action' => 'escrow.payment.released',
                'title' => 'Booking Payment Released Manually',
                'summary' => fn (array $v): string => 'Released a booking payment of LKR '.$v['amount_text'].'.',
                'description' => fn (array $v): string => 'Released LKR '.$v['amount_text'].' from the secure payment account to '.$v['vendor'].' after the Milestone 1 sign-off. Two administrators approved the release.',
                'subject' => fn (array $v): array => ['booking', $v['booking_ref'], 'Booking #'.$v['booking_ref']],
                'context' => fn (array $v): string => $v['couple'].' → '.$v['vendor'],
                'metadata' => fn (array $v): array => [
                    'booking_ref' => $v['booking_ref'],
                    'vendor' => $v['vendor'],
                    'amount_lkr' => $v['amount'],
                    'approvals' => 2,
                    'milestone' => 'M1',
                ],
            ],
            [
                'domain' => 'int',
                'severity' => 'medium',
                'actor' => 'human',
                'action' => 'review.restricted',
                'title' => 'Flagged Review Temporarily Restricted',
                'summary' => fn (array $v): string => 'Temporarily restricted the review.',
                'description' => fn (array $v): string => 'Review #'.$v['review_ref'].' is hidden from public view while an alleged conflict of interest is reviewed.',
                'subject' => fn (array $v): array => ['review', $v['review_ref'], 'Review #'.$v['review_ref']],
                'context' => fn (array $v): string => $v['vendor'],
                'metadata' => fn (array $v): array => [
                    'review_ref' => $v['review_ref'],
                    'vendor' => $v['vendor'],
                    'reason' => 'conflict_of_interest',
                    'visible' => false,
                ],
            ],
            [
                'domain' => 'esc',
                'severity' => 'info',
                'actor' => 'system',
                'actor_ref' => 'SRV-ESCROW',
                'action' => 'escrow.payment.received',
                'title' => 'Advance Booking Payment Recorded',
                'summary' => fn (array $v): string => 'Recorded the '.$v['advance_pct'].'% advance payment.',
                'description' => fn (array $v): string => 'Received the '.$v['advance_pct'].'% advance payment and held it in the secure payment account until the Milestone 1 release conditions are met.',
                'subject' => fn (array $v): array => ['transaction', $v['tx_ref'], 'Transaction #'.$v['tx_ref']],
                'context' => fn (array $v): string => 'LKR '.$v['amount_text'].'.00',
                'metadata' => fn (array $v): array => [
                    'transaction_ref' => $v['tx_ref'],
                    'amount_lkr' => $v['amount'],
                    'advance_pct' => $v['advance_pct'],
                    'held_in_escrow' => true,
                    'node' => $v['node'],
                ],
            ],
            [
                'domain' => 'sec',
                'severity' => 'critical',
                'actor' => 'system',
                'actor_ref' => 'WAF-02',
                'action' => 'security.login.blocked',
                'title' => 'Repeated Failed Login Attempts – Blocked',
                'summary' => fn (array $v): string => 'Account locked after repeated failed login attempts.',
                'description' => fn (array $v): string => 'The account was locked after 5 consecutive failed two-step verification attempts from an unrecognised network. The security officer was notified.',
                'subject' => fn (array $v): array => ['user', $v['user_ref'], 'User #'.$v['user_ref']],
                'context' => fn (array $v): string => 'IP: '.$v['ip'].' ('.$v['city'].')',
                'metadata' => fn (array $v): array => [
                    'user_ref' => $v['user_ref'],
                    'ip' => $v['ip'],
                    'city' => $v['city'],
                    'failed_attempts' => 5,
                    'lock_reason' => 'two_step_failures',
                ],
            ],
            [
                'domain' => 'ven',
                'severity' => 'info',
                'actor' => 'human',
                'action' => 'vendor.status.approved',
                'title' => 'Vendor Status Updated',
                'summary' => fn (array $v): string => "Vendor status changed to 'Approved Artisan'.",
                'description' => fn (array $v): string => $v['vendor']." was approved as an 'Approved Artisan' after its identity documents and drone licence were verified.",
                'subject' => fn (array $v): array => ['vendor', $v['vendor_ref'], $v['vendor'].' (#'.$v['vendor_ref'].')'],
                'context' => fn (array $v): string => $v['category'],
                'metadata' => fn (array $v): array => [
                    'vendor_ref' => $v['vendor_ref'],
                    'vendor' => $v['vendor'],
                    'previous_status' => 'pending',
                    'new_status' => 'approved',
                ],
            ],
            [
                'domain' => 'esc',
                'severity' => 'info',
                'actor' => 'system',
                'actor_ref' => 'SRV-PAYOUT',
                'action' => 'escrow.payout.sent',
                'title' => 'Scheduled Vendor Payouts Sent',
                'summary' => fn (array $v): string => 'Sent LKR '.$v['payout_amount_text'].' to vendors.',
                'description' => fn (array $v): string => 'Sent LKR '.$v['payout_amount_text'].' to '.$v['vendor_count'].' vendors by bank transfer after the milestone was confirmed.',
                'subject' => fn (array $v): array => ['payout_batch', $v['payout_ref'], 'Payout Batch #'.$v['payout_ref']],
                'context' => fn (array $v): string => 'CEFT • Commercial Bank',
                'metadata' => fn (array $v): array => [
                    'payout_batch' => $v['payout_ref'],
                    'amount_lkr' => $v['payout_amount'],
                    'vendor_count' => $v['vendor_count'],
                    'channel' => 'CEFT',
                    'bank' => 'Commercial Bank',
                ],
            ],
            [
                'domain' => 'sec',
                'severity' => 'high',
                'actor' => 'human',
                'action' => 'admin.permission.granted',
                'title' => 'Administrator Permission Granted',
                'summary' => fn (array $v): string => 'Added as a Tier-4 approval signer.',
                'description' => fn (array $v): string => 'The account was added as a Tier-4 approval signer after a two-person key approval. Compliance reviewed the change.',
                'subject' => fn (array $v): array => ['admin', $v['admin_ref'], 'Admin #'.$v['admin_ref']],
                'context' => fn (array $v): string => 'Two-person approval • 2 of 3 sign-offs',
                'metadata' => fn (array $v): array => [
                    'admin_ref' => $v['admin_ref'],
                    'tier' => 4,
                    'sign_offs' => 2,
                    'required_sign_offs' => 3,
                ],
            ],
            [
                'domain' => 'int',
                'severity' => 'medium',
                'actor' => 'human',
                'action' => 'compliance.deletion.fulfilled',
                'title' => 'Data Deletion Request Fulfilled',
                'summary' => fn (array $v): string => 'Personal data deletion completed.',
                'description' => fn (array $v): string => 'The deletion request under the PDPA was verified and completed in 3 data stores. Audit records keep only the confirmation receipt.',
                'subject' => fn (array $v): array => ['data_request', $v['user_ref'], 'Subject #'.$v['user_ref']],
                'context' => fn (array $v): string => 'Personal data deleted • 3 stores',
                'metadata' => fn (array $v): array => [
                    'subject_ref' => $v['user_ref'],
                    'stores_cleared' => 3,
                    'regulation' => 'PDPA',
                ],
            ],
            [
                'domain' => 'sec',
                'severity' => 'critical',
                'actor' => 'system',
                'actor_ref' => 'WAF-02',
                'action' => 'security.rule.triggered',
                'title' => 'Automated Security Rule Triggered',
                'summary' => fn (array $v): string => 'Blocked a malicious request pattern.',
                'description' => fn (array $v): string => 'Blocked a database-injection style request to '.$v['endpoint'].' and added the source address to the blocked list.',
                'subject' => fn (array $v): array => ['endpoint', $v['endpoint'], 'Endpoint '.$v['endpoint']],
                'context' => fn (array $v): string => 'IP: '.$v['ip'].' ('.$v['city'].')',
                'metadata' => fn (array $v): array => [
                    'endpoint' => $v['endpoint'],
                    'ip' => $v['ip'],
                    'city' => $v['city'],
                    'rule' => 'sql_injection_pattern',
                    'blocked' => true,
                ],
            ],
            [
                'domain' => 'ven',
                'severity' => 'medium',
                'actor' => 'human',
                'action' => 'vendor.verification.approved',
                'title' => 'Vendor Verification Documents Approved',
                'summary' => fn (array $v): string => 'Vendor moved to awaiting activation.',
                'description' => fn (array $v): string => 'The verification documents were approved. The vendor now awaits the merchant agreement and bank transfer verification.',
                'subject' => fn (array $v): array => ['vendor', $v['vendor_ref'], $v['vendor'].' (#'.$v['vendor_ref'].')'],
                'context' => fn (array $v): string => $v['category'],
                'metadata' => fn (array $v): array => [
                    'vendor_ref' => $v['vendor_ref'],
                    'documents' => ['business_registration', 'identity', 'bank_letter'],
                    'next_step' => 'merchant_agreement',
                ],
            ],
            [
                'domain' => 'cfg',
                'severity' => 'high',
                'actor' => 'human',
                'action' => 'settings.fee_rule.updated',
                'title' => 'Platform Fee Rule Updated',
                'summary' => fn (array $v): string => 'Commission changed from '.$v['fee_from'].' to '.$v['fee_to'].'.',
                'description' => fn (array $v): string => 'The commission rate for '.$v['fee_category'].' was adjusted after the quarterly pricing review. It applies to new bookings only.',
                'subject' => fn (array $v): array => ['fee_rule', $v['fee_ref'], 'Fee Rule #'.$v['fee_ref']],
                'context' => fn (array $v): string => 'Category: '.$v['fee_category'],
                'metadata' => fn (array $v): array => [
                    'fee_rule_ref' => $v['fee_ref'],
                    'from' => $v['fee_from'],
                    'to' => $v['fee_to'],
                    'applies_to' => 'new_bookings',
                ],
            ],
            [
                'domain' => 'usr',
                'severity' => 'medium',
                'actor' => 'human',
                'action' => 'user.account.suspended',
                'title' => 'User Account Suspended',
                'summary' => fn (array $v): string => 'Repeated payment disputes detected.',
                'description' => fn (array $v): string => 'The account was suspended after repeated payment disputes. The balance in the payment account is frozen pending review.',
                'subject' => fn (array $v): array => ['user', $v['user_ref'], 'User #'.$v['user_ref']],
                'context' => fn (array $v): string => 'IP: '.$v['ip'].' ('.$v['city'].')',
                'metadata' => fn (array $v): array => [
                    'user_ref' => $v['user_ref'],
                    'reason' => 'payment_disputes',
                    'escrow_balance_frozen' => true,
                ],
            ],
            [
                'domain' => 'esc',
                'severity' => 'info',
                'actor' => 'system',
                'actor_ref' => 'SRV-AUDIT',
                'action' => 'audit.checkpoint.stored',
                'title' => 'Audit Record Stored & Backed Up',
                'summary' => fn (array $v): string => 'Audit checkpoint saved and copied.',
                'description' => fn (array $v): string => 'An audit checkpoint was saved and copied to the secure backup location at Welisara.',
                'subject' => fn (array $v): array => ['audit_block', $v['audit_block'], 'Audit Block #'.$v['audit_block']],
                'context' => fn (array $v): string => '256KB • Backup copy confirmed',
                'metadata' => fn (array $v): array => [
                    'block' => $v['audit_block'],
                    'size_kb' => 256,
                    'backup_location' => 'Welisara-BACKUP-01',
                    'copy_confirmed' => true,
                ],
            ],
            [
                'domain' => 'sec',
                'severity' => 'info',
                'actor' => 'system',
                'actor_ref' => 'WAF-02',
                'action' => 'security.session.refreshed',
                'title' => 'Administrator Session Refreshed',
                'summary' => fn (array $v): string => 'Session key renewed after a security check.',
                'description' => fn (array $v): string => 'The session key was renewed after the security key check passed.',
                'subject' => fn (array $v): array => ['session', $v['session_ref'], 'Session #'.$v['session_ref']],
                'context' => fn (array $v): string => 'Tier-4 security • PCI-DSS • AES-256',
                'metadata' => fn (array $v): array => [
                    'session_ref' => $v['session_ref'],
                    'tier' => 4,
                    'cipher' => 'AES-256',
                    'check' => 'passed',
                ],
            ],
        ];
    }
}
