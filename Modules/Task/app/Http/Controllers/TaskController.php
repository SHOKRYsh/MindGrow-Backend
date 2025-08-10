<?php

namespace Modules\Task\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Modules\Children\Models\Child;
use Modules\Task\Models\ChildTask;
use Modules\Task\Models\Task;
use Illuminate\Support\Facades\Storage;

class TaskController extends Controller
{
    public function myTasks(Request $request)
    {
        $query = Task::with(['childTasks.child'])
            ->where('parent_id', Auth::id());

        if ($request->filled('title')) {
            $query->where('title', 'like', '%' . $request->title . '%');
        }

        if ($request->filled('status')) {
            $query->whereHas('childTasks', function ($q) use ($request) {
                $q->where('status', $request->status);
            });
        }

        $tasks = $query->orderBy('created_at', 'desc')->paginate();

        return $this->respondOk($tasks, 'Tasks fetched successfully.');
    }

    public function show($id)
    {
        $task = Task::with(['childTasks.child'])
            ->where('parent_id', Auth::id())
            ->find($id);

        if (! $task) {
            return $this->respondNotFound(null, 'Task not found or unauthorized.');
        }

        return $this->respondOk($task, 'Task fetched successfully.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'description' => 'nullable|string',
            'reward_amount' => 'required|numeric|min:0',
            'reward_type' => 'required|in:stars,money',
            'due_date' => 'required|date_format:Y-m-d H:i:s',
            'children' => 'required|array|min:1',
            'children.*' => 'exists:children,id',
            'repeat' => 'nullable|in:daily,weekly,monthly,yearly',
            'end_date' => 'nullable|date_format:Y-m-d H:i:s',

        ]);

        $parentId = Auth::id();

        $validChildren = Child::where('parent_id', $parentId)
            ->whereIn('id', $request->children)
            ->pluck('id')
            ->toArray();

        if (count($validChildren) !== count($request->children)) {
            return $this->respondNotFound(null, 'One or more selected children are not attached to you.');
        }

        $task = Task::create([
            'parent_id' => Auth::id(),
            'title' => $request->title,
            'description' => $request->description,
            'reward_amount' => $request->reward_amount,
            'reward_type' => $request->reward_type,
            'due_date' => $request->due_date,
            'repeat' => $request->repeat,
            'end_date' => $request->end_date,
        ]);

        foreach ($request->children as $childId) {
            ChildTask::create([
                'child_id' => $childId,
                'task_id' => $task->id,
            ]);
        }

        return $this->respondOk($task->load('childTasks'),'Task created successfully.');
    }

    public function update(Request $request, $id)
    {
        $task = Task::where('parent_id', Auth::id())->find($id);

        if (!$task) {
            return $this->respondNotFound(null, 'Task not found or unauthorized.');
        }

        $request->validate([
            'title' => 'nullable|string',
            'description' => 'nullable|string',
            'reward_amount' => 'nullable|numeric|min:0',
            'due_date' => 'nullable|date',
            'repeat' => 'nullable|in:daily,weekly,monthly,yearly',
            'end_date' => 'nullable|date',
        ]);



        $task->update($request->only([
            'title', 'description', 'reward_amount', 'due_date', 'repeat', 'end_date'
        ]));
        $task->save();

        return $this->respondOk($task, 'Task updated successfully.');
    }

    public function destroy($id)
    {
        $task = Task::where('parent_id', Auth::id())->find($id);

        if (! $task) {
            return $this->respondNotFound(null, 'Task not found or unauthorized.');
        }

        $task->delete();

        return $this->respondOk(null, 'Task deleted successfully.');
    }

    public function approveTask($task_id)
    {
        $task = Task::find($task_id);
        if($task->parent_id != Auth::id())
        {
            return $this->respondNotFound(null, 'Unauthorized: You do not own this task.');
        }

        $childTask = ChildTask::where('task_id', $task_id)->first();
        if (!$childTask) {
            return $this->respondNotFound(null, 'Child task not found.');
        }

        if ($childTask->status == 'Approved' && $childTask->approved_at != null) {
            return $this->respondNotFound(null, 'This task is approved yet, and the reward given.');
        }

        $childTask->update([
            'status' => 'Approved',
            'approved_at' => now()
        ]);

        $parent = $childTask->task->parent;
        $child = $childTask->child;

        // Use wallet or stars based on reward_type
        if ($childTask->task->reward_type === 'money') {
            if ($parent->wallet < $childTask->task->reward_amount) {
                return $this->respondNotFound(null, 'Insufficient balance.');
            }
        }

        DB::beginTransaction();
        try {
            $childTask->update([
                'status'      => 'Approved',
                'approved_at' => now()
            ]);

            if ($childTask->task->reward_type === 'money') {
                $parent->wallet -= $childTask->task->reward_amount;
                $child->wallet  += $childTask->task->reward_amount;
            } else {
                $child->stars = ($child->stars ?? 0) + $childTask->task->reward_amount;
            }

            $parent->save();
            $child->save();

            DB::commit();
            return $this->respondOk($childTask, 'Task approved and reward transferred.');
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondNotFound(null, 'An error occurred while approving the task. Please try again.');
        }
    }

    public function rejectTask(Request $request, $task_id)
    {
        $request->validate([
            'rejection_message' => 'required|string'
        ]);

        $task=Task::find($task_id);
        if($task->parent_id != Auth::id())
        {
            return $this->respondNotFound(null, 'Unauthorized: You do not own this task.');
        }

        $childTask = ChildTask::where('task_id', $task_id)->first();

        if (!$childTask) {
            return $this->respondNotFound(null, 'Child task not found.');
        }
        if ($childTask->task->parent_id !== Auth::id()) {
            return $this->respondNotFound(null, 'Unauthorized: You do not own this task.');
        }
        if($childTask->status == 'Approved' && $childTask->approved_at != null)
        {
            return $this->respondNotFound(null,'This task is approved yet, and the reward given.');
        }

        $notes = $childTask->completion_note ?? [];

        $rejectionCount = collect($notes)->filter(function ($value, $key) {
            return str_starts_with($key, 'rejection_message_');
        })->count();

        $nextIndex = $rejectionCount + 1;

        $notes["rejection_message_{$nextIndex}"] = $request->rejection_message;

        $childTask->update([
            'status' => 'Rejected',
            'completion_note' => $notes
        ]);

        return $this->respondOk($childTask, 'Task rejected successfully.');
    }


    public function transferToChild(Request $request)
    {
        $request->validate([
            'child_id' => 'required|exists:children,id',
            'amount' => 'required|numeric|min:0.1'
        ]);

        $parent = Auth::user();
        $child = Child::where('id', $request->child_id)
            ->where('parent_id', $parent->id)
            ->first();

        if (!$child) {
            return $this->respondNotFound(null, 'Unauthorized: This child is not attached to you.');
        }

        if ($parent->wallet < $request->amount) {
            return $this->respondNotFound(null, 'Insufficient balance.');
        }

        DB::beginTransaction();
        try {
            $parent->wallet -= $request->amount;
            $child->wallet  += $request->amount;

            $parent->save();
            $child->save();

            DB::commit();
            return $this->respondOk(null, "Transferred {$request->amount} successfully to {$child->name}'s wallet.");
        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondNotFound(null, 'An error occurred while transferring the amount. Please try again.');
        }
    }

    public function childTaskSummary()
    {
        $parentId = Auth::id();
        $children = Child::where('parent_id', $parentId)->get();
        $summary = [];
        foreach ($children as $child) {
            $childId = $child->id;
            $childName = $child->name;
            $childProfileImage = $child->profile_image;
            $childWallet = $child->wallet;
            $childStars = $child->stars;
            $completedCount = ChildTask::whereHas('task', function ($q) use ($parentId) {
                    $q->where('parent_id', $parentId);
                })
                ->where('child_id', $childId)
                ->where('status', 'Completed')
                ->count();
            $pendingCount = ChildTask::whereHas('task', function ($q) use ($parentId) {
                    $q->where('parent_id', $parentId);
                })
                ->where('child_id', $childId)
                ->where('status', 'Pending')
                ->count();
            $rejectedCount = ChildTask::whereHas('task', function ($q) use ($parentId) {
                    $q->where('parent_id', $parentId);
                })
                ->where('child_id', $childId)
                ->where('status', 'Rejected')
                ->count();
            $approvedCount = ChildTask::whereHas('task', function ($q) use ($parentId) {
                    $q->where('parent_id', $parentId);
                })
                ->where('child_id', $childId)
                ->where('status', 'Approved')
                ->count();
            $summary[] = [
                'child_id'    => $childId,
                'child_name'  => $childName,
                'child_profile_image'  => $childProfileImage,
                'child_wallet'=> $childWallet,
                'child_stars' => $childStars,
                'approved'    => $approvedCount,
                'completed'   => $completedCount,
                'rejected'    => $rejectedCount,
                'pending'     => $pendingCount,
            ];
        }
        return $this->respondOk($summary, 'Child task stats fetched successfully.');
    }
}
