@section('preview_url', route('client.projects.detail', $duAn->slug))

<x-admin.layouts.app title="Cập nhật Dự Án" breadcrumb="Admin › Dự Án › Chỉnh sửa">
    <div class="bg-white rounded-xl border border-gray-200 shadow-sm overflow-hidden mb-8">
        <div class="px-6 py-4 border-b border-gray-100 bg-gray-50 flex justify-between items-center">
            <h2 class="text-sm font-bold text-gray-800 uppercase tracking-wide">Cập nhật Dự Án: {{ $duAn->ten_du_an }}</h2>
            <span class="text-xs font-mono text-gray-500 bg-gray-200 px-2 py-1 rounded">Slug: {{ $duAn->slug }}</span>
        </div>
        <form method="POST" action="{{ route('admin.du-an.update', $duAn->du_an_id) }}" enctype="multipart/form-data" class="p-6">
            @csrf @method('PUT')
            @include('admin.content.du-an.partials.form', ['duAn' => $duAn, 'danhMucs' => $danhMucs])
        </form>
    </div>
</x-admin.layouts.app>
