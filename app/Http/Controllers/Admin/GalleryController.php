<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class GalleryController extends Controller
{
    public function index(Request $request)
    {
        $categories = ['all' => 'All images'] + GalleryImage::CATEGORIES;
        $category = $request->query('category', 'all');

        abort_unless(is_string($category) && array_key_exists($category, $categories), 404);

        $query = GalleryImage::query();

        if ($category !== 'all') {
            $query->where('category', $category);
        }

        $images = $query->ordered()->paginate(20)->withQueryString();
        $categoryCounts = GalleryImage::query()
            ->selectRaw('category, COUNT(*) as aggregate')
            ->groupBy('category')
            ->pluck('aggregate', 'category');
        $categoryVisibility = json_decode(SiteSetting::get('gallery_category_visibility', '{}'), true);
        $categoryVisibility = is_array($categoryVisibility) ? $categoryVisibility : [];

        return view('admin.gallery.index', compact('images', 'categories', 'category', 'categoryCounts', 'categoryVisibility'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'images' => 'required|array',
            'images.*' => 'image|max:3072',
            'category' => ['required', Rule::in(array_keys(GalleryImage::CATEGORIES))],
            'title' => 'nullable|string|max:200',
            'description' => 'nullable|string|max:500',
        ]);

        foreach ($request->file('images') as $file) {
            GalleryImage::create([
                'title' => $request->title,
                'image' => $file->store('gallery', 'public'),
                'category' => $request->category,
                'description' => $request->description,
                'is_active' => true,
            ]);
        }

        return redirect()->route('admin.gallery.index')
            ->with('success', count($request->file('images')).' image(s) uploaded successfully.');
    }

    public function updateCategoryVisibility(Request $request, string $category): RedirectResponse
    {
        abort_unless(array_key_exists($category, GalleryImage::CATEGORIES), 404);

        $validated = $request->validate([
            'is_visible' => ['required', 'boolean'],
        ]);
        $visibility = json_decode(SiteSetting::get('gallery_category_visibility', '{}'), true);
        $visibility = is_array($visibility) ? $visibility : [];
        $visibility = array_replace(
            array_fill_keys(array_keys(GalleryImage::CATEGORIES), true),
            array_intersect_key($visibility, GalleryImage::CATEGORIES),
            [$category => (bool) $validated['is_visible']]
        );

        SiteSetting::updateOrCreate(
            ['key' => 'gallery_category_visibility'],
            [
                'value' => json_encode($visibility, JSON_THROW_ON_ERROR),
                'type' => 'text',
                'group' => 'gallery',
                'label' => 'Gallery Category Visibility',
            ]
        );
        Cache::forget('setting_gallery_category_visibility');

        return back()->with('success', GalleryImage::CATEGORIES[$category].' category visibility updated.');
    }

    public function updateCategory(Request $request, GalleryImage $gallery): RedirectResponse
    {
        $validated = $request->validate([
            'category' => ['required', Rule::in(array_keys(GalleryImage::CATEGORIES))],
        ]);

        $gallery->update(['category' => $validated['category']]);

        return back()->with('success', 'Image category updated.');
    }

    public function destroy(GalleryImage $gallery)
    {
        $gallery->delete();

        return redirect()->route('admin.gallery.index')
            ->with('success', 'Image deleted.');
    }

    public function toggleActive(GalleryImage $gallery)
    {
        $gallery->update(['is_active' => ! $gallery->is_active]);

        return back()->with('success', 'Image status updated.');
    }
}
