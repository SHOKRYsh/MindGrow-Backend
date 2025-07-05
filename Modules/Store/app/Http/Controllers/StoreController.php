<?php

namespace Modules\Store\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Modules\Store\Models\Store;

class StoreController extends Controller
{
    public function index(Request $request)
    {
        $query = Store::with('user');

        if ($request->filled('store_name')) {
            $query->where('store_name', 'like', '%' . $request->store_name . '%');
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        $stores = $query->orderBy('created_at', 'desc')->paginate();

        return $this->respondOk($stores, 'Stores fetched successfully.');
    }

    public function show($id)
    {
        $store = Store::with('user')->find($id);

        if (!$store) {
            return $this->respondNotFound(null, 'Store not found.');
        }

        return $this->respondOk($store, 'Store fetched successfully.');
    }

    public function update(Request $request)
    {
        $store = Store::where('user_id', Auth::id())->first();

        if (!$store) {
            return $this->respondNotFound(null, 'Your store not found.');
        }

        $request->validate([
            'store_name'              => 'nullable|string|max:255',
            'store_description'       => 'nullable|string',
            'logo'                    => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'address'                 => 'nullable|string',
            'commercial_registry'     => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
            'national_id'             => 'nullable|file|mimes:jpeg,png,jpg,pdf|max:2048',
        ]);

        if ($request->hasFile('logo')) {
            $logoName = 'StoreLogo_' . time() . '.' . $request->file('logo')->getClientOriginalExtension();
            $logoPath = $request->file('logo')->storeAs('Stores/Logos', $logoName, 'public');
            $store->logo = Storage::url($logoPath);
        }

        if ($request->hasFile('commercial_registry')) {
            $registryName = 'CommercialRegistry_' . time() . '.' . $request->file('commercial_registry')->getClientOriginalExtension();
            $registryPath = $request->file('commercial_registry')->storeAs('Stores/Registries', $registryName, 'public');
            $store->commercial_registry = Storage::url($registryPath);
        }

        if ($request->hasFile('national_id')) {
            $nidName = 'NationalID_' . time() . '.' . $request->file('national_id')->getClientOriginalExtension();
            $nidPath = $request->file('national_id')->storeAs('Stores/NationalIDs', $nidName, 'public');
            $store->national_id = Storage::url($nidPath);
        }

        $store->update($request->only([
            'store_name', 'store_description', 'address'
        ]));

        $store->save();

        return $this->respondOk($store, 'Store updated successfully.');
    }



    // Admin activates a store
    public function activate($id)
    {
        $store = Store::find($id);

        if (!$store) {
            return $this->respondNotFound(null, 'Store not found.');
        }

        $store->is_active = true;
        $store->save();

        return $this->respondOk($store, 'Store activated successfully.');
    }
}
