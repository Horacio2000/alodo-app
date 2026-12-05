<?php

namespace App\Services\Mutuelles;

use DomainException;

/** RM-33 : une Mutuelle qui a encore des groupes ne peut pas être supprimée. */
class MutuelleHasGroups extends DomainException
{
    public function __construct()
    {
        parent::__construct('Détachez d\'abord tous les groupes de cette Mutuelle avant de la supprimer.');
    }
}
