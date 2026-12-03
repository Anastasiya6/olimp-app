<?php

namespace App\Http\Controllers;

use App\Models\MaterialIssuance;
use App\Services\Reports\IssuanceMaterialPdfData;
use Barryvdh\DomPDF\Facade\Pdf;

class IssuanceMaterialPdfController extends Controller
{
    public function show($id, IssuanceMaterialPdfData $pdfData)
    {
        $document = MaterialIssuance::with('items.material', 'items.designation', 'items.importMaterial.unit')->findOrFail($id);

        $pdf = Pdf::loadView('pdf.issuance-material', ['document' => $document] + $pdfData->forDocument($document))
            ->setPaper('a4', 'landscape');

        return $pdf->stream("issuance-{$document->id}.pdf");
    }

    public function manualShow($id)
    {
        $document = MaterialIssuance::with('items.material', 'items.importMaterial.unit')->findOrFail($id);

        $pdf = Pdf::loadView('pdf.manual-issuance-material', [
            'document' => $document
        ]);

        return $pdf->stream("issuance-{$document->id}.pdf");
    }
}
