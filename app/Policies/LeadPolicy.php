<?php

namespace App\Policies;

use App\Models\Lead;
use App\Models\User;

class LeadPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Lead $lead): bool
    {
        return $user->canRouteLeads() || (int) $lead->assigned_to === (int) $user->getKey();
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function reassign(User $user, Lead $lead): bool
    {
        return $user->canRouteLeads();
    }

    public function contact(User $user, Lead $lead): bool
    {
        return $user->canRouteLeads() || (int) $lead->assigned_to === (int) $user->getKey();
    }

    public function close(User $user, Lead $lead): bool
    {
        return $this->contact($user, $lead);
    }
}
