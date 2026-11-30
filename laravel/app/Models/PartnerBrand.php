<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
class PartnerBrand extends Model
{
    protected $fillable = ['name', 'logo', 'url', 'sort', 'is_active'];
    protected static function booted(): void
    {
        static::updating(function (PartnerBrand $partner): void {
            if (! $partner->isDirty('logo')) {
                return;
            }
            $old = $partner->getOriginal('logo');
            if (is_string($old) && $old !== '' && $old !== $partner->logo) {
                Storage::disk('public')->delete($old);
            }
        });
        static::deleting(function (PartnerBrand $partner): void {
            if (is_string($partner->logo) && $partner->logo !== '') {
                Storage::disk('public')->delete($partner->logo);
            }
        });
    }
    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
    public function scopeActiveOrdered(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort')->orderBy('id');
    }
    public function logoUrl(): ?string
    {
        $path = $this->logo;
        if (! is_string($path) || $path === '') {
            return null;
        }
        if (str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, '\\')) {
            return null;
        }
        if (! str_starts_with($path, 'partners/')) {
            return null;
        }
        return Storage::disk('public')->url($path);
    }
}
