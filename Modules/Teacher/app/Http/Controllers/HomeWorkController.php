<?php

namespace Modules\Teacher\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Modules\Children\Models\Child;
use Modules\Teacher\Models\Assignment;
use Modules\Teacher\Models\Homework;

class HomeWorkController extends Controller
{
    public function index(Request $request)
    {
        $parentId = Auth::id();

        $query = Homework::with(['child', 'assignment'])
            ->whereHas('child', function ($q) use ($parentId) {
                $q->where('parent_id', $parentId);
            });

        if ($request->filled('child_id')) {
            $query->where('child_id', $request->child_id);
        }

        if ($request->filled('assignment_id')) {
            $query->where('assignment_id', $request->assignment_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from') && $request->filled('date_to')) {
            $query->whereBetween('created_at', [$request->date_from, $request->date_to]);
        } elseif ($request->filled('date_from')) {
            $query->where('created_at', '>=', $request->date_from);
        } elseif ($request->filled('date_to')) {
            $query->where('created_at', '<=', $request->date_to);
        }

        $homework = $query->latest()->paginate();

        return $this->respondOk($homework, 'Homework fetched successfully.');
    }

    public function store(Request $request)
    {
        $parentId = Auth::id();
        
        $validated = $request->validate([
            'child_id'      => [
                'required',
                Rule::exists('children', 'id')->where(function ($query) use ($parentId) {
                    $query->where('parent_id', $parentId);
                }),
            ],
            'assignment_id' => 'required|exists:assignments,id',
            'attachments'   => 'nullable|array',
            'attachments.*' => 'file|max:4096',
            'notes'         => 'nullable|string',
        ]);

        $child = Child::findOrFail($validated['child_id']);

        $assignmentExists = Assignment::where('id', $validated['assignment_id'])
            ->where(function ($q) use ($child) {
                $q->where('assigned_student_id', $child->id)
                ->orWhere('assigned_grade_id', $child->grade_id);
            })
            ->exists();

        if (! $assignmentExists) {
            return $this->respondNotFound(null, 'This assignment is not assigned to the selected child.');
        }

        if (!empty($validated['attachments'])) {
            $paths = [];
            foreach ($validated['attachments'] as $file) {
                $fileName = 'Homework_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('Homework', $fileName, 'public');
                $paths[] = Storage::url($path);
            }
            $validated['attachments'] = $paths;
        }

        $homework = Homework::create($validated);

        return $this->respondCreated($homework, 'Homework created successfully.');
    }

    public function show($id)
    {
        $parentId = Auth::id();

        $homework = Homework::with(['child', 'assignment'])
            ->whereHas('child', function ($q) use ($parentId) {
                $q->where('parent_id', $parentId);
            })
            ->find($id);

        if (!$homework) {
            return $this->respondNotFound(null, 'Homework not found.');
        }

        return $this->respondOk($homework, 'Homework fetched successfully.');
    }

    public function update(Request $request, $id)
    {
        $parentId = Auth::id();

        $homework = Homework::whereHas('child', function ($q) use ($parentId) {
                $q->where('parent_id', $parentId);
            })
            ->findOrFail($id);

        $validated = $request->validate([
            'attachments'   => 'nullable|array',
            'attachments.*' => 'file|max:4096',
            'notes'         => 'nullable|string',
        ]);

        if (!empty($validated['attachments'])) {
            if (!empty($homework->attachments)) {
                foreach ($homework->attachments as $oldFile) {
                    $oldPath = str_replace('/storage/', '', $oldFile);
                    if (Storage::disk('public')->exists($oldPath)) {
                        Storage::disk('public')->delete($oldPath);
                    }
                }
            }

            $paths = [];
            foreach ($validated['attachments'] as $file) {
                $fileName = 'Homework_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('Homework', $fileName, 'public');
                $paths[] = Storage::url($path);
            }
            $validated['attachments'] = $paths;
        }

        $homework->update($validated);

        return $this->respondOk($homework, 'Homework updated successfully');
    }

    public function destroy($id)
    {
        $parentId = Auth::id();

        $homework = Homework::whereHas('child', function ($q) use ($parentId) {
                $q->where('parent_id', $parentId);
            })
            ->findOrFail($id);

        if (!empty($homework->attachments)) {
            foreach ($homework->attachments as $file) {
                $path = str_replace('/storage/', '', $file);
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }

        $homework->delete();

        return $this->respondOk(null, 'Homework deleted successfully');
    }
}
