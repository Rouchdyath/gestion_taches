<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskAssignmentNotification extends Notification
{
    use Queueable;

    public function __construct(public Task $task, public string $type = 'task_assigned')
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
            ->subject($this->type === 'project_task_created' ? 'Nouvelle tâche dans votre projet' : 'Une tâche vous a été attribuée')
            ->line($this->message())
            ->action('Voir la tâche', route('tasks.show', $this->task));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => $this->type,
            'task_id' => $this->task->id,
            'task_name' => $this->task->nom,
            'project_id' => $this->task->project_id,
            'project_name' => $this->task->project?->name,
            'message' => $this->message(),
            'url' => route('tasks.show', $this->task),
        ];
    }

    private function message(): string
    {
        return $this->type === 'project_task_created'
            ? "Une nouvelle tâche « {$this->task->nom} » a été ajoutée au projet « {$this->task->project?->name} »."
            : "Vous avez été assigné à la tâche « {$this->task->nom} ».";
    }
}
