@props(['generators' => collect(), 'total' => 0])

@php
    $hasFilter = request()->filled('q') || request()->filled('generator_id') || request()->filled('date_from') || request()->filled('date_to');
    $inputClass = 'w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-800 focus:ring-2 focus:ring-teal-500 focus:outline-none';
@endphp

{{-- ตัวกรองรายการใบตรวจ: ค้นหา / เครื่อง / ช่วงวันที่ --}}
<form method="GET" class="grid w-full grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto] lg:items-end">
    @if (request()->filled('per_page'))
        <input type="hidden" name="per_page" value="{{ request('per_page') }}">
    @endif

    <div>
        <label for="filter-q" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">ค้นหา</label>
        <div class="relative">
            <i class="bi bi-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
            <input id="filter-q" type="search" name="q" value="{{ request('q') }}"
                placeholder="เลขที่ใบตรวจ, ผู้บันทึก, หมายเหตุ"
                class="{{ $inputClass }} pl-9">
        </div>
    </div>

    <div>
        <label for="filter-generator" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">เครื่องปั่นไฟ</label>
        <select id="filter-generator" name="generator_id" class="{{ $inputClass }}">
            <option value="">ทุกเครื่อง</option>
            @foreach ($generators as $generator)
                <option value="{{ $generator->id }}" @selected(request('generator_id') == $generator->id)>
                    {{ $generator->machine_code }} | {{ $generator->asset_name }}
                </option>
            @endforeach
        </select>
    </div>

    <div>
        <label for="filter-from" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">ตั้งแต่วันที่</label>
        <input id="filter-from" type="date" name="date_from" value="{{ request('date_from') }}" class="{{ $inputClass }}">
    </div>

    <div>
        <label for="filter-to" class="mb-1 block text-xs font-medium text-gray-600 dark:text-gray-300">ถึงวันที่</label>
        <input id="filter-to" type="date" name="date_to" value="{{ request('date_to') }}" class="{{ $inputClass }}">
    </div>

    <div class="flex gap-2 sm:col-span-2 lg:col-span-1">
        <button type="submit" class="flex-1 rounded-lg bg-teal-600 px-4 py-2 text-sm font-semibold text-white hover:bg-teal-700 lg:flex-none">
            <i class="bi bi-funnel"></i> กรอง
        </button>
        @if ($hasFilter)
            <a href="{{ url()->current() }}{{ request()->filled('per_page') ? '?per_page=' . (int) request('per_page') : '' }}"
                class="flex-1 rounded-lg border border-gray-300 px-4 py-2 text-center text-sm hover:bg-gray-50 dark:border-gray-600 dark:hover:bg-gray-800 lg:flex-none">
                ล้าง
            </a>
        @endif
    </div>
</form>

@if ($hasFilter)
    <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
        พบ {{ number_format($total) }} รายการตามตัวกรอง
    </p>
@endif
