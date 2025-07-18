<?php

namespace Modules\Task\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Task\Models\ChildTask;
use Modules\Task\Models\Task;

class ChildTaskController extends Controller
{
    public function myTasks(Request $request)
    {
        $query = ChildTask::with('task')
            ->where('child_id', Auth::id());

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if($request->filled('reward_type')){
            $query->whereHas('task', function($query) use ($request){
                $query->where('reward_type', $request->reward_type);
            });
        }

        if($request->filled('created_at')){
            $query->whereDate('created_at', $request->created_at);
        }

        return $this->respondOk($query->paginate());
    }

    public function completeTask(Request $request)
    {
        $request->validate([
            'task_id' => 'required|exists:tasks,id',
            'completion_note' => 'required|string'
        ]);

        $childTask = ChildTask::with('task')
            ->where('task_id', $request->task_id)
            ->where('child_id', Auth::id())
            ->firstOrFail();

        if ($childTask->status == 'Completed') {
            return $this->respondNotFound(null, 'Task is already Completed.');
        }

        $notes = $childTask->completion_note ?? [];
        $completionCount = collect($notes)->filter(function ($value, $key) {
            return str_starts_with($key, 'completion_note_');
        })->count();

        $nextIndex = $completionCount + 1;

        $notes["completion_note_{$nextIndex}"] = $request->completion_note;

        $childTask->update([
            'status' => 'Completed',
            'completed_at' => now(),
            'completion_note' => $notes
        ]);

        return $this->respondOk($childTask->load('task'), 'Task marked as completed.');
    }
}
