<?php

namespace App\Services\Reports;
use App\Repositories\Interfaces\DepartmentRepositoryInterface;
use App\Repositories\Interfaces\OrderNameRepositoryInterface;
use App\Repositories\Interfaces\PlanTaskRepositoryInterface;
use App\Services\HelpService\MaterialService;

class PlanTaskDetailSpecificationNormService
{
    public $order_name_id;

    public $first_department = 1;

    public $sender_department_id;

    public $receiver_department_id;

    public $sender_department_number;

    public $receiver_department_number;

    private PlanTaskRepositoryInterface $planTaskRepository;

    private OrderNameRepositoryInterface $orderNameRepository;

    private DepartmentRepositoryInterface $departmentRepository;

    public MaterialService $materialService;

    public function __construct(PlanTaskRepositoryInterface $planTaskRepository, OrderNameRepositoryInterface $orderNameRepository, MaterialService $service,DepartmentRepositoryInterface $departmentRepository)
    {
        $this->planTaskRepository = $planTaskRepository;

        $this->orderNameRepository = $orderNameRepository;

        $this->materialService = $service;

        $this->departmentRepository = $departmentRepository;

    }

    public function detailSpecificationNorm($order_name_id,$sender_department_id,$receiver_department_id,$type_report_in,$with_purchased,$with_material_purchased, ?int $sectionId = null, int $kitQuantity = 1, ?int $brigadeId = null)
    {
        $this->sender_department_id = $sender_department_id;

        $this->receiver_department_id = $receiver_department_id;

        $this->order_name_id = $order_name_id;

        $this->sender_department_number = $this->departmentRepository->getByDepartmentIdFirst($this->sender_department_id)?->number;

        $this->receiver_department_number = $this->departmentRepository->getByDepartmentIdFirst($this->receiver_department_id)?->number;

        $records = $this->planTaskRepository->getByOrderDepartments($this->order_name_id,$this->sender_department_id,$this->receiver_department_id,$sectionId,$brigadeId);

        if($with_purchased == 1 || $with_material_purchased == 1){
            $records = $records->map(function ($task) use($with_purchased,$with_material_purchased){
                $task->with_purchased = $with_purchased;
                $task->with_material_purchased = $with_material_purchased;
                return $task;
            });
        }

        $records = $this->materialService->material($records,1,$this->sender_department_id,'detail',$this->order_name_id);

        if($type_report_in === 'Pdf'){

            $this->getPdf($records, $sectionId, $kitQuantity, $brigadeId);

        }
    }

    private function getPdf($materials, ?int $sectionId, int $kitQuantity, ?int $brigadeId)
    {
        $order_number = $this->orderNameRepository->getByOrderFirst($this->order_name_id);

        $heading = PlanTaskReportHeading::make($order_number->name, $this->sender_department_number, $this->receiver_department_number, $sectionId, $brigadeId, true);
        $groups = $materials->map(fn ($group) => $group->map(function ($item) use ($kitQuantity) {
            [$kitCalculation, $totalWithCoefficient] = PlanTaskKitNorm::calculate($item, $kitQuantity);

            return [
                'detail' => $item['detail'],
                'unit' => $item['unit'],
                'norm' => $item['print_number'],
                'kitCalculation' => $kitCalculation,
                'totalWithCoefficient' => $totalWithCoefficient,
            ];
        }));

        $pdf = new PlanTaskPdf('Подетально-специфіковані норми витрат матеріалів на виріб', $heading, titleFontSize: 14);
        $pdf->SetTopMargin(23);
        $pdf->AddPage();
        $pdf->writeHTML(view('pdf.plan-task-detail-specification-norm', [
            'groups' => $groups,
            'department' => $this->sender_department_number,
        ])->render());
        $pdf->Output('specification_norm_' . $order_number->name . '.pdf', 'I');
    }
}
