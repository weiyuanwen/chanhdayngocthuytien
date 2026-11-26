<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StorefrontPublicationJob extends Model
{
    protected $fillable = ['status', 'request_id', 'requested_by', 'candidate_path', 'candidate_sha256', 'previous_sha256', 'summary', 'error_message', 'completed_at', 'approved_by', 'approved_at', 'allow_removals'];

    protected function casts(): array
    {
        return ['completed_at' => 'datetime', 'approved_at' => 'datetime', 'allow_removals' => 'boolean'];
    }
}
