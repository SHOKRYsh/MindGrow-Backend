<?php

namespace Modules\Children\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\Auth\Models\User;
use Modules\Children\Models\Child;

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
}
