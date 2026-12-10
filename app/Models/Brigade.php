<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Brigade extends Model
{
    protected $fillable = ['section_id', 'number'];

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }
}
