<?php

namespace App\Services\Reports;

use TCPDF;

class PlanTaskPdf extends TCPDF
{
    public function __construct(
        private string $reportTitle,
        private string $heading,
        private int $titleFontSize = 16,
    ) {
        parent::__construct('L', 'mm', 'A4', true, 'UTF-8');

        $this->SetTitle($reportTitle);
        $this->SetMargins(12, 27, 12);
        $this->SetHeaderMargin(8);
        $this->SetAutoPageBreak(true, 12);
        $this->setPrintFooter(false);
        $this->setHeaderFont(['dejavusans', '', 10]);
        $this->SetFont('dejavusans', '', 10);
    }

    public function Header()
    {
        $title = htmlspecialchars($this->reportTitle, ENT_QUOTES, 'UTF-8');
        $heading = htmlspecialchars($this->heading, ENT_QUOTES, 'UTF-8');
        $page = $this->getPage();
        $this->writeHTML(<<<HTML
            <table width="100%" cellpadding="3" style="color: #000000;">
                <tr>
                    <td width="78%"><span style="font-size: {$this->titleFontSize}pt;"><b>{$title}</b></span><br>{$heading}</td>
                    <td width="22%" align="right"><b>ЛИСТ {$page}</b></td>
                </tr>
            </table>
            HTML, false, false, true, false, '');
    }
}
