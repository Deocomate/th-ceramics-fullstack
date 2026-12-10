@php
    use App\Domains\Content\Domain\OrderingProcessContent;

    $initialSteps = collect(old('steps', $orderingProcess->steps ?? []))
        ->map(fn ($step) => [
            'title' => (string) data_get($step, 'title', ''),
            'description' => (string) data_get($step, 'description', ''),
            'branches' => collect(data_get($step, 'branches', []))->map(fn ($branch) => [
                'title' => (string) data_get($branch, 'title', ''),
                'flow' => (string) data_get($branch, 'flow', ''),
                'description' => (string) data_get($branch, 'description', ''),
            ])->values()->all(),
        ])->values()->all();
@endphp

<x-admin.layouts.app title="Trang Quy Trình Đặt Hàng" breadcrumb="Admin › Cấu Hình Trang Đơn › Quy Trình Đặt Hàng">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-8"
        x-data="orderingProcessEditor(@js($initialSteps), {{ OrderingProcessContent::MAX_STEPS }}, {{ OrderingProcessContent::MAX_BRANCHES }})">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex items-center justify-between">
            <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Các bước đặt hàng</h2>
            <span class="text-xs text-gray-500">Hiển thị tại Dịch vụ khách hàng › Quy trình đặt hàng</span>
        </div>

        <form method="POST" action="{{ route('admin.pages.ordering_process.update') }}" class="p-6 space-y-6">
            @csrf @method('PUT')

            @if ($errors->any())
                <div class="px-4 py-3 rounded text-sm text-red-800 bg-red-50 border border-red-200">
                    <strong class="font-semibold block mb-1">Vui lòng kiểm tra lại:</strong>
                    <ul class="list-disc ml-4">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-1.5">Đoạn giới thiệu (không bắt buộc)</label>
                <textarea name="intro" rows="2" maxlength="2000"
                    class="w-full px-4 py-2.5 text-sm border rounded-lg border-gray-300 focus:border-brand-red focus:ring-1 focus:ring-brand-red outline-none"
                    placeholder="Hiển thị ngay dưới tiêu đề trang">{{ old('intro', $orderingProcess->intro) }}</textarea>
            </div>

            <template x-for="(step, stepIndex) in steps" :key="step.key">
                <div class="border border-gray-200 rounded-xl p-5 space-y-4 bg-gray-50/50">
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm font-bold text-gray-800" x-text="'Bước ' + (stepIndex + 1)"></span>
                        <div class="flex items-center gap-2">
                            <button type="button" @click="move(stepIndex, -1)" :disabled="stepIndex === 0"
                                class="px-2 py-1 text-xs border border-gray-300 rounded-md bg-white disabled:opacity-40">Lên</button>
                            <button type="button" @click="move(stepIndex, 1)" :disabled="stepIndex === steps.length - 1"
                                class="px-2 py-1 text-xs border border-gray-300 rounded-md bg-white disabled:opacity-40">Xuống</button>
                            <button type="button" @click="steps.splice(stepIndex, 1)"
                                class="px-2 py-1 text-xs text-red-600 border border-red-200 rounded-md bg-white hover:bg-red-50">Xóa bước</button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Tiêu đề bước</label>
                        <input type="text" maxlength="255" x-model="step.title" :name="`steps[${stepIndex}][title]`"
                            class="w-full px-4 py-2.5 text-sm border rounded-lg border-gray-300 focus:border-brand-red outline-none"
                            placeholder="VD: Bước 01 - Nắm bắt ý tưởng công trình">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-600 mb-1">Mô tả</label>
                        <textarea rows="2" maxlength="2000" x-model="step.description" :name="`steps[${stepIndex}][description]`"
                            class="w-full px-4 py-2.5 text-sm border rounded-lg border-gray-300 focus:border-brand-red outline-none"></textarea>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(branch, branchIndex) in step.branches" :key="branch.key">
                            <div class="border border-dashed border-gray-300 rounded-lg p-4 bg-white space-y-3">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-bold text-gray-700" x-text="'Nhánh ' + (branchIndex + 1)"></span>
                                    <button type="button" @click="step.branches.splice(branchIndex, 1)"
                                        class="text-xs text-red-600 hover:underline">Xóa nhánh</button>
                                </div>
                                <input type="text" maxlength="255" x-model="branch.title"
                                    :name="`steps[${stepIndex}][branches][${branchIndex}][title]`"
                                    class="w-full px-4 py-2 text-sm border rounded-lg border-gray-300 focus:border-brand-red outline-none"
                                    placeholder="Tên nhánh, VD: Sản phẩm có sẵn">
                                <input type="text" maxlength="500" x-model="branch.flow"
                                    :name="`steps[${stepIndex}][branches][${branchIndex}][flow]`"
                                    class="w-full px-4 py-2 text-sm border rounded-lg border-gray-300 focus:border-brand-red outline-none"
                                    placeholder="Các công đoạn, cách nhau bằng dấu >, VD: Chọn mẫu > Tư vấn màu sắc > Chốt kích thước">
                                <textarea rows="3" maxlength="2000" x-model="branch.description"
                                    :name="`steps[${stepIndex}][branches][${branchIndex}][description]`"
                                    class="w-full px-4 py-2 text-sm border rounded-lg border-gray-300 focus:border-brand-red outline-none"
                                    placeholder="Mô tả nhánh"></textarea>
                            </div>
                        </template>
                        <button type="button" x-show="step.branches.length < maxBranches" @click="addBranch(step)"
                            class="text-xs font-semibold text-brand-red hover:underline">+ Thêm nhánh lựa chọn</button>
                    </div>
                </div>
            </template>

            <button type="button" x-show="steps.length < maxSteps" @click="addStep()"
                class="w-full py-3 text-sm font-semibold text-gray-600 border-2 border-dashed border-gray-300 rounded-xl hover:bg-gray-50">
                + Thêm bước
            </button>

            <div class="pt-4 flex justify-end border-t border-gray-100">
                <button type="submit"
                    class="px-6 py-2.5 text-sm font-bold text-white bg-brand-red hover:bg-brand-red-dark rounded-lg shadow-sm transition-all active:scale-95">
                    Lưu quy trình
                </button>
            </div>
        </form>
    </div>

    @push('scripts')
        <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
        <script>
            document.addEventListener('alpine:init', () => {
                let nextKey = 0;
                const keyed = (item) => ({ ...item, key: ++nextKey });

                Alpine.data('orderingProcessEditor', (initialSteps, maxSteps, maxBranches) => ({
                    maxSteps,
                    maxBranches,
                    steps: initialSteps.map((step) => keyed({ ...step, branches: (step.branches || []).map(keyed) })),
                    addStep() {
                        this.steps.push(keyed({ title: '', description: '', branches: [] }));
                    },
                    addBranch(step) {
                        step.branches.push(keyed({ title: '', flow: '', description: '' }));
                    },
                    move(index, offset) {
                        const target = index + offset;
                        if (target < 0 || target >= this.steps.length) return;
                        const [step] = this.steps.splice(index, 1);
                        this.steps.splice(target, 0, step);
                    },
                }));
            });
        </script>
    @endpush
</x-admin.layouts.app>
