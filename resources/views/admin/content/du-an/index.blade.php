<x-admin.layouts.app title="Dự Án" breadcrumb="Admin › Cấu hình trang đơn › Dự Án">

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <div>
            <h2 class="text-sm font-semibold text-gray-700">Danh sách Dự Án</h2>
            <p class="text-xs text-gray-400 mt-0.5">Tổng cộng {{ $duAns->total() }} dự án</p>
        </div>

        <a href="{{ route('admin.du-an.create') }}" class="inline-flex items-center gap-2 px-4 py-2 text-sm font-semibold text-white rounded-lg transition-colors duration-200" style="background:#A31D1D;">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Thêm dự án
        </a>
    </div>

    {{-- BỘ LỌC --}}
    <form method="GET" action="{{ route('admin.du-an.index') }}" class="flex flex-wrap items-center gap-3 mb-4" data-project-filter>
        <div class="relative flex-1 min-w-[220px]">
            <svg class="w-4 h-4 text-gray-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
            <input type="search" name="q" value="{{ $search }}" placeholder="Tìm theo tên, địa điểm, sản phẩm…"
                class="w-full pl-9 pr-3 py-2 text-sm border border-gray-300 rounded-lg outline-none focus:border-[#A31D1D] bg-white">
        </div>
        <select name="danh_muc_id" onchange="this.form.submit()" class="px-3 py-2 text-sm border border-gray-300 rounded-lg outline-none focus:border-[#A31D1D] bg-white">
            <option value="">Tất cả danh mục</option>
            @foreach($danhMucs as $dm)
                <option value="{{ $dm->danh_muc_du_an_id }}" @selected($danhMucId == $dm->danh_muc_du_an_id)>{{ $dm->ten_danh_muc }}</option>
            @endforeach
        </select>
        <label class="inline-flex items-center gap-2 text-sm text-gray-600">
            Hiển thị
            <select name="per_page" onchange="this.form.submit()" class="px-3 py-2 text-sm border border-gray-300 rounded-lg outline-none focus:border-[#A31D1D] bg-white" data-per-page>
                @foreach($perPageOptions as $option)
                    <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }}</option>
                @endforeach
            </select>
            / trang
        </label>
        <button type="submit" class="px-4 py-2 text-sm font-semibold text-gray-700 bg-gray-100 rounded-lg hover:bg-gray-200">Lọc</button>
        @if($search !== '' || $danhMucId)
            <a href="{{ route('admin.du-an.index', ['per_page' => $perPage]) }}" class="text-sm text-gray-500 hover:text-[#A31D1D]">Xóa bộ lọc</a>
        @endif
    </form>

    {{-- FORM XÓA HÀNG LOẠT (các checkbox trong bảng gắn vào form này) --}}
    <form id="projectBulkForm" method="POST" action="{{ route('admin.du-an.bulk-destroy') }}" data-project-bulk-form>
        @csrf @method('DELETE')
    </form>

    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden">
        <div class="hidden items-center justify-between gap-3 px-6 py-3 bg-[#A31D1D]/5 border-b border-[#A31D1D]/20" data-project-bulk-bar>
            <span class="text-sm text-gray-700">Đã chọn <strong data-project-selected-count>0</strong> dự án</span>
            <div class="flex items-center gap-2">
                <button type="button" class="px-3 py-1.5 text-sm font-semibold text-gray-600 bg-white border border-gray-200 rounded-lg hover:bg-gray-50" data-project-clear-selection>Bỏ chọn</button>
                <button type="button" class="inline-flex items-center gap-1.5 px-3 py-1.5 text-sm font-bold text-white bg-red-600 rounded-lg hover:bg-red-700" data-project-bulk-delete>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                    Xóa đã chọn
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-gray-50/80 text-gray-500 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="pl-6 pr-2 py-4 w-10">
                            <input type="checkbox" class="w-4 h-4 rounded border-gray-300 accent-[#A31D1D] cursor-pointer" title="Chọn tất cả trên trang" aria-label="Chọn tất cả dự án trên trang" data-project-select-all @disabled($duAns->isEmpty())>
                        </th>
                        <th class="px-4 py-4 font-semibold">Dự án</th>
                        <th class="px-4 py-4 font-semibold">Danh mục</th>
                        <th class="px-4 py-4 font-semibold">Địa điểm / Sản phẩm</th>
                        <th class="px-4 py-4 font-semibold whitespace-nowrap">Diện tích</th>
                        <th class="px-6 py-4 font-semibold text-right">Thao tác</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($duAns as $duAn)
                        <tr class="hover:bg-gray-50/50 transition-colors" data-project-row>
                            <td class="pl-6 pr-2 py-4">
                                <input type="checkbox" name="ids[]" value="{{ $duAn->du_an_id }}" form="projectBulkForm" class="w-4 h-4 rounded border-gray-300 accent-[#A31D1D] cursor-pointer" aria-label="Chọn {{ $duAn->ten_du_an }}" data-project-select>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-4">
                                    <div class="w-16 h-16 rounded-lg bg-gray-100 border border-gray-200 overflow-hidden flex-shrink-0">
                                        @if(is_array($duAn->images) && count($duAn->images) > 0)
                                            <img src="{{ \App\Support\AssetPath::url($duAn->images[0]) }}" alt="" loading="lazy" class="w-full h-full object-cover">
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-gray-400"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></div>
                                        @endif
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.du-an.edit', $duAn->du_an_id) }}" class="font-bold text-gray-800 text-sm mb-1 hover:text-[#A31D1D]">{{ $duAn->ten_du_an }}</a>
                                        <div class="text-xs text-gray-500">{{ count((array) $duAn->images) }} ảnh · <span class="font-mono">{{ $duAn->slug }}</span></div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 font-semibold text-[#A31D1D]">
                                {{ $duAn->category->ten_danh_muc ?? 'N/A' }}
                            </td>
                            <td class="px-4 py-4">
                                <div class="font-semibold text-gray-800 mb-1">📍 {{ $duAn->dia_diem }} ({{ $duAn->nam ?? 'N/A' }})</div>
                                <div class="text-xs text-gray-500">🧱 SP: {{ $duAn->san_pham }}</div>
                            </td>
                            <td class="px-4 py-4 text-gray-700 whitespace-nowrap">{{ $duAn->formattedArea() ?? '—' }}</td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('admin.du-an.edit', $duAn->du_an_id) }}" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors" title="Sửa">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    </a>
                                    <form method="POST" action="{{ route('admin.du-an.destroy', $duAn->du_an_id) }}" onsubmit="return confirm('Bạn có chắc chắn muốn xóa vĩnh viễn dự án này?')">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Xóa">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-gray-500">
                                {{ $search !== '' || $danhMucId ? 'Không có dự án nào khớp bộ lọc.' : 'Chưa có dự án nào.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-t border-gray-100 bg-gray-50">
            <p class="text-xs text-gray-500">
                @if($duAns->total() > 0)
                    Hiển thị {{ $duAns->firstItem() }}–{{ $duAns->lastItem() }} trong {{ $duAns->total() }} dự án
                @endif
            </p>
            @if($duAns->hasPages())
                <div>{{ $duAns->withQueryString()->links() }}</div>
            @endif
        </div>
    </div>

    @push('scripts')
    <script>
        (function () {
            const form = document.querySelector('[data-project-bulk-form]');
            const selectAll = document.querySelector('[data-project-select-all]');
            const bar = document.querySelector('[data-project-bulk-bar]');
            const count = document.querySelector('[data-project-selected-count]');
            const boxes = () => Array.from(document.querySelectorAll('[data-project-select]'));

            function sync() {
                const all = boxes();
                const checked = all.filter((box) => box.checked);
                count.textContent = checked.length;
                bar.classList.toggle('hidden', checked.length === 0);
                bar.classList.toggle('flex', checked.length > 0);
                selectAll.checked = all.length > 0 && checked.length === all.length;
                selectAll.indeterminate = checked.length > 0 && checked.length < all.length;
                all.forEach((box) => box.closest('tr').classList.toggle('bg-[#A31D1D]/5', box.checked));
            }

            selectAll?.addEventListener('change', () => {
                boxes().forEach((box) => { box.checked = selectAll.checked; });
                sync();
            });
            document.addEventListener('change', (event) => {
                if (event.target.matches('[data-project-select]')) sync();
            });
            document.querySelector('[data-project-clear-selection]')?.addEventListener('click', () => {
                boxes().forEach((box) => { box.checked = false; });
                sync();
            });
            document.querySelector('[data-project-bulk-delete]')?.addEventListener('click', (event) => {
                const selected = boxes().filter((box) => box.checked).length;
                if (!selected) return;
                if (!confirm(`Xóa vĩnh viễn ${selected} dự án đã chọn cùng toàn bộ ảnh của chúng?`)) return;
                event.currentTarget.disabled = true;
                form.submit();
            });
            sync();
        })();
    </script>
    @endpush
</x-admin.layouts.app>
