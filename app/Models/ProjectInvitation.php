<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use App\Notifications\ProjectInvitationAcceptedNotification;

class ProjectInvitation extends Model
{
    protected $fillable = [
        'project_id',
        'invited_by',
        'email',
        'token',
        'expires_at',
        'accepted_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    public function acceptFor(User $user): bool
    {
        return DB::transaction(function () use ($user): bool {
            $invitation = self::query()->whereKey($this->id)->lockForUpdate()->first();

            if (
                ! $invitation
                || $invitation->accepted_at !== null
                || $invitation->expires_at->isPast()
                || strtolower($invitation->email) !== strtolower($user->email)
            ) {
                return false;
            }

            $invitation->project->users()->syncWithoutDetaching($user);
            $invitation->update(['accepted_at' => now()]);

            ProjectActivity::create([
                'project_id' => $invitation->project_id,
                'user_id' => $user->id,
                'action' => 'invitation_accepted',
                'changes' => ['email' => $invitation->email],
            ]);

            if ($invitation->invited_by !== $user->id) {
                $invitation->inviter->notify(new ProjectInvitationAcceptedNotification(
                    $invitation->project,
                    $user,
                ));
            }

            return true;
        });
    }
}
