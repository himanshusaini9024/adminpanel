<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Services\InventoryService;

class ProductController extends Controller
{
    public function __construct(private InventoryService $inventory)
    {
    }

    public function index(Request $request)
    {
        $query = Product::with(['cat_info', 'sub_cat_info', 'categories', 'brand']);

        $q = trim((string) $request->input('q', ''));
        if ($q !== '') {
            $query->where(function ($builder) use ($q) {
                $builder->where('title', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('slug', 'like', "%{$q}%")
                    ->orWhere('color', 'like', "%{$q}%");
            });
        }

        if ($request->filled('category_id')) {
            $categoryId = (int) $request->category_id;
            $query->where(function ($builder) use ($categoryId) {
                $builder->where('cat_id', $categoryId)
                    ->orWhere('child_cat_id', $categoryId)
                    ->orWhereHas('categories', function ($catQuery) use ($categoryId) {
                        $catQuery->where('categories.id', $categoryId);
                    });
            });
        }

        if ($request->filled('status') && in_array($request->status, ['active', 'inactive'], true)) {
            $query->where('status', $request->status);
        }

        if ($request->filled('condition') && in_array($request->condition, ['default', 'new', 'hot'], true)) {
            $query->where('condition', $request->condition);
        }

        if ($request->filled('is_featured') && in_array($request->is_featured, ['0', '1'], true)) {
            $query->where('is_featured', (int) $request->is_featured);
        }

        if ($request->filled('stock')) {
            if ($request->stock === 'in') {
                $query->where('stock', '>', 0);
            } elseif ($request->stock === 'out') {
                $query->where('stock', '<=', 0);
            }
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', (int) $request->brand_id);
        }

        $sort = (string) $request->input('sort', 'sort_order');
        switch ($sort) {
            case 'newest':
                $query->orderByDesc('id');
                break;
            case 'oldest':
                $query->orderBy('id', 'asc');
                break;
            case 'title_az':
                $query->orderBy('title', 'asc');
                break;
            case 'title_za':
                $query->orderBy('title', 'desc');
                break;
            case 'price_high':
                $query->orderByDesc('price')->orderByDesc('id');
                break;
            case 'price_low':
                $query->orderBy('price', 'asc')->orderByDesc('id');
                break;
            case 'stock_high':
                $query->orderByDesc('stock')->orderByDesc('id');
                break;
            case 'stock_low':
                $query->orderBy('stock', 'asc')->orderByDesc('id');
                break;
            case 'sort_order':
            default:
                $query->orderByRaw('sort_order IS NULL')
                    ->orderBy('sort_order', 'asc')
                    ->orderByDesc('id');
                break;
        }

        $products = $query->paginate(20)->appends($request->query());
        $categories = Category::orderBy('title')->get(['id', 'title']);
        $brands = Brand::orderBy('title')->get(['id', 'title']);

        return view('backend.product.index', [
            'products' => $products,
            'categories' => $categories,
            'brands' => $brands,
            'filters' => [
                'q' => $q,
                'category_id' => $request->input('category_id', ''),
                'status' => $request->input('status', ''),
                'condition' => $request->input('condition', ''),
                'is_featured' => $request->input('is_featured', ''),
                'stock' => $request->input('stock', ''),
                'brand_id' => $request->input('brand_id', ''),
                'sort' => $sort,
            ],
        ]);
    }

    public function create()
    {
        $brands = Brand::get();
        $categories = Category::where('is_parent', 1)->get();
        $allCategories = Category::where('status', 'active')->orderBy('title')->get();
        return view('backend.product.create', compact('categories', 'allCategories', 'brands'));
    }

    public function store(Request $request)
    {
        // Full form from "Copy Product" uses the edit blade payload
        if ($request->boolean('from_copy') || $request->has('product_description.1.name')) {
            return $this->storeFromFullForm($request);
        }

        $validatedData = $request->validate([
            'title' => 'required|string',
            'summary' => ['required', 'string', function ($attribute, $value, $fail) {
                $text = trim(html_entity_decode(strip_tags((string) $value)));
                if ($text === '') {
                    $fail('The summary field is required.');
                }
            }],
            'description' => 'nullable|string',
            'size' => 'nullable',
            'size_stock' => 'nullable|array',
            'size_stock.*' => 'nullable|integer|min:0',
            'color' => 'required|string',
            'cat_id' => 'nullable|exists:categories,id',
            'category_ids' => 'required|array|min:1',
            'category_ids.*' => 'integer|exists:categories,id',
            'brand_id' => 'nullable|exists:brands,id',
            'child_cat_id' => 'nullable|exists:categories,id',
            'is_featured' => 'sometimes|in:1',
            'sort_order' => 'nullable|integer|min:0',
            'status' => 'required|in:active,inactive',
            'condition' => 'required|in:default,new,hot',
            'price' => 'required|numeric',
            'discount' => 'nullable|numeric',
            'size_guide_json' => 'nullable|string',
        ]);

        $categoryIds = $this->normalizeCategoryIds($request);
        $validatedData['cat_id'] = $categoryIds[0] ?? $request->input('cat_id');

        $slug = generateUniqueSlug($request->title, Product::class);
        $validatedData['slug'] = $slug;
        $validatedData['is_featured'] = $request->input('is_featured', 0);
        $validatedData['sort_order'] = $request->filled('sort_order') ? (int) $request->input('sort_order') : null;

        if ($request->has('size')) {
            $validatedData['size'] = is_array($request->size)
                ? implode(',', $request->size)
                : $request->size;
        } else {
            $validatedData['size'] = '';
        }

        if (array_key_exists('description', $validatedData)) {
            $validatedData['description'] = $this->formatDescriptionForCategories(
                $validatedData['description'] ?? '',
                $categoryIds
            );
        }

        $validatedData['measurements'] = json_encode(
            $this->buildSizeGuideFromRequest($request)
        );

        unset($validatedData['size_guide_json'], $validatedData['category_ids'], $validatedData['size_stock']);
        $validatedData['stock'] = 0;

        $pricing = Product::normalizePricing(
            $validatedData['price'] ?? 0,
            $validatedData['discount'] ?? null,
            $validatedData['special_price'] ?? null
        );
        $validatedData['price'] = $pricing['price'];
        $validatedData['special_price'] = $pricing['special_price'];
        $validatedData['discount'] = $pricing['discount'];

        $product = Product::create($validatedData);

        if ($product) {
            $this->syncProductCategories($product, $categoryIds);
            $this->saveSizeStock($request, $product);
            $this->revalidateStorefrontProduct($product->slug);
        }

        return redirect()->route('product.index')->with(
            $product ? 'success' : 'error',
            $product ? 'Product Successfully added' : 'Please try again!!'
        );
    }

    /**
     * Open the product edit form prefilled for copying.
     * Saving creates a NEW product (does not update the original).
     */
    public function copy($id)
    {
        $original = Product::findOrFail($id);
        $product = $original->replicate();
        $product->title = rtrim($original->title) . ' (Copy)';
        $product->sku = $this->uniqueCopySku($original->sku);
        $product->photo = null; // do not copy images
        // Keep original id on the in-memory model so edit-view JS (child category) still works
        $product->setAttribute('id', $original->id);

        $measurment = json_decode($original->measurements);
        $sizeGuide = $this->normalizeSizeGuide($original->measurements);
        $brands = Brand::get();
        $categories = Category::where('is_parent', 1)->get();
        $allCategories = Category::where('status', 'active')->orderBy('title')->get();
        $selectedCategoryIds = $original->categories()->pluck('categories.id')->all();
        if (!$selectedCategoryIds) {
            $selectedCategoryIds = array_values(array_filter([(int) $original->cat_id, (int) $original->child_cat_id]));
        }
        $items = Product::where('id', $id)->get();
        $isCopy = true;
        $stockMap = $this->inventory->stockMap($original);

        return view('backend.product.edit', compact(
            'product',
            'measurment',
            'sizeGuide',
            'brands',
            'categories',
            'allCategories',
            'selectedCategoryIds',
            'items',
            'isCopy',
            'stockMap'
        ));
    }

    public function show($id)
    {
        //
    }

    public function edit($id)
    {
        $brands = Brand::get();
        $product = Product::with('categories')->findOrFail($id);
        $measurment = json_decode($product->measurements);
        $sizeGuide = $this->normalizeSizeGuide($product->measurements);
        $categories = Category::where('is_parent', 1)->get();
        $allCategories = Category::where('status', 'active')->orderBy('title')->get();
        $selectedCategoryIds = $product->categories->pluck('id')->all();
        if (!$selectedCategoryIds) {
            $selectedCategoryIds = array_values(array_filter([(int) $product->cat_id, (int) $product->child_cat_id]));
        }
        $items = Product::where('id', $id)->get();
        $isCopy = false;
        $stockMap = $this->inventory->stockMap($product);

        return view('backend.product.edit', compact(
            'product',
            'measurment',
            'sizeGuide',
            'brands',
            'categories',
            'allCategories',
            'selectedCategoryIds',
            'items',
            'isCopy',
            'stockMap'
        ));
    }

    public function update(Request $request, $id)
    {
        $product = Product::findOrFail($id);
        $this->validateFullProductForm($request);

        $categoryIds = $this->normalizeCategoryIds($request);
        $data = $this->buildFullProductPayload($request, $product->photo);
        $data['cat_id'] = $categoryIds[0] ?? $data['cat_id'];

        $product->update($data);
        $this->syncProductCategories($product, $categoryIds);
        $this->saveSizeStock($request, $product);
        $this->revalidateStorefrontProduct($product->slug);

        return redirect()->route('product.index')
            ->with('success', 'Product updated successfully.');
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $slug = $product->slug;
        $product->categories()->detach();
        $status = $product->delete();
        if ($status) {
            $this->revalidateStorefrontProduct($slug);
        }

        return redirect()->route('product.index')->with(
            $status ? 'success' : 'error',
            $status ? 'Product successfully deleted' : 'Error while deleting product'
        );
    }

    private function storeFromFullForm(Request $request)
    {
        $this->validateFullProductForm($request);

        $categoryIds = $this->normalizeCategoryIds($request);
        $data = $this->buildFullProductPayload($request, null);
        $data['cat_id'] = $categoryIds[0] ?? $data['cat_id'];
        $title = $data['title'];
        $data['slug'] = generateUniqueSlug($title, Product::class);

        // Ensure SKU is unique if already taken
        if (!empty($data['sku']) && Product::where('sku', $data['sku'])->exists()) {
            $data['sku'] = $this->uniqueCopySku($data['sku']);
        }

        $data['stock'] = 0;
        $product = Product::create($data);
        $this->syncProductCategories($product, $categoryIds);
        $this->saveSizeStock($request, $product);
        $this->revalidateStorefrontProduct($product->slug);

        return redirect()->route('product.index')
            ->with('success', 'Product copied and created successfully.');
    }

    private function normalizeCategoryIds(Request $request): array
    {
        $ids = collect($request->input('category_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($request->filled('cat_id')) {
            array_unshift($ids, (int) $request->input('cat_id'));
        }
        if ($request->filled('child_cat_id')) {
            $ids[] = (int) $request->input('child_cat_id');
        }

        return array_values(array_unique(array_filter($ids)));
    }

    private function syncProductCategories(Product $product, array $categoryIds): void
    {
        $product->categories()->sync($categoryIds);
    }

    /**
     * Preserve structured HTML from the description builder / rich-text editor
     * (headings, bold, bullet lists, paragraphs). Only fall back to legacy
     * plain-text formatters when plain text is submitted (e.g. CSV import).
     */
    private function formatDescriptionForCategories(?string $content, array $categoryIds): ?string
    {
        $raw = trim((string) $content);
        if ($raw === '') {
            return null;
        }

        if (preg_match('/<(p|ul|ol|li|strong|b|h[1-6]|div)\b/i', $raw)) {
            return $raw;
        }

        if ($this->isBygonesCategorySelection($categoryIds)) {
            return format_bygones_description_html($raw);
        }

        return format_product_description_html($raw);
    }

    private function isBygonesCategorySelection(array $categoryIds): bool
    {
        if (!$categoryIds) {
            return false;
        }

        return Category::whereIn('id', $categoryIds)
            ->where(function ($q) {
                $q->where('slug', 'bygones')->orWhere('title', 'like', '%bygone%');
            })
            ->exists();
    }

    /**
     * Save "Sizes & Stock" table (size_stock[S], size_stock[_none] when no sizes).
     */
    private function saveSizeStock(Request $request, Product $product): void
    {
        $input = (array) $request->input('size_stock', []);
        $map = [];

        foreach ($this->inventory->sizesFor($product->fresh()) as $size) {
            $key = $size === '' ? '_none' : $size;
            $map[$size] = (int) ($input[$key] ?? 0);
        }

        $this->inventory->setStock($product, $map, Auth::id(), 'Product form');
    }

    private function validateFullProductForm(Request $request): void
    {
        $request->validate([
            'product_description.1.name' => 'required|string|max:255',
            'cat_id'                     => 'nullable|exists:categories,id',
            'category_ids'               => 'required|array|min:1',
            'category_ids.*'             => 'integer|exists:categories,id',
            'child_cat_id'               => 'nullable|exists:categories,id',
            'furniture_type'             => 'nullable|in:1,2,3,4,5',
            'condition'                  => 'nullable|in:default,new,hot',
            'status'                     => 'required|in:active,inactive',
            'date_added'                 => 'nullable|date',

            'product_description.1.meta_title'       => 'nullable|string|max:255',
            'product_description.1.meta_description' => 'nullable|string|max:500',
            'product_description.1.meta_keyword'     => 'nullable|string',
            'product_description.1.schema_gtm'       => 'nullable|string',
            'product_description.1.description'      => 'nullable|string',
            'alt'                                    => 'nullable|string|max:255',
            'search_tags'                            => 'nullable|string',
            'rating'                                 => 'nullable|numeric|min:0',
            'star'                                   => 'nullable|numeric|min:0|max:5',
            'no_follow'                              => 'nullable|string',

            'summary'   => ['required', 'string', function ($attribute, $value, $fail) {
                $text = trim(html_entity_decode(strip_tags((string) $value)));
                if ($text === '') {
                    $fail('The summary field is required.');
                }
            }],
            'sku'       => 'required|string|max:100',
            'brand_id'  => 'nullable|exists:brands,id',
            'size'      => 'nullable|array',
            'size.*'    => 'nullable|in:S,M,L,XL',
            'color'     => 'nullable|string|max:50',

            'price'         => 'required|numeric|min:0',
            'discount'      => 'nullable|numeric|min:0|max:100',
            'special_price' => 'nullable|numeric|min:0',
            'size_stock'    => 'nullable|array',
            'size_stock.*'  => 'nullable|integer|min:0',
            'sort_order'    => 'nullable|integer|min:0',

            'photo'       => 'nullable|array',
            'photo.*.url' => 'required_with:photo|string',
            'photo.*.alt' => 'nullable|string',

            'size_guide_json' => 'nullable|string',

            'faqs'            => 'nullable|array',
            'faqs.*.question' => 'required_with:faqs|string',
            'faqs.*.answer'   => 'required_with:faqs|string',
        ]);
    }

    private function buildFullProductPayload(Request $request, $fallbackPhoto = null): array
    {
             
        $size = null;
        if ($request->filled('size') && is_array($request->size)) {
            $size = implode(',', $request->size);
        }

        $photo = $fallbackPhoto;
        if ($request->has('photo') && is_array($request->photo)) {
            $altBase = \Illuminate\Support\Str::slug(
                $request->input('product_description.1.name')
                    ?: $request->input('product_description.1.displaysetname')
                    ?: 'product'
            );
            $clean = [];
            foreach ($request->photo as $p) {
                if (!empty($p['url'])) {
                    $clean[] = [
                        'url' => media_path_versioned($p['url'], strtotime(now())),
                        'url_mobile' => !empty($p['url_mobile']) ? media_path_versioned($p['url_mobile'], $request->date_added) : null,
                        'alt' => $p['alt'] ?? null,
                        'type' => $p['type'] ?? null,
                        'sort_order' => $p['sort_order'] ?? null,
                        'new_size' => !empty($p['new_size']),
                    ];
                }
            }
            if (!empty($clean)) {
                usort($clean, function ($a, $b) {
                    $ao = $a['sort_order'] ?? null;
                    $bo = $b['sort_order'] ?? null;
                    if ($ao === null && $bo === null) return 0;
                    if ($ao === null) return 1;
                    if ($bo === null) return -1;
                    return (int) $ao <=> (int) $bo;
                });
                $clean = array_values($clean);
                foreach ($clean as $i => &$img) {
                    $img['alt'] = trim((string) ($img['alt'] ?? '')) !== ''
                        ? $img['alt']
                        : $altBase . ($i + 1);
                }
                unset($img);
                $photo = json_encode($clean);
            }
        }

        $faqs = null;
        if ($request->has('faqs') && is_array($request->faqs)) {
            $filtered = collect($request->faqs)
                ->filter(fn ($f) => !empty($f['question']) && !empty($f['answer']))
                ->values()
                ->toArray();

            $faqs = !empty($filtered) ? json_encode($filtered) : null;
        }

        $measurements = $this->buildSizeGuideFromRequest($request);
        // echo "<pre>";
        // print_r($photo);die;
        // $data['slug'] = generateUniqueSlug($request->input('product_description.1.displaysetname'), Product::class);
        $data['slug'] = $request->input('product_description.1.displaysetname');

        $pricing = Product::normalizePricing(
            $request->input('price'),
            $request->input('discount'),
            $request->input('special_price')
        );

        // Only persist columns that exist on products / are fillable
        return [
            'title'        => $request->input('product_description.1.name'),
            'cat_id'       => $request->input('cat_id'),
            'child_cat_id' => $request->input('child_cat_id'),
            'condition'    => $request->input('condition'),
            'status'       => $request->input('status'),
            'is_featured'  => $request->has('is_featured') ? 1 : 0,
            'sort_order'   => $request->filled('sort_order') ? (int) $request->input('sort_order') : null,
            'description'  => $this->formatDescriptionForCategories(
                $request->input('product_description.1.description'),
                $this->normalizeCategoryIds($request)
            ),
            'summary'      => $request->input('summary'),
            'sku'          => $request->input('sku'),
            'meta_title'   => $request->input('product_description.1.meta_title') ?: null,
            'meta_description' => $request->input('product_description.1.meta_description') ?: null,
            'brand_id'     => $request->input('brand_id'),
            'size'         => $size,
            'color'        => $request->input('color'),
            'price'         => $pricing['price'],
            'special_price' => $pricing['special_price'],
            'discount'      => $pricing['discount'],
            'photo'        => $photo,
            'slug'        => $data['slug'],
            'measurements' => json_encode($measurements),
        ];
    }

    /**
     * Build size guide payload from admin form (size_guide_json).
     */
    private function buildSizeGuideFromRequest(Request $request): array
    {
        $raw = $request->input('size_guide_json');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $this->sanitizeSizeGuide($decoded);
            }
        }

        // Legacy flat cm fields (create form fallback)
        $legacyKeys = ['chest', 'length', 'shoulder', 'sleeve_length', 'waist', 'hip'];
        $hasLegacy = false;
        foreach ($legacyKeys as $key) {
            if ($request->filled($key)) {
                $hasLegacy = true;
                break;
            }
        }
        if ($hasLegacy) {
            return $this->legacyFlatToSizeGuide($request->only($legacyKeys));
        }

        return ['type' => 'size_guide', 'dimensions' => []];
    }

    private function sanitizeSizeGuide(array $data): array
    {
        $dimensions = [];
        foreach ($data['dimensions'] ?? [] as $dim) {
            $name = trim((string) ($dim['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $sizes = [];
            foreach (($dim['sizes'] ?? []) as $sizeKey => $vals) {
                $sizeKey = strtoupper(trim((string) $sizeKey));
                if ($sizeKey === '') {
                    continue;
                }
                $inch = isset($vals['inch']) && $vals['inch'] !== '' && $vals['inch'] !== null
                    ? round((float) $vals['inch'], 1) : null;
                $cm = isset($vals['cm']) && $vals['cm'] !== '' && $vals['cm'] !== null
                    ? round((float) $vals['cm'], 1) : null;

                if ($inch === null && $cm !== null) {
                    $inch = round($cm / 2.54, 1);
                } elseif ($cm === null && $inch !== null) {
                    $cm = round($inch * 2.54, 1);
                }

                if ($inch === null && $cm === null) {
                    continue;
                }

                $sizes[$sizeKey] = ['inch' => $inch, 'cm' => $cm];
            }
            $dimensions[] = ['name' => $name, 'sizes' => $sizes];
        }

        return ['type' => 'size_guide', 'dimensions' => $dimensions];
    }

    /**
     * Normalize DB measurements (new size_guide or legacy flat cm) for the admin UI.
     */
    private function normalizeSizeGuide($raw): array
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
            return $this->sanitizeSizeGuide($raw);
        }

        return $this->legacyFlatToSizeGuide($raw);
    }

    private function legacyFlatToSizeGuide(array $flat): array
    {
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
            if (!isset($flat[$key]) || $flat[$key] === '' || $flat[$key] === null) {
                continue;
            }
            $cm = round((float) $flat[$key], 1);
            $inch = round($cm / 2.54, 1);
            $dimensions[] = [
                'name' => $label,
                'sizes' => [
                    'M' => ['inch' => $inch, 'cm' => $cm],
                ],
            ];
        }

        return ['type' => 'size_guide', 'dimensions' => $dimensions];
    }

    private function uniqueCopySku(?string $sku): string
    {
        $base = trim((string) $sku);
        if ($base === '') {
            $base = 'SKU';
        }

        $candidate = $base . '-COPY';
        $i = 1;
        while (Product::where('sku', $candidate)->exists()) {
            $candidate = $base . '-COPY-' . $i;
            $i++;
        }

        return $candidate;
    }

    /**
     * Bust Next.js ISR cache so price/content changes show immediately.
     */
    public function revalidateStorefrontProduct(?string $slug = null): void
    {
        $storefront = rtrim((string) env('STOREFRONT_URL', ''), '/');
        $secret = (string) env('REVALIDATE_SECRET', '');

        if ($storefront === '' || $secret === '') {
            return;
        }

        try {
            Http::timeout(5)->asJson()->post($storefront . '/api/revalidate', [
                'secret' => $secret,
                'slug' => $slug,
                'tags' => array_values(array_filter([
                    'products',
                    'categories',
                    $slug ? ('product-' . $slug) : null,
                ])),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Storefront revalidate failed', [
                'slug' => $slug,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
