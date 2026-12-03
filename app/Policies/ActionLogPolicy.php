<?php

namespace App\Policies;

use App\Models\ActionLog;
use App\Models\User;

class ActionLogPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ActionLog $actionLog): bool
    {
        if ($user->hasAnyRole(User::OVERSEER_ROLES)) {
            return true;
        }

        $actionLog->loadMissing('resolutionStrategy.financingCase');

        $branchId = $actionLog->resolutionStrategy?->financingCase?->branch_id;

        return $branchId !== null && (int) $user->branch_id === (int) $branchId;
    }

    public function create(User $user): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Head of Legal', 'Legal Officer']);
    }

    public function update(User $user, ActionLog $actionLog): bool
    {
        if ($user->hasAnyRole(['Super Admin', 'Head of Legal'])) {
            return true;
        }

        return $user->id === $actionLog->created_by;
    }

    public function delete(User $user, ActionLog $actionLog): bool
    {
        return $user->hasAnyRole(['Super Admin', 'Head of Legal']);
    }
}
