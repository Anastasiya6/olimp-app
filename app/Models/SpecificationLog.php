<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SpecificationLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'designation_id',
        'designation_entry_id',
        'material_id',
        'designation',
        'detail',
        'designation_number',
        'detail_number',
        'material',
        'message'
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
