<?php

namespace App\Services\Reports;

use App\Models\DeliveryNote;
use App\Models\MaterialIssuance;
use App\Models\PlanTask;
use Illuminate\Support\Collection;

class OrderMaterialIssueService
{
    public function summarize(Collection $items, bool $includeDeliveryNotes = false): Collection
    {
        $deliveryNotesByIssuance = collect();
        $deliveryNotesByPlanTask = collect();
        $issuancesById = collect();

        if ($includeDeliveryNotes) {
            $issuances = MaterialIssuance::query()
                ->whereIn('id', $items->pluck('material_issuance_id')->unique())
                ->get(['id', 'quantity', 'order_name_id', 'plan_task_designation_id', 'plan_task_id']);
            $issuancesById = $issuances->keyBy('id');

            $orderIds = $issuances->pluck('order_name_id')->filter()->unique();
            $designationIds = $issuances->pluck('plan_task_designation_id')->filter()->unique();

            $planTasks = PlanTask::query()
                ->where(function ($query) use ($issuances, $orderIds, $designationIds) {
                    $query->whereIn('id', $issuances->pluck('plan_task_id')->filter()->unique())
                        ->orWhere(function ($legacyQuery) use ($orderIds, $designationIds) {
                            $legacyQuery->whereIn('order_name_id', $orderIds)
                                ->whereIn('designation_id', $designationIds);
                        });
                })
                ->get(['id', 'order_name_id', 'designation_id']);

            $planTaskIdsByDetail = $planTasks
                ->groupBy(fn (PlanTask $planTask) => $planTask->order_name_id.':'.$planTask->designation_id)
                ->map(fn (Collection $tasks) => $tasks->pluck('id'));

            $deliveryNotesByPlanTask = DeliveryNote::query()
                ->whereIn('plan_task_id', $planTasks->pluck('id'))
                ->get(['plan_task_id', 'document_number', 'quantity'])
                ->groupBy('plan_task_id')
                ->map(fn (Collection $notes) => [
                    'documents' => $notes->pluck('document_number')->filter()->unique()->values(),
                    'quantity' => $notes->sum('quantity'),
                ]);

            $deliveryNotesByIssuance = $issuances->mapWithKeys(function (MaterialIssuance $issuance) use ($planTaskIdsByDetail, $deliveryNotesByPlanTask) {
                $key = $issuance->order_name_id.':'.$issuance->plan_task_designation_id;
                $taskIds = $issuance->plan_task_id
                    ? collect([$issuance->plan_task_id])
                    : $planTaskIdsByDetail->get($key, collect());
                $documents = $taskIds
                    ->flatMap(fn ($planTaskId) => $deliveryNotesByPlanTask->get($planTaskId, ['documents' => collect()])['documents'])
                    ->unique()
                    ->values();
                $quantity = $taskIds->sum(fn ($planTaskId) => $deliveryNotesByPlanTask->get($planTaskId, ['quantity' => 0])['quantity']);

                return [$issuance->id => ['documents' => $documents, 'quantity' => $quantity, 'plan_task_ids' => $taskIds]];
            });
        }

        return $items->groupBy(fn ($item) => json_encode([
            $item->import_material_id,
            $item->importMaterial?->type_unit_id,
        ]))->map(function ($group) use ($includeDeliveryNotes, $deliveryNotesByIssuance, $issuancesById) {
            $material = $group->first()->importMaterial;

            return [
                'code' => $material?->code ?? '-',
                'article' => $material?->article ?? '-',
                'name' => $material?->name ?? 'Матеріал 1С #'.$group->first()->import_material_id,
                'unit' => $material?->unit?->unit ?? '-',
                'quantity' => $group->sum('fact_quantity'),
                'documents' => $group->pluck('material_issuance_id')->unique()->values()->all(),
                'delivery_notes' => $includeDeliveryNotes
                    ? $group->pluck('material_issuance_id')->unique()
                        ->flatMap(fn ($issuanceId) => $deliveryNotesByIssuance->get($issuanceId, ['documents' => collect()])['documents'])
                        ->unique()
                        ->values()
                        ->all()
                    : [],
                'delivery_quantity' => $includeDeliveryNotes
                    ? $group->sum(function ($item) use ($issuancesById, $deliveryNotesByIssuance) {
                        $issuance = $issuancesById->get($item->material_issuance_id);
                        if (!$issuance || (float) $issuance->quantity <= 0) {
                            return 0;
                        }

                        $materialNorm = (float) $item->quantity / (float) $issuance->quantity;
                        $deliveredDetailQuantity = $deliveryNotesByIssuance->get($issuance->id, ['quantity' => 0])['quantity'];

                        return $deliveredDetailQuantity * $materialNorm;
                    })
                    : 0,
            ];
        })->sortBy('name')->values();
    }
}
