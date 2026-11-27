<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    public const CATEGORIES = [
        'clinic' => 'Clinic',
        'treatment' => 'Treatment',
        'team' => 'Team',
        'events' => 'Events',
        'others' => 'Others',
    ];

    protected $fillable = [
        'title',
        'image',
        'category',
        'description',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order');
    }

    public function getImageUrlAttribute(): string
    {
        return $this->image
            ? asset('storage/'.$this->image)
            : asset('images/placeholder-gallery.jpg');
    }
}
