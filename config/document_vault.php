<?php

use App\Support\DocumentVault\VaultManagedDocumentSourceAdapter;
use App\Support\DocumentVault\VendorApplicationDocumentSourceAdapter;

return [

    /*
    |--------------------------------------------------------------------------
    | Private Storage Settings
    |--------------------------------------------------------------------------
    |
    | All Document Vault standalone uploads live exclusively on the private
    | `local` disk (`storage/app/private`). Never switch this to `public`.
    |
    */
    'disk' => 'local',
    'storage_prefix' => 'document-vault/items',

    /*
    |--------------------------------------------------------------------------
    | Upload Validation Limits
    |--------------------------------------------------------------------------
    */
    'max_upload_kb' => 10240, // 10 MB for Admin-managed regulatory uploads
    'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png'],
    'mime_extensions' => [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ],

    /*
    |--------------------------------------------------------------------------
    | Export Limits
    |--------------------------------------------------------------------------
    */
    'zip_max_files' => 50,
    'zip_max_total_bytes' => 52428800, // 50 MB uncompressed cap
    'csv_chunk_size' => 200,

    /*
    |--------------------------------------------------------------------------
    | Expiry Reminder Intervals (Days Before Expiry)
    |--------------------------------------------------------------------------
    |
    | Processed in ascending urgency order by `vault:send-expiry-reminders`.
    |
    */
    'reminder_intervals' => [60, 30, 7],

    /*
    |--------------------------------------------------------------------------
    | Registered Document Source Adapters
    |--------------------------------------------------------------------------
    |
    | Additional source adapters implementing
    | App\Contracts\DocumentVaultSourceAdapter can be appended here without
    | rewriting the Vault directory or UI.
    |
    */
    'sources' => [
        'vendor_application_document' => [
            'label' => 'Vendor Application Document',
            'short_label' => 'Vendor App',
            'prefix' => 'app',
            'adapter' => VendorApplicationDocumentSourceAdapter::class,
        ],
        'vault_managed' => [
            'label' => 'Admin Regulatory Upload',
            'short_label' => 'Admin Vault',
            'prefix' => 'vault',
            'adapter' => VaultManagedDocumentSourceAdapter::class,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Canonical Document Categories
    |--------------------------------------------------------------------------
    */
    'categories' => [
        'vendor_verification' => [
            'label' => 'Vendor Verification Docs',
            'short_label' => 'Verification Docs',
            'default_authority' => 'WeddingSphere Vendor Onboarding',
            'icon' => 'shield-check',
        ],
        'business_registration' => [
            'label' => 'Business Registration (DRC / PV)',
            'short_label' => 'Business Reg.',
            'default_authority' => 'Dept. of Registrar of Companies (DRC)',
            'icon' => 'building',
        ],
        'caa_drone_permit' => [
            'label' => 'Civil Aviation (CAA) Drone Permits',
            'short_label' => 'CAA Drone Permits',
            'default_authority' => 'Civil Aviation Authority (CAA Sri Lanka)',
            'icon' => 'plane',
        ],
        'phi_hygiene' => [
            'label' => 'Public Health (PHI) & Catering',
            'short_label' => 'PHI & Catering',
            'default_authority' => 'Ministry of Health / Public Health Inspector',
            'icon' => 'utensils',
        ],
        'sltda_venue_cert' => [
            'label' => 'SLTDA Tourist Board Venue Certificates',
            'short_label' => 'SLTDA Venue Certs',
            'default_authority' => 'Sri Lanka Tourism Development Authority',
            'icon' => 'landmark',
        ],
        'police_clearance' => [
            'label' => 'Police Clearance Certificates',
            'short_label' => 'Police Clearance',
            'default_authority' => 'Sri Lanka Police Headquarters',
            'icon' => 'badge-check',
        ],
        'tax_compliance' => [
            'label' => 'Tax Compliance (IRD WHT)',
            'short_label' => 'Tax Compliance',
            'default_authority' => 'Inland Revenue Department (IRD)',
            'icon' => 'receipt',
        ],
        'regulatory_ruling' => [
            'label' => 'Admin Regulatory Rulings',
            'short_label' => 'Regulatory Rulings',
            'default_authority' => 'WeddingSphere Compliance Office',
            'icon' => 'scale',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Security Classifications
    |--------------------------------------------------------------------------
    */
    'classifications' => [
        'public_ruling' => [
            'label' => 'Public Ruling',
            'tone' => 'green',
            'icon' => 'book-open',
        ],
        'internal' => [
            'label' => 'Internal',
            'tone' => 'neutral',
            'icon' => 'lock',
        ],
        'confidential' => [
            'label' => 'Confidential',
            'tone' => 'gold',
            'icon' => 'file-lock',
        ],
        'restricted' => [
            'label' => 'Restricted',
            'tone' => 'red',
            'icon' => 'shield-alert',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Suggested Regulatory Authorities
    |--------------------------------------------------------------------------
    */
    'authorities' => [
        'WeddingSphere Compliance Office',
        'WeddingSphere Vendor Onboarding',
        'Dept. of Registrar of Companies (DRC)',
        'Civil Aviation Authority (CAA Sri Lanka)',
        'Ministry of Health / Public Health Inspector',
        'Sri Lanka Tourism Development Authority',
        'Sri Lanka Police Headquarters',
        'Inland Revenue Department (IRD)',
        'Local Municipal Council / Pradeshiya Sabha',
    ],

    /*
    |--------------------------------------------------------------------------
    | External Government Gateways (Integration Boundary Only)
    |--------------------------------------------------------------------------
    |
    | None of these statutory APIs are configured in WeddingSphere yet.
    | Setting real credentials/connector classes in a future release will
    | allow individual gateways to report live configuration status without
    | altering the Document Vault UI.
    |
    */
    'government_gateways' => [
        [
            'key' => 'drc_eroc',
            'name' => 'DRC Companies Act Portal (e-ROC)',
            'description' => 'e-ROC business registration (PV / PB / GA) lookup interface',
            'configured' => false,
            'status' => 'not_configured',
            'connector' => null,
        ],
        [
            'key' => 'caa_drone',
            'name' => 'Civil Aviation Authority Drone Registry',
            'description' => 'Commercial drone operator & airspace authorization registry',
            'configured' => false,
            'status' => 'not_configured',
            'connector' => null,
        ],
        [
            'key' => 'ird_ramis',
            'name' => 'Inland Revenue Department (RAMIS)',
            'description' => 'TIN & WHT tax compliance verification endpoint',
            'configured' => false,
            'status' => 'not_configured',
            'connector' => null,
        ],
        [
            'key' => 'sltda_registry',
            'name' => 'SLTDA Tourist Board Registry',
            'description' => 'Registered hospitality venue & heritage estate directory',
            'configured' => false,
            'status' => 'not_configured',
            'connector' => null,
        ],
    ],

];
