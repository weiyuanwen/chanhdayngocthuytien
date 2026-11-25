<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MediaAsset extends Model
{
    protected $fillable = ['disk', 'path', 'filename', 'mime_type', 'size_bytes', 'sha256', 'alt_text', 'uploaded_by', 'archived_at'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function getPublicUrlAttribute(): string
    {
        return '/storage/'.$this->path;
    }
}
