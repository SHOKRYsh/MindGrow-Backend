<?php

namespace Modules\Children\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Auth\Models\User;
use Modules\Children\Models\ChildParent;

class ChildrenController extends Controller
{
    public function myChildren(Request $request)
    {
        $user = User::find(Auth::id());

        $query = $user->children()->with('child');

        if ($request->filled('name')) {
            $query->whereHas('child', function ($q) use ($request) {
                $q->where('name', 'like', '%' . $request->name . '%');
            });
        }

        if ($request->filled('phone')) {
            $query->whereHas('child', function ($q) use ($request) {
                $q->where('phone', 'like', '%' . $request->phone . '%');
            });
        }

        if ($request->filled('email')) {
            $query->whereHas('child', function ($q) use ($request) {
                $q->where('email', 'like', '%' . $request->email . '%');
            });
        }

        if ($request->filled('gender')) {
            $query->whereHas('child', function ($q) use ($request) {
                $q->where('gender', $request->gender);
            });
        }

        $children = $query->get();

        $user->setRelation('children', $children);

        return $this->respondOk($user->load('children.child'), 'Children fetched successfully.');
    }

    public function attach(Request $request)
    {
        $request->validate([
            'child_id' => 'required|exists:users,id'
        ]);

        $child = User::find($request->child_id);

        if (!$child->hasRole('Child')) {
            return $this->respondNotFound(null, 'The selected user is not a child.');
        }

        $child->unsetRelation('roles');

        ChildParent::firstOrCreate([
            'parent_id' => Auth::id(),
            'child_id'  => $child->id,
        ]);

        return $this->respondOk($child->load('parents.parent'), 'Child attached successfully.');
    }

    public function detach($child_id)
    {
        $relation = ChildParent::where('parent_id', Auth::id())
            ->where('child_id', $child_id)
            ->first();

        if (!$relation) {
            return $this->respondNotFound(null, 'Child not found or not attached to you.');
        }

        $relation->forceDelete();

        return $this->respondOk(null, 'Child detached successfully.');
    }

    public function show($child_id)
    {
        $child = User::whereHas('roles', fn($q) => $q->where('name', 'Child'))
            ->whereHas('parents', fn($q) => $q->where('parent_id', Auth::id()))
            ->find($child_id);

        if (!$child) {
            return $this->respondNotFound(null, 'Child not found or not attached to you.');
        }

        return $this->respondOk($child, 'Child fetched successfully.');
    }
}
