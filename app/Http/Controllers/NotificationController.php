<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    public function unread(): JsonResponse
    {
        $user = Auth::user();
        $unreadNotifications = $user->unreadNotifications();
        $count = $unreadNotifications->count();
        $notifications = $unreadNotifications->latest()->take(10)->get();

        return response()->json([
            'count' => $count,
            'notifications' => $notifications->map(function ($notification) {
                $data = $notification->data;
                $taskId = $data['task_id'] ?? null;

                return [
                    'id' => $notification->id,
                    'message' => $data['message'] ?? match ($data['type'] ?? null) {
                        'task_reminder' => "Rappel : la tâche « ".($data['task_name'] ?? 'Sans titre')." » approche de son échéance.",
                        'project_invitation_accepted' => ($data['member_name'] ?? 'Un membre').' a rejoint le projet « '.($data['project_name'] ?? 'Sans titre').' ».',
                        default => 'Une nouvelle activité vous concerne.',
                    },
                    'url' => $data['url'] ?? ($taskId ? route('tasks.show', $taskId) : route('history.index')),
                    'read_url' => route('notifications.read', $notification->id),
                ];
            }),
        ]);
    }

    public function read(string $notification): JsonResponse
    {
        Auth::user()->unreadNotifications()->whereKey($notification)->firstOrFail()->markAsRead();

        return response()->json(['success' => true]);
    }
}
