<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Models\Task;

class TaskStatusChanged extends Notification
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(public Task $task, public string $previousStatus)
    {
        //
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
            ->subject('Statut de tâche modifié')
            ->line("Le statut de la tâche « {$this->task->nom} » est passé de {$this->previousStatus} à {$this->task->statut}.")
            ->action('Voir les tâches', route('tasks.index'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'task_status_changed',
            'task_id' => $this->task->id,
            'task_name' => $this->task->nom,
            'previous_status' => $this->previousStatus,
            'status' => $this->task->statut,
            'message' => "Le statut de la tâche « {$this->task->nom} » est passé de {$this->previousStatus} à {$this->task->statut}.",
            'url' => route('tasks.show', $this->task),
        ];
    }
}
