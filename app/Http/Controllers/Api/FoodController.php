<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Food\StoreFoodRequest;
use App\Http\Requests\Food\UpdateFoodRequest;
use App\Http\Resources\FoodResource;
use App\Models\Food;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class FoodController extends Controller
{
    /**
     * Display a listing of the menu (public).
     */
    public function index(): AnonymousResourceCollection
    {
        return FoodResource::collection(Food::latest()->get());
    }

    /**
     * Store a newly created food item (admin only).
     */
    public function store(StoreFoodRequest $request): FoodResource
    {
        $this->authorize('create', Food::class);

        return new FoodResource(Food::create($request->validated()));
    }

    /**
     * Display the specified food item (public).
     */
    public function show(Food $food): FoodResource
    {
        return new FoodResource($food);
    }

    /**
     * Update the specified food item (admin only).
     */
    public function update(UpdateFoodRequest $request, Food $food): FoodResource
    {
        $this->authorize('update', $food);

        $food->update($request->validated());

        return new FoodResource($food);
    }

    /**
     * Remove the specified food item (admin only).
     */
    public function destroy(Food $food): JsonResponse
    {
        $this->authorize('delete', $food);

        $food->delete();

        return response()->json(['message' => 'Food item deleted successfully.']);
    }
}
