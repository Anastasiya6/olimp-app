<?php

namespace App\Http\Controllers;

use App\Models\MaterialIssuance;
use App\Services\Reports\IssuanceMaterialPdfData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class IssuanceMaterialBulkPdfController extends Controller
{
    public function bulkPdf(Request $request, IssuanceMaterialPdfData $pdfData)
    {

        $ids = explode(',', $request->ids);

        $documents = MaterialIssuance::with('items.material', 'items.designation', 'items.importMaterial.unit', 'designation', 'order_name')
            ->whereIn('id', $ids)
            ->get();

        $pdf = Pdf::loadView('pdf.issuance-materials', [
            'documents' => $documents,
            'dataByDocument' => $documents->mapWithKeys(fn ($document) => [
                $document->id => $pdfData->forDocument($document),
            ]),
        ])->setPaper('a4', 'landscape');

        return $pdf->stream("issuance.pdf");
    }
}
