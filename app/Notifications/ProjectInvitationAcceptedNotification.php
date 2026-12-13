<?php

namespace App\Notifications;

use App\Models\Project;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ProjectInvitationAcceptedNotification extends Notification
{
    use Queueable;

    public function __construct(public Project $project, public User $member)
    {
    }

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Invitation acceptée')
            ->line("{$this->member->name} a rejoint le projet « {$this->project->name} ».")
            ->action('Voir le projet', route('projects.show', $this->project));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'project_invitation_accepted',
            'project_id' => $this->project->id,
            'project_name' => $this->project->name,
            'member_name' => $this->member->name,
            'url' => route('projects.show', $this->project),
        ];
    }
}
