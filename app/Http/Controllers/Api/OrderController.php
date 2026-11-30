<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Food;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display orders. Customers see their own orders, admins see all.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Order::class);

        $query = Order::with(['user', 'items.food'])->latest();

        if (! $request->user()->isAdmin()) {
            $query->where('user_id', $request->user()->id);
        }

        return OrderResource::collection($query->get());
    }

    /**
     * Store a newly created order with its items in a single transaction.
     */
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $this->authorize('create', Order::class);

        $data = $request->validated();
        // Only an admin may place an order on behalf of another user.
        $userId = ($request->user()->isAdmin() && ! empty($data['user_id']))
            ? (int) $data['user_id']
            : $request->user()->id;

        $order = DB::transaction(function () use ($data, $userId) {
            [$rows, $total] = $this->buildOrderItems($data['items']);

            $order = Order::create([
                'user_id' => $userId,
                'status' => $data['status'] ?? 'pending',
                'total' => $total,
            ]);

            $order->items()->createMany($rows);

            return $order;
        });

        return (new OrderResource($order->load(['user', 'items.food'])))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified order.
     */
    public function show(Order $order): OrderResource
    {
        $this->authorize('view', $order);

        return new OrderResource($order->loadMissing(['user', 'items.food']));
    }

    /**
     * Update the order status and optionally replace its items.
     */
    public function update(UpdateOrderRequest $request, Order $order): OrderResource
    {
        $this->authorize('update', $order);

        $data = $request->validated();

        $order = DB::transaction(function () use ($data, $order, $request) {
            if (isset($data['items'])) {
                $order->items()->delete();

                [$rows, $total] = $this->buildOrderItems($data['items']);

                $order->items()->createMany($rows);
                $order->total = $total;
            }

            if (isset($data['status'])) {
                $order->status = $data['status'];
            }

            if ($request->user()->isAdmin() && isset($data['user_id'])) {
                $order->user_id = $data['user_id'];
            }

            $order->save();

            return $order;
        });

        return new OrderResource($order->load(['user', 'items.food']));
    }

    /**
     * Remove the specified order and its items.
     */
    public function destroy(Order $order): JsonResponse
    {
        $this->authorize('delete', $order);

        $order->delete();

        return response()->json(['message' => 'Order deleted successfully.']);
    }

    /**
     * Build order item rows from validated items and calculate the order total.
     * Prices are snapshotted so later price changes do not rewrite old orders.
     *
     * @param  array<int, array{food_id: int, quantity: int}>  $items
     * @return array{0: array<int, array<string, mixed>>, 1: float}
     */
    private function buildOrderItems(array $items): array
    {
        $foods = Food::whereIn('id', array_column($items, 'food_id'))->get()->keyBy('id');
        $total = 0;
        $rows = [];

        foreach ($items as $item) {
            $food = $foods->get((int) $item['food_id']);
            $unitPrice = (float) $food->price;
            $quantity = (int) $item['quantity'];

            $total += $unitPrice * $quantity;
            $rows[] = [
                'food_id' => $food->id,
                'food_name' => $food->name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
            ];
        }

        return [$rows, round($total, 2)];
    }
}
