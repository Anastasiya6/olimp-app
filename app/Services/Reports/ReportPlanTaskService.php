<?php

namespace App\Services\Reports;
use App\Models\Department;
use App\Models\OrderName;
use App\Models\PlanTask;
use App\Services\HelpService\NoMaterialService;

class ReportPlanTaskService
{
    public function plan_task($order_name_id, $sender_department, $receiver_department, ?int $sectionId = null, int $kitQuantity = 1)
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
            ->with('designationEntry')
            ->orderBy('order_designationEntry')
            ->orderBy('order_designationEntry_letters')
            ->get();

        foreach ($plan_tasks as $item) {
            $item->material = NoMaterialService::noMaterial($item->designation_id, $item->designationMaterial->isNotEmpty());
        }

        $pdf = $this->makePdf($plan_tasks, $heading, $kitQuantity);
        $pdf->Output('pi0.pdf', 'I');
    }

    private function makePdf($planTasks, string $heading, int $kitQuantity): PlanTaskPdf
    {
        $pdf = new PlanTaskPdf('План', $heading);
        $pdf->SetTopMargin(23);
        $pdf->AddPage();
        $pdf->writeHTML(view('pdf.plan-task', compact('planTasks', 'kitQuantity'))->render());

        return $pdf;
    }
}
