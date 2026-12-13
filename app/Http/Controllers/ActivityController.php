<?php

namespace App\Http\Controllers;

use App\Models\ProjectActivity;
use App\Models\TaskActivity;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ActivityController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();

        $taskActivities = TaskActivity::query()
            ->with(['user', 'task.project'])
            ->whereHas('task', function ($query) use ($user) {
                $query->where('creator_id', $user->id)
                    ->orWhereHas('users', fn ($query) => $query->whereKey($user->id))
                    ->orWhereHas('project', function ($query) use ($user) {
                        $query->where('user_id', $user->id)
                            ->orWhereHas('users', fn ($query) => $query->whereKey($user->id));
                    });
            })
            ->latest()
            ->take(50)
            ->get()
            ->map(fn (TaskActivity $activity) => [
                'kind' => 'task',
                'activity' => $activity,
                'created_at' => $activity->created_at,
            ]);

        $projectActivities = ProjectActivity::query()
            ->with(['user', 'project'])
            ->whereHas('project', function ($query) use ($user) {
                $query->where('user_id', $user->id)
                    ->orWhereHas('users', fn ($query) => $query->whereKey($user->id))
                    ->orWhereHas('tasks.users', fn ($query) => $query->whereKey($user->id));
            })
            ->latest()
            ->take(50)
            ->get()
            ->map(fn (ProjectActivity $activity) => [
                'kind' => 'project',
                'activity' => $activity,
                'created_at' => $activity->created_at,
            ]);

        $activities = $taskActivities
            ->merge($projectActivities)
            ->sortByDesc('created_at')
            ->take(50)
            ->values();

        return view('history.index', compact('activities'));
    }
}
