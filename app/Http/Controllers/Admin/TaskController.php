<?php

namespace App\Http\Controllers\Admin;

use App\Concerns\LocationRules;
use App\Enums\ApprovalStatus;
use App\Enums\TaskStatus;
use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use App\Models\VolunteerProfile;
use App\Notifications\TaskAssigned;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends Controller
{
    use LocationRules;

    public function index(Request $request): Response
    {
        $tasks = Task::query()
            ->with('volunteer:id,name')
            ->latest()
            ->paginate(10)
            ->withQueryString()
            ->through(fn (Task $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'description' => $t->description,
                'division' => $t->division,
                'district' => $t->district,
                'upazila' => $t->upazila,
                'status' => $t->status->value,
                'volunteer_id' => $t->volunteer_id,
                'volunteer' => $t->volunteer?->name,
                'due_date' => $t->due_date?->toDateString(),
            ]);

        // Only approved volunteers can be assigned.
        $volunteers = VolunteerProfile::query()
            ->approved()
            ->with('user:id,name')
            ->get()
            ->map(fn (VolunteerProfile $p) => [
                'id' => $p->user_id,
                'name' => $p->user->name,
                'district' => $p->district,
            ])
            ->values();

        return Inertia::render('admin/tasks/Index', [
            'tasks' => $tasks,
            'volunteers' => $volunteers,
            'statuses' => array_map(fn (TaskStatus $s) => ['value' => $s->value, 'label' => $s->label()], TaskStatus::cases()),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:1000'],
            'due_date' => ['nullable', 'date', 'after_or_equal:today'],
            'volunteer_id' => ['nullable', 'integer', Rule::exists('volunteer_profiles', 'user_id')->where('status', ApprovalStatus::Approved->value)],
            ...$this->locationRules(),
        ]);

        $task = Task::create([
            ...$validated,
            'status' => TaskStatus::Pending,
            'created_by' => $request->user()->id,
        ]);

        $this->notifyAssignee($task);

        return back()->with('status', 'Task created.');
    }

    /**
     * Assign or reassign a task to an approved volunteer.
     */
    public function assign(Request $request, Task $task): RedirectResponse
    {
        $validated = $request->validate([
            'volunteer_id' => ['required', 'integer', Rule::exists('volunteer_profiles', 'user_id')->where('status', ApprovalStatus::Approved->value)],
        ]);

        $task->update(['volunteer_id' => $validated['volunteer_id']]);

        $this->notifyAssignee($task);

        return back()->with('status', 'Task assigned.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $task->delete();

        return back()->with('status', 'Task deleted.');
    }

    private function notifyAssignee(Task $task): void
    {
        if ($task->volunteer_id) {
            User::query()->find($task->volunteer_id)?->notify(new TaskAssigned($task));
        }
    }
}
