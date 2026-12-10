<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class ProductController extends Controller
{

public function index()
{
    $products = Product::select('slug', 'updated_at')->get();

    return response()->json($products);
}

    public function show($slug)
    {
        $product = Product::getProductBySlug($slug);
        if (!$product) {
            return response()->json([
                'message' => 'Product not found'
            ], 404);
        }

        // ✅ Decode JSON fields
        $images = json_decode($product->photo, true) ?? [];
        if (!is_array($images)) {
            $images = [];
        }
        usort($images, function ($a, $b) {
            $ao = is_array($a) ? ($a['sort_order'] ?? null) : null;
            $bo = is_array($b) ? ($b['sort_order'] ?? null) : null;
            if ($ao === null && $bo === null) return 0;
            if ($ao === null) return 1;
            if ($bo === null) return -1;
            return (int) $ao <=> (int) $bo;
        });
        $images = array_values($images);
        $sizes  = $product->size;
        $colors = $product->color;

        // ✅ Reviews
        $reviews = $product->getReview ?? collect();

        // ✅ Rating calculation
        $count = $reviews->count();
        $avg = $reviews->avg('rate') ?? 0;

        $votes = [];
        for ($i = 1; $i <= 5; $i++) {
            $votes[] = [
                'star' => $i,
                'count' => $reviews->where('rate', $i)->count()
            ];
        }

        $linkedCategories = $product->relationLoaded('categories')
            ? $product->categories
            : $product->categories()->get(['categories.id', 'categories.title', 'categories.slug', 'categories.sell_at_mrp']);

        $sellAtMrp = (bool) ($product->cat_info->sell_at_mrp ?? false)
            || $linkedCategories->contains(fn ($c) => (bool) ($c->sell_at_mrp ?? false));

        if ($sellAtMrp) {
            $mrp = round(max(0, (float) $product->price), 2);
            $pricing = [
                'price' => $mrp,
                'discount' => 0.0,
                'special_price' => $mrp,
            ];
        } else {
            $pricing = \App\Models\Product::normalizePricing(
                $product->price,
                $product->discount,
                $product->special_price
            );
        }

        $inventory = app(InventoryService::class);
        $stockMap = $inventory->stockMap($product);
        $available = $inventory->totalAvailable($stockMap);

        return response()->json([
            'id' => (string) $product->id,
            'name' => $product->title,
            'sku' => $product->sku,
            'slug' => $product->slug,
            'meta_title' => $product->meta_title,
            'meta_description' => $product->meta_description,
            'price' => (float) $pricing['price'],
            'mrp' => (float) $pricing['price'],
            'special_price' => (float) $pricing['special_price'],
            'discount' => (float) $pricing['discount'],
            'quantityAvailable' => $available,
            'inStock' => $available > 0,
            'sizeStock' => $inventory->sizeStockPayload($stockMap),
            'category' => $product->cat_info->slug ?? ($product->cat_info->title ?? ''),
            'category_title' => $product->cat_info->title ?? '',
            'sell_at_mrp' => $sellAtMrp,
            'apply_sale' => !$sellAtMrp,
            'categories' => $linkedCategories->map(fn ($c) => [
                'id' => $c->id,
                'title' => $c->title,
                'slug' => $c->slug,
                'sell_at_mrp' => (bool) ($c->sell_at_mrp ?? false),
            ])->values(),

            'currentPrice' => (float) $pricing['special_price'],

            'sizes' => $sizes,
            'colors' => $colors,
            'description' => html_entity_decode($product->description, ENT_QUOTES, 'UTF-8'),
            'images' => $images,
            'measurements' => $this->normalizeMeasurements($product->measurements),
            'size_guide' => $this->normalizeMeasurements($product->measurements),

            'punctuation' => [
                'countOpinions' => $count,
                'punctuation' => round($avg, 1),
                'votes' => $votes
            ],

            'reviews' => $reviews->map(function ($review) {
                return [
                    'name' => $review->user_info->name ?? 'User',
                    'avatar' => $review->user_info->photo ?? '/images/default-user.png',
                    'description' => $review->review,
                    'punctuation' => (int) $review->rate,
                ];
            })->values()
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    /**
     * Live stock check for the storefront cart/checkout.
     * Body: { items: [{ id, size, quantity, name? }] }
     */
    public function cartStock(Request $request, InventoryService $inventory)
    {
        $data = $request->validate([
            'items' => 'present|array|max:100',
            'items.*.id' => 'required',
            'items.*.size' => 'nullable|string|max:20',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.name' => 'nullable|string|max:255',
        ]);

        $lines = $inventory->checkLines(array_map(fn ($item) => [
            'product_id' => $item['id'],
            'size' => $item['size'] ?? null,
            'quantity' => $item['quantity'],
            'name' => $item['name'] ?? null,
        ], $data['items']));

        return response()->json([
            'ok' => collect($lines)->every(fn ($line) => $line['ok']),
            'items' => $lines,
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

  private function calculatePrice($product)
{
    $pricing = \App\Models\Product::normalizePricing(
        $product->price,
        $product->discount,
        $product->special_price
    );

    return (float) $pricing['special_price'];
}

    private function getRating($product)
    {
        $reviews = $product->reviews;

        $count = $reviews->count();
        $avg = $reviews->avg('rating') ?? 0;

        $votes = [];

        for ($i = 1; $i <= 5; $i++) {
            $votes[] = [
                'star' => $i,
                'count' => $reviews->where('rating', $i)->count()
            ];
        }

        return [
            'countOpinions' => $count,
            'punctuation' => round($avg, 1),
            'votes' => $votes
        ];
    }

    /**
     * Normalize measurements to size_guide shape for the storefront.
     */
    private function normalizeMeasurements($raw): array
    {
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        } elseif (is_object($raw)) {
            $raw = json_decode(json_encode($raw), true);
        }

        if (!is_array($raw) || empty($raw)) {
            return ['type' => 'size_guide', 'dimensions' => []];
        }

        if (($raw['type'] ?? null) === 'size_guide') {
            return [
                'type' => 'size_guide',
                'dimensions' => array_values($raw['dimensions'] ?? []),
            ];
        }

        // Legacy flat cm keys → size guide rows (single M column)
        $labels = [
            'chest' => 'Chest',
            'length' => 'Length',
            'shoulder' => 'Shoulder',
            'sleeve_length' => 'Sleeve Length',
            'waist' => 'Waist',
            'hip' => 'Hip',
        ];
        $dimensions = [];
        foreach ($labels as $key => $label) {
            if (!isset($raw[$key]) || $raw[$key] === '' || $raw[$key] === null) {
                continue;
            }
            $cm = round((float) $raw[$key], 1);
            $dimensions[] = [
                'name' => $label,
                'sizes' => [
                    'M' => [
                        'inch' => round($cm / 2.54, 1),
                        'cm' => $cm,
                    ],
                ],
            ];
        }

        return ['type' => 'size_guide', 'dimensions' => $dimensions];
    }
}
