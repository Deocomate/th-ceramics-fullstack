<?php

namespace App\Domains\Content\Http\Client;

use App\Domains\Content\Infrastructure\Services\OrderingProcessConfigService;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class OrderingProcessController extends Controller
{
    public function __construct(private readonly OrderingProcessConfigService $service) {}

    public function index(): View
    {
        $orderingProcess = $this->service->getFirstRecord();

        return view('clients.content.dich-vu-khach-hang.quy-trinh-dat-hang', [
            'intro' => $orderingProcess->intro,
            'steps' => $orderingProcess->steps ?? [],
        ]);
    }
}
