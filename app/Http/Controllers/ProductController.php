<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    // File path for storing products in JSON
    private $file = 'products.json';

    /**
     * Load all products from storage file.
     * If file does not exist, create an empty JSON array.
     */
    private function loadProducts()
    {
        if (!Storage::exists($this->file)) {
            Storage::put($this->file, json_encode([]));
        }
        return json_decode(Storage::get($this->file), true);
    }

    /**
     * Save products array back to storage file.
     */
    private function saveProducts($products)
    {
        Storage::put($this->file, json_encode($products, JSON_PRETTY_PRINT));
    }

    /**
     * Create new product (POST /api/products)
     */
    public function store(Request $request)
    {
        // Validate request data
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'price' => 'required|numeric|min:0.01',
            'quantity' => 'required|integer|min:0',
        ]);

        // Load existing products
        $products = $this->loadProducts();
        $newId = count($products) > 0 ? max(array_keys($products)) + 1 : 1;

        // Create product record
        $product = [
            'id' => $newId,
            'name' => $data['name'],
            'description' => $data['description'] ?? '',
            'price' => (float)$data['price'],
            'quantity' => (int)$data['quantity'],
        ];

        // Save and return response
        $products[$newId] = $product;
        $this->saveProducts($products);

        return response()->json($product, 201);
    }

    /**
     * Get product by ID (GET /api/products/{id})
     */
    public function show($id)
    {
        $products = $this->loadProducts();
        if (!isset($products[$id])) {
            return response()->json(['error' => 'Product not found'], 404);
        }
        return response()->json($products[$id], 200);
    }

    /**
     * Update product by ID (PUT /api/products/{id})
     */
    public function update(Request $request, $id)
    {
        $products = $this->loadProducts();
        if (!isset($products[$id])) {
            return response()->json(['error' => 'Product not found'], 404);
        }

        // Partial validation (only provided fields)
        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'description' => 'sometimes|string|nullable',
            'price' => 'sometimes|numeric|min:0.01',
            'quantity' => 'sometimes|integer|min:0',
        ]);

        // Update only provided fields
        foreach ($data as $field => $value) {
            $products[$id][$field] = $value;
        }

        $this->saveProducts($products);
        return response()->json($products[$id], 200);
    }
}
