<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Category;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $categories = Category::getAllCategory();
        return view('backend.category.index', compact('categories'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $parent_cats = Category::where('is_parent', 1)->orderBy('title', 'ASC')->get();
        return view('backend.category.create', compact('parent_cats'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'title' => 'required|string',
            'summary' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'h1' => 'nullable|string|max:255',
            'h2' => 'nullable|string|max:255',
            'photo' => 'nullable|string',
            'photo_mobile' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'is_parent' => 'sometimes|in:1',
            'parent_id' => 'nullable|exists:categories,id',
            // Form sends hidden 0 + checkbox 1; allow both
            'sell_at_mrp' => 'nullable|in:0,1',
            'show_in_menu' => 'nullable|in:0,1',
        ]);

        if (!empty($validatedData['photo'])) {
            $validatedData['photo'] = media_path_keep_version($validatedData['photo']);
        }
        if (!empty($validatedData['photo_mobile'])) {
            $validatedData['photo_mobile'] = media_path_keep_version($validatedData['photo_mobile']);
        }

        $slug = generateUniqueSlug($request->title, Category::class);
        $validatedData['slug'] = $slug;
        $validatedData['is_parent'] = $request->input('is_parent', 0);
        // hidden 0 + checkbox 1 → boolean() reads the effective value
            $validatedData['sell_at_mrp'] = $request->boolean('sell_at_mrp');
        $validatedData['show_in_menu'] = $request->boolean('show_in_menu');

        $category = Category::create($validatedData);

        $message = $category
            ? 'Category successfully added'
            : 'Error occurred, Please try again!';

        return redirect()->route('category.index')->with(
            $category ? 'success' : 'error',
            $message
        );
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        // Implement if needed
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $category = Category::findOrFail($id);
        $parent_cats = Category::where('is_parent', 1)->get();
        return view('backend.category.edit', compact('category', 'parent_cats'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {

      
 
        $category = Category::findOrFail($id);

        $validatedData = $request->validate([
            'title' => 'required|string',
            'summary' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'h1' => 'nullable|string|max:255',
            'h2' => 'nullable|string|max:255',
            'photo' => 'required',
            'photo_mobile' => 'nullable|string',
            'status' => 'required|in:active,inactive',
            'is_parent' => 'sometimes|in:1',
            'parent_id' => 'nullable|exists:categories,id',
            'sell_at_mrp' => 'nullable|in:0,1',
            'show_in_menu' => 'nullable|in:0,1',
        ]);

        if ($request->filled('photo') && is_string($request->photo)) {
            $validatedData['photo'] = media_path_keep_version($request->photo);
        } elseif ($request->has('photo') && is_array($request->photo)) {
            $urls = array_values(array_filter($request->photo, fn ($p) => is_string($p) && $p !== ''));
            if (!empty($urls)) {
                $validatedData['photo'] = media_path_keep_version(end($urls));
            }
        }

        if ($request->filled('photo_mobile') && is_string($request->photo_mobile)) {
            $validatedData['photo_mobile'] = media_path_keep_version($request->photo_mobile);
        } else {
            $validatedData['photo_mobile'] = $category->photo_mobile;
        }

        $validatedData['is_parent'] = $request->input('is_parent', 0);
        $validatedData['sell_at_mrp'] = $request->boolean('sell_at_mrp');
        $validatedData['show_in_menu'] = $request->boolean('show_in_menu');

        $status = $category->update($validatedData);

        $message = $status
            ? 'Category successfully updated'
            : 'Error occurred, Please try again!';

        return redirect()->route('category.index')->with(
            $status ? 'success' : 'error',
            $message
        );
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $category = Category::findOrFail($id);
        $child_cat_id = Category::where('parent_id', $id)->pluck('id');

        $status = $category->delete();

        if ($status && $child_cat_id->count() > 0) {
            Category::shiftChild($child_cat_id);
        }

        $message = $status
            ? 'Category successfully deleted'
            : 'Error while deleting category';

        return redirect()->route('category.index')->with(
            $status ? 'success' : 'error',
            $message
        );
    }

    /**
     * Get child categories by parent ID.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function getChildByParent(Request $request)
    {
        $category = Category::findOrFail($request->id);
        $child_cat = Category::getChildByParentID($request->id);

        if ($child_cat->count() <= 0) {
            return response()->json(['status' => false, 'msg' => '', 'data' => null]);
        }

        return response()->json(['status' => true, 'msg' => '', 'data' => $child_cat]);
    }
}
