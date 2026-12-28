<?php

namespace App\Contracts;

use Illuminate\Database\Query\Builder;

/**
 * Plug-in contract for Document Vault data sources.
 *
 * Each registered source provides a normalized SQL projection for the unified
 * Vault index, resolves typed document keys (`{prefix}-{id}`), exposes full
 * dossier details, and resolves safe private filesystem locations without
 * duplicating files or taking ownership away from the originating module.
 */
interface DocumentVaultSourceAdapter
{
    /**
     * Unique source key stored in `vault_documents.source_type`.
     */
    public function sourceType(): string;

    /**
     * Human-readable source label for UI badges and exports.
     */
    public function label(): string;

    /**
     * URL-safe prefix for opaque typed document keys (e.g. `app`, `vault`).
     */
    public function keyPrefix(): string;

    /**
     * Return a normalized SELECT query matching the canonical Vault index
     * column list so multiple sources can be combined with UNION ALL.
     */
    public function indexQuery(string $today, string $thirtyDaysAhead): Builder;

    /**
     * Resolve detailed dossier data for the given source primary key, or null
     * if the record does not exist.
     *
     * @return array<string, mixed>|null
     */
    public function findDetail(int $sourceId): ?array;

    /**
     * Resolve verified private file location metadata for streaming, or null
     * when the source record or its private file is unavailable.
     *
     * @return array{disk: string, path: string, allowed_root_relative: string, original_name: string, mime: string, size: int}|null
     */
    public function resolvePrivateFile(int $sourceId): ?array;

    /**
     * Whether Vault admins may upload replacement versions or archive this
     * source directly through Document Vault.
     */
    public function isVaultManaged(): bool;
}
