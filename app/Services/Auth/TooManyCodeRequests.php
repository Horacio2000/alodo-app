<?php

namespace App\Services\Auth;

use RuntimeException;

/** Levée quand un numéro a demandé trop de codes en peu de temps. */
class TooManyCodeRequests extends RuntimeException
{
    public function __construct(public readonly int $retryAfterSeconds)
    {
        parent::__construct('Trop de codes demandés pour ce numéro.');
    }
}
