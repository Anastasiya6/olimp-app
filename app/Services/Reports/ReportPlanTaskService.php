<?php

namespace App\Services\Reports;
use App\Models\Department;
use App\Models\OrderName;
use App\Models\PlanTask;
use App\Services\HelpService\MaterialService;
use App\Services\HelpService\NoMaterialService;

class ReportPlanTaskService
{
    public function plan_task($order_name_id, $sender_department, $receiver_department, ?int $sectionId = null, int $kitQuantity = 1, bool $withComposition = false)
    {
        $heading = PlanTaskReportHeading::make(
            OrderName::findOrFail($order_name_id)->name,
            Department::findOrFail($sender_department)->number,
            $receiver_department == 0 ? null : Department::findOrFail($receiver_department)->number,
            $sectionId,
        );

        $plan_tasks = PlanTask
            ::where('order_name_id', $order_name_id)
            ->where('sender_department_id', $sender_department)
            ->when($receiver_department!= 0, function ($query) use ($receiver_department) {
                return $query->where('receiver_department_id', $receiver_department);
            })
            ->when($sectionId !== null, fn ($query) => $query->where('section_id', $sectionId))
            ->with('designation', 'designationMaterial', 'orderName', 'senderDepartment', 'receiverDepartment')
            ->orderBy('order_designationEntry')
            ->orderBy('order_designationEntry_letters')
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
