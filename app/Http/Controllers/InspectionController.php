<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\Inspection;
use App\Models\Generator;
use App\Models\Checklist;
use App\Models\InspectionChecklist;
use Barryvdh\DomPDF\Facade\Pdf;
use Throwable;

class InspectionController extends Controller
{
    // หน้าแสดงตารางทั้งหมด
    public function index(Request $request)
    {
        $generators = Generator::active()->orderBy('machine_code')->get();
        $checklist  = Checklist::active()->orderBy('id')->get();

        $lists = $this->filteredQuery($request)
            ->with(['user', 'generator', 'checklistResults'])
            ->latest('inspection_date')
            ->latest('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        $allGenerators = Generator::orderBy('machine_code')->get(['id', 'machine_code', 'asset_name']);

        return view('inspection.index', compact('generators', 'checklist', 'lists', 'allGenerators'));
    }

    // หน้าเฉพาะรายการ "ไม่ผ่าน / ไม่ได้ตรวจ"
    public function exception(Request $request)
    {
        $lists = $this->filteredQuery($request)
            ->whereHas('checklistResults', fn ($q) => $q->whereIn('status', [2, 3]))
            ->with(['generator', 'user', 'checklistResults'])
            ->latest('inspection_date')
            ->latest('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        $generators    = Generator::active()->orderBy('machine_code')->get();
        $checklist     = Checklist::active()->orderBy('id')->get();
        $allGenerators = Generator::orderBy('machine_code')->get(['id', 'machine_code', 'asset_name']);

        return view('inspection.exception', compact('lists', 'generators', 'checklist', 'allGenerators'));
    }

    // บันทึกข้อมูล
    public function store(Request $request)
    {
        // validate อยู่นอก try เพื่อให้ Laravel ส่ง error กลับไปแสดงที่ฟอร์มได้
        $validated = $this->validateInspection($request);

        try {
            DB::transaction(function () use ($validated) {
                // inspection_no จะถูก gen ใน Inspection::booted()
                $inspection = Inspection::create([
                    'inspection_date' => $validated['inspection_date'],
                    'inspection_time' => $validated['inspection_time'],
                    'generator_id'    => $validated['generator_id'],
                    'remark'          => $validated['remark'] ?? null,
                    'user_id'         => auth()->id(),
                ]);

                foreach ($validated['results'] as $checklistId => $result) {
                    InspectionChecklist::create([
                        'inspection_id' => $inspection->id,
                        'checklist_id'  => $checklistId,
                        'status'        => $result['status'],
                        'remark'        => $result['remark'] ?? null,
                    ]);
                }
            });

            return redirect()
                ->route('inspection.index')
                ->with(['toast_type' => 'create', 'toast_message' => 'เพิ่มรายการตรวจเช็คเรียบร้อยแล้ว']);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->route('inspection.index')
                ->with(['toast_type' => 'error', 'toast_message' => 'ไม่สามารถเพิ่มรายการตรวจเช็คได้']);
        }
    }

    public function update(Request $request, Inspection $inspection)
    {
        $validated = $this->validateInspection($request);

        try {
            DB::transaction(function () use ($validated, $inspection) {
                $inspection->update([
                    'inspection_date' => $validated['inspection_date'],
                    'inspection_time' => $validated['inspection_time'],
                    'generator_id'    => $validated['generator_id'],
                    'remark'          => $validated['remark'] ?? null,
                ]);

                foreach ($validated['results'] as $checklistId => $result) {
                    InspectionChecklist::updateOrCreate(
                        ['inspection_id' => $inspection->id, 'checklist_id' => $checklistId],
                        ['status' => $result['status'], 'remark' => $result['remark'] ?? null]
                    );
                }
            });

            return redirect()
                ->back()
                ->with(['toast_type' => 'update', 'toast_message' => 'บันทึกรายการตรวจเช็คเรียบร้อยแล้ว']);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->back()
                ->with(['toast_type' => 'error', 'toast_message' => 'ไม่สามารถบันทึกรายการตรวจเช็คได้']);
        }
    }

    // ข้อมูล JSON สำหรับเปิดในฟอร์ม
    public function show(Inspection $inspection)
    {
        $inspection->load(['generator', 'checklistResults.checklist']);

        return response()->json($inspection);
    }

    // ลบ
    public function destroy($id)
    {
        try {
            Inspection::findOrFail($id)->delete();

            return redirect()
                ->back()
                ->with(['toast_type' => 'delete', 'toast_message' => 'ลบรายการตรวจเช็คเรียบร้อยแล้ว']);
        } catch (Throwable $e) {
            report($e);

            return redirect()
                ->back()
                ->with(['toast_type' => 'error', 'toast_message' => 'ไม่สามารถลบรายการตรวจเช็คได้']);
        }
    }

    public function previewNo()
    {
        $year = now()->year;

        $lastNo = DB::table('inspection_numbers')
            ->whereYear('created_at', $year)
            ->orderByDesc('id')
            ->value('inspection_no');

        $running = $lastNo ? (int) substr($lastNo, -4) + 1 : 1;

        return response()->json([
            'inspection_no' => 'INS-' . $year . '-' . str_pad($running, 4, '0', STR_PAD_LEFT),
        ]);
    }

    public function pdf(Inspection $inspection)
    {
        $inspection->load(['generator', 'user', 'checklistResults.checklist']);

        $pdf = Pdf::loadView('inspection.pdf', compact('inspection'))
            ->setPaper('A4', 'portrait');

        return $pdf->stream('inspection-' . $inspection->inspection_no . '.pdf');
    }

    public function view(Inspection $inspection)
    {
        $inspection->load(['user', 'generator', 'checklistResults.checklist']);

        return view('inspection.view', compact('inspection'));
    }

    public function calendar()
    {
        return view('inspection.calendar');
    }

    /**
     * ข้อมูลปฏิทิน: FullCalendar ส่ง start/end มาให้ จึงดึงเฉพาะช่วงที่แสดงอยู่
     * แทนการโหลดใบตรวจทั้งหมดทุกครั้ง
     */
    public function calendarEvents(Request $request)
    {
        $request->validate([
            'start' => 'nullable|date',
            'end'   => 'nullable|date',
        ]);

        $events = Inspection::with(['generator', 'checklistResults'])
            ->when($request->filled('start'), fn ($q) => $q->whereDate('inspection_date', '>=', substr($request->start, 0, 10)))
            ->when($request->filled('end'), fn ($q) => $q->whereDate('inspection_date', '<', substr($request->end, 0, 10)))
            ->get()
            ->map(function ($item) {
                // ถ้ามี ไม่ผ่าน(2) หรือ ไม่ได้ตรวจ(3)
                $hasProblem = $item->checklistResults->whereIn('status', [2, 3])->isNotEmpty();

                return [
                    'id'              => $item->id,
                    'title'           => $item->inspection_no . ' | ' . ($item->generator->machine_code ?? '-'),
                    'start'           => $item->inspection_date,
                    'url'             => route('inspection.view', $item->id),
                    'backgroundColor' => $hasProblem ? '#ef4444' : '#22c55e',
                    'borderColor'     => $hasProblem ? '#dc2626' : '#16a34a',
                    'textColor'       => '#ffffff',
                ];
            });

        return response()->json($events);
    }

    /** ตัวกรองที่ใช้ร่วมกันระหว่างหน้า index และ exception */
    private function filteredQuery(Request $request)
    {
        return Inspection::query()
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . trim($request->q) . '%';
                $q->where(function ($q) use ($term) {
                    $q->where('inspection_no', 'like', $term)
                        ->orWhere('remark', 'like', $term)
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $term));
                });
            })
            ->when($request->filled('generator_id'), fn ($q) => $q->where('generator_id', (int) $request->generator_id))
            ->when($request->filled('date_from') && strtotime($request->date_from), fn ($q) => $q->whereDate('inspection_date', '>=', $request->date_from))
            ->when($request->filled('date_to') && strtotime($request->date_to), fn ($q) => $q->whereDate('inspection_date', '<=', $request->date_to));
    }

    private function validateInspection(Request $request): array
    {
        $validated = $request->validate([
            'inspection_date'  => 'required|date|before_or_equal:today',
            'inspection_time'  => 'required|date_format:H:i,H:i:s',
            'generator_id'     => 'required|exists:generators,id',
            'remark'           => 'nullable|string|max:1000',
            'results'          => 'required|array',
            'results.*.status' => 'required|in:1,2,3',
            'results.*.remark' => 'nullable|string|max:500',
        ], [
            'inspection_date.before_or_equal' => 'วันที่ตรวจต้องไม่เป็นวันในอนาคต',
        ], [
            'inspection_date' => 'วันที่ตรวจ',
            'inspection_time' => 'เวลาที่ตรวจ',
            'generator_id'    => 'เครื่องปั่นไฟ',
            'remark'          => 'หมายเหตุ',
            'results'         => 'ผลการตรวจ',
        ]);

        // key ของ results คือ checklist_id ต้องมีอยู่จริงในระบบ
        $ids = array_map('intval', array_keys($validated['results']));
        if (Checklist::whereIn('id', $ids)->count() !== count(array_unique($ids))) {
            throw ValidationException::withMessages(['results' => 'พบรายการตรวจเช็คที่ไม่มีอยู่ในระบบ']);
        }

        return $validated;
    }
}
