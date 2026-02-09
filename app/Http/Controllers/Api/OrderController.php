<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * List orders
     */
    public function index(Request $request)
    {
        $query = Order::with(['user', 'items.product']);

        // Search
        if ($request->has('search')) {
        }

        // Sort
        $sortField = $request->get('sort_field', 'created_at');
        $sortDirection = $request->get('sort_direction', 'desc');
        $query->orderBy($sortField, $sortDirection);

        $orders = $query->paginate($request->get('per_page', 10));


        return OrderResource::collection($orders);
    }

    /**
     * Create order
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => 'required|exists:users,id',

            'status' => 'required|string',
            'payment_status' => 'required|string',

            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        return DB::transaction(function () use ($data) {

            $totalAmount = 0;

            $order = Order::create([
                'user_id' => $data['user_id'],
                'status' => $data['status'],
                'payment_status' => $data['payment_status'],
                'total_amount' => 0,
            ]);

            foreach ($data['items'] as $item) {
                $totalPrice = $item['quantity'] * $item['unit_price'];

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'total_price' => $totalPrice,
                ]);

                $totalAmount += $totalPrice;
            }

            $order->update([
                'total_amount' => $totalAmount
            ]);

            return new OrderResource(
                $order->load(['user', 'items.product'])
            );
        });
    }

    /**
     * Show single order
     */
    public function show(string $id)
    {
        $order = Order::with(['user', 'items.product'])->findOrFail($id);

        return new OrderResource($order);
    }

    /**
     * Update order (basic fields only)
     */
    public function update(Request $request, string $id)
    {
        $order = Order::with('items')->findOrFail($id);

        $data = $request->validate([
            'status' => 'sometimes|required|string',
            'payment_status' => 'sometimes|required|string',

            // items optional on update
            'items' => 'sometimes|array|min:1',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.quantity' => 'required_with:items|integer|min:1',
            'items.*.unit_price' => 'required_with:items|numeric|min:0',
        ]);

        return DB::transaction(function () use ($order, $data) {

            // update basic fields
            $order->update(collect($data)->except('items')->toArray());

            // if items sent → replace all
            if (isset($data['items'])) {

                // delete old items
                $order->items()->delete();

                $totalAmount = 0;

                foreach ($data['items'] as $item) {

                    $totalPrice = $item['quantity'] * $item['unit_price'];

                    $order->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'unit_price' => $item['unit_price'],
                        'total_price' => $totalPrice,
                    ]);

                    $totalAmount += $totalPrice;
                }

                $order->update([
                    'total_amount' => $totalAmount
                ]);
            }

            return new OrderResource(
                $order->load(['user', 'items.product'])
            );
        });
    }


    /**
     * Delete order
     */
    public function destroy(string $id)
    {
        $order = Order::findOrFail($id);

        $order->delete();

        return response()->json([
            'message' => 'Order deleted successfully'
        ]);
    }
}
