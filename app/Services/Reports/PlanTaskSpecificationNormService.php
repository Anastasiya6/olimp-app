<?php

namespace App\Services\Reports;
use App\Repositories\Interfaces\DepartmentRepositoryInterface;
use App\Repositories\Interfaces\OrderNameRepositoryInterface;
use App\Repositories\Interfaces\PlanTaskRepositoryInterface;
use App\Services\HelpService\MaterialService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PlanTaskSpecificationNormService
{
    private array $headerExcel = ['Код 1С',
        'Найменування матеріалів',
        'Од.вимірювання',
        'Норма витрат на виріб',
        'Норма × кількість комплектів',
        'Разом з коефіцієнтом',
        'Цех'];

    private array $widthExcel = array(15,60,18,26,32,26,8);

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

    public function specificationNorm($order_name_id,$sender_department_id,$receiver_department_id,$type_report_in,$with_purchased,$with_material_purchased, ?int $sectionId = null, int $kitQuantity = 1, ?int $brigadeId = null)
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

        $records = $this->materialService->material($records,1, $this->sender_department_id, 'material_id',$this->order_name_id);

        if($type_report_in === 'Pdf'){

            $this->getPdf($records, $sectionId, $kitQuantity, $brigadeId);

        }elseif($type_report_in === 'Excel'){

            return $this->getExcel($records, $sectionId, $kitQuantity, $brigadeId);

        }

    }

    private function getPdf($materials, ?int $sectionId, int $kitQuantity, ?int $brigadeId)
    {
        $order_number = $this->orderNameRepository->getByOrderFirst($this->order_name_id);

        $heading = PlanTaskReportHeading::make($order_number->name, $this->sender_department_number, $this->receiver_department_number, $sectionId, $brigadeId, true);
        $rows = $materials->map(function ($item) use ($kitQuantity) {
            [$kitCalculation, $totalWithCoefficient] = PlanTaskKitNorm::calculate($item, $kitQuantity);

            return [
                'code' => $item['code_1c'],
                'material' => $item['type'] === 'detail' ? $item['material'] . ' ' . $item['detail'] : $item['material'],
                'unit' => $item['unit'],
                'norm' => $item['print_number'],
                'kitCalculation' => $kitCalculation,
                'totalWithCoefficient' => $totalWithCoefficient,
            ];
        });

        $pdf = new PlanTaskPdf('Специфіковані норми витрат матеріалів на виріб', $heading, titleFontSize: 14);
        $pdf->SetTopMargin(23);
        $pdf->AddPage();
        $pdf->writeHTML(view('pdf.plan-task-specification-norm', [
            'rows' => $rows,
            'department' => $this->sender_department_number,
        ])->render());
        $pdf->Output('specification_norm_' . $order_number->name . '.pdf', 'I');
    }

    private function getExcel($materials, ?int $sectionId, int $kitQuantity, ?int $brigadeId)
    {
        // Новый объект Spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $order_number = $this->orderNameRepository->getByOrderFirst($this->order_name_id);
        $heading = PlanTaskReportHeading::make($order_number->name, $this->sender_department_number, $this->receiver_department_number, $sectionId, $brigadeId, true);
        $sheet->mergeCells('A1:G1');
        $sheet->setCellValue('A1', $heading);


        // Заголовки
        $sheet->fromArray($this->headerExcel, null, 'A2');

        // Устанавливаем стили для заголовков
        $sheet->getStyle('A1:G2')->getFont()->setBold(true);


        foreach ($this->widthExcel as $column => $width) {
            $sheet->getColumnDimensionByColumn($column + 1)->setWidth($width);
        }

        // Заполнение данными
        $row = 3;
        foreach ($materials as $item) {

            $sheet->setCellValue('A' . $row, $item['code_1c']);
            $sheet->setCellValue('B' . $row, $item['material']);
            $sheet->setCellValue('C' . $row, $item['unit']);
            [$kitCalculation, $totalWithCoefficient] = PlanTaskKitNorm::calculate($item, $kitQuantity);
            $sheet->setCellValue('D' . $row, $item['print_number']);
            $sheet->setCellValue('E' . $row, $kitCalculation);
            $sheet->setCellValue('F' . $row, $totalWithCoefficient);
            $sheet->setCellValue('G' . $row, $this->sender_department_number);
            $row++;
        }

        // Сохраните файл
        $writer = new Xlsx($spreadsheet);
        $orderFileName = str_replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], '-', $order_number->name);
        $fileName = "plan_{$orderFileName}.xlsx";
        $writer->save($fileName);
        return $fileName;
    }

}
