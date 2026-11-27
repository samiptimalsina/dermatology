<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\GalleryImage;
use App\Models\SiteSetting;

class GalleryController extends Controller
{
    public function index()
    {
        $settings = SiteSetting::getAll();
        $categoryVisibility = json_decode(SiteSetting::get('gallery_category_visibility', '{}'), true);
        $categoryVisibility = is_array($categoryVisibility) ? $categoryVisibility : [];
        $categoryVisibility = array_replace(
            array_fill_keys(array_keys(GalleryImage::CATEGORIES), true),
            array_intersect_key($categoryVisibility, GalleryImage::CATEGORIES)
        );
        $visibleCategories = array_keys(array_filter(
            $categoryVisibility,
            static fn (mixed $isVisible): bool => filter_var($isVisible, FILTER_VALIDATE_BOOLEAN)
        ));
        $images = GalleryImage::active()
            ->whereIn('category', $visibleCategories)
            ->ordered()
            ->get()
            ->groupBy('category');

        return view('frontend.gallery', compact('settings', 'images'));
    }
}
