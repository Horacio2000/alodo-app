<?php

namespace App\Services\Members;

use DomainException;

/** US-02 : un numéro déjà présent dans le groupe est refusé. */
class MemberAlreadyInGroup extends DomainException
{
    public function __construct()
    {
        parent::__construct('Ce numéro fait déjà partie du groupe.');
    }
}
