<?php

namespace App\Domains\Content\Http\Admin;

use App\Domains\Content\Infrastructure\Models\ProjectCategory;
use App\Domains\Content\Infrastructure\Services\ProjectService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function __construct(private readonly ProjectService $service) {}

    public function index(Request $request): View
    {
        $danhMucId = $request->query('danh_muc_id') ? (int) $request->query('danh_muc_id') : null;
        $perPage = (int) $request->query('per_page', ProjectService::PER_PAGE_OPTIONS[0]);
        $perPage = in_array($perPage, ProjectService::PER_PAGE_OPTIONS, true) ? $perPage : ProjectService::PER_PAGE_OPTIONS[0];
        $search = trim((string) $request->query('q', ''));

        $duAns = $this->service->getAll($danhMucId, $perPage, $search);
        $danhMucs = ProjectCategory::where('is_delete', 0)->get();
        $perPageOptions = ProjectService::PER_PAGE_OPTIONS;

        return view('admin.content.du-an.index', compact('duAns', 'danhMucs', 'danhMucId', 'perPage', 'perPageOptions', 'search'));
    }

    public function create(): View
    {
        $danhMucs = ProjectCategory::where('is_delete', 0)->get();

        return view('admin.content.du-an.create', compact('danhMucs'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            ...$this->rules(),
            'images' => ['required', 'array', 'min:1'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], $this->messages());

        $this->service->create($data, $this->files($request, 'images'), $this->imageOrder($request));

        return redirect()->route('admin.du-an.index')->with('success', 'Thêm mới Dự án thành công.');
    }

    public function edit(int $id): View
    {
        $duAn = $this->service->findById($id);
        $danhMucs = ProjectCategory::where('is_delete', 0)->get();

        return view('admin.content.du-an.edit', compact('duAn', 'danhMucs'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $data = $request->validate([
            ...$this->rules(),
            'new_images' => ['nullable', 'array'],
            'new_images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], $this->messages());

        $this->service->update($id, $data, $this->files($request, 'new_images'), $this->imageOrder($request));

        return back()->with('success', 'Cập nhật Dự án thành công.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $this->service->destroy($id);

        return back()->with('success', 'Đã xóa dự án thành công.');
    }

    public function destroyMany(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1', 'max:500'],
            'ids.*' => ['integer'],
        ], ['ids.required' => 'Hãy chọn ít nhất một dự án để xóa.']);

        $deleted = $this->service->destroyMany(array_map('intval', $data['ids']));

        return back()->with('success', "Đã xóa {$deleted} dự án.");
    }

    public function destroyImage(Request $request, int $id): RedirectResponse
    {
        $request->validate(['image_path' => ['required', 'string']]);
        $this->service->removeImageFromJson($id, $request->input('image_path'));

        return back()->with('success', 'Đã xóa ảnh khỏi dự án.');
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'danh_muc_du_an_id' => ['required', 'exists:danh_muc_du_an,danh_muc_du_an_id'],
            'ten_du_an' => ['required', 'string', 'max:255'],
            'dia_diem' => ['required', 'string', 'max:255'],
            'san_pham' => ['required', 'string', 'max:255'],
            'nam' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'dien_tich' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'image_order' => ['nullable', 'array', 'max:200'],
            'image_order.*' => ['string', 'max:1000'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'images.required' => 'Hãy thêm ít nhất một ảnh cho dự án.',
            'dien_tich.numeric' => 'Diện tích phải là một số (m²).',
            'dien_tich.min' => 'Diện tích không được âm.',
        ];
    }

    /** @return list<\Illuminate\Http\UploadedFile> */
    private function files(Request $request, string $field): array
    {
        return array_values(array_filter((array) $request->file($field, [])));
    }

    /**
     * The gallery always sends `image_order_sent`; without it (older clients)
     * the current images are kept and new ones appended.
     *
     * @return list<string>|null
     */
    private function imageOrder(Request $request): ?array
    {
        if (! $request->boolean('image_order_sent')) {
            return null;
        }

        return array_values(array_map('strval', (array) $request->input('image_order', [])));
    }
}
