@php($brandFavicon = ($globalSettings ?? collect())->get('site_favicon'))
@if($brandFavicon)
<img src="{{ asset('storage/'.$brandFavicon) }}" alt="{{ ($globalSettings ?? collect())->get('site_name', 'Site') }} icon" class="w-full h-full object-cover rounded-[inherit] bg-white">
@else
<span class="text-white font-bold {{ $textClass ?? 'text-lg' }}" style="font-family:'Playfair Display',serif">AR</span>
@endif
