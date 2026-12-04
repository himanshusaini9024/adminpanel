<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PageSeo;

class PageSeoController extends Controller
{
    public function index()
    {
        $pages = PageSeo::orderBy('label')->get()->map->toApiArray()->values();

        return response()->json(['pages' => $pages])
            ->header('Cache-Control', 'public, max-age=60');
    }

    public function show(string $key)
    {
        $page = PageSeo::where('page_key', $key)->first();

        if (!$page) {
            return response()->json(['message' => 'Page SEO not found'], 404);
        }

        return response()->json($page->toApiArray())
            ->header('Cache-Control', 'public, max-age=60');
    }
}
