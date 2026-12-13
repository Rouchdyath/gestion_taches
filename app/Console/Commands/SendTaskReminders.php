<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use App\Models\Task;
use App\Notifications\TaskReminder;
use Illuminate\Support\Facades\Notification;

#[Signature('tasks:send-reminders')]
#[Description('Envoyer les rappels de tâches arrivés à échéance')]
class SendTaskReminders extends Command
{
    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tasks = Task::with(['creator', 'users'])
            ->whereNotNull('reminder_at')
            ->whereNull('reminder_sent_at')
            ->where('reminder_at', '<=', now())
            ->where('statut', '!=', 'Terminée')
            ->get();

        foreach ($tasks as $task) {
            $recipients = $task->users->push($task->creator)->unique('id');
            Notification::send($recipients, new TaskReminder($task));
            $task->update(['reminder_sent_at' => now()]);
        }

        $this->info("{$tasks->count()} rappel(s) envoyé(s).");

        return Command::SUCCESS;
    }
}
