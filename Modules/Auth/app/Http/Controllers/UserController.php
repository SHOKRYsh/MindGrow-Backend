<?php

namespace Modules\Auth\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\Children\Models\ChildParent;
use Modules\Auth\Models\User;
use Modules\Auth\Services\WhatsappService;
use Spatie\Activitylog\Models\Activity;

class UserController extends Controller
{

    private WhatsappService $whatsappService;

    public function __construct(WhatsappService $whatsappService)
    {
        $this->whatsappService = $whatsappService;
    }
    public function getAllUsers(Request $request)
    {
        $query = User::with(['roles']);

        if ($request->filled('name')) {
            $query->where('name', 'like', '%' . $request->name . '%');
        }

        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }

        if ($request->filled('phone')) {
            $query->where('phone', 'like', '%' . $request->phone . '%');
        }

        if ($request->filled('role')) {
            $query->whereHas('roles', function ($q) use ($request) {
                $q->where('name', $request->role);
            });
        }

        return $this->respondOk($query->paginate());
    }

    public function showProfile()
    {
        $user = User::find(Auth::id());
        return $this->respondOk($user, 'User Profile');
    }

    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'nullable|string',
            'email' => 'nullable|email|unique:users,email',
            'country_code' => 'nullable|string|max:10',
            'phone' => ['nullable', 'string', 'unique:users,phone'],
            'gender' => 'nullable|in:male,female',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif',
        ]);

        $user = User::find(Auth::id());
        if ($request->file('profile_image')) {
            $file = $request->file('profile_image');
            $fileName = 'Profile_Image' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('Profile_Images', $fileName, 'public');
            $fullPath = Storage::url($path);
            $user->profile_image = $fullPath;
        }

        $user->name = $request->name ?? $user->name;
        $user->email = $request->email ?? $user->email;
        $user->country_code = $request->country_code ?? $user->country_code;
        $user->phone = $request->phone ?? $user->phone;
        $user->gender = $request->gender ?? $user->gender;

        $user->save();
        return $this->respondOk($user, 'Profile updated successfully.');
    }

    public function changePassword(Request $request)
    {
        $userId = Auth::id();
        $user = User::findOrFail($userId);
        $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'new_password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $user->password = bcrypt($request->new_password);
        $user->save();
        return $this->respondOk(null, "user password updated successfully.");
    }

    public function updateAccount(Request $request)
    {
        $request->validate([
            'user_id' =>'required:exists:users,id',
            'name' => 'nullable|string',
            'email' => [
                'nullable',
                'email',
                Rule::unique('users', 'email')->ignore($request->user_id)
            ],
            'country_code' => 'nullable|string|max:10',
            'phone' => [
                'nullable',
                'string',
                Rule::unique('users', 'phone')->ignore($request->user_id)
            ],
            'gender' => 'nullable|in:male,female',
            'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif',
            'current_password' => ['nullable', 'string', 'current_password'],
            'new_password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $authUser = auth()->user();

        if ($authUser->hasRole('Parent')) {
            $isChild = ChildParent::where('parent_id', $authUser->id)
                                ->where('child_id', $request->user_id)
                                ->exists();
            if (!$isChild) {
               return $this->respondNotFound(null,'Unauthorized: This user is not your child.');
            }
        }

        $user = User::find($request->input('user_id'));
        if ($request->file('profile_image')) {
            $file = $request->file('profile_image');
            $fileName = 'Profile_Image' . time() . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('Profile_Images', $fileName, 'public');
            $fullPath = Storage::url($path);
            $user->profile_image = $fullPath;
        }

        $user->name = $request->name ?? $user->name;
        $user->email = $request->email ?? $user->email;
        $user->country_code = $request->country_code ?? $user->country_code;
        $user->phone = $request->phone ?? $user->phone;
        $user->gender = $request->gender ?? $user->gender;
        $user->password = bcrypt($request->new_password) ?? $user->password;

        $user->save();
        return $this->respondOk($user, 'Account updated successfully.');
    }

    public function deleteUser($id)
    {
        $user = User::find($id);

        if(!$user) {
            return $this->respondNotFound(null, 'User not found');
        }

        $user->delete();
        return $this->respondOk(null, 'User deleted successfully');
    }

    public function sendNotificationMessage(Request $request)
    {
        $validated = $request->validate([
            'user_id' => 'required|exists:users,id',
            'message' => 'required|string',
        ]);

        $user = User::find($validated['user_id']);

        if (!$user) {
            return $this->respondNotFound(null, 'Phone not found');
        }

        if ($this->whatsappService->sendMSGViaWhatsApp(ltrim($user->country_code . $user->phone,'+'), $validated['message'])) {
            return $this->respondOk(null, 'Message sent successfully');
        }

        $formattedPhone=$user->country_code . $user->phone;
        if (!$formattedPhone) {
            return $this->respondNotFound(null, 'Phone number not found');
        }

        $message = $validated['message'];
        if($this->whatsappService->sendMSGViaWhatsApp(trim($formattedPhone, '+'),$message)) {
            return $this->respondOk(null, 'Message sent successfully');
        }

        return $this->respondNotFound(null, 'Something went wrong please try again later');
    }
}
