<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Designation extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (self $designation) {
            if (auth()->check()) {
                $designation->created_by = auth()->id();
                $designation->updated_by = auth()->id();
            }
        });

        static::updating(function (self $designation) {
            $designation->created_by = $designation->getOriginal('created_by');
            if (auth()->check()) {
                $designation->updated_by = auth()->id();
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

    protected $fillable = [
        'designation',
        'name',
        'route',
        'gost',
        'type_unit',
        'type',
        'designation_number',
        'designation_from_rascex',
        'designation_from_excel',
        'type_unit_id',
        'drawing_path',
        'drawing_original_name',
        'code_1с'
    ];
    // Включите временные метки
    public $timestamps = true;

    public function unit()
    {
        return $this->belongsTo(TypeUnit::class, 'type_unit_id');
    }

    // Дети текущего элемента через модель Designation
    public function children()
    {
        return $this->hasManyThrough(
            Designation::class,
            Specification::class,
            'designation_id', // Foreign key on specifications table...
            'id', // Foreign key on designations table...
            'id', // Local key on designations table...
            'designation_entry_id', // Local key on specifications table...
        )->orderBy('designation');
    }
    public function designationMaterial()
    {
        return $this->hasMany(DesignationMaterial::class, 'designation_id','id');
    }

    // Родители текущего элемента через модель Designation
    public function parents()
    {
        return $this->hasManyThrough(
            Designation::class,
            Specification::class,
            'designation_entry_id', // Foreign key on specifications table...
            'id', // Foreign key on designations table...
            'id', // Local key on designations table...
            'designation_id' // Local key on specifications table...
        )->orderBy('designation');;
    }


}
