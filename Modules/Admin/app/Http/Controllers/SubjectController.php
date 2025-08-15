<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Admin\Models\Grade;
use Modules\Admin\Models\Subject;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $query = Subject::query();

        if ($request->filled('name')) {
            $query->where('name', 'like', "%{$request->name}%");
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->is_active);
        }

        if ($request->filled('grade_id')) {
            $query->whereJsonContains('grade_ids', (int) $request->grade_id);
        }

        $subjects = $query->get();

        $subjects->each(function ($subject) {
            $subject->grades = Grade::whereIn('id', $subject->grade_ids)
                ->with('school')
                ->get();
        });

        return $this->respondOk($subjects);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'    => 'required|string|unique:schools,name',
            'is_active' => 'nullable|boolean',
            'grade_ids' => 'required|array|min:1',
            'grade_ids.*' => 'exists:grades,id',
        ]);

        $validated['name'] = strtolower($validated['name']);

        $subject = Subject::create($validated);

        return $this->respondCreated($subject);
    }

    public function show($id)
    {
        $subject = Subject::find($id);

        if (!$subject) {
            return $this->respondNotFound(null, 'Subject not found');
        }

        $subject->grades = Grade::whereIn('id', $subject->grade_ids)
            ->with('school')
            ->get();

        return $this->respondOk($subject);
    }

    public function update(Request $request, $id)
    {
        $subject = Subject::find($id);

        if (!$subject) {
            return $this->respondNotFound(null, 'Subject not found');
        }

        $validated = $request->validate([
            'name'    => 'sometimes|string|unique:subjects,name,' . $subject->id,
            'is_active' => 'sometimes|boolean',
            'grade_ids' => 'sometimes|array|min:1',
            'grade_ids.*' => 'exists:grades,id',
        ]);

        if (isset($validated['name'])) {
            $validated['name'] = strtolower($validated['name']);
        }

        $subject->update($validated);

        return $this->respondOk($subject, 'Updated successfully');
    }

    public function destroy($id)
    {
        $subject = Subject::find($id);

        if (!$subject) {
            return $this->respondNotFound(null, 'Subject not found');
        }

        $subject->delete();

        return $this->respondOk(null, 'Deleted successfully');
    }
}
