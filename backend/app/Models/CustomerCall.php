<?php

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

use Illuminate\Database\Eloquent\Model;

class CustomerCall extends Model
{
    use SoftDeletes;

    protected $fillable = ['called_at', 'outcome', 'notes'];

    protected $casts = ['called_at' => 'datetime'];
}
