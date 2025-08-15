<?php

namespace Modules\Admin\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Modules\Admin\Models\School;
use Modules\Admin\Models\Subject;

class SchoolController extends Controller
{
    public function index(Request $request)
    {
        $query = School::query();

        if ($request->has('name')) {
            $query->where('name', 'like', "%{$request->name}%");
        }
        if ($request->has('country')) {
            $query->where('country', 'like', "%{$request->country}%");
        }

        $schools = $query->with('grades')->paginate();

        return $this->respondOk($schools);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'    => 'required|string',
            'image'   => 'nullable|image|max:2048',
            'country' => 'required|string|max:255',
        ]);

        $exists = School::whereRaw('LOWER(name) = ?', [strtolower($validated['name'])])
            ->whereRaw('LOWER(country) = ?', [strtolower($validated['country'])])
            ->exists();

        if ($exists) {
            return $this->respondNotFound(null,'A school with this name and country already exists.');
        }

        if($request->hasFile('image')) {
            $logoName = 'SChoolImage_' . time() . '.' . $validated['image']->getClientOriginalExtension();
            $path = $validated['image']->storeAs('Schools/Images', $logoName, 'public');
            $validated['image'] = Storage::url($path);
        }

        $school = School::create($validated);

        return $this->respondCreated($school);
    }

    public function show($id)
    {
        $school = School::with('grades')->find($id);

        if (!$school) {
            return $this->respondNotFound(null, 'School not found');
        }

        $gradeIds = $school->grades->pluck('id')->map(fn($id) => (string) $id)->toArray();

        $subjects = Subject::where(function ($query) use ($gradeIds) {
            foreach ($gradeIds as $gradeId) {
                $query->orWhereJsonContains('grade_ids', $gradeId);
            }
        })->get();

        $school->grades->each(function ($grade) use ($subjects) {
            $grade->subjects = $subjects->filter(function ($subject) use ($grade) {
                return in_array((string) $grade->id, $subject->grade_ids, true);
            })->values();
        });

        return $this->respondOk($school);
    }

   public function update(Request $request, $id)
    {   
        $school = School::find($id);

        if (!$school) {
            return $this->respondNotFound(null, 'School not found');
        }

        $validated = $request->validate([
            'name'    => 'sometimes|string|max:255',
            'image'   => 'nullable|image|max:2048',
            'country' => 'sometimes|string|max:255',
        ]);

        if (isset($validated['name']) || isset($validated['country'])) {
            $name = $validated['name'] ?? $school->name;
            $country = $validated['country'] ?? $school->country;

            $exists = School::where('name', $name)
                ->where('country', $country)
                ->where('id', '!=', $school->id)
                ->exists();

            if ($exists) {
                return $this->respondNotFound(null,'A school with the same name and country already exists.');
            }
        }

        if ($request->hasFile('image')) {
            if ($school->image) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $school->image));
            }
            $logoName = 'SchoolImage_' . time() . '.' . $validated['image']->getClientOriginalExtension();
            $path = $validated['image']->storeAs('Schools/Images', $logoName, 'public');
            $validated['image'] = Storage::url($path);
        }

        $school->update($validated);

        return $this->respondOk($school, 'Updated successfully');
    }


    public function destroy($id)
    {
        $school = School::find($id);

        if (!$school) {
            return $this->respondNotFound(null, 'School not found');
        }
        if ($school->image) {
            Storage::disk('public')->delete(str_replace('/storage/', '', $school->image));
        }
        $school->delete();

        return $this->respondOk(null, 'Deleted successfully');
    }
}
