<?php

namespace Modules\Children\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Children\Models\Child;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;

class ChildAuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'login_code' => 'required|string',
        ]);

        $child = Child::where('login_code', $request->login_code)->first();
        if (!$child) {
            return $this->respondNotFound(null, 'Invalid login code.');
        }

        $token = $child->createToken('child-token')->plainTextToken;
        return $this->respondOk(['child' => $child, 'token' => $token], 'Login successful.');
    }

    public function showProfile()
    {
        $childId= Auth::id();
        $child = Child::with('parent')->find($childId);
        if (!$child) {
            return $this->respondNotFound(null, 'Child not found.');
        }
        return $this->respondOk($child, 'Child profile fetched successfully.');
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'nullable|string',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $child = Child::find(Auth::id());

        $data = $request->only(['name']);
        if (isset($request['profile_image'])) {
            if ($child->profile_image && Storage::disk('public')->exists(str_replace('/storage/', '', $child->profile_image))) {
                Storage::disk('public')->delete(str_replace('/storage/', '', $child->profile_image));
            }

            $image = $request['profile_image'];
            $imageName = 'Child_' . time() . '.' . $image->getClientOriginalExtension();
            $path = $image->storeAs('Children', $imageName, 'public');
            $data['profile_image'] = Storage::url($path);
        }

        $child->update($data);
        return $this->respondOk($child, 'Profile updated successfully.');
    }
}
