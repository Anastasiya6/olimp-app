<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Section;

class PlanTaskReportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'section_id' => ['nullable', 'integer', Rule::exists('sections', 'id')
                ->where('department_id', $this->route('sender_department') ?? $this->route('department'))],
            'brigade_id' => ['nullable', 'integer', Rule::exists('brigades', 'id')->where(function ($query) {
                $query->whereIn('section_id', Section::query()
                    ->select('id')
                    ->where('department_id', $this->route('sender_department') ?? $this->route('department')));

                if ($this->filled('section_id')) {
                    $query->where('section_id', $this->integer('section_id'));
                }
            })],
            'kit_quantity' => ['sometimes', 'required', 'integer', 'min:1'],
        ];
    }

    public function sectionId(): ?int
    {
        $sectionId = $this->validated('section_id');

        return $sectionId === null ? null : (int) $sectionId;
    }

    public function brigadeId(): ?int
    {
        $brigadeId = $this->validated('brigade_id');

        return $brigadeId === null ? null : (int) $brigadeId;
    }
}
