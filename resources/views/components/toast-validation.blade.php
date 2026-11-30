@if ($errors->any())
    <div
        x-data="{ show: true }"
        x-show="show"
        x-init="setTimeout(() => show = false, 8000)"
        x-transition
        role="alert"
        class="fixed top-5 right-5 z-[60] w-[calc(100vw-2.5rem)] max-w-sm rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-red-800 shadow-lg dark:border-red-800 dark:bg-red-950 dark:text-red-200">
        <div class="flex items-start gap-3">
            <i class="bi bi-exclamation-circle-fill mt-0.5 shrink-0"></i>
            <div class="flex-1 text-sm">
                <p class="font-semibold">บันทึกไม่สำเร็จ กรุณาตรวจสอบข้อมูล</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-4">
                    @foreach (collect($errors->all())->unique()->take(5) as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" @click="show = false" class="shrink-0 text-red-500 hover:text-red-700" aria-label="ปิด">✕</button>
        </div>
    </div>
@endif
