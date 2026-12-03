<?php

namespace App\Policies;

use App\Models\CaseSettlement;
use App\Models\User;

class CaseSettlementPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, CaseSettlement $settlement): bool
    {
        if ($user->hasAnyRole(User::OVERSEER_ROLES)) {
            return true;
        }

        return $user->branch_id === $settlement->financingCase?->branch_id;
    }

    /**
     * Maker: mengajukan penutupan kasus / cut-loss.
     */
    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Head of Legal', 'Legal Officer']);
    }

    public function update(User $user, CaseSettlement $settlement): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Head of Legal']);
    }

    public function delete(User $user, CaseSettlement $settlement): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Head of Legal']);
    }

    /**
     * Checker/Approver: menyetujui cut-loss (bukan pengaju sendiri).
     */
    public function approve(User $user, CaseSettlement $settlement): bool
    {
        $makerId = $settlement->submitted_by ?? $settlement->financingCase?->pic_legal_id;

        if ($makerId === $user->id) {
            return false;
        }

        return $user->hasAnyRole(User::OVERSEER_ROLES);
    }
}
