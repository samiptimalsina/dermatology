<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SettingController extends Controller
{
    public function index()
    {
        $groups = ['brand', 'general', 'hero', 'stats', 'contact', 'social', 'about', 'cta', 'meta_head'];

        foreach ([
            ['key' => 'brand_partners_eyebrow', 'value' => 'Featured brands', 'type' => 'text', 'group' => 'brand', 'label' => 'Brand Partners Eyebrow'],
            ['key' => 'brand_partners_heading', 'value' => 'Our Brand Partners', 'type' => 'text', 'group' => 'brand', 'label' => 'Brand Partners Heading'],
            ['key' => 'meta_head_tags', 'value' => '', 'type' => 'textarea', 'group' => 'meta_head', 'label' => 'Custom Meta Tags'],
        ] as $setting) {
            SiteSetting::firstOrCreate(['key' => $setting['key']], $setting);
        }

        $settings = SiteSetting::all()->groupBy('group');

        return view('admin.settings.index', compact('settings', 'groups'));
    }

    public function update(Request $request): RedirectResponse
    {
        if ($request->exists('meta_head_tags_encoded')) {
            $encodedMetaHeadTags = $request->input('meta_head_tags_encoded');
            $metaHeadTags = is_string($encodedMetaHeadTags) && strlen($encodedMetaHeadTags) <= 13336
                ? base64_decode($encodedMetaHeadTags, true)
                : false;

            if ($metaHeadTags === false || strlen($metaHeadTags) > 10000) {
                throw ValidationException::withMessages([
                    'meta_head_tags' => 'The custom meta tags field is invalid or too long.',
                ]);
            }

            $request->merge(['meta_head_tags' => $metaHeadTags]);
        }

        $validated = $request->validate([
            'settings' => 'required|array',
            'settings.*' => 'nullable|string',
            'meta_head_tags' => ['nullable', 'string', 'max:10000'],
            'images.site_logos' => ['nullable', 'array', 'max:10'],
            'images.site_logos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'images.site_favicon' => ['nullable', 'image', 'mimes:png,webp', 'dimensions:ratio=1/1', 'max:2048'],
            'images.contact_map_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'brand_partners' => ['nullable', 'array:existing,remove,uploads'],
            'brand_partners.existing' => ['nullable', 'array'],
            'brand_partners.existing.*' => ['array:name,link'],
            'brand_partners.existing.*.name' => ['nullable', 'string', 'max:120'],
            'brand_partners.existing.*.link' => ['required', 'url:http,https', 'max:2048'],
            'brand_partners.remove' => ['nullable', 'array'],
            'brand_partners.remove.*' => ['integer', 'min:0'],
            'brand_partners.uploads' => ['nullable', 'array', 'max:24'],
            'brand_partners.uploads.*' => ['array:image,name,link'],
            'brand_partners.uploads.*.image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'brand_partners.uploads.*.name' => ['nullable', 'string', 'max:120'],
            'brand_partners.uploads.*.link' => ['required', 'url:http,https', 'max:2048'],
        ]);
        $metaHeadTags = $this->sanitizeMetaHeadTags($validated['meta_head_tags'] ?? '');

        foreach ($request->input('settings', []) as $key => $value) {
            if ($key === 'brand_partners') {
                continue;
            }

            SiteSetting::where('key', $key)->update(['value' => $value]);
            Cache::forget("setting_{$key}");
        }

        if ($request->exists('meta_head_tags')) {
            SiteSetting::updateOrCreate(
                ['key' => 'meta_head_tags'],
                [
                    'value' => $metaHeadTags,
                    'type' => 'textarea',
                    'group' => 'meta_head',
                    'label' => 'Custom Meta Tags',
                ]
            );
            Cache::forget('setting_meta_head_tags');
        }

        // Handle multiple logo uploads separately.
        $logoFiles = $request->file('images.site_logos', []);
        if ($logoFiles) {
            $logos = json_decode(SiteSetting::get('site_logos', '[]'), true) ?: [];
            $newLogos = [];

            foreach ($logoFiles as $file) {
                $newLogos[] = $file->store('settings/logos', 'public');
            }

            $logos = array_values(array_unique(array_merge($newLogos, $logos)));
            SiteSetting::set('site_logos', json_encode($logos));
            SiteSetting::set('site_logo', $newLogos[0]);
        }

        // Handle the remaining image uploads separately.
        foreach ($request->file('images', []) as $key => $file) {
            if ($key === 'site_logos') {
                continue;
            }
            $directory = $key === 'contact_map_image' ? 'settings/contact-map' : 'settings';
            $path = $file->store($directory, 'public');
            $previousPath = $key === 'site_favicon' ? SiteSetting::get('site_favicon') : null;
            SiteSetting::where('key', $key)->update(['value' => $path]);
            Cache::forget("setting_{$key}");

            if ($previousPath && Str::startsWith($previousPath, 'settings/')) {
                Storage::disk('public')->delete($previousPath);
            }
        }

        $currentPartners = json_decode(SiteSetting::get('brand_partners', '[]'), true);
        $currentPartners = is_array($currentPartners) ? $currentPartners : [];
        $removedIndexes = array_map('intval', $validated['brand_partners']['remove'] ?? []);
        $brandPartners = [];
        $removedImages = [];

        foreach ($currentPartners as $index => $partner) {
            if (! is_array($partner) || ! filled($partner['image'] ?? null)) {
                continue;
            }

            if (in_array($index, $removedIndexes, true)) {
                $removedImages[] = $partner['image'];

                continue;
            }

            $partnerInput = $validated['brand_partners']['existing'][$index] ?? [];
            $brandPartners[] = [
                'name' => $partnerInput['name'] ?? $partner['name'] ?? '',
                'image' => $partner['image'],
                'link' => $partnerInput['link'] ?? $partner['link'] ?? '',
            ];
        }

        foreach ($validated['brand_partners']['uploads'] ?? [] as $partnerInput) {
            $file = $partnerInput['image'];
            $brandPartners[] = [
                'name' => $partnerInput['name'] ?: Str::headline(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)),
                'image' => $file->store('brand-partners', 'public'),
                'link' => $partnerInput['link'],
            ];
        }

        SiteSetting::updateOrCreate(
            ['key' => 'brand_partners'],
            [
                'value' => json_encode(array_values($brandPartners), JSON_THROW_ON_ERROR),
                'type' => 'textarea',
                'group' => 'brand',
                'label' => 'Homepage Brand Partners',
            ]
        );
        Cache::forget('setting_brand_partners');

        foreach ($removedImages as $imagePath) {
            if (Str::startsWith($imagePath, 'brand-partners/')) {
                Storage::disk('public')->delete($imagePath);
            }
        }

        return redirect()->route('admin.settings.index')
            ->with('success', 'Settings saved successfully.');
    }

    private function sanitizeMetaHeadTags(string $markup): string
    {
        if (trim($markup) === '') {
            return '';
        }

        $document = new \DOMDocument('1.0', 'UTF-8');
        $previousErrorSetting = libxml_use_internal_errors(true);

        try {
            $loaded = $document->loadHTML(
                '<!DOCTYPE html><html><head>'.$markup.'</head><body></body></html>',
                LIBXML_NONET
            );
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previousErrorSetting);
        }

        $head = $document->getElementsByTagName('head')->item(0);
        $metaTags = $document->getElementsByTagName('meta');
        $scriptTags = $document->getElementsByTagName('script');
        preg_match_all('/<meta\b/i', $markup, $metaMarkup);
        preg_match_all('/<script\b/i', $markup, $scriptMarkup);
        preg_match_all('/<\/script\s*>/i', $markup, $scriptClosings);

        if (
            ! $loaded
            || ! ($head instanceof \DOMElement)
            || (count($metaTags) === 0 && count($scriptTags) === 0)
            || count($metaTags) !== count($metaMarkup[0])
            || count($scriptTags) !== count($scriptMarkup[0])
            || count($scriptTags) !== count($scriptClosings[0])
        ) {
            throw ValidationException::withMessages([
                'meta_head_tags' => 'Enter valid meta tags or supported analytics scripts.',
            ]);
        }

        $allowedAttributes = ['charset', 'content', 'http-equiv', 'itemprop', 'name', 'property', 'script'];
        $sanitizedTags = [];

        foreach ($document->getElementsByTagName('*') as $element) {
            if (! in_array($element->tagName, ['html', 'head', 'body', 'meta', 'script'], true)) {
                throw ValidationException::withMessages([
                    'meta_head_tags' => 'Only meta tags and supported analytics scripts are allowed.',
                ]);
            }
        }

        foreach ($head->childNodes as $element) {
            if (! ($element instanceof \DOMElement)) {
                continue;
            }

            if ($element->tagName === 'script') {
                $sanitizedTags[] = $this->sanitizeAnalyticsScript($element);

                continue;
            }

            if ($element->tagName !== 'meta') {
                continue;
            }

            $attributes = [];

            foreach ($element->attributes as $attribute) {
                $name = strtolower($attribute->name);

                if (! in_array($name, $allowedAttributes, true)) {
                    throw ValidationException::withMessages([
                        'meta_head_tags' => 'Meta tags may only use supported metadata attributes.',
                    ]);
                }

                if ($name === 'http-equiv' && strtolower($attribute->value) === 'refresh') {
                    throw ValidationException::withMessages([
                        'meta_head_tags' => 'Refresh meta tags are not allowed.',
                    ]);
                }

                $value = htmlspecialchars($attribute->value, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');
                $attributes[] = $name.'="'.$value.'"';
            }

            $sanitizedTags[] = '<meta '.implode(' ', $attributes).'>';
        }

        return implode("\n", $sanitizedTags);
    }

    private function sanitizeAnalyticsScript(\DOMElement $script): string
    {
        if ($script->hasAttribute('src')) {
            $source = $script->getAttribute('src');
            $url = parse_url($source);
            parse_str($url['query'] ?? '', $query);

            $allowedSource = is_array($url)
                && strtolower($url['scheme'] ?? '') === 'https'
                && strtolower($url['host'] ?? '') === 'www.googletagmanager.com'
                && ! isset($url['user'], $url['pass'], $url['port'], $url['fragment'])
                && in_array($url['path'] ?? '', ['/gtag/js', '/gtm.js'], true)
                && preg_match('/\Aid=(?:G|GTM)-[A-Z0-9]{6,}\z/', $url['query'] ?? '') === 1
                && count($query) === 1
                && isset($query['id'])
                && trim($script->textContent) === ''
                && $script->hasAttribute('async')
                && $script->attributes->length === 2;

            if (! $allowedSource) {
                throw ValidationException::withMessages([
                    'meta_head_tags' => 'Only asynchronous Google Analytics or Tag Manager scripts are allowed.',
                ]);
            }

            $escapedSource = htmlspecialchars($source, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8');

            return '<script async src="'.$escapedSource.'"></script>';
        }

        $bootstrapPattern = <<<'REGEX'
~\A
window \. dataLayer \s* = \s* window \. dataLayer \s* \|\| \s* \[ \s* \] \s* ;
\s* function \s+ gtag \s* \( \s* \) \s* \{ \s* dataLayer \. push \s* \( \s* arguments \s* \) \s* ; \s* \}
\s* gtag \s* \( \s* (['"]) js \1 \s* , \s* new \s+ Date \s* \( \s* \) \s* \) \s* ;
(?: \s* gtag \s* \( \s* (['"]) config \2 \s* , \s* (['"]) G-[A-Z0-9]{6,} \3 \s* \) \s* ; )?
\s* \z
~x
REGEX;
        $scriptContent = trim($script->textContent);

        if (
            $script->attributes->length !== 0
            || preg_match($bootstrapPattern, $scriptContent) !== 1
        ) {
            throw ValidationException::withMessages([
                'meta_head_tags' => 'Only the standard Google Analytics data-layer bootstrap is allowed inline.',
            ]);
        }

        return '<script>'.$scriptContent.'</script>';
    }
}
