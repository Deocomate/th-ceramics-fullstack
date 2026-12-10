<?php

namespace App\Domains\Content\Http\Admin;

use App\Domains\Content\Http\Requests\OrderingProcessPageRequest;
use App\Domains\Content\Infrastructure\Services\OrderingProcessConfigService;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class OrderingProcessPageController extends Controller
{
    public function __construct(private readonly OrderingProcessConfigService $service) {}

    public function edit(): View
    {
        $orderingProcess = $this->service->getFirstRecord();

        return view('admin.content.pages.ordering-process.edit', compact('orderingProcess'));
    }

    public function update(OrderingProcessPageRequest $request): RedirectResponse
    {
        $this->service->update($request->validated());

        return back()->with('success', 'Cập nhật trang Quy trình đặt hàng thành công.');
    }
}
