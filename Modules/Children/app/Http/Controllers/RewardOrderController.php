<?php

namespace Modules\Children\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Children\Models\RewardOrder;
use Modules\Children\Models\ParentReward;

class RewardOrderController extends Controller
{
    public function ListRewards(Request $request)
    {
        $child = Auth::user();
        $query = ParentReward::where('user_id', $child->parent_id)
            ->where('is_active', true)
            ->where(function($q) use ($child) {
                $q->whereNull('children_ids')
                ->orWhereJsonContains('children_ids', (string)$child->id);
            });
        if ($request->has('title')) {
            $query->where('title', 'like', '%' . $request->title . '%');
        }

        if ($request->has('price')) {
            $query->where('price', $request->price);
        }

        $rewards = $query->orderBy('created_at', 'desc')->paginate();

        return $this->respondOk($rewards, 'Rewards fetched successfully.');
    }

    public function ListOrders(Request $request)
    {
        $child = Auth::user();
        $query = RewardOrder::where('child_id', $child->id);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate();
        return $this->respondOk($orders, 'Reward orders fetched successfully.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'parent_reward_id' => 'required|exists:parent_rewards,id',
        ]);

        $child = Auth::user();
        $reward = ParentReward::findOrFail($request->parent_reward_id);

        if ($reward->user_id !== $child->parent_id) {
            return $this->respondError(null, 'This reward does not belong to your parent.');
        }

        if ($reward->children_ids !== null && !in_array($child->id, $reward->children_ids)) {
            return $this->respondError(null, 'This reward is not available for you.');
        }

        if ($child->stars < $reward->price) {
            return $this->respondError(null, 'Not enough stars to order this reward.');
        }

        $orderCount = RewardOrder::where('child_id', $child->id)->where('parent_reward_id', $reward->id)->where('created_at', '>=', now()->startOfDay())->count();
        if ($orderCount >= $reward->reusable_count) {
            return $this->respondError(null, 'You have reached the maximum number of orders for this reward today.');
        }

        $order = RewardOrder::create([
            'child_id' => $child->id,
            'parent_reward_id' => $reward->id,
            'status' => 'Pending',
        ]);

        return $this->respondOk($order, 'Reward ordered successfully.');
    }
}
