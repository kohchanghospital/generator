<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\Generator;
use Throwable;

class GeneratorController extends Controller
{
    // หน้าแสดงตาราง
    public function index(Request $request)
    {
        $perPage = $this->perPage($request);

        $lists = Generator::withCount('inspections')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString(); // จำค่า per_page เวลาเปลี่ยนหน้า

        return view('generator.index', compact('lists', 'perPage'));
    }

    public function store(Request $request)
    {
        // validate อยู่นอก try เพื่อให้ Laravel ส่ง error กลับไปแสดงที่ฟอร์มได้
        $validated = $this->validateGenerator($request);

        try {
            Generator::create($validated);

            return $this->back('create', 'เพิ่มรายการเครื่องปั่นไฟเรียบร้อยแล้ว');
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'ไม่สามารถเพิ่มรายการเครื่องปั่นไฟได้');
        }
    }

    public function update(Request $request, $id)
    {
        $item = Generator::findOrFail($id);
        $validated = $this->validateGenerator($request, $item->id);

        try {
            $item->update($validated);

            return $this->back('update', 'บันทึกรายการเครื่องปั่นไฟเรียบร้อยแล้ว');
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'ไม่สามารถบันทึกรายการเครื่องปั่นไฟได้');
        }
    }

    public function destroy($id)
    {
        try {
            $generator = Generator::withCount('inspections')->findOrFail($id);

            // ถ้ามีถูกใช้งานในใบตรวจ ห้ามลบ (ให้ปิดใช้งานแทน)
            if ($generator->inspections_count > 0) {
                return $this->back('error', 'ไม่สามารถลบได้ เนื่องจากถูกใช้งานในใบตรวจแล้ว (ปิดใช้งานแทนได้)');
            }

            $generator->delete();

            return $this->back('delete', 'ลบรายการเครื่องปั่นไฟเรียบร้อยแล้ว');
        } catch (Throwable $e) {
            report($e);

            return $this->back('error', 'ไม่สามารถลบรายการเครื่องปั่นไฟได้');
        }
    }

    private function validateGenerator(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'machine_code' => ['required', 'string', 'max:255', Rule::unique('generators', 'machine_code')->ignore($ignoreId)],
            'asset_no'     => 'required|string|max:255',
            'asset_name'   => 'required|string|max:255',
            'brand'        => 'required|string|max:255',
            'detail'       => 'nullable|string|max:5000',
            'is_active'    => 'required|in:0,1',
        ], [
            'machine_code.unique' => 'รหัสเครื่องนี้มีอยู่ในระบบแล้ว',
        ], [
            'machine_code' => 'รหัสเครื่อง',
            'asset_no'     => 'เลขครุภัณฑ์',
            'asset_name'   => 'ชื่อครุภัณฑ์',
            'brand'        => 'ยี่ห้อ',
            'detail'       => 'รายละเอียด',
            'is_active'    => 'สถานะ',
        ]);
    }

    private function back(string $type, string $message)
    {
        return redirect()
            ->route('generator.index')
            ->with(['toast_type' => $type, 'toast_message' => $message]);
    }
}
