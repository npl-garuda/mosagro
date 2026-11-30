<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
class DocumentSection extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'external_url', 'brand_id', 'sort', 'is_active'];
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
    public function documents(): HasMany
    {
        return $this->hasMany(Document::class)->orderBy('sort')->orderBy('id');
    }
    public function isExternal(): bool
    {
        return is_string($this->external_url) && $this->external_url !== '';
    }
    public function publicUrl(): string
    {
        if ($this->isExternal()) {
            return $this->external_url;
        }
        return route('documents.section', $this->slug);
    }
}
