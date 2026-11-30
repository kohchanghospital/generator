<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Checklist;
use Throwable;

class ChecklistController extends Controller
{
    // หน้าแสดงตาราง
    public function index(Request $request)
    {
        $perPage = $this->perPage($request);

        $lists = Checklist::withCount('inspectionChecklists')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString(); // จำค่า per_page เวลาเปลี่ยนหน้า

        return view('checklist.index', compact('lists', 'perPage'));
    }

    // บันทึกข้อมูล
    public function store(Request $request)
    {
        // validate อยู่นอก try เพื่อให้ Laravel ส่ง error กลับไปแสดงที่ฟอร์มได้
        $validated = $this->validateChecklist($request);

        try {
            Checklist::create($validated);

            return $this->back('create', 'เพิ่มรายการตรวจเช็คเรียบร้อยแล้ว');
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'ไม่สามารถเพิ่มรายการตรวจเช็คได้');
        }
    }

    public function update(Request $request, $id)
    {
        $validated = $this->validateChecklist($request);

        try {
            Checklist::findOrFail($id)->update($validated);

            return $this->back('update', 'บันทึกรายการตรวจเช็คเรียบร้อยแล้ว');
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'ไม่สามารถบันทึกข้อมูลได้');
        }
    }

    public function destroy($id)
    {
        try {
            $checklist = Checklist::findOrFail($id);

            // ถ้ามีใช้งานอยู่ ห้ามลบ (ให้ปิดใช้งานแทน)
            if ($checklist->inspectionChecklists()->exists()) {
                return $this->back('error', 'ไม่สามารถลบได้ เนื่องจากถูกใช้งานในใบตรวจแล้ว (ปิดใช้งานแทนได้)');
            }

            $checklist->delete();

            return $this->back('delete', 'ลบรายการตรวจเช็คเรียบร้อยแล้ว');
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'ไม่สามารถลบรายการตรวจเช็คได้');
        }
    }

    private function validateChecklist(Request $request): array
    {
        return $request->validate([
            'checklist_name' => 'required|string|max:255',
            'is_active'      => 'required|in:0,1',
        ], [], [
            'checklist_name' => 'ชื่อรายการตรวจเช็ค',
            'is_active'      => 'สถานะ',
        ]);
    }

    private function back(string $type, string $message)
    {
        return redirect()
            ->route('checklist.index')
            ->with(['toast_type' => $type, 'toast_message' => $message]);
    }
}
