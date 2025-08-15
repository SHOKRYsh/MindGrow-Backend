<?php

namespace Modules\Teacher\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\Children\Models\Child;
use Modules\Teacher\Models\Assignment;
use Modules\Teacher\Models\Homework;
use Modules\Teacher\Models\Teacher;

class AssignmentController extends Controller
{
    public function index(Request $request)
    {
        $query = Assignment::with(['teacher', 'subject', 'grade', 'student'])
            ->where('teacher_id', Auth::id());

        if ($request->filled('title')) {
            $query->where('title', 'like', '%' . $request->title . '%');
        }
        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }
        if ($request->filled('assigned_grade_id')) {
            $query->where('assigned_grade_id', $request->assigned_grade_id);
        }
        if ($request->filled('assigned_student_id')) {
            $query->where('assigned_student_id', $request->assigned_student_id);
        }
        if ($request->filled('due_date_from') && $request->filled('due_date_to')) {
            $query->whereBetween('due_date', [$request->due_date_from, $request->due_date_to]);
        } elseif ($request->filled('due_date_from')) {
            $query->where('due_date', '>=', $request->due_date_from);
        } elseif ($request->filled('due_date_to')) {
            $query->where('due_date', '<=', $request->due_date_to);
        }

        $assignments = $query->orderBy('created_at','asc')->paginate();

        return $this->respondOk($assignments);
    }

    public function show($id)
    {
        $assignment = Assignment::with(['teacher', 'subject', 'grade', 'student'])->where('teacher_id', Auth::id())->find($id);

        if (!$assignment) {
            return $this->respondNotFound(null, 'Assignment not found');
        }

        return $this->respondOk($assignment);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'              => 'required|string|max:255',
            'description'        => 'nullable|string',
            'attachments'        => 'nullable|array',
            'attachments.*'      => 'file|max:4096',
            'due_date'           => 'nullable|date',
            'parent_message'     => 'nullable|string',
            'subject_id'         => 'required|exists:subjects,id',
            'assigned_student_id' => [
                'nullable',
                'exists:children,id',
                'required_without:assigned_grade_id',
            ],
            'assigned_grade_id' => [
                'nullable',
                'exists:grades,id',
                'required_without:assigned_student_id',
            ],
        ]);

        $teacher = Auth::user();

        $teacherAssignments = Teacher::where('user_id', $teacher->id)->get();

        if(!empty($validated['assigned_grade_id']) && !empty($validated['subject_id'])) {
            $teachesGradeSubject = $teacherAssignments->contains(function ($ta) use ($validated) {
                return $ta->grade_id == $validated['assigned_grade_id']
                    && $ta->subject_id == $validated['subject_id'];
            });
        } else {
            $teachesGradeSubject = false;
        }

        $teachesStudentGrade = false;
        if (!empty($validated['assigned_student_id'])) {
            $student = Child::find($validated['assigned_student_id']);
            if ($student && $student->grade_id) {
                $teachesStudentGrade = $teacherAssignments->contains(function ($ta) use ($student) {
                    return $ta->grade_id == $student->grade_id;
                });
            }
        }

        if (!$teachesGradeSubject && !$teachesStudentGrade) {
            return $this->respondNotFound(null,'You are not authorized to assign this grade/subject or this student.');
        }

        if (!empty($validated['attachments'])) {
            $paths = [];
            foreach ($validated['attachments'] as $file) {
                $fileName = 'Assignment_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('Assignments', $fileName, 'public');
                $paths[] = Storage::url($path);
            }
            $validated['attachments'] = $paths;
        }

        $validated['teacher_id'] = $teacher->id;

        $assignment = Assignment::create($validated);

        return $this->respondCreated($assignment, 'Assignment created successfully');
    }

    public function update(Request $request, $id)
    {
        $assignment = Assignment::where('id', $id)
            ->where('teacher_id', auth()->id())
            ->firstOrFail();

        $validated = $request->validate([
            'title'              => 'sometimes|string|max:255',
            'description'        => 'nullable|string',
            'attachments'        => 'nullable|array',
            'attachments.*'      => 'file|max:4096',
            'due_date'           => 'nullable|date',
            'parent_message'     => 'nullable|string',
            'subject_id'         => 'sometimes|exists:subjects,id',
            'assigned_student_id'=> [
                'nullable',
                'exists:children,id',
                'required_without:assigned_grade_id',
            ],
            'assigned_grade_id'  => [
                'nullable',
                'exists:grades,id',
                'required_without:assigned_student_id',
            ],
        ]);

        $teacher = Auth::user();
        $teacherAssignments = Teacher::where('user_id', $teacher->id)->get();

        $teachesGradeSubject = false;
        if (!empty($validated['assigned_grade_id']) && !empty($validated['subject_id'])) {
            $teachesGradeSubject = $teacherAssignments->contains(function ($ta) use ($validated) {
                return $ta->grade_id == $validated['assigned_grade_id']
                    && $ta->subject_id == $validated['subject_id'];
            });
        }

        $teachesStudentGrade = false;
        if (!empty($validated['assigned_student_id'])) {
            $student = Child::find($validated['assigned_student_id']);
            if ($student && $student->grade_id) {
                $teachesStudentGrade = $teacherAssignments->contains(function ($ta) use ($student) {
                    return $ta->grade_id == $student->student->grade_id;
                });
            }
        }

        if (!$teachesGradeSubject && !$teachesStudentGrade) {
            return $this->respondNotFound(null, 'You are not authorized to assign this grade/subject or this student.');
        }

        if (!empty($validated['attachments'])) {
            if (!empty($assignment->attachments)) {
                foreach ($assignment->attachments as $oldAttachment) {
                    $oldPath = str_replace('/storage/', '', $oldAttachment);
                    if (Storage::disk('public')->exists($oldPath)) {
                        Storage::disk('public')->delete($oldPath);
                    }
                }
            }
            $paths = [];
            foreach ($validated['attachments'] as $file) {
                $fileName = 'Assignment_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
                $path = $file->storeAs('Assignments', $fileName, 'public');
                $paths[] = Storage::url($path);
            }
            $validated['attachments'] = $paths;
        }

        $assignment->update($validated);

        return $this->respondOk($assignment, 'Assignment updated successfully');
    }


    public function destroy($id)
    {
        $assignment = Assignment::where('id', $id)
            ->where('teacher_id', auth()->id())
            ->firstOrFail();

        if (!$assignment) {
            return $this->respondNotFound(null, 'Assignment not found');
        }
        if (!empty($assignment->attachments)) {
            foreach ($assignment->attachments as $attachment) {
                $path = str_replace('/storage/', '', $attachment);
                if (Storage::disk('public')->exists($path)) {
                    Storage::disk('public')->delete($path);
                }
            }
        }
        $assignment->delete();

        return $this->respondOk(null, 'Assignment deleted successfully');
    }

    public function assignmentStatistics($id)
    {
        $teacherId = Auth::id();

        $assignment = Assignment::where('id', $id)
            ->where('teacher_id', $teacherId)
            ->first();

        if (!$assignment) {
            return $this->respondNotFound(null, 'Assignment not found or you are not authorized.');
        }

        $assignedStudentIds = collect();
        // Directly assigned student
        if ($assignment->assigned_student_id) {
            $assignedStudentIds->push($assignment->assigned_student_id);
        }

        if ($assignment->assigned_grade_id) {
            $gradeStudents = Child::where('grade_id', $assignment->assigned_grade_id)
                ->pluck('id');
            $assignedStudentIds = $assignedStudentIds->merge($gradeStudents);
        }

        $assignedStudentIds = $assignedStudentIds->unique();

        $assigned_users_count = $assignedStudentIds->count();

        $totalSent = $assignment->homeworks()->count();
        $totalReviewed = $assignment->homeworks()->where('status', 'Reviewed')->count();
        
        $totalAwaiting = $assigned_users_count-$totalSent;
        
        $totalOverdue = $assignment->homeworks()
            ->whereNotNull('created_at')
            ->where('created_at', '>', $assignment->due_date)
            ->count();

        $assignment->total_sent = $totalSent;
        $assignment->total_reviewed = $totalReviewed;
        $assignment->total_awaiting = $totalAwaiting;
        $assignment->total_overdue = $totalOverdue;
        return $this->respondOk($assignment, 'Assignment statistics fetched successfully.');
    }

    public function assignmentStatisticsForChild($childId)
    {
        $child = Child::with(['assignments', 'gradeAssignments'])->find($childId);

        if (!$child) {
            return $this->respondNotFound(null, 'Child not found.');
        }

        $allAssignments = $child->assignments->merge($child->gradeAssignments);

        $totalAssignments = $allAssignments->count();

        $submitted = 0;
        $overdue = 0;
        $awaiting = 0;
        $reviewed = 0;

        foreach ($allAssignments as $assignment) {
            $homework = $assignment->homeworks()->where('child_id', $child->id)->first();

            if ($homework) {
                $submitted++;
                if ($homework->status === 'Reviewed') {
                    $reviewed++;
                }
                if ($homework->created_at > $assignment->due_date) {
                    $overdue++;
                }
            } else {
                $awaiting++;
            }
        }

        $child->assignments_stats = [
            'total_assignments' => $totalAssignments,
            'submitted'         => $submitted,
            'overdue'           => $overdue,
            'awaiting'          => $awaiting,
            'reviewed'          => $reviewed,
        ];

        return $this->respondOk($child, 'Child assignments statistics fetched successfully.');
    }

    public function getLastHomeWorks(Request $request)
    {
        $teacherId = Auth::id();
        $childId = $request->query('child_id');
        $assignmentId = $request->query('assignment_id');

        $homeworksQuery = Homework::with(['child', 'assignment'])
            ->whereHas('assignment', function ($query) use ($teacherId, $assignmentId) {
                $query->where('teacher_id', $teacherId);
                if ($assignmentId) {
                    $query->where('id', $assignmentId);
                }
            });

        if ($childId) {
            $homeworksQuery->where('child_id', $childId);
        }

        $homeworksQuery->latest();

        $homeworks = $homeworksQuery->paginate();

        if ($homeworks->isEmpty()) {
            return $this->respondNotFound(null, 'No homeworks found for your assignments.');
        }

        $homeworks->getCollection()->transform(function ($hw) {
            $hw->is_overdue = false;
            if ($hw->assignment && $hw->assignment->due_date) {
                $hw->is_overdue = $hw->created_at > $hw->assignment->due_date;
            }
            return $hw;
        });

        return $this->respondOk($homeworks, 'Homeworks fetched successfully.');
    }




    public function gradeHomework(Request $request, $homeworkId)
    {
        $teacherId = Auth::id();

        $homework = Homework::with('assignment')->find($homeworkId);

        if (!$homework) {
            return $this->respondNotFound(null, 'Homework not found.');
        }

        if ($homework->assignment->teacher_id != $teacherId) {
            return $this->respondNotFound(null, 'You are not authorized to grade this homework.');
        }

        $validated = $request->validate([
            'grade' => 'required|string|in:' . implode(',', Homework::ALLOWED_GRADES),
        ]);

        $homework->update([
            'grade' => $validated['grade'],
            'status' => 'Reviewed',
        ]);
        $homework->save();

        return $this->respondOk($homework, 'Homework graded successfully.');
    }


}
