<?php

namespace Modules\Auth\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Children\Models\ChildParent;
use Modules\Auth\Models\SuperAdmin;
use Modules\Auth\Models\User;
use Modules\Store\Models\Store;
use Spatie\Permission\Models\Role;

class AuthService
{
    public function register(array $data)
    {
        if (isset($data['profile_image'])) {
            $image = $data['profile_image'];
            $imageName = 'User_' . time() . '.' . $image->getClientOriginalExtension();
            $path = $image->storeAs('Users', $imageName, 'public');
            $data['profile_image'] = Storage::url($path);
        }

        $user = User::create([
            'name'         => $data['name'],
            'email'        => $data['email'] ?? null,
            'country_code' => $data['country_code'] ?? '+2',
            'phone'        => $data['phone'] ?? null,
            'password'     => Hash::make($data['password']),
            'gender'       => $data['gender'] ?? null,
            'profile_image' => $data['profile_image'] ?? null,
        ]);

        if (isset($data['role']) ) {
            $role = Role::where('name', $data['role'])->first();
            $user->assignRole($role);
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        $user->load('roles');

        if (auth()->check() && auth()->user()->hasRole('Parent')) {
            if ($user->hasRole('Child')) {
                ChildParent::create([
                    'parent_id' => auth()->id(),
                    'child_id'  => $user->id,
                ]);
            }
        }

        if($user->hasRole('Seller'))
        {
            $logoPath = null;
            if (isset($data['logo'])) {
                $logoName = 'StoreLogo_' . time() . '.' . $data['logo']->getClientOriginalExtension();
                $path = $data['logo']->storeAs('Stores/Logos', $logoName, 'public');
                $logoPath = Storage::url($path);
            }

            $registryPath = null;
            if (isset($data['commercial_registry'])) {
                $registryName = 'CommercialRegistry_' . time() . '.' . $data['commercial_registry']->getClientOriginalExtension();
                $path = $data['commercial_registry']->storeAs('Stores/Registries', $registryName, 'public');
                $registryPath = Storage::url($path);
            }

            $nationalIdPath = null;
            if (isset($data['national_id'])) {
                $nidName = 'NationalID_' . time() . '.' . $data['national_id']->getClientOriginalExtension();
                $path = $data['national_id']->storeAs('Stores/NationalIDs', $nidName, 'public');
                $nationalIdPath = Storage::url($path);
            }

            Store::create([
                'user_id'              => $user->id,
                'store_name'           => $data['store_name'],
                'store_description'    => $data['store_description'] ?? null,
                'logo'                 => $logoPath,
                'address'              => $data['address'] ?? null,
                'commercial_registry'  => $registryPath,
                'national_id'          => $nationalIdPath,
                'is_active'            => false,
            ]);
        }

        return [
            'token' => $token,
            'user'  => $user,
        ];

    }

    public function login(array $data)
    {
        $user = User::where(function ($query) use ($data) {
            if (!empty($data['email'])) {
                $query->where('email', $data['email']);
            }
            if (!empty($data['phone'])) {
                $query->orWhere('phone', $data['phone']);
            }
        })->first();

        if ($user && Hash::check($data['password'], $user->password)) {

            // if (!$user->otp_verified_at) {
            //     throw new \Exception('Your phone number is not verified. Please verify your OTP first.');
            // }
            
            if ($user->hasRole('Seller')) {
                $user->load('store');
                
                if ( $user->store && !$user->store->is_active) {
                    throw new \Exception('Your store is not active yet. Please contact admin.');
                }
            }

            $token = $user->createToken('auth_token')->plainTextToken;
            $user->load('roles');

            return [
                'token' => $token,
                'user'  => $user,
            ];
        }

        return null;
    }

    public function adminLogin(array $data)
    {
        $user = SuperAdmin::where(function ($query) use ($data) {
            if (!empty($data['email'])) {
                $query->where('email', $data['email']);
            }
            if (!empty($data['phone'])) {
                $query->orWhere('phone', $data['phone']);
            }
        })->first();

        if ($user && Hash::check($data['password'], $user->password) && $user->hasRole('SuperAdmin')) {
            $token = $user->createToken('auth_token')->plainTextToken;
            $user->load('roles');

            return [
                'token' => $token,
                'user'  => $user,
            ];
        }

        return null;
    }

    public function resetPassword($user, $password)
    {
        $user->update([
            'password' => Hash::make($password),
            'otp' => null,
        ]);

        $user->tokens()->delete();
    }

}
