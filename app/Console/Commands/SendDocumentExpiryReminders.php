<?php

namespace App\Console\Commands;

use App\Services\DocumentVaultService;
use Illuminate\Console\Command;

/**
 * Dispatches idempotent in-app expiry reminders for Document Vault records
 * that have reached a configured threshold (T-60, T-30, T-7, or expired).
 */
class SendDocumentExpiryReminders extends Command
{
    protected $signature = 'vault:send-expiry-reminders';

    protected $description = 'Dispatch idempotent in-app expiry reminders for Document Vault records.';

    public function handle(DocumentVaultService $vault): int
    {
        $result = $vault->dispatchExpiryReminders();

        $this->info(sprintf(
            'Checked %d document(s); dispatched %d reminder batch(es) (%d notification(s)).',
            $result['documents_checked'],
            $result['reminders_sent'],
            $result['notifications_created'],
        ));

        return self::SUCCESS;
    }
}
