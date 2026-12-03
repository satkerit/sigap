<?php

namespace App\Policies;

use App\Models\FinancingCase;
use App\Models\User;

class FinancingCasePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, FinancingCase $case): bool
    {
        if ($user->hasAnyRole(User::OVERSEER_ROLES)) {
            return true;
        }

        return $user->branch_id === $case->branch_id
            || $user->id === $case->pic_legal_id;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Head of Legal', 'Legal Officer']);
    }

    public function update(User $user, FinancingCase $case): bool
    {
        if ($user->hasAnyRole(['Super Admin', 'Head of Legal'])) {
            return true;
        }

        return $user->id === $case->pic_legal_id;
    }

    public function delete(User $user, FinancingCase $case): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Head of Legal']);
    }

    public function assignPic(User $user, FinancingCase $case): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Head of Legal']);
    }

    public function close(User $user, FinancingCase $case): bool
    {
        return $user->hasAnyRole(User::OVERSEER_ROLES);
    }

    /**
     * Aksi mutasi masa probation (checklist angsuran & penutupan kasus).
     */
    public function manageProbation(User $user, FinancingCase $case): bool
    {
        return $user->can('probation.manage') && $this->view($user, $case);
    }
}
