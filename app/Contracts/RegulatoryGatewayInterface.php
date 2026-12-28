<?php

namespace App\Contracts;

/**
 * Integration boundary for future statutory / government verification APIs.
 *
 * No external government gateways are configured yet; implementations must
 * report honest availability rather than simulating connectivity.
 */
interface RegulatoryGatewayInterface
{
    public function key(): string;

    public function name(): string;

    public function isConfigured(): bool;

    /**
     * @return array{status: string, message: string, checked_at: string|null}
     */
    public function status(): array;
}
