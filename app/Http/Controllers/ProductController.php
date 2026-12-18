<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Inventory\Inventory;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly Inventory $inventory) {}

    public function index(): View
    {
        return view('inventory', ['inventory' => $this->inventory->all()]);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        return response()->json($this->inventory->save($request->product()), 201);
    }

    public function update(ProductRequest $request, string $id): JsonResponse
    {
        return response()->json($this->inventory->save($request->product(), $id));
    }
}
