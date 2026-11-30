<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;
class Document extends Model
{
    protected $fillable = ['title','file_path','external_url','document_section_id','sort'];
    protected static function booted(): void
    {
        static::updating(function (Document $document): void {
            if (! $document->isDirty('file_path')) {
                return;
            }
            $old = $document->getOriginal('file_path');
            if (is_string($old) && $old !== '' && $old !== $document->file_path) {
                Storage::disk('public')->delete($old);
            }
        });
        static::deleting(function (Document $document): void {
            if (is_string($document->file_path) && $document->file_path !== '') {
                Storage::disk('public')->delete($document->file_path);
            }
        });
    }
    public function section(): BelongsTo
    {
        return $this->belongsTo(DocumentSection::class, 'document_section_id');
    }
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'document_product')
            ->orderBy('name');
    }
    public function publicFileUrl(): ?string
    {
        $path = $this->file_path;
        if (! is_string($path) || $path === '') {
            return null;
        }
        if (str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, '\\')) {
            return null;
        }
        if (! str_starts_with($path, 'documents/')) {
            return null;
        }
        return Storage::disk('public')->url($path);
    }
    public function downloadLabel(): string
    {
        $path = $this->file_path;
        if (! is_string($path) || $path === '') {
            return 'Скачать ↓';
        }
        $ext = strtoupper(pathinfo($path, PATHINFO_EXTENSION));
        if ($ext === '') {
            return 'Скачать ↓';
        }
        if ($ext === 'JPEG') {
            $ext = 'JPG';
        }
        return $ext.' ↓';
    }
}
