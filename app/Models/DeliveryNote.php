<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class DeliveryNote extends Model
{
    use HasFactory;

    protected $fillable = [
        'document_number',
        'document_date',
        'designation_id',
        'quantity',
        'order_name_id',
        'plan_task_id',
        'sender_department_id',
        'receiver_department_id',
        'material_id',
        'is_written_off',
        'with_purchased',
        'with_material_purchased'

    ];

    protected static function booted(): void
    {
        static::creating(function (self $note) {
            if (auth()->check()) {
                $note->created_by = auth()->id();
                $note->updated_by = auth()->id();
            }
        });

        static::updating(function (self $note) {
            $note->created_by = $note->getOriginal('created_by');
            if (auth()->check()) {
                $note->updated_by = auth()->id();
            }
        });
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopeWithFilters(Builder $query, $startDate, $endDate, $selectedOrder, $selectedDepartmentSender, $selectedDepartmentReceiver)
    {
        return $query
            ->whereRaw('DATE(document_date) >= ?', [$startDate])
            ->whereRaw('DATE(document_date) <= ?', [$endDate])
            //->where('is_written_off',  $is_written_off)
            ->where('order_name_id', $selectedOrder)
            ->where('sender_department_id', $selectedDepartmentSender)
            ->where('receiver_department_id', $selectedDepartmentReceiver);
    }

    public function designation(): BelongsTo
    {
        return $this->belongsTo(Designation::class);
    }

    public function orderName()
    {
        return $this->belongsTo(OrderName::class);
    }

    public function planTask(): BelongsTo
    {
        return $this->belongsTo(PlanTask::class);
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class);
    }

    public function designationMaterial(): HasMany
    {
        return $this->hasMany(DesignationMaterial::class, 'designation_id','designation_id');
    }

    public function senderDepartment()
    {
        return $this->belongsTo(Department::class, 'sender_department_id');
    }

    public function receiverDepartment()
    {
        return $this->belongsTo(Department::class, 'receiver_department_id');
    }
}
