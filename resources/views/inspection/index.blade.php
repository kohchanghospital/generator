<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-base sm:text-lg text-slate-800 dark:text-slate-100 truncate">
            รายละเอียดตรวจเช็คเครื่องปั่นไฟ
        </h2>
    </x-slot>
    <div x-data="{
            open: {{ request('open') === 'new' ? 'true' : 'false' }},
            mode: 'create', // create | edit
            current: {
                id: null,
                inspection_no: ''
            },
            setNow() {
                // ใช้เวลาท้องถิ่นของเครื่อง (toISOString เป็น UTC ทำให้วันที่เพี้ยนช่วงเช้ามืด)
                const now = new Date();
                const pad = n => String(n).padStart(2, '0');
                this.current.inspection_date = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
                this.current.inspection_time = `${pad(now.getHours())}:${pad(now.getMinutes())}`;
            },
            startCreate() {
                this.mode = 'create';
                this.current = { id: null, inspection_no: '' };
                this.setNow();
                this.previewInspectionNo();
                this.open = true;
            },
            async previewInspectionNo() {
                const res = await fetch('{{ route('inspection.preview-no') }}');
                const data = await res.json();
                this.current.inspection_no = data.inspection_no;
            },
            async loadInspection(id, mode = 'view') {
                const url = '{{ route('inspection.show', ':id') }}'.replace(':id', id);

                const res = await fetch(url, {
                    headers: { 'Accept': 'application/json' }
                });

                if (!res.ok) {
                    alert('ไม่สามารถโหลดข้อมูลใบตรวจได้');
                    return;
                }
                const data = await res.json();

                // แปลง checklist_results เป็น object
                const checklistMap = {};
                data.checklist_results.forEach(item => {
                    checklistMap[item.checklist_id] = {
                        status: item.status,
                        remark: item.remark
                    };
                });

                this.current = {
                    id: data.id,
                    inspection_no: data.inspection_no,
                    inspection_date: data.inspection_date,
                    inspection_time: (data.inspection_time || '').slice(0, 5),
                    generator_id: data.generator_id,
                    remark: data.remark,
                    checklist: checklistMap
                };

                this.mode = mode;
                this.open = true;
            },
            statusText(status) {
                return {
                    1: 'ผ่าน',
                    2: 'ไม่ผ่าน',
                    3: 'ไม่ได้ตรวจ'
                }[status] ?? '-';
            },

            confirmDelete: false,
            baseUrl: '{{ url('inspection') }}',
            deleteId: null,
            deleteName: '',
        }"
        x-init="if (open) startCreate()">
        <div class="grid justify-items-stretch sm:justify-items-end">
            <button
                type="button"
                @click="$dispatch('open-inspection-report')"
                class="btn btn-primary w-full text-center text-gray-800 dark:text-gray-200 leading-tight sm:w-auto">
                <i class="bi bi-file-earmark-arrow-down"></i> Export Report
            </button>
        </div>
        <div class="py-4 sm:py-6">
            <div class="mx-auto max-w-full">
                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-200 dark:bg-gray-900 dark:ring-gray-800">
                    <div class="p-4 text-gray-900 dark:text-gray-100 sm:p-6">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                            <button
                                type="button"
                                @click="startCreate()"
                                class="btn btn-success w-full sm:w-auto">
                                <b><i class="bi bi-plus-circle"></i></b> เพิ่มข้อมูล
                            </button>
                            <x-per-page />
                        </div>
                        <div class="mt-4 rounded-xl bg-slate-50 p-3 dark:bg-gray-800/60 sm:p-4">
                            <x-inspection-filter :generators="$allGenerators" :total="$lists->total()" />
                        </div>
                        <div class="mt-5 overflow-x-auto rounded-xl border border-slate-200 dark:border-gray-700">
                            <table class="w-full min-w-[760px] table-auto overflow-hidden text-sm">
                                <thead class="bg-gray-100 dark:bg-gray-700">
                                    <tr>
                                        <th class="px-4 py-3 text-left text-sm font-semibold">ลำดับ</th>
                                        <th class="px-4 py-3 text-left text-sm font-semibold">เลขที่ใบตรวจ</th>
                                        <th class="px-4 py-3 text-left text-sm font-semibold">วันที่ตรวจ</th>
                                        <th class="px-4 py-3 text-left text-sm font-semibold">เวลาที่ตรวจ</th>
                                        <th class="px-4 py-3 text-left text-sm font-semibold">ผู้บันทึก</th>
                                        <th class="px-4 py-3 text-left text-sm font-semibold">หมายเหตุ</th>
                                        <th class="px-4 py-3 text-center text-sm font-semibold relative">
                                            สถานะ
                                            <span x-data="{ open: false }" class="relative inline-block">
                                                <!-- ไอคอนตัว I -->
                                                <i class="bi bi-info-circle text-gray-400 cursor-pointer ml-1"
                                                    @mouseenter="open = true"
                                                    @mouseleave="open = false"
                                                    @click="open = !open"></i>

                                                <!-- กล่อง Tooltip -->
                                                <div x-show="open"
                                                    x-transition:enter="transition ease-out duration-200"
                                                    x-transition:enter-start="opacity-0 scale-95"
                                                    x-transition:enter-end="opacity-100 scale-100"
                                                    x-transition:leave="transition ease-in duration-150"
                                                    x-transition:leave-start="opacity-100 scale-100"
                                                    x-transition:leave-end="opacity-0 scale-95"
                                                    style="display: none;"
                                                    class="absolute top-full left-1/2 -translate-x-1/2 mt-2 bg-gray-700 text-white text-xs rounded-lg p-3 w-max text-left shadow-xl z-50">
                                                    <div class="space-y-2">
                                                        <div class="flex items-center gap-3">
                                                            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 inline-block shrink-0"></span>
                                                            <span class="whitespace-nowrap">ตรวจสอบผ่าน</span>
                                                        </div>
                                                        <div class="flex items-center gap-3">
                                                            <span class="w-2.5 h-2.5 rounded-full bg-rose-500 inline-block shrink-0"></span>
                                                            <span class="whitespace-nowrap">มีรายการตรวจสอบไม่ผ่าน</span>
                                                        </div>
                                                        <div class="flex items-center gap-3">
                                                            <span class="w-2.5 h-2.5 rounded-full bg-amber-400 inline-block shrink-0"></span>
                                                            <span class="whitespace-nowrap">มีรายการที่ไม่ได้ตรวจสอบ</span>
                                                        </div>
                                                    </div>
                                                    <!-- ลูกศรชี้ขึ้นด้านบนของ Tooltip -->
                                                    <div class="absolute bottom-full left-1/2 -translate-x-1/2 -mb-px border-4 border-transparent border-b-gray-700"></div>
                                                </div>
                                            </span>
                                        </th>
                                        <th class="px-4 py-3 text-center text-sm font-semibold">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @forelse ($lists as $item)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 transition">
                                        <td class="px-4 py-3">{{ $lists->firstItem() + $loop->index }}</td>
                                        <td class="px-4 py-3">{{ $item->inspection_no }}</td>
                                        <td class="px-4 py-3">{{ \Carbon\Carbon::parse($item->inspection_date)->format('d/m/Y') }}</td>
                                        <td class="px-4 py-3">{{ \Carbon\Carbon::parse($item->inspection_time)->format('H:i')}}</td>
                                        <td class="px-4 py-3">{{ $item->user->name }}</td>
                                        <td class="px-4 py-3">{{ $item->remark ?? '-' }}</td>
                                        <td class="px-4 py-3 text-center">
                                            @php
                                                // ดึงสถานะทั้งหมดที่มีอยู่ในใบตรวจนี้
                                                $statuses = $item->checklistResults->pluck('status')->unique();
                                                $notPass = $statuses->contains(2); // มีสถานะไม่ผ่าน
                                                $notInspec = $statuses->contains(3); // มีสถานะไม่ได้ตรวจ
                                                $isAllPass = $statuses->isNotEmpty() && !$notPass && !$notInspec && $statuses->every(fn($s) => $s == 1);
                                            @endphp
                                            <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-gray-200 dark:bg-gray-500">
                                                @if($isAllPass)
                                                    {{-- ผ่านทั้งหมด แสดงสีเขียวสีเดียว --}}
                                                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500" title="ตรวจสอบผ่าน"></span>
                                                @else
                                                    {{-- ถ้ามีไม่ผ่านหรือไม่ได้ตรวจ แสดงสีแดง/เหลืองตามที่มี --}}
                                                    @if($notPass)
                                                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500" title="มีรายการตรวจสอบไม่ผ่าน"></span>
                                                    @endif
                                                    @if($notInspec)
                                                    <span class="w-2.5 h-2.5 rounded-full bg-amber-400" title="มีรายการที่ไม่ได้ตรวจสอบ"></span>
                                                    @endif
                                                    {{-- เผื่อกรณีไม่มีข้อมูลผลตรวจเลย --}}
                                                    @if(!$notPass && !$notInspec && $statuses->isEmpty())
                                                    <span class="text-xs">-</span>
                                                    @endif
                                                @endif
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-center">
                                            <div class="flex items-center justify-center gap-2">
                                                <div class="relative group">
                                                    <span
                                                        class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 whitespace-nowrap rounded bg-gray-800 px-2 py-1 text-xs text-white opacity-0 group-hover:opacity-100 transition">
                                                        ดูรายละเอียด
                                                    </span>
                                                    <a href="{{ route('inspection.view', $item->id) }}"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full
                                                            bg-blue-100 text-blue-600 hover:bg-blue-200 transition">
                                                        🔍
                                                    </a>
                                                </div>
                                                <div class="relative group">
                                                    <button type="button" @click="loadInspection({{ $item->id }}, 'edit')"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full
                                                            bg-yellow-100 text-yellow-600 hover:bg-yellow-200 transition">
                                                        ✏️
                                                    </button>
                                                    <span
                                                        class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 whitespace-nowrap rounded bg-gray-800 px-2 py-1 text-xs text-white opacity-0 group-hover:opacity-100 transition">
                                                        แก้ไข
                                                    </span>
                                                </div>
                                                <div class="relative group">
                                                    <a href="{{ route('inspection.pdf', $item->id) }}"
                                                        target="_blank"
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full
                                                            bg-orange-200 text-orange-900 hover:bg-orange-300 transition">
                                                        <i class="bi bi-file-pdf"></i>
                                                    </a>
                                                    <span
                                                        class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 whitespace-nowrap rounded bg-gray-800 px-2 py-1 text-xs text-white opacity-0 group-hover:opacity-100 transition">
                                                        pdf
                                                    </span>
                                                </div>
                                                <div class="relative group">
                                                    <button @click="deleteId = {{ $item->id }}; deleteName = @js($item->inspection_no); confirmDelete = true; "
                                                        class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-red-500 text-white hover:bg-red-600 transition">
                                                        <b><svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none"><path fill-rule="evenodd" clip-rule="evenodd" d="M10.3094 2.25002H13.6908C13.9072 2.24988 14.0957 2.24976 14.2737 2.27819C14.977 2.39049 15.5856 2.82915 15.9146 3.46084C15.9978 3.62073 16.0573 3.79961 16.1256 4.00494L16.2373 4.33984C16.2562 4.39653 16.2616 4.41258 16.2661 4.42522C16.4413 4.90933 16.8953 5.23659 17.4099 5.24964C17.4235 5.24998 17.44 5.25004 17.5001 5.25004H20.5001C20.9143 5.25004 21.2501 5.58582 21.2501 6.00004C21.2501 6.41425 20.9143 6.75004 20.5001 6.75004H3.5C3.08579 6.75004 2.75 6.41425 2.75 6.00004C2.75 5.58582 3.08579 5.25004 3.5 5.25004H6.50008C6.56013 5.25004 6.5767 5.24998 6.59023 5.24964C7.10488 5.23659 7.55891 4.90936 7.73402 4.42524C7.73863 4.41251 7.74392 4.39681 7.76291 4.33984L7.87452 4.00496C7.94281 3.79964 8.00233 3.62073 8.08559 3.46084C8.41453 2.82915 9.02313 2.39049 9.72643 2.27819C9.90445 2.24976 10.093 2.24988 10.3094 2.25002ZM9.00815 5.25004C9.05966 5.14902 9.10531 5.04404 9.14458 4.93548C9.1565 4.90251 9.1682 4.86742 9.18322 4.82234L9.28302 4.52292C9.37419 4.24941 9.39519 4.19363 9.41601 4.15364C9.52566 3.94307 9.72853 3.79686 9.96296 3.75942C10.0075 3.75231 10.067 3.75004 10.3553 3.75004H13.6448C13.9331 3.75004 13.9927 3.75231 14.0372 3.75942C14.2716 3.79686 14.4745 3.94307 14.5842 4.15364C14.605 4.19363 14.626 4.2494 14.7171 4.52292L14.8169 4.82216L14.8556 4.9355C14.8949 5.04405 14.9405 5.14902 14.992 5.25004H9.00815Z" fill="currentColor"/><path d="M5.91509 8.45015C5.88754 8.03685 5.53016 7.72415 5.11686 7.7517C4.70357 7.77925 4.39086 8.13663 4.41841 8.54993L4.88186 15.5017C4.96736 16.7844 5.03642 17.8205 5.19839 18.6336C5.36679 19.4789 5.65321 20.185 6.2448 20.7385C6.8364 21.2919 7.55995 21.5308 8.4146 21.6425C9.23662 21.7501 10.275 21.7501 11.5606 21.75H12.4395C13.7251 21.7501 14.7635 21.7501 15.5856 21.6425C16.4402 21.5308 17.1638 21.2919 17.7554 20.7385C18.347 20.185 18.6334 19.4789 18.8018 18.6336C18.9638 17.8206 19.0328 16.7844 19.1183 15.5017L19.5818 8.54993C19.6093 8.13663 19.2966 7.77925 18.8833 7.7517C18.47 7.72415 18.1126 8.03685 18.0851 8.45015L17.6251 15.3493C17.5353 16.6971 17.4713 17.6349 17.3307 18.3406C17.1943 19.025 17.004 19.3873 16.7306 19.6431C16.4572 19.8989 16.083 20.0647 15.391 20.1552C14.6776 20.2485 13.7376 20.25 12.3868 20.25H11.6134C10.2626 20.25 9.32255 20.2485 8.60915 20.1552C7.91715 20.0647 7.54299 19.8989 7.26958 19.6431C6.99617 19.3873 6.80583 19.025 6.66948 18.3406C6.52892 17.6349 6.46489 16.6971 6.37503 15.3493L5.91509 8.45015Z" fill="currentColor"/><path d="M9.42546 10.2538C9.83762 10.2125 10.2052 10.5133 10.2464 10.9254L10.7464 15.9254C10.7876 16.3376 10.4869 16.7051 10.0747 16.7463C9.66256 16.7875 9.29503 16.4868 9.25381 16.0747L8.75381 11.0747C8.7126 10.6625 9.01331 10.295 9.42546 10.2538Z" fill="currentColor"/><path d="M14.5747 10.2538C14.9869 10.295 15.2876 10.6625 15.2464 11.0747L14.7464 16.0747C14.7052 16.4868 14.3376 16.7875 13.9255 16.7463C13.5133 16.7051 13.2126 16.3376 13.2538 15.9254L13.7538 10.9254C13.795 10.5133 14.1626 10.2125 14.5747 10.2538Z" fill="currentColor"/></svg></b>
                                                    </button>
                                                    <span
                                                        class="absolute bottom-full left-1/2 -translate-x-1/2 mb-2 whitespace-nowrap rounded bg-gray-800 px-2 py-1 text-xs text-white opacity-0 group-hover:opacity-100 transition">
                                                        ลบ
                                                    </span>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                    @empty
                                    <tr>
                                        <td colspan="9"
                                            class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                            🚫 {{ request()->hasAny(['q', 'generator_id', 'date_from', 'date_to']) ? 'ไม่พบรายการตามตัวกรอง' : 'ไม่มีข้อมูลให้แสดง' }}
                                        </td>
                                    </tr>
                                    @endforelse
                                </tbody>
                                <tfoot class="bg-gray-100 dark:bg-gray-700 border-t border-gray-300 dark:border-gray-600">
                                    <tr>
                                        <td colspan="9" class="px-3 py-2 text-right text-sm font-semibold">
                                            <x-pagination :lists="$lists" />
                                        </td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <x-modal-delete />
                    </div>
                </div>
            </div>
            @include('inspection.modal')
            @include('inspection.modal-inspection-report', ['typeReport' => 'inspection'])
        </div>
    </div>
    <x-toast-validation />
    <x-toast />
</x-app-layout>
