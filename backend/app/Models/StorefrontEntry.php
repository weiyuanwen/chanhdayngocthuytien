<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StorefrontEntry extends Model {
    protected $fillable=['kind','slug','title','summary','body','image_url','source_metadata','is_published'];
    protected function casts(): array { return ['source_metadata'=>'array','is_published'=>'boolean']; }
}
