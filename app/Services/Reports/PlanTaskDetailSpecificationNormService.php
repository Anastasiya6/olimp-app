<?php

namespace App\Services\Reports;
use App\Models\Department;
use App\Repositories\Interfaces\DepartmentRepositoryInterface;
use App\Repositories\Interfaces\OrderNameRepositoryInterface;
use App\Repositories\Interfaces\PlanTaskRepositoryInterface;
use App\Services\HelpService\MaterialService;
use App\Services\HelpService\PDFService;

class PlanTaskDetailSpecificationNormService
{
    public $width = array(76,50,16,45,43,36,11);

    public $height = 10;

    public $max_height = 10;

    // Заголовок таблицы
    public $header1 = ['Матеріал',
        'Номер деталі',
        'Од.',
        'Норма витрат',
        'Норма × кількість',
        'Разом з',
        'Цех'];
    public $header2 = ['',
        '',
        'вимір.',
        'на виріб',
        'комплектів',
        'коефіцієнтом',
        ''];
    public $pdf = null;

    public $page = 1;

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

    public function detailSpecificationNorm($order_name_id,$sender_department_id,$receiver_department_id,$type_report_in,$with_purchased,$with_material_purchased, ?int $sectionId = null, int $kitQuantity = 1)
    {
        $this->sender_department_id = $sender_department_id;

        $this->receiver_department_id = $receiver_department_id;

        $this->order_name_id = $order_name_id;

        $this->sender_department_number = $this->departmentRepository->getByDepartmentIdFirst($this->sender_department_id)?->number;

        $this->receiver_department_number = $this->departmentRepository->getByDepartmentIdFirst($this->receiver_department_id)?->number;

        $records = $this->planTaskRepository->getByOrderDepartments($this->order_name_id,$this->sender_department_id,$this->receiver_department_id,$sectionId);

        if($with_purchased == 1 || $with_material_purchased == 1){
            $records = $records->map(function ($task) use($with_purchased,$with_material_purchased){
                $task->with_purchased = $with_purchased;
                $task->with_material_purchased = $with_material_purchased;
                return $task;
            });
        }

        $records = $this->materialService->material($records,1,$this->sender_department_id,'detail',$this->order_name_id);

        if($type_report_in === 'Pdf'){

            $this->getPdf($records, $sectionId, $kitQuantity);

        }
    }

    private function getPdf($materials, ?int $sectionId, int $kitQuantity)
    {
        $order_number = $this->orderNameRepository->getByOrderFirst($this->order_name_id);

        $heading = PlanTaskReportHeading::make($order_number->name, $this->sender_department_number, $this->receiver_department_number, $sectionId);
        $this->pdf = PDFService::getPdf($this->header1,$this->header2,$this->width,'ПОДЕТАЛЬНО-СПЕЦИФІКОВАНІ НОРМИ ВИТРАТ МАТЕРІАЛІВ НА ВИРІБ',$heading);

        foreach ($materials as $material=>$group) {

            $this->pdf->MultiCell($this->width[0], $this->height, $material, 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');
            foreach (array_slice($this->width, 1) as $width) {
                $this->pdf->MultiCell($width, $this->height, '', 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');
            }
            $this->pdf->Ln();

            $this->setNewList();

            foreach($group as $item) {

                $this->pdf->MultiCell($this->width[0], $this->height, '', 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');

                $this->pdf->MultiCell($this->width[1], $this->height, $item['detail'], 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');

                $this->pdf->MultiCell($this->width[2], $this->height, $item['unit'], 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');

                [$kitCalculation, $totalWithCoefficient] = PlanTaskKitNorm::calculate($item, $kitQuantity);
                foreach ([$item['print_number'], $kitCalculation, $totalWithCoefficient, $this->sender_department_number] as $column => $value) {
                    $this->pdf->MultiCell($this->width[$column + 3], $this->height, $value, 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');
                }

                $this->pdf->Ln();
                $this->setNewList();
            }
        }
        // Выводим PDF в браузер
        $this->pdf->Output('specification_norm_'.$order_number->name.'.pdf', 'I');
    }

    private function setNewList()
    {
        if($this->pdf->getY() >= 180) {
            $this->pdf->Cell(0, 10, 'ЛИСТ '.$this->page,0,1,'C'); // 'C' - выравнивание по центру, '0' - без рамки, '1' - переход на новую строку
            $this->pdf = PDFService::getHeaderPdf($this->pdf, $this->header1, $this->header2, $this->width);
            $this->page++;
        }
    }
}
