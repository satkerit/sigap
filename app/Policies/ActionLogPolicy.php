<?php

namespace App\Policies;

use App\Models\ActionLog;
use App\Models\User;

class ActionLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('cases.view');
    }

    public function view(User $user, ActionLog $actionLog): bool
    {
        if (! $user->can('cases.view')) {
            return false;
        }

        if ($user->hasAnyRole(User::OVERSEER_ROLES)) {
            return true;
        }

        $actionLog->loadMissing('resolutionStrategy.financingCase');

        $branchId = $actionLog->resolutionStrategy?->financingCase?->branch_id;

        return $branchId !== null && (int) $user->branch_id === (int) $branchId;
    }

    public function create(User $user): bool
    {
        return $user->can('strategies.manage');
    }

    public function update(User $user, ActionLog $actionLog): bool
    {
        if (! $user->can('strategies.manage')) {
            return false;
        }

        if ($user->hasAnyRole(['Super Admin', 'Head of Legal'])) {
            return true;
        }

        return (int) $user->id === (int) $actionLog->created_by;
    }

    public function delete(User $user, ActionLog $actionLog): bool
    {
        return $user->can('strategies.manage') && $user->hasAnyRole(['Super Admin', 'Head of Legal']);
    }
}
