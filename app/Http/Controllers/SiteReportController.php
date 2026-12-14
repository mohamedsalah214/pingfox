<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Sites\SiteReportRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/sites/report — your sites push numbers and events here.
 * Authenticated with the site's own token (Authorization: Bearer pfs_...).
 *
 * Body: any JSON object. Numbers under "metrics" (or at the top level),
 * events under "events". Nothing has a fixed name: Pingfox learns each
 * metric the first time it sees it.
 */
class SiteReportController extends Controller
{
    public const MAX_BYTES = 256 * 1024;

    public function __invoke(Request $request, SiteReportRecorder $recorder): JsonResponse
    {
        $token = $request->bearerToken();
        $site = $token ? Site::findByToken($token) : null;

        if (! $site) {
            return response()->json(['ok' => false, 'error' => 'Invalid site token.'], 401);
        }

        if (! $site->is_active) {
            return response()->json(['ok' => true, 'paused' => true]);
        }

        if (strlen($request->getContent()) > self::MAX_BYTES) {
            return response()->json(['ok' => false, 'error' => 'Report too large (256 KB max).'], 413);
        }

        $payload = $request->json()->all();

        if ($payload === [] && $request->request->count() > 0) {
            $payload = $request->request->all(); // form posts work too
        }

        if ($payload === [] || array_is_list($payload)) {
            return response()->json(['ok' => false, 'error' => 'Send a JSON object, e.g. {"metrics": {"orders": 5}}.'], 422);
        }

        $stored = $recorder->record($site, $payload);

        return response()->json(['ok' => true] + $stored);
    }
}
