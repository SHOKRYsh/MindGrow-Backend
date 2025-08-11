<?php

namespace Modules\Children\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Children\Models\ParentReward;
use Modules\Children\Models\RewardOrder;

class ParentRewardController extends Controller
{
    // List Rewards of parent
    public function index(Request $request)
    {
        $query = ParentReward::where('user_id', Auth::id());

        if ($request->filled('title')) {
            $query->where('title', 'like', '%' . $request->title . '%');
        }

        $rewards = $query
            ->with('parent')
            ->orderBy('created_at', 'desc')
            ->paginate();

        $rewards->getCollection()->transform(function ($reward) {
            $reward->assigned_children = $reward->parent
                ? $reward->parent->children()
                    ->whereIn('id', $reward->children_ids ?? [])
                    ->get()
                : collect();
            unset($reward->parent);
            return $reward;
        });

        return $this->respondOk($rewards, 'Parent rewards fetched successfully.');
    }


    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'description' => 'nullable|string',
            'price' => 'required|integer|min:1',
            'reward_message' => 'nullable|string',
            'reusable_count' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'children_ids' => 'nullable|array',
            'children_ids.*' => 'exists:children,id,parent_id,'.Auth::id(),
        ]);

        $data = $request->only(['title', 'description', 'price', 'reward_message', 'reusable_count', 'is_active', 'children_ids']);
        $data['user_id'] = Auth::id();

        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = 'reward_' . time() . '.' . $image->getClientOriginalExtension();
            $path = $image->storeAs('ParentRewards', $imageName, 'public');
            $data['image'] = $path;
        }

        $reward = ParentReward::create($data);
        return $this->respondCreated($reward, 'Parent reward created successfully.');
    }

    public function show($id)
    {
        $reward = ParentReward::where('user_id', Auth::id())->with(['assignedChildren'])->find($id);
        if (!$reward) {
            return $this->respondNotFound(null, 'Reward not found or not attached to you.');
        }
        return $this->respondOk($reward, 'Parent reward fetched successfully.');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'title' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'description' => 'nullable|string',
            'price' => 'nullable|integer|min:1',
            'reward_message' => 'nullable|string',
            'reusable_count' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
            'children_ids' => 'nullable|array',
            'children_ids.*' => 'exists:children,id,parent_id,'.Auth::id(),
        ]);

        $data = $request->only([
            'title',
            'description',
            'price',
            'reward_message',
            'reusable_count',
            'is_active',
            'children_ids'
        ]);
        
        if ($request->hasFile('image')) {
            $image = $request->file('image');
            $imageName = 'reward_' . time() . '.' . $image->getClientOriginalExtension();
            $path = $image->storeAs('ParentRewards', $imageName, 'public');
            $data['image'] = $path;
        }

        $reward = ParentReward::where('user_id', Auth::id())->find($id);
        if (!$reward) {
            return $this->respondNotFound(null, 'Reward not found or not attached to you.');
        }
        $reward->update($data);
        return $this->respondOk($reward, 'Parent reward updated successfully.');
    }

    public function destroy($id)
    {
        $reward = ParentReward::where('user_id', Auth::id())->find($id);
        if (!$reward) {
            return $this->respondNotFound(null, 'Reward not found or not attached to you.');
        }
        $reward->delete();
        return $this->respondOk(null, 'Parent reward deleted successfully.');
    }

    //-------------------------------------------------------------------------------------

    public function ListOrders(Request $request)
    {
        $parentId = Auth::id();
        $orders = RewardOrder::whereHas('reward', function($query) use ($parentId) {
            $query->where('user_id', $parentId);
        });

        if ($request->has('status')) {
            $orders->where('status', $request->status);
        }

        $orders = $orders->orderBy('created_at', 'desc')->paginate();
        return $this->respondOk($orders, 'Orders fetched successfully.');
    }

    public function deliverOrder($id)
    {
        $order = RewardOrder::findOrFail($id);
        $order->status = 'Delivered';
        $order->save();

        $child = $order->child;
        $child->stars -= $order->reward->price;
        $child->save();

        return $this->respondOk($order, 'Reward delivered successfully.');
    }
}
