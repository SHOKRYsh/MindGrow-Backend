<?php

namespace Modules\Children\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Modules\Children\Models\Child;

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
} 