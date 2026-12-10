@php
    $duAn = $duAn ?? null;
    $isEdit = isset($duAn);
    $fileField = $isEdit ? 'new_images' : 'images';
    $existingImages = $isEdit ? array_values(array_filter((array) $duAn->images, 'is_string')) : [];
    $galleryItems = array_map(fn (string $path) => [
        'token' => 'e:'.$path,
        'url' => \App\Support\AssetPath::url($path),
    ], $existingImages);
    $areaValue = old('dien_tich', $duAn?->dien_tich !== null ? rtrim(rtrim((string) $duAn->dien_tich, '0'), '.') : '');
@endphp

@if ($errors->any())
    <div class="mb-6 px-4 py-3 rounded-lg border border-red-200 bg-red-50 text-sm text-red-700">
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- CỘT THÔNG TIN CHUNG -->
    <div class="space-y-5">
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">Tên dự án <span class="text-red-500">*</span></label>
            <input type="text" name="ten_du_an" value="{{ old('ten_du_an', $duAn->ten_du_an ?? '') }}" required class="w-full px-4 py-2.5 text-sm border rounded-lg focus:border-[#A31D1D] outline-none">
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">Danh mục <span class="text-red-500">*</span></label>
            <select name="danh_muc_du_an_id" required class="w-full px-4 py-2.5 text-sm border rounded-lg focus:border-[#A31D1D] outline-none">
                <option value="">-- Chọn danh mục --</option>
                @foreach($danhMucs as $dm)
                    <option value="{{ $dm->danh_muc_du_an_id }}" {{ (string)old('danh_muc_du_an_id', $duAn->danh_muc_du_an_id ?? '') === (string)$dm->danh_muc_du_an_id ? 'selected' : '' }}>{{ $dm->ten_danh_muc }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid grid-cols-2 gap-5">
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Địa điểm <span class="text-red-500">*</span></label>
                <input type="text" name="dia_diem" value="{{ old('dia_diem', $duAn->dia_diem ?? '') }}" required class="w-full px-4 py-2.5 text-sm border rounded-lg focus:border-[#A31D1D] outline-none">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-700 mb-2">Năm thực hiện</label>
                <input type="number" name="nam" value="{{ old('nam', $duAn->nam ?? '') }}" placeholder="VD: 2024" min="1900" max="2100" class="w-full px-4 py-2.5 text-sm border rounded-lg focus:border-[#A31D1D] outline-none">
            </div>
        </div>
        <div class="grid grid-cols-2 gap-5">
            <div class="col-span-2 sm:col-span-1">
                <label for="dien_tich" class="block text-sm font-semibold text-gray-700 mb-2">Diện tích</label>
                <div class="relative">
                    <input type="number" id="dien_tich" name="dien_tich" value="{{ $areaValue }}" min="0" step="0.01" inputmode="decimal" placeholder="VD: 1250"
                        class="w-full pl-4 pr-12 py-2.5 text-sm border rounded-lg focus:border-[#A31D1D] outline-none">
                    <span class="absolute right-4 top-1/2 -translate-y-1/2 text-sm text-gray-500 pointer-events-none">m²</span>
                </div>
            </div>
        </div>
        <div>
            <label class="block text-sm font-semibold text-gray-700 mb-2">Sản phẩm sử dụng <span class="text-red-500">*</span></label>
            <input type="text" name="san_pham" value="{{ old('san_pham', $duAn->san_pham ?? '') }}" required placeholder="VD: Ngói Âm Dương Nâu Đen..." class="w-full px-4 py-2.5 text-sm border rounded-lg focus:border-[#A31D1D] outline-none">
        </div>
    </div>

    <!-- CỘT HÌNH ẢNH -->
    <div class="border border-gray-200 rounded-xl p-5 bg-gray-50/50" data-project-gallery>
        <div class="flex items-baseline justify-between gap-3 mb-1">
            <label class="block text-sm font-semibold text-gray-700">Hình ảnh dự án <span class="text-red-500">*</span></label>
            <span class="text-xs text-gray-500"><span data-gallery-count>{{ count($galleryItems) }}</span> ảnh</span>
        </div>
        <p class="text-xs text-gray-500 mb-4">Kéo thả để sắp xếp. Ảnh đầu tiên là <strong>ảnh bìa</strong>; bấm ★ trên ảnh bất kỳ để đặt làm ảnh bìa.</p>

        <div class="relative flex flex-col items-center justify-center gap-2 px-4 py-6 mb-4 text-center border-2 border-dashed border-gray-300 rounded-xl bg-white cursor-pointer transition-colors hover:border-[#A31D1D] focus-within:border-[#A31D1D]" data-gallery-dropzone>
            <svg class="w-8 h-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.9A5 5 0 1115.9 6h.1a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/></svg>
            <p class="text-sm text-gray-700"><strong class="text-[#A31D1D]">Kéo ảnh vào đây</strong> hoặc bấm để chọn</p>
            <p class="text-xs text-gray-400">JPG, PNG, WEBP, HEIC · có thể chọn nhiều ảnh · ảnh được tự nén về WebP</p>
            <input type="file" name="{{ $fileField }}[]" multiple accept="image/jpeg,image/png,image/webp" class="absolute inset-0 w-full h-full opacity-0 cursor-pointer" aria-label="Chọn ảnh dự án" data-gallery-input>
        </div>
        <p class="hidden mb-3 text-xs text-[#A31D1D]" data-gallery-status aria-live="polite"></p>

        <input type="hidden" name="image_order_sent" value="1">
        <div data-gallery-order></div>

        <ul class="grid grid-cols-3 sm:grid-cols-4 gap-3" data-gallery-list></ul>
        <p class="py-8 text-center text-xs text-gray-400" data-gallery-empty>Chưa có ảnh nào</p>

        <template data-gallery-item-template>
            <li class="group relative aspect-square rounded-lg overflow-hidden bg-gray-100 border-2 border-transparent shadow-sm cursor-grab active:cursor-grabbing select-none" draggable="true" data-gallery-item>
                <img src="" alt="" class="w-full h-full object-cover pointer-events-none" data-gallery-img>
                <span class="hidden absolute top-1.5 left-1.5 px-2 py-0.5 rounded bg-[#A31D1D] text-white text-[10px] font-bold shadow" data-gallery-cover-badge>Ảnh bìa</span>
                <div class="absolute top-1.5 right-1.5 flex items-center gap-1">
                    <span class="hidden px-1.5 py-0.5 rounded bg-emerald-600 text-white text-[10px] font-bold shadow" data-gallery-new-badge>Mới</span>
                    <span class="min-w-[1.25rem] px-1 py-0.5 rounded bg-black/60 text-white text-[10px] font-bold text-center" data-gallery-position></span>
                </div>
                <div class="absolute inset-x-0 bottom-0 flex flex-wrap items-center justify-center gap-1 px-1 pt-4 pb-1.5 bg-gradient-to-t from-black/60 to-transparent opacity-100 sm:opacity-0 sm:group-hover:opacity-100 sm:group-focus-within:opacity-100 transition-opacity">
                    <button type="button" class="w-6 h-6 shrink-0 flex items-center justify-center rounded-full disabled:opacity-40 disabled:cursor-not-allowed bg-white/90 text-amber-500 hover:bg-white shadow text-xs" title="Đặt làm ảnh bìa" data-gallery-make-cover>★</button>
                    <button type="button" class="w-6 h-6 shrink-0 flex items-center justify-center rounded-full disabled:opacity-40 disabled:cursor-not-allowed bg-white/90 text-gray-600 hover:bg-white shadow" title="Lên trước" data-gallery-move="-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button type="button" class="w-6 h-6 shrink-0 flex items-center justify-center rounded-full disabled:opacity-40 disabled:cursor-not-allowed bg-white/90 text-gray-600 hover:bg-white shadow" title="Ra sau" data-gallery-move="1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>
                    <button type="button" class="w-6 h-6 shrink-0 flex items-center justify-center rounded-full disabled:opacity-40 disabled:cursor-not-allowed bg-red-600 text-white hover:bg-red-700 shadow" title="Bỏ ảnh này" data-gallery-remove>
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            </li>
        </template>
        <script type="application/json" data-gallery-initial>@json($galleryItems)</script>
        @if($isEdit)
            <p class="mt-3 text-[11px] text-gray-400">Ảnh bị bỏ khỏi danh sách sẽ được xóa khi bấm “Lưu Thay Đổi”.</p>
        @endif
    </div>
</div>

<div class="pt-6 mt-8 flex justify-end gap-3 border-t border-gray-100">
    <a href="{{ route('admin.du-an.index') }}" class="px-6 py-2.5 text-sm font-semibold text-gray-600 bg-gray-100 rounded-lg">{{ $isEdit ? 'Hủy bỏ' : 'Hủy' }}</a>
    <button type="submit" class="px-8 py-2.5 text-sm font-bold text-white rounded-lg shadow-sm disabled:opacity-60 disabled:cursor-wait" style="background:#A31D1D;" data-project-submit>{{ $isEdit ? 'Lưu Thay Đổi' : 'Lưu Dự Án' }}</button>
</div>

@push('scripts')
<script>
(function () {
    const root = document.querySelector('[data-project-gallery]');
    if (!root) return;
    const form = root.closest('form');
    const input = root.querySelector('[data-gallery-input]');
    const dropzone = root.querySelector('[data-gallery-dropzone]');
    const list = root.querySelector('[data-gallery-list]');
    const empty = root.querySelector('[data-gallery-empty]');
    const orderBox = root.querySelector('[data-gallery-order]');
    const status = root.querySelector('[data-gallery-status]');
    const countLabel = root.querySelector('[data-gallery-count]');
    const template = root.querySelector('[data-gallery-item-template]');
    const submitButton = form.querySelector('[data-project-submit]');
    const optimizer = () => window.AdminImageOptimizer;

    // Each item is an existing image ({token: "e:<path>"}) or a new file ({file}).
    let items = JSON.parse(root.querySelector('[data-gallery-initial]').textContent || '[]');
    let dragIndex = null;
    let pending = 0;

    function setStatus(text) {
        status.textContent = text || '';
        status.classList.toggle('hidden', !text);
    }

    function syncInput() {
        // The file input carries the new files in list order; the order
        // tokens refer to them by their position in that input.
        const dt = new DataTransfer();
        const tokens = [];
        items.forEach((item) => {
            if (item.file) {
                tokens.push('n:' + dt.items.length);
                dt.items.add(item.file);
            } else {
                tokens.push(item.token);
            }
        });
        input.files = dt.files;
        optimizer()?.rememberFiles?.(input);
        orderBox.replaceChildren(...tokens.map((token) => {
            const hidden = document.createElement('input');
            hidden.type = 'hidden';
            hidden.name = 'image_order[]';
            hidden.value = token;
            return hidden;
        }));
    }

    function render() {
        list.replaceChildren(...items.map((item, index) => {
            const node = template.content.firstElementChild.cloneNode(true);
            node.dataset.index = index;
            node.querySelector('[data-gallery-img]').src = item.url;
            node.querySelector('[data-gallery-position]').textContent = index + 1;
            node.querySelector('[data-gallery-cover-badge]').classList.toggle('hidden', index !== 0);
            node.querySelector('[data-gallery-new-badge]').classList.toggle('hidden', !item.file);
            node.classList.toggle('border-[#A31D1D]', index === 0);
            node.querySelector('[data-gallery-make-cover]').classList.toggle('hidden', index === 0);
            node.querySelector('[data-gallery-move="-1"]').disabled = index === 0;
            node.querySelector('[data-gallery-move="1"]').disabled = index === items.length - 1;
            return node;
        }));
        empty.classList.toggle('hidden', items.length > 0);
        countLabel.textContent = items.length;
        syncInput();
    }

    function move(from, to) {
        if (to < 0 || to >= items.length || from === to) return;
        const [item] = items.splice(from, 1);
        items.splice(to, 0, item);
        render();
    }

    async function addFiles(fileList) {
        const files = Array.from(fileList || []).filter((file) => optimizer()?.isImageFile ? optimizer().isImageFile(file) : file.type.startsWith('image/'));
        if (!files.length) {
            setStatus('Chỉ nhận tệp ảnh (JPG, PNG, WEBP, HEIC).');
            return;
        }
        pending++;
        setStatus(`Đang xử lý ${files.length} ảnh…`);
        const work = (async () => {
            const failed = [];
            for (const file of files) {
                try {
                    const processed = optimizer()?.processFile ? await optimizer().processFile(file, input) : file;
                    items.push({ file: processed, url: URL.createObjectURL(processed) });
                    render();
                } catch (error) {
                    failed.push(file.name);
                }
            }
            setStatus(failed.length ? `Không đọc được: ${failed.join(', ')}` : '');
        })().finally(() => { pending--; });
        optimizer()?.trackPending?.(form, work);
        await work;
    }

    // Selecting files: take them out of the input and into the gallery. This
    // runs on window (before the shared optimizer's document listener), so the
    // gallery compresses the files itself and keeps the input in step.
    window.addEventListener('change', (event) => {
        if (event.target !== input) return;
        event.stopImmediatePropagation();
        const chosen = Array.from(input.files || []);
        syncInput();
        if (chosen.length) addFiles(chosen);
    }, true);

    ['dragenter', 'dragover'].forEach((type) => dropzone.addEventListener(type, (event) => {
        if (!event.dataTransfer?.types?.includes('Files')) return;
        event.preventDefault();
        dropzone.classList.add('border-[#A31D1D]', 'bg-[#A31D1D]/5');
    }));
    ['dragleave', 'drop'].forEach((type) => dropzone.addEventListener(type, () => {
        dropzone.classList.remove('border-[#A31D1D]', 'bg-[#A31D1D]/5');
    }));
    dropzone.addEventListener('drop', (event) => {
        if (!event.dataTransfer?.files?.length) return;
        event.preventDefault();
        addFiles(event.dataTransfer.files);
    });

    list.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        const node = event.target.closest('[data-gallery-item]');
        if (!button || !node) return;
        const index = Number(node.dataset.index);
        if (button.matches('[data-gallery-make-cover]')) move(index, 0);
        else if (button.matches('[data-gallery-move]')) move(index, index + Number(button.dataset.galleryMove));
        else if (button.matches('[data-gallery-remove]')) {
            const [removed] = items.splice(index, 1);
            if (removed?.file) URL.revokeObjectURL(removed.url);
            render();
        }
    });

    list.addEventListener('dragstart', (event) => {
        const node = event.target.closest('[data-gallery-item]');
        if (!node) return;
        dragIndex = Number(node.dataset.index);
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(dragIndex));
        requestAnimationFrame(() => node.classList.add('opacity-40'));
    });
    list.addEventListener('dragover', (event) => {
        if (dragIndex === null) return;
        event.preventDefault();
        const node = event.target.closest('[data-gallery-item]');
        list.querySelectorAll('[data-gallery-item]').forEach((item) => item.classList.toggle('ring-2', item === node));
        list.querySelectorAll('[data-gallery-item]').forEach((item) => item.classList.toggle('ring-[#A31D1D]', item === node));
    });
    list.addEventListener('drop', (event) => {
        if (dragIndex === null) return;
        event.preventDefault();
        const node = event.target.closest('[data-gallery-item]');
        const from = dragIndex;
        dragIndex = null;
        if (node) move(from, Number(node.dataset.index)); else render();
    });
    list.addEventListener('dragend', () => {
        if (dragIndex !== null) { dragIndex = null; render(); }
    });

    // Block a second submission while the first one is uploading.
    submitButton?.addEventListener('click', (event) => {
        if (form.dataset.submitting) {
            event.preventDefault();
            return;
        }
        if (!items.length) {
            event.preventDefault();
            setStatus('Hãy thêm ít nhất một ảnh cho dự án.');
            dropzone.scrollIntoView({ behavior: 'smooth', block: 'center' });
            return;
        }
        if (pending) {
            event.preventDefault();
            setStatus('Ảnh đang được xử lý, hãy đợi một chút rồi lưu.');
            return;
        }
        if (!form.checkValidity()) return;
        form.dataset.submitting = '1';
        setTimeout(() => {
            submitButton.disabled = true;
            submitButton.dataset.label = submitButton.textContent;
            submitButton.textContent = 'Đang lưu…';
        }, 0);
    });
    form.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && form.dataset.submitting && event.target.tagName === 'INPUT') event.preventDefault();
    });

    render();
})();
</script>
@endpush
