@php
    use App\Domains\Catalog\Domain\ProductInstallationSteps;
    use App\Support\AssetPath;
@endphp

<div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-8" id="noi-dung-trang-chi-tiet">
    <div class="px-6 py-4 border-b border-gray-100 bg-gray-50">
        <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Nội dung riêng của trang chi tiết</h2>
        <p class="mt-1 text-xs text-gray-500">
            @if ($showInstallation)
                Hướng dẫn thi công và công trình chỉ áp dụng cho mẫu này. Lưu riêng với form phía trên.
            @else
                Công trình chỉ áp dụng cho mẫu này. Lưu riêng với form phía trên.
            @endif
        </p>
    </div>

    <form method="POST" enctype="multipart/form-data" class="p-6 space-y-8"
        action="{{ route('admin.products.detail-extras.update', ['type' => $product->type_key, 'id' => $product->public_id]) }}">
        @csrf @method('PUT')

        @if ($errors->has('project_ids*') || $errors->has('installation_*'))
            <div class="px-4 py-3 rounded text-sm text-red-800 bg-red-50 border border-red-200">
                <ul class="list-disc ml-4">
                    @foreach ($errors->getMessages() as $key => $messages)
                        @if (str_starts_with($key, 'project_ids') || str_starts_with($key, 'installation_'))
                            <li>{{ $messages[0] }}</li>
                        @endif
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($showInstallation)
            <section>
                <h3 class="text-sm font-bold text-gray-800 mb-1">Hướng dẫn thi công ({{ ProductInstallationSteps::STEP_COUNT }} bước mỗi loại mái)</h3>
                <p class="text-xs text-gray-500 mb-4">Loại mái nào để trống toàn bộ sẽ không hiển thị. Nếu cả hai để trống, trang chi tiết ẩn khối hướng dẫn thi công.</p>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                    @foreach (ProductInstallationSteps::ROOF_TYPES as $roof => $roofLabel)
                        <div class="border border-gray-200 rounded-xl p-4 space-y-4">
                            <h4 class="text-sm font-bold uppercase text-[#A31D1D]">{{ $roofLabel }}</h4>
                            @foreach ($installationSteps[$roof] as $index => $step)
                                <div class="flex gap-4 items-start">
                                    <span class="w-8 h-8 shrink-0 rounded-full bg-gray-100 text-gray-700 font-bold flex items-center justify-center text-sm">{{ $index + 1 }}</span>
                                    <div class="flex-1 space-y-2">
                                        <input type="text" maxlength="255"
                                            name="installation_titles[{{ $roof }}][{{ $index }}]"
                                            value="{{ old("installation_titles.$roof.$index", $step['title']) }}"
                                            class="w-full px-3 py-2 text-sm border rounded-lg border-gray-300 focus:border-[#A31D1D] outline-none"
                                            placeholder="Tiêu đề bước {{ $index + 1 }}">
                                        <div class="flex items-center gap-3">
                                            @if ($step['image'])
                                                <img src="{{ AssetPath::url($step['image']) }}" alt="Bước {{ $index + 1 }} - {{ $roofLabel }}"
                                                    class="w-20 h-16 object-cover rounded border border-gray-200">
                                            @endif
                                            <div class="flex-1 space-y-1">
                                                <input type="file" accept="image/jpeg,image/png,image/webp"
                                                    name="installation_images[{{ $roof }}][{{ $index }}]"
                                                    class="block w-full text-xs text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:bg-gray-100 file:text-gray-700">
                                                @if ($step['image'])
                                                    <label class="inline-flex items-center gap-1.5 text-xs text-gray-600">
                                                        <input type="checkbox" value="1" name="installation_remove[{{ $roof }}][{{ $index }}]">
                                                        Xóa ảnh này
                                                    </label>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <section>
            <h3 class="text-sm font-bold text-gray-800 mb-1">Công trình tiêu biểu</h3>
            <p class="text-xs text-gray-500 mb-3">Chọn các công trình đã dùng mẫu này. Nếu không chọn, trang chi tiết hiển thị 6 công trình mới nhất.</p>

            @if ($projects->isEmpty())
                <p class="text-sm text-gray-500">Chưa có công trình nào. Thêm công trình tại mục Nội dung › Dự án.</p>
            @else
                <input type="search" placeholder="Tìm công trình..." data-project-filter
                    class="w-full max-w-sm mb-3 px-3 py-2 text-sm border rounded-lg border-gray-300 focus:border-[#A31D1D] outline-none">
                <div class="max-h-72 overflow-y-auto border border-gray-200 rounded-lg divide-y divide-gray-100">
                    @foreach ($projects as $project)
                        <label class="flex items-start gap-3 px-4 py-2.5 hover:bg-gray-50 cursor-pointer" data-project-option
                            data-search="{{ mb_strtolower($project->ten_du_an.' '.$project->dia_diem.' '.$project->san_pham) }}">
                            <input type="checkbox" name="project_ids[]" value="{{ $project->du_an_id }}" class="mt-0.5"
                                @checked(in_array((int) $project->du_an_id, $selectedProjectIds, true))>
                            <span class="text-sm">
                                <span class="font-semibold text-gray-800">{{ $project->ten_du_an }}</span>
                                @if ($project->dia_diem)
                                    <span class="text-gray-500"> · {{ $project->dia_diem }}</span>
                                @endif
                                @if ($project->san_pham)
                                    <span class="block text-xs text-gray-500">{{ $project->san_pham }}</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="pt-4 flex justify-end border-t border-gray-100">
            <button type="submit" class="px-8 py-2.5 text-sm font-bold text-white rounded-lg shadow-sm bg-[#A31D1D] hover:bg-[#8A1818] transition-colors">
                Lưu nội dung trang chi tiết
            </button>
        </div>
    </form>
</div>

@once
    @push('scripts')
        <script>
            document.addEventListener('input', (event) => {
                const input = event.target.closest('[data-project-filter]');
                if (!input) return;
                const term = input.value.trim().toLowerCase();
                input.closest('section').querySelectorAll('[data-project-option]').forEach((option) => {
                    option.hidden = term !== '' && !option.dataset.search.includes(term);
                });
            });
        </script>
    @endpush
@endonce
