<?php

namespace App\Policies;

use App\Models\FinancingCase;
use App\Models\User;

class FinancingCasePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cases.view');
    }

    public function view(User $user, FinancingCase $case): bool
    {
        if (! $user->can('cases.view')) {
            return false;
        }

        if ($user->hasAnyRole(User::OVERSEER_ROLES)) {
            return true;
        }

        return (int) $user->branch_id === (int) $case->branch_id
            || (int) $user->id === (int) $case->pic_legal_id;
    }

    public function create(User $user): bool
    {
        return $user->can('cases.create');
    }

    public function update(User $user, FinancingCase $case): bool
    {
        if (! $user->can('cases.update')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Admin', 'Head of Legal'])) {
            return true;
        }

        return (int) $user->id === (int) $case->pic_legal_id;
    }

    public function delete(User $user, FinancingCase $case): bool
    {
        return $user->can('cases.delete') && $this->view($user, $case);
    }

    public function assignPic(User $user, FinancingCase $case): bool
    {
        return $user->can('cases.assign') && $this->view($user, $case);
    }

    public function close(User $user, FinancingCase $case): bool
    {
        return $user->can('cases.close') && $this->view($user, $case);
    }

    /**
     * Aksi mutasi masa probation (checklist angsuran & penutupan kasus).
     */
    public function manageProbation(User $user, FinancingCase $case): bool
    {
        return $user->can('probation.manage') && $this->view($user, $case);
    }
}
