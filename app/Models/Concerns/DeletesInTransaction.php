<?php

namespace App\Models\Concerns;

/**
 * Deletes the model and what its "deleting" event deletes or unlinks in one database transaction: the whole cascade is
 * one action of the audit trail, and nothing is left half-deleted when a statement fails.
 */
trait DeletesInTransaction
{
    public function delete(): ?bool
    {
        return $this->getConnection()->transaction(fn (): ?bool => parent::delete());
    }
}
