<?php

namespace Modules\Order\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Order\Models\Order;
use Modules\Order\Models\OrderItem;
use Modules\Order\Models\ProductReview;
use Modules\Store\Models\Product;

class OrderController extends Controller
{
  public function myOrders(Request $request)
    {
        $query = Order::with(['items.product', 'store'])
            ->where('user_id', Auth::id());

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->orderBy('created_at', 'desc')->paginate();

        return $this->respondOk($orders, 'Orders fetched successfully.');
    }

    public function show($id)
    {
        $order = Order::with(['items.product', 'store'])
            ->where('user_id', Auth::id())
            ->find($id);

        if (!$order) {
            return $this->respondNotFound(null, 'Order not found.');
        }

        return $this->respondOk($order, 'Order fetched successfully.');
    }

    public function store(Request $request)
    {
        $request->validate([
            'store_id'  => 'required|exists:stores,id',
            'items'     => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1'
        ]);

        DB::beginTransaction();

        try {
            $order = Order::create([
                'user_id'      => Auth::id(),
                'store_id'     => $request->store_id,
                'total_amount' => 0,
                'status'       => 'Pending'
            ]);

            $totalAmount = 0;

            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);

                // 🔴 Check stock availability
                if ($product->stock < $item['quantity']) {
                    DB::rollBack();
                    return $this->respondNotFound(null, "Insufficient stock for product: {$product->name}");
                }

                $subtotal = $product->price * $item['quantity'];

                OrderItem::create([
                    'order_id'  => $order->id,
                    'product_id'=> $product->id,
                    'quantity'  => $item['quantity'],
                    'price'     => $product->price,
                    'subtotal'  => $subtotal
                ]);

                $totalAmount += $subtotal;

            }

            $order->update(['total_amount' => $totalAmount]);

            DB::commit();
            return $this->respondOk($order->load('items.product'), 'Order created successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::info($e);
            return $this->respondNotFound(null, 'Something went wrong.');
        }
    }

    public function update(Request $request, $order_id)
    {
        $request->validate([
            'items'     => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity'   => 'required|integer|min:1'
        ]);

        $order = Order::where('id', $order_id)
            ->where('user_id', Auth::id())
            ->where('status', 'Pending')
            ->first();

        if (! $order) {
            return $this->respondNotFound(null, 'Order not found or cannot be updated.');
        }

        DB::beginTransaction();
        try {
            $order->items()->delete();

            $totalAmount = 0;

            foreach ($request->items as $item) {
                $product = Product::findOrFail($item['product_id']);

                if ($product->stock < $item['quantity']) {
                    DB::rollBack();
                    return $this->respondNotFound(null, "Insufficient stock for product: {$product->name}");
                }

                $subtotal = $product->price * $item['quantity'];

                $order->items()->create([
                    'product_id' => $product->id,
                    'quantity'   => $item['quantity'],
                    'price'      => $product->price,
                    'subtotal'   => $subtotal
                ]);

                $totalAmount += $subtotal;
            }

            $order->update(['total_amount' => $totalAmount]);

            DB::commit();
            return $this->respondOk($order->load('items.product'), 'Order updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondNotFound(null, 'Something went wrong while updating.');
        }
    }

    public function destroy($order_id)
    {
        $order = Order::where('id', $order_id)
            ->where('user_id', Auth::id())
            ->where('status', 'Pending')
            ->first();

        if (! $order) {
            return $this->respondNotFound(null, 'Order not found or cannot be deleted.');
        }

        $order->items()->delete();
        $order->delete();

        return $this->respondOk(null, 'Order deleted successfully.');
    }

    public function addReview(Request $request)
    {
        $request->validate([
            'order_id'   => 'required|exists:orders,id',
            'product_id' => 'required|exists:products,id',
            'rating'     => 'required|integer|min:1|max:5',
            'review'     => 'nullable|string',
        ]);

        $order = Order::where('id', $request->order_id)
                    ->where('user_id', Auth::id())
                    ->where('status', 'Delivered')
                    ->first();

        if (! $order) {
            return $this->respondNotFound(null, 'Order not found or not delivered yet.');
        }

        $orderItem = $order->items()->where('product_id', $request->product_id)->first();
        if (! $orderItem) {
            return $this->respondNotFound(null, 'Product not found in this order.');
        }

        $review = ProductReview::create([
            'order_id'   => $request->order_id,
            'product_id' => $request->product_id,
            'user_id'    => Auth::id(),
            'rating'     => $request->rating,
            'review'     => $request->review,
        ]);

        return $this->respondOk($review, 'Review added successfully.');
    }


    // ----------------------------------------------------------------------------

    public function changeStatus(Request $request, $order_id)
    {
        $request->validate([
            'status' => 'required|in:' . implode(',', array_keys(Order::STATUSES))
        ]);

        $order = Order::find($order_id);

        if (!$order) {
            return $this->respondNotFound(null, 'Order not found.');
        }

        if (Auth::id() !== $order->store->user_id) {
            return $this->respondForbidden(null, 'Unauthorized: You do not own this store.');
        }

        if ($request->status === 'Approved') {
            return $this->approveOrder($order_id);
        }

        if ($request->status === 'Cancelled') {
            return $this->cancelOrder($order_id);
        }

        //here decrement from user and add for store
        if ($request->status === 'Delivered') {
            return $this->deliverOrder($order);
        }
     
        $order->status = $request->status;
        $order->save();

        return $this->respondOk($order, 'Order status updated successfully.');
    }

    
    private function approveOrder($order_id)
    {
        $order = Order::with(['items.product', 'store'])->find($order_id);

        if (!$order) {
            return $this->respondNotFound(null, 'Order not found.');
        }

        if ($order->store->user_id !== Auth::id()) {
            return $this->respondNotFound(null, 'Unauthorized: You do not own this store.');
        }
     
        if ($order->status !== 'Pending') {
            return $this->respondNotFound(null, 'Only pending orders can be approved.');
        }

        DB::beginTransaction();

        try {
            foreach ($order->items as $item) {
                $product = $item->product;

                if ($product->stock < $item->quantity) {
                    DB::rollBack();
                    return $this->respondNotFound(null, "Insufficient stock for product: {$product->name}");
                }

                $product->decrement('stock', $item->quantity);
            }

            $order->update(['status' => 'Approved']);

            DB::commit();
            return $this->respondOk($order->load('items.product'), 'Order approved and stock deducted.');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondNotFound(null, 'Something went wrong while approving the order.');
        }
    }
    

    private function cancelOrder($order_id)
    {
        $order = Order::with(['items.product', 'store'])->find($order_id);

        if (!$order) {
            return $this->respondNotFound(null, 'Order not found.');
        }

        if ($order->store->user_id !== Auth::id()) {
            return $this->respondNotFound(null, 'Unauthorized: You do not own this store.');
        }

        if (!in_array($order->status, ['Pending', 'Approved'])) {
            return $this->respondNotFound(null, 'Only pending or approved orders can be cancelled.');
        }

        DB::beginTransaction();

        try {
            if ($order->status === 'Approved') {
                foreach ($order->items as $item) {
                    $product = $item->product;
                    $product->increment('stock', $item->quantity);
                }
            }

            $order->update(['status' => 'Cancelled']);

            DB::commit();
            return $this->respondOk($order->load('items.product'), 'Order cancelled successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondNotFound(null, 'Something went wrong while cancelling the order.');
        }
    }

    private function deliverOrder($order)
    {
        $customer = $order->customer;
        $storeOwner = $order->store->user;

        if ($order->status !== 'Approved') {
            return $this->respondNotFound(null, 'Order must be approved before delivery.');
        }

        if ($customer->wallet < $order->total_amount) {
            return $this->respondNotFound(null, 'Customer has insufficient wallet balance.');
        }

        DB::beginTransaction();

        try {
            $customer->wallet -= $order->total_amount;
            $customer->save();

            $storeOwner->wallet += $order->total_amount;
            $storeOwner->save();

            $order->update(['status' => 'Delivered']);

            DB::commit();
            return $this->respondOk($order->load('items.product'), 'Order delivered and payment transferred.');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->respondNotFound(null, 'Something went wrong while delivering the order.');
        }
    }
}
