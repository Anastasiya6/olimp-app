<?php

namespace App\Services\Reports;

use App\Models\Brigade;
use App\Models\Section;

class PlanTaskReportHeading
{
    public static function make($orderName, $senderNumber, $receiverNumber, ?int $sectionId, ?int $brigadeId = null, bool $includeBrigade = false): string
    {
        $brigadeItem = $brigadeId === null ? null : Brigade::with('section')->findOrFail($brigadeId);
        $sectionId = $brigadeItem?->section_id ?? $sectionId;
        $receiver = $receiverNumber === null ? 'Усі цехи-отримувачі' : "У цех {$receiverNumber}";
        $section = $sectionId === null
            ? 'Усі ділянки'
            : 'Ділянка '.Section::findOrFail($sectionId)->number;
        $brigade = $includeBrigade
            ? ' · '.($brigadeItem === null ? 'Усі бригади' : 'Бригада '.$brigadeItem->number)
            : '';

        return "Замовлення {$orderName} · З цеху {$senderNumber} · {$receiver} · {$section}{$brigade}";
    }
}
