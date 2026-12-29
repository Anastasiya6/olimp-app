<?php

namespace App\Services\Reports;
use App\Models\DeliveryNote;
use App\Models\Department;
use App\Models\Order;
use App\Models\OrderName;
use App\Models\PlanTask;
use App\Models\ReportApplicationStatement;
use App\Repositories\Interfaces\OrderNameRepositoryInterface;
use App\Services\HelpService\PDFService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Response;

class DeliveryNoteService
{
    public $width = array(70,70,40,40,30,20);

    public $height = 10;

    public $max_height = 10;
    // Заголовок таблицы
    public $header1 = ['Номер деталі',
                        'Найменування деталі',
                        'Номер',
                        'Дата',
                        'Замовлення',
                        'Кіл-ть'];
    public $header2 = ['',
                        '',
                        'документа',
                        'документа',
                        '',
                        ''];
    public $pdf = null;

    public $page = 2;

    public $sender_department;

    public $receiver_department;

    public $sender_department_number;

    public $receiver_department_number;

    public $order_name_id;

    public $document_date;

    private $orderNameRepository;

    public function __construct(OrderNameRepositoryInterface $orderNameRepository)
    {
        $this->orderNameRepository = $orderNameRepository;
    }

    public function deliveryNote($sender_department,$receiver_department,$order_name_id, $document_date)
    {
        $this->sender_department = $sender_department;

        $this->receiver_department = $receiver_department;

        $this->order_name_id = $order_name_id;

        $this->document_date = $document_date;

        $sender_department_number = Department::where('id',$this->sender_department)->first();

        $receiver_department_number = Department::where('id',$this->receiver_department)->first();

        if(!$sender_department_number || !$receiver_department_number){
            exit;
        }

        $this->sender_department_number = $sender_department_number->number;

        $this->receiver_department_number = $receiver_department_number->number;

        $delivery_notes_items = $this->getDeliveryNotesItems();

      //  dd($delivery_notes_items);

        $this->getPdf($delivery_notes_items,$delivery_notes_items);

    }
    public function byOrder(int $orderId, int $senderDepartmentId, int $receiverDepartmentId): Response
    {
        $order = OrderName::findOrFail($orderId);
        $senderDepartment = Department::findOrFail($senderDepartmentId);
        $receiverDepartment = Department::findOrFail($receiverDepartmentId);
        $plan = PlanTask::where('order_name_id', $order->id)
            ->where('sender_department_id', $senderDepartment->id)
            ->where('receiver_department_id', $receiverDepartment->id)
            ->whereNotNull('designation_id');
        $details = (clone $plan)->with('designation')
            ->orderBy('order_designationEntry')
            ->orderBy('order_designationEntry_letters')
            ->orderBy('id')
            ->get()
            ->unique('designation_id');

        $quantitiesByDetail = DeliveryNote::where('order_name_id', $order->id)
            ->where('sender_department_id', $senderDepartment->id)
            ->where('receiver_department_id', $receiverDepartment->id)
            ->whereIn('designation_id', $plan->select('designation_id'))
            ->whereNotNull('document_date')
            ->select('designation_id')
            ->selectRaw('DATE(document_date) AS day, SUM(quantity) AS daily_quantity')
            ->groupBy('designation_id')
            ->groupByRaw('DATE(document_date)')
            ->orderBy('day')
            ->get()
            ->groupBy('designation_id');

        $kitCount = max(1, (int) $order->quantity);
        $detailWidth = 16;
        $applicabilityWidth = 10;
        $dateAreaWidth = 100 - $detailWidth - $applicabilityWidth;
        $dateColumnWidth = 100 / $kitCount;
        $dateColumnWidthMm = 273 * $dateAreaWidth / 100 / $kitCount;
        $dateFontSize = min(9, max(5, $dateColumnWidthMm / 1.8));
        $maxDeliveryColumns = (int) $quantitiesByDetail->max(fn ($days) => $days->count());

        $pdf = new PlanTaskPdf(
            'Здаточні за замовленням',
            'Замовлення №' . $order->name,
        );
        $pdf->AddPage('L', 'A4');
        $pdf->writeHTML(view('pdf.delivery-notes-by-order', compact(
            'details',
            'quantitiesByDetail',
            'kitCount',
            'detailWidth',
            'applicabilityWidth',
            'dateAreaWidth',
            'dateColumnWidth',
            'dateFontSize',
            'maxDeliveryColumns',
        ))->render());

        return response($pdf->Output('', 'S'), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="delivery-notes-order-' . $order->id . '.pdf"',
        ]);
    }

    public function getPdf($delivery_notes_items,$report_application_items)
    {
        $order_number = $this->orderNameRepository->getByOrderFirst($this->order_name_id);

        $this->pdf = PDFService::getPdf($this->header1,$this->header2,$this->width,'ЗДАТОЧНІ',' З цеха '.$this->sender_department_number.' у цех '.$this->receiver_department_number .' ЗАМОВЛЕННЯ №'.$order_number->name);

        // Добавление данных таблицы
        foreach ($report_application_items as $item) {

            if($this->pdf->getY() >= 185) {
                $this->pdf->Cell(0, 5, 'ЛИСТ '.$this->page,0,1,'C'); // 'C' - выравнивание по центру, '0' - без рамки, '1' - переход на новую строку
                $this->pdf = PDFService::getHeaderPdf($this->pdf, $this->header1, $this->header2, $this->width);
                $this->page++;
            }

            $this->pdf->MultiCell($this->width[0], $this->height, $item->designation->designation, 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');

            $this->pdf->MultiCell($this->width[1], $this->height, $item->designation->name, 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');

            $this->pdf->MultiCell($this->width[2], $this->height, $item->document_number, 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');

            $this->pdf->MultiCell($this->width[3], $this->height, \Carbon\Carbon::parse($item->document_date)->format('d.m.Y'), 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');

            $this->pdf->MultiCell($this->width[4], $this->height, $item->orderName->name, 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');

            $this->pdf->MultiCell($this->width[5], $this->height, $item->quantity, 0, 'L', 0, 0, '', '', true, 0, false, true, $this->max_height, 'T');

            $this->pdf->Ln();
        }

        // Выводим PDF в браузер
        $this->pdf->Output('delivery_note_'.$order_number.'.pdf', 'I');
    }

    private function getDeliveryNotesItems()
    {
        return DeliveryNote
            ::where('order_name_id',$this->order_name_id)
            ->where('sender_department_id',$this->sender_department)
            ->where('receiver_department_id',$this->receiver_department)
            ->where('document_date',$this->document_date)
            ->with('designation')
            ->get();
    }
}
