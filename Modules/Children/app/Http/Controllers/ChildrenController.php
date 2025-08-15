<?php

namespace Modules\Children\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\Admin\Models\Grade;
use Modules\Auth\Models\User;
use Modules\Children\Models\Child;
use Modules\Teacher\Models\Teacher;

class ChildrenController extends Controller
{
    public function myChildren(Request $request)
    {
        $parentId = Auth::id();
        $query = Child::where('parent_id', $parentId);

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }
        if ($request->filled('gender')) {
            $query->where('gender', $request->gender);
        }
        if ($request->filled('date_of_birth')) {
            $query->where('date_of_birth', $request->date_of_birth);
        }

        $children = $query->get();
        return $this->respondOk($children, 'Children fetched successfully.');
    }

    public function show($child_id)
    {
        $parentId = Auth::id();
        $child = Child::where('parent_id', $parentId)->find($child_id);
        if (!$child) {
            return $this->respondNotFound(null, 'Child not found or not attached to you.');
        }
        return $this->respondOk($child, 'Child fetched successfully.');
    }

    public function createChild(Request $request)
    {
        $request->validate([
            'name' => 'required|string',
            'gender' => 'required|in:male,female',
            'date_of_birth' => 'required|date',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'grade_id' => 'nullable|exists:grades,id',
        ]);

        $parent = User::find(Auth::id());

        $loginCode = uniqid('child_', true);

        $profileImagePath = null;

        if ($request->hasFile('profile_image')) {
            $image = $request->file('profile_image');
            $imageName = 'Child_' . time() . '.' . $image->getClientOriginalExtension();
            $path = $image->storeAs('Children', $imageName, 'public');
            $profileImagePath = Storage::url($path);
        }

        if ($request->has('grade_id')) {
            $grade=Grade::find($request->grade_id);
            if (!$grade->is_active) {
                return $this->respondCreated(null, 'The selected grade is not active.');
            }
        } 

        $child = Child::create([
            'parent_id' => $parent->id,
            'name' => $request->name,
            'gender' => $request->gender,
            'date_of_birth' => $request->date_of_birth,
            'login_code' => $loginCode,
            'profile_image' => $profileImagePath,
        ]);
        $child->assignRole('Child');

        return $this->respondOk($child, 'Child created successfully.');
    }
            
    public function updateChild(Request $request, $child_id)
    {
        $parentId = Auth::id();
        $child = Child::where('parent_id', $parentId)->find($child_id);

        if (!$child) {
            return $this->respondNotFound(null, 'Child not found or not attached to you.');
        }

        $request->validate([
            'name' => 'sometimes|string',
            'gender' => 'sometimes|in:male,female',
            'date_of_birth' => 'sometimes|date',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'grade_id' => 'nullable|exists:grades,id',
        ]);

        if ($request->hasFile('profile_image')) {
            if ($child->profile_image) {
                $oldPath = str_replace('/storage/', '', $child->profile_image);
                Storage::disk('public')->delete($oldPath);
            }
            $image = $request->file('profile_image');
            $imageName = 'Child_' . time() . '.' . $image->getClientOriginalExtension();
            $path = $image->storeAs('Children', $imageName, 'public');
            $child->profile_image = Storage::url($path);
        }

        if ($request->has('grade_id')) {
            $grade = Grade::find($request->grade_id);
            if (!$grade->is_active) {
                return $this->respondCreated(null, 'The selected grade is not active.');
            }
        }

        $child->fill($request->only(['name', 'gender', 'date_of_birth', 'grade_id']))->save();

        return $this->respondOk($child, 'Child profile updated successfully.');
    }

    public function getMyChildrenAssignments(Request $request)
    {
        $parentId = Auth::id();
        $childId = $request->query('child_id');
        
        $childrenQuery = Child::where('parent_id', $parentId)
            ->with([
                'assignments' => function ($q) {
                    $q->with(['teacher', 'subject', 'grade'])
                    ->orderBy('created_at', 'desc');
                },
                'gradeAssignments' => function ($q) {
                    $q->with(['teacher', 'subject', 'grade'])
                    ->orderBy('created_at', 'desc');
                }
            ]);


        if ($childId) {
            $childrenQuery->where('id', $childId);
        }

        $children = $childrenQuery->get();

        if ($children->isEmpty()) {
            return $this->respondNotFound(null, 'No children found or no assignments available.');
        }
        $children->each(function ($child) {
            $child->all_assignments = $child->assignments
                ->merge($child->gradeAssignments)
                ->sortByDesc('created_at')
                ->values();
        });

        return $this->respondOk($children, 'Children assignments fetched successfully.');
    }

    public function getMyChildrenTeachers(Request $request)
    {
        $parentId = Auth::id();
        $childId = $request->input('child_id');

        $childrenQuery = Child::where('parent_id', $parentId);

        if ($childId) {
            $childrenQuery->where('id', $childId);
        }

        $children = $childrenQuery->get(['id', 'name', 'grade_id']);

        if ($children->isEmpty()) {
            return $this->respondNotFound(null, 'No children found for this parent.');
        }

        $gradeIds = $children->pluck('grade_id')->filter()->unique();

        $teachers = Teacher::with(['user', 'grade', 'subject'])
            ->whereIn('grade_id', $gradeIds)
            ->get();

        $children->transform(function ($child) use ($teachers) {
            $child->teachers = $teachers->where('grade_id', $child->grade_id)->values();
            return $child;
        });

        return $this->respondOk($children, 'Children with their teachers fetched successfully.');
    }

}
