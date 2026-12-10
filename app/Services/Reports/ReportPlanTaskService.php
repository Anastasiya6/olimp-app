<?php

namespace App\Services\Reports;
use App\Models\Department;
use App\Models\OrderName;
use App\Models\Brigade;
use App\Models\PlanTask;
use App\Services\HelpService\MaterialService;
use App\Services\HelpService\NoMaterialService;

class ReportPlanTaskService
{
    public function plan_task_blank($orderNameId, $senderDepartmentId, $receiverDepartmentId, ?int $sectionId = null, ?int $brigadeId = null): void
    {
        $order = OrderName::findOrFail($orderNameId);
        $sender = Department::findOrFail($senderDepartmentId);
        $receiver = $receiverDepartmentId == 0 ? null : Department::findOrFail($receiverDepartmentId);
        $heading = PlanTaskReportHeading::make(
            $order->name,
            $sender->number,
            $receiver?->number,
            $sectionId,
            $brigadeId,
            true,
        );

        $detailsQuery = PlanTask::query()
            ->where('plan_tasks.order_name_id', $order->id)
            ->where('plan_tasks.sender_department_id', $senderDepartmentId)
            ->whereNotNull('plan_tasks.designation_id')
            ->when($receiverDepartmentId != 0, fn ($query) => $query->where('plan_tasks.receiver_department_id', $receiverDepartmentId))
            ->when($sectionId !== null, fn ($query) => $query->where('plan_tasks.section_id', $sectionId))
            ->when($brigadeId !== null, fn ($query) => $query->where('plan_tasks.brigade_id', $brigadeId))
            ->with('designation');

        if ($brigadeId === null) {
            $detailsQuery
                ->leftJoin('brigades', 'plan_tasks.brigade_id', '=', 'brigades.id')
                ->select('plan_tasks.*')
                ->orderByRaw('CASE WHEN brigades.id IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw('CAST(brigades.number AS UNSIGNED)')
                ->orderBy('brigades.number');
        }

        $details = $detailsQuery
            ->orderBy('plan_tasks.order_designationEntry')
            ->orderBy('plan_tasks.order_designationEntry_letters')
            ->orderBy('plan_tasks.id')
            ->get()
            ->unique('designation_id');

        $kitCount = max(1, (int) $order->quantity);
        $detailWidth = 16;
        $dateAreaWidth = 100 - $detailWidth;
        $dateColumnWidth = 100 / $kitCount;
        $dateColumnWidthMm = 273 * $dateAreaWidth / 100 / $kitCount;
        $dateFontSize = min(9, max(5, $dateColumnWidthMm / 1.8));
        $maxDeliveryColumns = $kitCount;
        $quantitiesByDetail = collect();

        $pdf = new PlanTaskPdf('Пустографка плану', $heading);
        $pdf->AddPage('L', 'A4');
        $pdf->writeHTML(view('pdf.delivery-notes-by-order', compact(
            'details',
            'quantitiesByDetail',
            'kitCount',
            'detailWidth',
            'dateAreaWidth',
            'dateColumnWidth',
            'dateFontSize',
            'maxDeliveryColumns',
        ) + ['blank' => true])->render());
        $pdf->Output('plan-blank-' . $order->id . '.pdf', 'I');
    }

    public function plan_task($order_name_id, $sender_department, $receiver_department, ?int $sectionId = null, int $kitQuantity = 1, bool $withComposition = false, ?int $brigadeId = null)
    {
        $heading = PlanTaskReportHeading::make(
            OrderName::findOrFail($order_name_id)->name,
            Department::findOrFail($sender_department)->number,
            $receiver_department == 0 ? null : Department::findOrFail($receiver_department)->number,
            $sectionId,
            $brigadeId,
            true,
        );

        $planTasksQuery = PlanTask::query()
            ->where('order_name_id', $order_name_id)
            ->where('sender_department_id', $sender_department)
            ->when($receiver_department!= 0, function ($query) use ($receiver_department) {
                return $query->where('receiver_department_id', $receiver_department);
            })
            ->when($sectionId !== null, fn ($query) => $query->where('plan_tasks.section_id', $sectionId))
            ->when($brigadeId !== null, fn ($query) => $query->where('plan_tasks.brigade_id', $brigadeId))
            ->with('designation', 'designationMaterial', 'orderName', 'senderDepartment', 'receiverDepartment');

        if ($brigadeId === null) {
            $planTasksQuery
                ->leftJoin('brigades', 'plan_tasks.brigade_id', '=', 'brigades.id')
                ->select('plan_tasks.*')
                ->orderByRaw('CASE WHEN brigades.id IS NULL THEN 1 ELSE 0 END')
                ->orderByRaw('CAST(brigades.number AS UNSIGNED)')
                ->orderBy('brigades.number');
        }

        $plan_tasks = $planTasksQuery
            ->orderBy('plan_tasks.order_designationEntry')
            ->orderBy('plan_tasks.order_designationEntry_letters')
            ->get();

        foreach ($plan_tasks as $item) {
            $item->material = NoMaterialService::noMaterial($item->designation_id, $item->designationMaterial->isNotEmpty());
        }

        $planTasks = $plan_tasks;
        if ($withComposition) {
            $planTasks->loadMissing('designationMaterial.material.unit', 'designationMaterial.designation');
            $planTasks = app(MaterialService::class)->material($planTasks, 0, $sender_department, 'material_id', $order_name_id);
        }

        $pdf = new PlanTaskPdf($withComposition ? 'План із розшифровкою вузлів' : 'План', $heading);
        $pdf->SetTopMargin(23);
        $pdf->AddPage();
        $template = $withComposition ? 'pdf.plan-task-composition' : 'pdf.plan-task';
        $pdf->writeHTML(view($template, compact('planTasks', 'kitQuantity'))->render());
        $pdf->Output($withComposition ? 'plan-composition.pdf' : 'pi0.pdf', 'I');
    }
}
