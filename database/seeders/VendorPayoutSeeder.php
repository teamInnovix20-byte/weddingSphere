<?php

namespace Database\Seeders;

use App\Models\Vendor;
use App\Models\VendorInquiry;
use App\Models\VendorPayout;
use App\Models\VendorPayoutAccount;
use Illuminate\Database\Seeder;

class VendorPayoutSeeder extends Seeder
{
    /**
     * Seed payout bank accounts, inquiry escrow records, and payout transfers
     * for the primary seeded vendor accounts so /vendor/invoices displays live data.
     */
    public function run(): void
    {
        $configs = [
            'portfolio.vendor@weddingsphere.lk' => [
                'bank_name' => 'Commercial Bank of Ceylon',
                'branch_name' => 'Colombo 07 — Cinnamon Gardens',
                'account_number' => '1002348819',
                'inquiries' => [
                    [
                        'reference_code' => 'WS-INQ-2026-8921',
                        'couple_name' => 'Shenali & Dinuka',
                        'email' => 'couple@weddingsphere.lk',
                        'phone' => '+94 77 123 4567',
                        'wedding_date' => now()->addDays(42)->toDateString(),
                        'event_venue' => 'Heritance Tea Factory, Nuwara Eliya',
                        'package_name' => 'Grand Royal Cinematography',
                        'package_tier' => 'signature',
                        'package_price' => 260000,
                        'deposit_amount' => 130000,
                        'status' => 'confirmed',
                        'escrow_status' => VendorInquiry::ESCROW_DEPOSIT_HELD,
                    ],
                    [
                        'reference_code' => 'WS-INQ-2026-8804',
                        'couple_name' => 'Roshan & Kavindi',
                        'email' => 'roshan.kavindi@example.lk',
                        'phone' => '+94 71 445 7788',
                        'wedding_date' => now()->subDays(18)->toDateString(),
                        'event_venue' => 'Galle Face Hotel, Colombo',
                        'package_name' => 'Royal Heritage Full Film & Album',
                        'package_tier' => 'heritage',
                        'package_price' => 320000,
                        'deposit_amount' => 160000,
                        'status' => 'confirmed',
                        'escrow_status' => VendorInquiry::ESCROW_RELEASED,
                        'payout_status' => VendorPayout::STATUS_SETTLED,
                        'payout_reference' => 'WS-PAY-2026-0412',
                    ],
                    [
                        'reference_code' => 'WS-INQ-2026-9042',
                        'couple_name' => 'Anuki & Taariq',
                        'email' => 'anuki.taariq@example.lk',
                        'phone' => '+94 77 998 3321',
                        'wedding_date' => now()->addDays(90)->toDateString(),
                        'event_venue' => 'Cinnamon Grand Colombo (Oak Room)',
                        'package_name' => 'Signature Candid Duo',
                        'package_tier' => 'essential',
                        'package_price' => 185000,
                        'deposit_amount' => 50000,
                        'status' => 'new',
                        'escrow_status' => VendorInquiry::ESCROW_AWAITING_DEPOSIT,
                    ],
                ],
            ],
            'service.vendor@weddingsphere.lk' => [
                'bank_name' => 'Sampath Bank PLC',
                'branch_name' => 'Kandy Super Branch',
                'account_number' => '001455667788',
                'inquiries' => [
                    [
                        'reference_code' => 'WS-INQ-2026-7710',
                        'couple_name' => 'Tharushi & Kasun',
                        'email' => 'tharushi.k@example.lk',
                        'phone' => '+94 76 551 0921',
                        'wedding_date' => now()->addDays(25)->toDateString(),
                        'event_venue' => 'Earl’s Regency, Kandy',
                        'package_name' => '5-Piece Kandyan Brass & Reception Ensemble',
                        'package_tier' => 'signature',
                        'package_price' => 145000,
                        'deposit_amount' => 72500,
                        'status' => 'confirmed',
                        'escrow_status' => VendorInquiry::ESCROW_DEPOSIT_HELD,
                    ],
                ],
            ],
            'rental.vendor@weddingsphere.lk' => [
                'bank_name' => 'Hatton National Bank',
                'branch_name' => 'Negombo Metro',
                'account_number' => '204099881122',
                'inquiries' => [
                    [
                        'reference_code' => 'WS-INQ-2026-6620',
                        'couple_name' => 'Dilini & Shehan',
                        'email' => 'dilini.s@example.lk',
                        'phone' => '+94 77 311 4520',
                        'wedding_date' => now()->subDays(10)->toDateString(),
                        'event_venue' => 'Jetwing Lagoon, Negombo',
                        'package_name' => 'Grand Glass Marquee & Warm Stage Lighting',
                        'package_tier' => 'heritage',
                        'package_price' => 420000,
                        'deposit_amount' => 210000,
                        'status' => 'confirmed',
                        'escrow_status' => VendorInquiry::ESCROW_RELEASED,
                        'payout_status' => VendorPayout::STATUS_SETTLED,
                        'payout_reference' => 'WS-PAY-2026-0398',
                    ],
                ],
            ],
        ];

        foreach ($configs as $email => $config) {
            $vendor = Vendor::query()
                ->where('contact_email', $email)
                ->first();

            if (! $vendor) {
                continue;
            }

            $account = VendorPayoutAccount::updateOrCreate(
                ['vendor_id' => $vendor->id],
                [
                    'bank_name' => $config['bank_name'],
                    'branch_name' => $config['branch_name'],
                    'account_holder_name' => $vendor->business_name,
                    'account_number' => $config['account_number'],
                    'commission_rate' => 5.00,
                ]
            );

            foreach ($config['inquiries'] as $row) {
                $inquiry = VendorInquiry::updateOrCreate(
                    ['reference_code' => $row['reference_code']],
                    [
                        'vendor_id' => $vendor->id,
                        'couple_name' => $row['couple_name'],
                        'email' => $row['email'],
                        'phone' => $row['phone'],
                        'wedding_date' => $row['wedding_date'],
                        'event_venue' => $row['event_venue'],
                        'package_name' => $row['package_name'],
                        'package_tier' => $row['package_tier'],
                        'package_price' => $row['package_price'],
                        'deposit_amount' => $row['deposit_amount'],
                        'message' => 'Seeded booking ledger entry.',
                        'status' => $row['status'],
                        'escrow_status' => $row['escrow_status'],
                        'responded_at' => $row['status'] === 'confirmed' ? now()->subDays(7) : null,
                    ]
                );

                if (! empty($row['payout_reference'])) {
                    $gross = (float) $row['package_price'];
                    $fee = round($gross * ((float) $account->commission_rate / 100), 2);
                    $net = round($gross - $fee, 2);

                    VendorPayout::updateOrCreate(
                        ['payout_reference' => $row['payout_reference']],
                        [
                            'vendor_id' => $vendor->id,
                            'vendor_inquiry_id' => $inquiry->id,
                            'couple_name' => $row['couple_name'],
                            'gross_amount' => $gross,
                            'platform_fee' => $fee,
                            'net_amount' => $net,
                            'bank_name' => $account->bank_name,
                            'account_mask' => $account->maskedAccountNumber(),
                            'status' => $row['payout_status'],
                            'transferred_at' => now()->subDays(12),
                            'notes' => 'Final post-ceremony milestone settlement',
                        ]
                    );
                }
            }
        }
    }
}
