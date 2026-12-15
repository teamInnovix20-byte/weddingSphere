<?php

namespace App\Exceptions;

use LogicException;

/**
 * Thrown when application code tries to alter the append-only audit ledger.
 */
final class ImmutableAuditLogException extends LogicException
{
    //
}
