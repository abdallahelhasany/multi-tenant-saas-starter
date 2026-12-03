<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\User;
use App\Tenancy\CurrentTenant;

class ProjectPolicy
{
    public function __construct(private CurrentTenant $current) {}

    public function viewAny(User $user): bool
    {
        return $this->current->allows($user, 'projects.view');
    }

    public function view(User $user, Project $project): bool
    {
        return $this->inTenant($project) && $this->current->allows($user, 'projects.view');
    }

    public function create(User $user): bool
    {
        return $this->current->allows($user, 'projects.create');
    }

    public function update(User $user, Project $project): bool
    {
        return $this->inTenant($project) && $this->current->allows($user, 'projects.update');
    }

    public function delete(User $user, Project $project): bool
    {
        return $this->inTenant($project) && $this->current->allows($user, 'projects.delete');
    }

    private function inTenant(Project $project): bool
    {
        return $project->tenant_id === $this->current->id();
    }
}
