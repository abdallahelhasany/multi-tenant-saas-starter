<?php

namespace App\Models;

use App\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['actor_id', 'subject_email', 'action', 'from_role', 'to_role'])]
class MembershipAudit extends Model
{
    use BelongsToTenant;

    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function describe(): string
    {
        $subject = $this->subject_email;

        return match ($this->action) {
            'organisation_created' => "created the organisation",
            'invited' => "invited {$subject} as {$this->to_role}",
            'invitation_revoked' => "revoked the invitation for {$subject}",
            'joined' => "{$subject} joined as {$this->to_role}",
            'role_changed' => "changed {$subject} from {$this->from_role} to {$this->to_role}",
            'removed' => "removed {$subject} ({$this->from_role})",
            'left' => "{$subject} left the organisation",
            'ownership_transferred' => "transferred ownership to {$subject}",
            default => "{$this->action}: {$subject}",
        };
    }
}
