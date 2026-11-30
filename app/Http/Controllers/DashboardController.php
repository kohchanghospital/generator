<?php

namespace App\Http\Controllers;

use App\Models\Inspection;
use Barryvdh\DomPDF\Facade\Pdf;

class DashboardController extends Controller
{
    public function dashboard()
    {
        return view('dashboard', $this->stats() + [
            'latestInspection' => Inspection::with(['generator', 'user', 'checklistResults.checklist'])->latest()->first(),
        ]);
    }

    public function exportPdf()
    {
        $data = $this->stats() + [
            'latestInspection' => Inspection::with(['generator', 'user', 'checklistResults.checklist'])->latest()->first(),
        ];

        return Pdf::loadView('dashboard-pdf', $data)->stream('dashboard-report.pdf');
    }

    /** ตัวเลขสรุปที่ใช้ทั้งหน้า Dashboard และ PDF (รวมไว้ที่เดียวไม่ให้ค่าไม่ตรงกัน) */
    private function stats(): array
    {
        return [
            'monthCount' => Inspection::whereMonth('inspection_date', now()->month)
                ->whereYear('inspection_date', now()->year)
                ->count(),

            // ผ่านทั้งหมด = มีผลตรวจ และไม่มีรายการที่ไม่ใช่ "ผ่าน"
            'passCount' => Inspection::has('checklistResults')
                ->whereDoesntHave('checklistResults', fn ($q) => $q->where('status', '!=', 1))
                ->count(),

            'failCount' => Inspection::whereHas('checklistResults', fn ($q) => $q->where('status', 2))->count(),

            'notCheckedCount' => Inspection::whereHas('checklistResults', fn ($q) => $q->where('status', 3))->count(),

            'allCount' => Inspection::count(),
        ];
    }
}
