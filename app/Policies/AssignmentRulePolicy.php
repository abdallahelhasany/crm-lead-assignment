<?php

namespace App\Policies;

use App\Models\AssignmentRule;
use App\Models\User;

class AssignmentRulePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, AssignmentRule $rule): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, AssignmentRule $rule): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, AssignmentRule $rule): bool
    {
        return $user->isAdmin();
    }
}
