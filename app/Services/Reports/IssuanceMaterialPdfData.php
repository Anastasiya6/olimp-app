<?php

namespace App\Services\Reports;

use App\Models\Designation;
use App\Models\MaterialIssuance;
use App\Services\HelpService\MaterialService;

class IssuanceMaterialPdfData
{
    public function __construct(private MaterialService $materialService)
    {
    }

    public function forDocument(MaterialIssuance $document): array
    {
        $detailNumbersByItem = $document->items->mapWithKeys(fn ($item) => [
            $item->id => collect(explode(',', (string) $item->details))
                ->map(fn ($number) => trim($number))
                ->filter(fn ($number) => $number !== ''),
        ]);
        $detailNames = Designation::whereIn('designation', $detailNumbersByItem->flatten()->unique())
            ->orderBy('id')
            ->get(['designation', 'name'])
            ->unique('designation')
            ->pluck('name', 'designation');

        $normsByItem = collect();
        if ($document->items->isNotEmpty() && $document->designation && $document->quantity > 0) {
            $norms = $this->materialService->material(collect([$document]), 1, 5, 'issuance', $document->order_name_id);
            $normsByDesignation = $norms
                ->reject(fn ($norm) => is_numeric($norm['material_id']) || $norm['type'] === 'purchase')
                ->keyBy('designation_id');

            $normsByItem = $document->items->mapWithKeys(function ($item) use ($norms, $normsByDesignation) {
                $norm = match (true) {
                    $item->purchase_id !== null => $norms->get($item->designation_id . 'p' . $item->purchase_id),
                    $item->material_id !== null => $norms->get($item->material_id),
                    $item->designation_id !== null => $normsByDesignation->get($item->designation_id),
                    default => null,
                };

                return [$item->id => $norm];
            });
        }

        return compact('detailNumbersByItem', 'detailNames', 'normsByItem');
    }
}
