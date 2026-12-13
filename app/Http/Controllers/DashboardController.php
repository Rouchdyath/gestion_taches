<?php

namespace App\Http\Controllers;

use App\Models\TaskActivity;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        $myTasks = $user->createdTasks()->with('users')->latest()->get();
        $assignedTasks = $user->tasks()->with('creator')->latest()->get();
        $projects = $user->projects()
            ->withCount([
                'tasks',
                'tasks as completed_tasks_count' => fn ($query) => $query->where('statut', 'Terminée'),
            ])
            ->orWhereHas('tasks.users', function ($query) use ($user) {
                $query->whereKey($user->id);
            })
            ->orWhereHas('users', function ($query) use ($user) {
                $query->whereKey($user->id);
            })
            ->latest()
            ->get();

        $recentActivities = TaskActivity::with(['user', 'task'])
            ->whereHas('task', function ($query) use ($user) {
                $query->where('creator_id', $user->id)
                    ->orWhereHas('users', function ($query) use ($user) {
                        $query->whereKey($user->id);
                    })
                    ->orWhereHas('project.users', function ($query) use ($user) {
                        $query->whereKey($user->id);
                    });
            })
            ->latest()
            ->take(3)
            ->get();

        return view('dashboard', compact('myTasks', 'assignedTasks', 'projects', 'recentActivities'));
    }
}