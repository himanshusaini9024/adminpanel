<?php

namespace App\Http\Controllers;

use App\Models\PageSeo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class PageSeoController extends Controller
{
    public function index()
    {
        $pages = PageSeo::orderBy('label')->get();

        return view('backend.page-seo.index', compact('pages'));
    }

    public function edit($id)
    {
        $page = PageSeo::findOrFail($id);

        return view('backend.page-seo.edit', compact('page'));
    }

    public function update(Request $request, $id)
    {
        $page = PageSeo::findOrFail($id);

        $data = $request->validate([
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'h1' => 'nullable|string|max:255',
            'h2' => 'nullable|string|max:255',
            'crawl_description' => 'nullable|string|max:2000',
        ]);

        $page->update($data);
        $this->revalidateStorefrontPage($page->path);

        return redirect()
            ->route('page-seo.index')
            ->with('success', $page->label . ' SEO updated successfully.');
    }

    private function revalidateStorefrontPage(?string $path): void
    {
        $storefront = rtrim((string) env('STOREFRONT_URL', ''), '/');
        $secret = (string) env('REVALIDATE_SECRET', '');

        if ($storefront === '' || $secret === '') {
            return;
        }

        try {
            Http::timeout(5)->asJson()->post($storefront . '/api/revalidate', [
                'secret' => $secret,
                'tags' => ['page-seo'],
                'paths' => array_values(array_filter([
                    $path ?: '/',
                ])),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Storefront page SEO revalidate failed', [
                'path' => $path,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
