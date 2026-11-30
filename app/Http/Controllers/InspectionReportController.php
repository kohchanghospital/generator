<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Inspection;
use Barryvdh\DomPDF\Facade\Pdf;

class InspectionReportController extends Controller
{
    /** จำนวนสูงสุดต่อรายงาน ป้องกัน PDF ใหญ่จนเซิร์ฟเวอร์ค้าง/หน่วยความจำไม่พอ */
    private const MAX_ROWS = 1000;

    public function inspection(Request $request)
    {
        $query = Inspection::with(['generator', 'user', 'checklistResults.checklist'])->latest();

        $pdf = Pdf::loadView('inspection.report.inspection', [
            'inspections' => $this->applyLimit($query, $request),
            'reportType'  => 'inspection',
            'reportTitle' => 'รายงานการตรวจเช็คเครื่องปั่นไฟ',
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('inspection-report.pdf');
    }

    public function exception(Request $request)
    {
        $query = Inspection::whereHas('checklistResults', fn ($q) => $q->whereIn('status', [2, 3]))
            ->with(['generator', 'user', 'checklistResults.checklist'])
            ->latest();

        $pdf = Pdf::loadView('inspection.report.inspection', [
            'inspections' => $this->applyLimit($query, $request),
            'reportType'  => 'exception',
            'reportTitle' => 'รายงานเครื่องปั่นไฟที่ไม่ผ่าน / ไม่ได้ตรวจ',
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('exception-report.pdf');
    }

    private function applyLimit($query, Request $request)
    {
        $limit = $request->query('limit', '10');

        $count = match (true) {
            $limit === 'all'    => self::MAX_ROWS,
            $limit === 'custom' => (int) $request->query('custom_limit', 10),
            default             => (int) $limit,
        };

        return $query->limit(max(1, min($count, self::MAX_ROWS)))->get();
    }
}
