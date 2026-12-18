<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\SeoMeta;
use App\Models\Service;
use App\Models\SiteSetting;
use Illuminate\Support\Collection;

class ServiceController extends Controller
{
    public function index()
    {
        $seo = SeoMeta::forPage('services');
        $settings = SiteSetting::getAll();

        $services = Service::active()->ordered()->get()->groupBy('category');
        $canonicalUrl = route('our-services.index').'/';
        $schemaMarkup = $this->buildIndexSchema($services->flatten(1), $canonicalUrl, $settings);

        return view('frontend.services', compact('seo', 'settings', 'services', 'canonicalUrl', 'schemaMarkup'));
    }

    public function show(Service $service)
    {
        abort_if(! $service->is_active, 404);

        $canonicalUrl = route('our-services.show', $service).'/';
        $customSchemaMarkup = $service->schema_markup;
        $settings = SiteSetting::getAll();
        $relatedServices = Service::active()
            ->where('category', $service->category)
            ->where('id', '!=', $service->id)
            ->ordered()
            ->take(3)
            ->get();
        $schemaMarkup = $this->buildDetailSchema($service, $canonicalUrl, $settings);

        return view('frontend.service-detail', compact('service', 'settings', 'relatedServices', 'canonicalUrl', 'schemaMarkup', 'customSchemaMarkup'));
    }

    private function buildIndexSchema(Collection $services, string $canonicalUrl, Collection $settings): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'ItemList',
            'name' => 'Dermatology Services',
            'url' => $canonicalUrl,
            'numberOfItems' => $services->count(),
            'itemListElement' => $services->values()->map(
                fn (Service $service, int $position): array => [
                    '@type' => 'ListItem',
                    'position' => $position + 1,
                    'item' => [
                        '@type' => 'Service',
                        'name' => $service->title,
                        'description' => $service->short_description,
                        'url' => route('our-services.show', $service).'/',
                        'image' => $service->image_url,
                        'serviceType' => ucfirst($service->category),
                        'provider' => $this->buildProviderSchema($settings),
                    ],
                ]
            )->all(),
        ];
    }

    private function buildDetailSchema(Service $service, string $canonicalUrl, Collection $settings): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => ['MedicalProcedure', 'Service'],
            'name' => $service->title,
            'description' => $service->short_description,
            'url' => $canonicalUrl,
            'image' => $service->image_url,
            'procedureType' => ucfirst($service->category),
            'provider' => $this->buildProviderSchema($settings),
        ];
    }

    private function buildProviderSchema(Collection $settings): array
    {
        return [
            '@type' => 'MedicalBusiness',
            'name' => $settings->get('site_name', 'Aakar Dermatology'),
            'url' => url('/'),
            'telephone' => $settings->get('contact_phone'),
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => 'Lalitpur',
                'addressCountry' => 'NP',
                'streetAddress' => $settings->get('contact_address', 'Lalitpur Metropolitan City'),
            ],
            'openingHours' => $settings->get('contact_hours', 'Mo-Fr 09:00-18:00'),
        ];
    }
}
