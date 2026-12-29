<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MaterialIssuance extends Model
{
    use HasFactory, SoftDeletes;

    protected static function booted(): void
    {
        static::creating(function (self $document) {
            $document->created_by = auth()->id();
            $document->updated_by = auth()->id();
        });

        static::saving(function (self $document) {
            if (!$document->exists) {
                return;
            }

            // The creator is retained even when another user edits the document.
            $document->created_by = $document->getOriginal('created_by');
            if (auth()->check()) {
                $document->updated_by = auth()->id();
            }
        });
    }

    public function creator(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    protected $fillable = [
        'order_name_id',
        'department_id',
        'with_purchased',
        'with_material_purchased',
        'designation_id',
        'quantity',
        'issued_to_employee',
        'issued_by_employee',
        'status',
        'plan_task_designation_id',
        'plan_task_id',
        'issued_by_user_id',
        'received_by_user_id'
    ];

    public function designation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function planTaskDesignation(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Designation::class, 'plan_task_designation_id');
    }

    public function planTask(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(PlanTask::class);
    }

    public function designationMaterial(): HasMany
    {
        return $this->hasMany(DesignationMaterial::class, 'designation_id','designation_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(MaterialIssuanceItem::class);
    }

    public function order_name(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(OrderName::class);
    }

    public function department(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function receivedByUser()
    {
        return $this->belongsTo(User::class, 'received_by_user_id');
    }

    public function issuedByUser()
    {
        return $this->belongsTo(User::class, 'issued_by_user_id');
    }

    public function scopeManual($query)
    {
        return $query
            ->whereNull('designation_id');
    }

    public function scopeByDesignation($query)
    {
        return $query
            ->whereNotNull('order_name_id')
            ->whereNotNull('designation_id');
    }
}
