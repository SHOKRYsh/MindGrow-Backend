<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Admin\Models\Grade;
use Modules\Admin\Models\Subject;

class GradeController extends Controller
{
    public function index(Request $request)
    {
        $query = Grade::query();

        if ($request->has('name')) {
            $query->where('name', 'like', "%{$request->name}%");
        }
        if ($request->has('school_id')) {
            $query->where('school_id', $request->school_id);
        }
        if ($request->has('is_active')) {
            $query->where('is_active', $request->is_active);
        }
        $grades = $query->with(['school'])->paginate();

        $gradeIds = $grades->pluck('id')->map(fn($id) => (string) $id)->toArray();

        $subjects = Subject::where(function ($q) use ($gradeIds) {
            foreach ($gradeIds as $id) {
                $q->orWhereJsonContains('grade_ids', $id);
            }
        })->get();

        $grades->getCollection()->each(function ($grade) use ($subjects) {
            $grade->subjects = $subjects->filter(fn($sub) =>
                in_array((string) $grade->id, $sub->grade_ids, true)
            )->values();
        });

        return $this->respondOk($grades);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'    => 'required|string|unique:grades,name',
            'school_id' => 'required|exists:schools,id',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['name'] = strtolower($validated['name']);
        $validated['grade_code'] = uniqid('grade_', true);
        $grade = Grade::create($validated);

        return $this->respondCreated($grade);
    }

    public function show($id)
    {
        $grade = Grade::with(['school','students'])->find($id);

        if (!$grade) {
            return $this->respondNotFound(null,'Grade not found');
        }

        $grade->subjects = Subject::whereJsonContains('grade_ids', (string) $grade->id)->get();

        return $this->respondOk($grade);
    }

    public function update(Request $request, $id)
    {
        $grade = Grade::find($id);

        if (!$grade) {
            return $this->respondNotFound(null,'Grade not found');
        }

        $validated = $request->validate([
            'name'    => 'sometimes|string|max:255|unique:grades,name,' . $grade->id,
            'is_active' => 'sometimes|boolean',
            'school_id' => 'sometimes|exists:schools,id',
        ]);

        if (isset($validated['name'])) {
            $validated['name'] = strtolower($validated['name']);
        }

        $grade->update($validated);

        return $this->respondOk($grade, 'Updated successfully');
    }

    public function destroy($id)
    {
        $grade = Grade::find($id);

        if (!$grade) {
            return $this->respondNotFound(null,'Grade not found');
        }

        $grade->delete();

        return $this->respondOk(null, 'Deleted successfully');
    }
}
