<?php

namespace App\Policies;

use App\Models\CaseSettlement;
use App\Models\User;

class CaseSettlementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cases.view');
    }

    public function view(User $user, CaseSettlement $settlement): bool
    {
        if (! $user->can('cases.view')) {
            return false;
        }

        if ($user->hasAnyRole(User::OVERSEER_ROLES)) {
            return true;
        }

        return (int) $user->branch_id === (int) $settlement->financingCase?->branch_id;
    }

    /**
     * Maker: mengajukan penutupan kasus / cut-loss.
     */
    public function create(User $user): bool
    {
        return $user->can('settlements.create');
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
        if (! $user->can('settlements.approve')) {
            return false;
        }

        $makerId = $settlement->submitted_by ?? $settlement->financingCase?->pic_legal_id;

        if ((int) $makerId === (int) $user->id) {
            return false;
        }

        return $user->hasAnyRole(User::OVERSEER_ROLES);
    }
}
