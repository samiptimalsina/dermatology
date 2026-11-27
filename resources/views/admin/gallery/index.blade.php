@extends('layouts.admin')
@section('title','Gallery')
@section('content')

{{-- Upload form --}}
<div class="bg-white rounded-2xl shadow-sm p-6 mb-6">
    <h2 class="font-bold mb-4" style="color:var(--primary)">Upload Images</h2>
    @if($errors->any())<div class="alert-error mb-4"><ul class="list-disc list-inside">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
    <form action="{{ route('admin.gallery.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
            <div>
                <label class="form-label">Images <span style="color:#EF4444">*</span></label>
                <div class="dropzone-wrap">
                    <label class="dropzone-label" for="gallery-images-input">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M12 4v12m0-12l-4 4m4-4l4 4"/></svg>
                        Choose or drop gallery images
                    </label>
                    <input id="gallery-images-input" type="file" name="images[]" multiple class="form-input hidden" accept="image/*" required>
                    <div class="dropzone-files"><span>No files chosen</span></div>
                </div>
                <p class="text-xs mt-1" style="color:var(--muted)">Recommended: 1200×1200 px or 4:5/landscape</p>
            </div>
            <div>
                <label class="form-label">Category</label>
                <select name="category" class="form-input">
                    @foreach(array_slice($categories, 1, null, true) as $val=>$lbl)
                    <option value="{{ $val }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Title (optional)</label>
                <input type="text" name="title" class="form-input" placeholder="Image title">
            </div>
        </div>
        <button type="submit" class="btn-primary mt-4">Upload</button>
    </form>
</div>

<nav class="mb-5 flex flex-wrap gap-2" aria-label="Filter gallery by category">
    @foreach($categories as $value=>$label)
    <a href="{{ route('admin.gallery.index', $value === 'all' ? [] : ['category' => $value]) }}"
       @class([
           'inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-medium transition-colors',
           'text-white shadow-sm' => $category === $value,
           'bg-white hover:bg-slate-100' => $category !== $value,
       ])
       @if($category === $value) style="background:var(--primary);color:white" @else style="color:var(--text)" @endif
       @if($category === $value) aria-current="page" @endif>
        {{ $label }}
        <span class="rounded-full px-2 py-0.5 text-xs {{ $category === $value ? 'bg-white/20' : 'bg-slate-100' }}">
            {{ $value === 'all' ? $categoryCounts->sum() : $categoryCounts->get($value, 0) }}
        </span>
    </a>
    @endforeach
</nav>

@if($category !== 'all' && $categoryCounts->get($category, 0) > 0)
<div class="mb-6">
    <form action="{{ route('admin.gallery.categories.visibility', $category) }}" method="POST"
          class="flex max-w-md items-center justify-between gap-4 rounded-xl bg-white px-4 py-3 shadow-sm">
        @csrf
        @method('PATCH')
        <div>
            <p class="text-sm font-semibold" style="color:var(--text)">{{ $categories[$category] }}</p>
            <p class="text-xs" style="color:var(--muted)">Show category on public gallery</p>
        </div>
        <input type="hidden" name="is_visible" value="0">
        <input type="checkbox" name="is_visible" value="1"
               @checked($categoryVisibility[$category] ?? true)
               onchange="this.form.requestSubmit()"
               aria-label="Show {{ $categories[$category] }} category on public gallery"
               class="h-5 w-5 cursor-pointer accent-primary focus-visible:ring-2 focus-visible:ring-primary">
    </form>
</div>
@endif

{{-- Images grid --}}
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
    @forelse($images as $img)
    <article class="overflow-hidden rounded-xl bg-white shadow-sm">
        <div class="group relative overflow-hidden" style="aspect-ratio:1;background:var(--primary-light)">
            <img src="{{ $img->image_url }}" alt="{{ $img->title }}" role="button" tabindex="0"
             aria-label="View {{ $img->title ?: ucfirst($img->category) }} image"
             data-gallery-image data-image-src="{{ $img->image_url }}"
             data-image-title="{{ $img->title ?: ucfirst($img->category) }}"
             class="w-full h-full object-cover cursor-zoom-in">
        </div>
        <div class="space-y-3 p-3">
            <form action="{{ route('admin.gallery.category', $img) }}" method="POST" class="flex items-center gap-2">
                @csrf
                @method('PATCH')
                <label class="sr-only" for="gallery-category-{{ $img->id }}">Image category</label>
                <select id="gallery-category-{{ $img->id }}" name="category" class="form-input min-w-0 flex-1 text-sm">
                    @foreach(array_slice($categories, 1, null, true) as $value=>$label)
                    <option value="{{ $value }}" @selected($img->category === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="btn-outline shrink-0 px-3 py-2 text-sm">Save</button>
            </form>
            <div class="flex items-center justify-between gap-2">
                <form action="{{ route('admin.gallery.toggle', $img) }}" method="POST">
                @csrf @method('PATCH')
                <button type="submit" class="badge {{ $img->is_active ? 'badge-green' : 'badge-red' }} cursor-pointer border-0">
                    {{ $img->is_active ? 'Active':'Hidden' }}
                </button>
            </form>
            <form action="{{ route('admin.gallery.destroy', $img) }}" method="POST" onsubmit="return confirm('Delete image?')">
                @csrf @method('DELETE')
                <button type="submit" class="badge badge-red border-0 cursor-pointer">Delete</button>
            </form>
            </div>
        </div>
    </article>
    @empty
    <div class="col-span-5 text-center py-16" style="color:var(--muted)">
        <svg class="w-16 h-16 mx-auto mb-3 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
        </svg>
        {{ $category === 'all' ? 'No images yet. Upload some above.' : 'No images in this category yet.' }}
    </div>
    @endforelse
</div>
<div class="mt-4">{{ $images->links() }}</div>

<div id="gallery-lightbox" class="fixed inset-0 z-[200] hidden items-center justify-center bg-black/90 p-4"
     role="dialog" aria-modal="true" aria-label="Gallery image viewer">
    <button type="button" id="gallery-lightbox-close"
            class="absolute right-4 top-4 flex h-11 w-11 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-white"
            aria-label="Close image viewer">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
        </svg>
    </button>
    <button type="button" id="gallery-lightbox-previous"
            class="absolute left-2 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-white sm:left-6"
            aria-label="Previous image">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
    </button>
    <figure class="flex max-h-full max-w-full flex-col items-center gap-3">
        <img id="gallery-lightbox-image" src="" alt=""
             class="max-h-[78vh] max-w-[85vw] rounded-lg object-contain shadow-2xl">
        <figcaption id="gallery-lightbox-caption" class="text-center text-sm text-white"></figcaption>
    </figure>
    <button type="button" id="gallery-lightbox-next"
            class="absolute right-2 top-1/2 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full bg-white/10 text-white transition hover:bg-white/20 focus-visible:outline focus-visible:outline-2 focus-visible:outline-white sm:right-6"
            aria-label="Next image">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
        </svg>
    </button>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const images = Array.from(document.querySelectorAll('[data-gallery-image]'));
        const lightbox = document.getElementById('gallery-lightbox');

        if (!images.length || !lightbox) return;

        const lightboxImage = document.getElementById('gallery-lightbox-image');
        const caption = document.getElementById('gallery-lightbox-caption');
        let currentIndex = 0;
        let previouslyFocusedElement = null;

        function showImage(index) {
            currentIndex = (index + images.length) % images.length;
            const image = images[currentIndex];

            lightboxImage.src = image.dataset.imageSrc;
            lightboxImage.alt = image.dataset.imageTitle;
            caption.textContent = image.dataset.imageTitle + ' · ' + (currentIndex + 1) + ' / ' + images.length;
        }

        function openLightbox(index) {
            previouslyFocusedElement = document.activeElement;
            showImage(index);
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
            document.body.style.overflow = 'hidden';
            document.getElementById('gallery-lightbox-close').focus();
        }

        function closeLightbox() {
            lightbox.classList.add('hidden');
            lightbox.classList.remove('flex');
            lightboxImage.src = '';
            document.body.style.overflow = '';
            previouslyFocusedElement?.focus();
        }

        images.forEach(function (image, index) {
            image.addEventListener('click', function () {
                openLightbox(index);
            });
            image.addEventListener('keydown', function (event) {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    openLightbox(index);
                }
            });
        });

        document.getElementById('gallery-lightbox-close').addEventListener('click', closeLightbox);
        document.getElementById('gallery-lightbox-previous').addEventListener('click', function () {
            showImage(currentIndex - 1);
        });
        document.getElementById('gallery-lightbox-next').addEventListener('click', function () {
            showImage(currentIndex + 1);
        });
        lightbox.addEventListener('click', function (event) {
            if (event.target === lightbox) closeLightbox();
        });
        document.addEventListener('keydown', function (event) {
            if (lightbox.classList.contains('hidden')) return;

            if (event.key === 'Escape') closeLightbox();
            if (event.key === 'ArrowLeft') showImage(currentIndex - 1);
            if (event.key === 'ArrowRight') showImage(currentIndex + 1);
        });
    });
</script>
@endpush
