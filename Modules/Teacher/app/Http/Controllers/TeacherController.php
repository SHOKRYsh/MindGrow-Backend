<?php

namespace Modules\Teacher\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Admin\Models\Subject;
use Modules\Children\Models\Child;
use Modules\Teacher\Models\Teacher;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        $query = Teacher::query()
            ->with(['user', 'grade', 'subject']);

        if ($request->filled('grade_id')) {
            $query->where('grade_id', $request->grade_id);
        }

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        $user = Auth::user();
        if ($user && $user->hasRole('Teacher')) {
            $query->where('user_id', Auth::id());
        }

        return $this->respondOk($query->paginate());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'grade_id'   => 'required|exists:grades,id',
            'subject_id' => 'required|exists:subjects,id',
        ]);

        $user = Auth::user();

        $subject = Subject::where('id', $validated['subject_id'])
            ->whereJsonContains('grade_ids', (string) $validated['grade_id'])
            ->first();

        if (!$subject) {
            return $this->respondNotFound(null, 'The subject is not assigned to the selected grade.');
        }

        $exists = Teacher::where('grade_id', $validated['grade_id'])
            ->where('subject_id', $validated['subject_id'])
            ->exists();

        if ($exists) {
            return $this->respondNotFound(null, 'This grade and subject combination is already assigned to another teacher.');
        }

        $teacherAssignment = Teacher::create([
            'user_id'    => $user->id,
            'grade_id'   => $validated['grade_id'],
            'subject_id' => $validated['subject_id'],
        ]);

        return $this->respondCreated($teacherAssignment);
    }

    public function show($id)
    {
        $teacherAssignment = Teacher::with(['user', 'grade', 'subject'])->find($id);

        if (!$teacherAssignment) {
            return $this->respondNotFound(null, 'Teacher assignment not found.');
        }

        return $this->respondOk($teacherAssignment);
    }

    public function update(Request $request, $id)
    {
        $teacherAssignment = Teacher::find($id);

        if (!$teacherAssignment) {
            return $this->respondNotFound(null, 'Teacher assignment not found.');
        }

        if (Auth::user()->hasRole('Teacher') && $teacherAssignment->user_id !== Auth::id()) {
            return $this->respondNotFound(null,'You are not allowed to update this assignment.');
        }

        $validated = $request->validate([
            'grade_id'   => 'sometimes|exists:grades,id',
            'subject_id' => 'sometimes|exists:subjects,id',
        ]);

        $gradeId = $validated['grade_id'] ?? $teacherAssignment->grade_id;
        $subjectId = $validated['subject_id'] ?? $teacherAssignment->subject_id;

        $subject = Subject::where('id', $subjectId)
            ->whereJsonContains('grade_ids', (string) $gradeId)
            ->first();

        if (!$subject) {
            return $this->respondNotFound(null, 'The subject is not assigned to the selected grade.');
        }

        $exists = Teacher::where('grade_id', $gradeId)
            ->where('subject_id', $subjectId)
            ->where('id', '!=', $teacherAssignment->id)
            ->exists();

        if ($exists) {
            return $this->respondNotFound(null, 'This grade and subject combination is already assigned to another teacher.');
        }

        $teacherAssignment->update($validated);

        return $this->respondOk($teacherAssignment, 'Updated successfully');
    }

    public function destroy($id)
    {
        $teacherAssignment = Teacher::find($id);

        if (!$teacherAssignment) {
            return $this->respondNotFound(null, 'Teacher assignment not found.');
        }

        if (Auth::user()->hasRole('Teacher') && $teacherAssignment->user_id !== Auth::id()) {
            return $this->respondNotFound(null, 'You are not allowed to delete this assignment.');
        }

        $teacherAssignment->delete();

        return $this->respondOk(null, 'Deleted successfully');
    }

    public function showMyGradeSubjects()
    {
        $user = Auth::user();

        $teacherAssignments = Teacher::with(['grade', 'subject'])
            ->where('user_id', $user->id)
            ->get();

        $teacherAssignments->transform(function ($assignment) {
            $assignment->students_count = Child::where('grade_id', $assignment->grade_id)->count();
            return $assignment;
        });

        return $this->respondOk($teacherAssignments);
    }

    public function getStudentsOfGrade(Request $request, $gradeId)
    {
        $teacherId = Auth::id();

        $teachesGrade = Teacher::where('user_id', $teacherId)
            ->where('grade_id', $gradeId)
            ->exists();

        if (!$teachesGrade) {
            return $this->respondNotFound(null, 'You are not authorized to view this grade.');
        }

        $childrenQuery = Child::where('grade_id', $gradeId);

        if ($request->filled('name')) {
            $childrenQuery->where('name', 'like', '%' . $request->name . '%');
        }

        $children = $childrenQuery->get();

        if ($children->isEmpty()) {
            return $this->respondNotFound(null, 'No students found for this grade.');
        }

        return $this->respondOk($children, 'Students fetched successfully.');
    }

}
