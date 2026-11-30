<?php

namespace App\Services\Reports;
use App\Models\Department;
use App\Models\OrderName;
use App\Models\PlanTask;
use App\Services\HelpService\NoMaterialService;
use TCPDF;

class ReportPlanTaskService
{
    public function plan_task($order_name_id, $sender_department, $receiver_department, ?int $sectionId = null)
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

        $pdf = $this->makePdf($plan_tasks, $heading);
        $pdf->Output('pi0.pdf', 'I');
    }

    private function makePdf($planTasks, string $heading): TCPDF
    {
        $pdf = new class($heading) extends TCPDF {
            public function __construct(private string $heading)
            {
                parent::__construct('L', 'mm', 'A4', true, 'UTF-8');
            }

            public function Header()
            {
                $heading = htmlspecialchars($this->heading, ENT_QUOTES, 'UTF-8');
                $page = $this->getPage();
                $this->writeHTML(<<<HTML
                    <table width="100%" cellpadding="3" style="color: #000000;">
                        <tr>
                            <td width="78%"><span style="font-size: 16pt;"><b>План</b></span><br>{$heading}</td>
                            <td width="22%" align="right"><b>ЛИСТ {$page}</b></td>
                        </tr>
                    </table>
                    HTML, false, false, true, false, '');
            }
        };

        $pdf->SetTitle('План');
        $pdf->SetMargins(12, 27, 12);
        $pdf->SetHeaderMargin(8);
        $pdf->SetAutoPageBreak(true, 12);
        $pdf->setPrintFooter(false);
        $pdf->setHeaderFont(['dejavusans', '', 10]);
        $pdf->SetFont('dejavusans', '', 10);
        $pdf->AddPage();
        $pdf->writeHTML(view('pdf.plan-task', compact('planTasks'))->render());

        return $pdf;
    }
}
