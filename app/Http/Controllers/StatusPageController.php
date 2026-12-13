<?php

namespace App\Http\Controllers;

use App\Models\StatusPage;
use App\Services\StatusPageData;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class StatusPageController extends Controller
{
    public function show(StatusPage $statusPage, StatusPageData $data): View
    {
        abort_unless($statusPage->is_published, 404);

        return view('status-page', [
            'page' => $data->build($statusPage),
            'slug' => $statusPage->slug,
        ]);
    }

    public function json(StatusPage $statusPage, StatusPageData $data): JsonResponse
    {
        abort_unless($statusPage->is_published, 404);

        return response()->json($data->build($statusPage));
    }
}
