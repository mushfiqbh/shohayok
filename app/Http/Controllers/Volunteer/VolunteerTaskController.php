<?php

namespace App\Http\Controllers\Volunteer;

use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class VolunteerTaskController extends Controller
{
    public function dashboard(Request $request): Response
    {
        $userId = $request->user()->id;

        $tasks = Task::query()
            ->where('volunteer_id', $userId)
            ->orderByRaw("case status when 'in_progress' then 0 when 'pending' then 1 else 2 end")
            ->orderBy('due_date')
            ->get()
            ->map(fn (Task $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'description' => $t->description,
                'division' => $t->division,
                'district' => $t->district,
                'upazila' => $t->upazila,
                'status' => $t->status->value,
                'due_date' => $t->due_date?->toDateString(),
            ]);

        return Inertia::render('volunteer/Dashboard', [
            'tasks' => $tasks,
            'stats' => [
                'total' => $tasks->count(),
                'pending' => $tasks->where('status', 'pending')->count(),
                'in_progress' => $tasks->where('status', 'in_progress')->count(),
                'done' => $tasks->where('status', 'done')->count(),
            ],
            'statuses' => array_map(fn (TaskStatus $s) => ['value' => $s->value, 'label' => $s->label()], TaskStatus::cases()),
        ]);
    }

    /**
     * Only the volunteer a task is assigned to can change its status.
     */
    public function updateStatus(Request $request, Task $task): RedirectResponse
    {
        abort_unless($task->volunteer_id === $request->user()->id, 403);

        $validated = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
        ]);

        $task->update(['status' => $validated['status']]);

        return back()->with('status', 'Task status updated.');
    }
}
