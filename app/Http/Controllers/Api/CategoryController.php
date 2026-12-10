<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CategoryController extends Controller
{
    /**
     * Active categories for storefront nav / sitemaps.
     * GET /api/categories?menu=1
     */
    public function index(Request $request)
    {
        $query = Category::query()
            ->where('status', 'active')
            ->orderBy('title', 'ASC');

        if ($request->boolean('menu')) {
            $query->where('show_in_menu', true)->where('is_parent', true);
        }

        $categories = $query->get([
            'id',
            'title',
            'slug',
            'summary',
            'meta_title',
            'meta_description',
            'h1',
            'h2',
            'photo',
            'photo_mobile',
            'sell_at_mrp',
            'show_in_menu',
            'is_parent',
            'parent_id',
        ])->map(function (Category $category) {
            return $this->formatCategoryMeta($category);
        })->values();

        return response()->json([
            'categories' => $categories,
        ])->header('Cache-Control', 'public, max-age=60');
    }

    public function show(Request $request, $slug)
    {
        $size = $request->query('size');
        $color = $request->query('color');
        $sort = $request->query('sort');
        $status = 'active';

        $category = Category::where('slug', $slug)
            ->where('status', $status)
            ->first();

        if (!$category) {
            return response()->json([
                'category' => [],
                'catbanner' => null,
                'catbanner_mobile' => null,
                'meta' => null,
            ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
        }

        $sellAtMrp = (bool) $category->sell_at_mrp;

        // Products linked via pivot (multi-category) OR legacy cat_id / child_cat_id
        $products = DB::table('products')
            ->where('products.status', $status)
            ->whereNotNull('products.slug')
            ->where(function ($q) use ($category) {
                $q->whereExists(function ($sub) use ($category) {
                    $sub->select(DB::raw(1))
                        ->from('category_product')
                        ->whereColumn('category_product.product_id', 'products.id')
                        ->where('category_product.category_id', $category->id);
                })
                ->orWhere('products.cat_id', $category->id)
                ->orWhere('products.child_cat_id', $category->id);
            })
            ->select(
                'products.id',
                'products.title as name',
                'products.slug',
                'products.cat_id',
                'products.sku',
                'products.price',
                'products.special_price',
                'products.discount',
                'products.status',
                'products.size',
                'products.color',
                'products.photo',
                'products.sort_order'
            )
            ->distinct();

        if ($size) {
            $products->where('products.size', 'LIKE', "%$size%");
        }

        if ($color) {
            $products->where('products.color', $color);
        }

        if ($sort === 'low') {
            $products->orderBy('products.price', 'asc');
        } elseif ($sort === 'high') {
            $products->orderBy('products.price', 'desc');
        } else {
            $products->orderByRaw('products.sort_order IS NULL')
                ->orderBy('products.sort_order', 'asc')
                ->orderBy('products.id', 'desc');
        }

        $result = $products->get();

        $inventory = app(InventoryService::class);
        $stockMaps = $inventory->stockMapsFor($result);

        // ✅ FORMAT RESPONSE
        $formatted = [];

        foreach ($result as $item) {
            $images = json_decode($item->photo ?? '[]', true);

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

            $pricing = $this->pricingForCategory(
                $item->price,
                $item->discount,
                $item->special_price,
                $sellAtMrp
            );

            $stockMap = $stockMaps[$item->id] ?? [];
            $available = $inventory->totalAvailable($stockMap);

            $formatted[] = [
                'id' => $item->id,
                'name' => $item->name,
                'sku' => $item->sku,
                'slug' => $item->slug,
                'cat_id' => $item->cat_id,
                'category' => $category->slug,
                'category_title' => $category->title,
                'sell_at_mrp' => $sellAtMrp,
                'apply_sale' => !$sellAtMrp,
                'price' => (float) $pricing['price'],
                'mrp' => (float) $pricing['price'],
                'special_price' => (float) $pricing['special_price'],
                'discount' => (float) $pricing['discount'],
                'currentPrice' => (float) $pricing['special_price'],
                'status' => $item->status,
                'size' => $item->size,
                'color' => $item->color,
                'sort_order' => $item->sort_order,
                'image' => array_values($images),
                'quantityAvailable' => $available,
                'inStock' => $available > 0,
                'sizeStock' => $inventory->sizeStockPayload($stockMap),
            ];
        }

        $meta = $this->formatCategoryMeta($category);

        return response()->json([
            'category' => $formatted,
            'catbanner' => $category->photo,
            'catbanner_mobile' => $category->photo_mobile,
            // Flat + nested so older/newer frontends both work
            'meta' => $meta,
            'name' => $meta['name'],
            'title' => $meta['title'],
            'slug' => $meta['slug'],
            'summary' => $meta['summary'],
            'description' => $meta['description'],
            'meta_title' => $meta['meta_title'],
            'meta_description' => $meta['meta_description'],
            'h1' => $meta['h1'],
            'h2' => $meta['h2'],
            'sell_at_mrp' => $meta['sell_at_mrp'],
            'apply_sale' => $meta['apply_sale'],
            'show_in_menu' => $meta['show_in_menu'],
        ])->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0');
    }

    private function pricingForCategory($price, $discount, $specialPrice, bool $sellAtMrp): array
    {
        if ($sellAtMrp) {
            $mrp = round(max(0, (float) $price), 2);
            return [
                'price' => $mrp,
                'discount' => 0.0,
                'special_price' => $mrp,
            ];
        }

        return Product::normalizePricing($price, $discount, $specialPrice);
    }

    private function formatCategoryMeta(Category $category): array
    {
        $plainSummary = trim(html_entity_decode(strip_tags((string) $category->summary), ENT_QUOTES, 'UTF-8'));
        $plainSummary = preg_replace('/\s+/', ' ', $plainSummary) ?: '';

        $name = $category->title ?: Str::title(str_replace('-', ' ', $category->slug));
        $metaTitle = $category->meta_title
            ?: ("Dhirago {$name} | Buy Online in India");
        $metaDescription = $category->meta_description
            ?: ($plainSummary
                ?: "Shop {$name} from Dhirago — premium menswear rooted in traditional textiles, thoughtful craft, and timeless design.");

        return [
            'id' => $category->id,
            'name' => $name,
            'title' => $name,
            'slug' => $category->slug,
            'summary' => $category->summary,
            'description' => $plainSummary,
            'meta_title' => $metaTitle,
            'meta_description' => Str::limit($metaDescription, 160, ''),
            'h1' => $category->h1 ?: ("Dhirago {$name} Collection"),
            'h2' => $category->h2 ?: ("Buy premium " . Str::lower($name) . " online in India"),
            'photo' => $category->photo,
            'photo_mobile' => $category->photo_mobile,
            'sell_at_mrp' => (bool) $category->sell_at_mrp,
            'apply_sale' => !(bool) $category->sell_at_mrp,
            'show_in_menu' => (bool) $category->show_in_menu,
            'is_parent' => (bool) $category->is_parent,
            'parent_id' => $category->parent_id,
        ];
    }
}
