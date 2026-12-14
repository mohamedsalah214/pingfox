<?php

namespace App\Http\Controllers;

use App\Models\Server;
use App\Servers\ServerReportRecorder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * POST /api/agent/report — called by the Pingfox agent every 30 seconds.
 * Authenticated with the server's own token (Authorization: Bearer ...).
 */
class AgentReportController extends Controller
{
    public function __invoke(Request $request, ServerReportRecorder $recorder): JsonResponse
    {
        $token = $request->bearerToken();
        $server = $token ? Server::findByToken($token) : null;

        if (! $server) {
            return response()->json(['ok' => false, 'error' => 'Invalid agent token.'], 401);
        }

        if (! $server->is_active) {
            return response()->json(['ok' => true, 'paused' => true]);
        }

        $validator = Validator::make($request->all(), [
            'hostname' => ['nullable', 'string', 'max:255'],
            'os' => ['nullable', 'string', 'max:255'],
            'kernel' => ['nullable', 'string', 'max:255'],
            'arch' => ['nullable', 'string', 'max:50'],
            'agent' => ['nullable', 'string', 'max:100'],
            'uptime' => ['nullable', 'numeric', 'min:0'],
            'cpu' => ['required', 'array'],
            'cpu.percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'cpu.cores' => ['nullable', 'integer', 'min:1', 'max:4096'],
            'cpu.model' => ['nullable', 'string', 'max:255'],
            'cpu.load' => ['nullable', 'array', 'max:3'],
            'cpu.load.*' => ['nullable', 'numeric', 'min:0'],
            'memory' => ['required', 'array'],
            'memory.total' => ['required', 'numeric', 'min:1'],
            'memory.used' => ['required', 'numeric', 'min:0'],
            'memory.swap_total' => ['nullable', 'numeric', 'min:0'],
            'memory.swap_used' => ['nullable', 'numeric', 'min:0'],
            'disks' => ['nullable', 'array', 'max:50'],
            'disks.*.mount' => ['required', 'string', 'max:255'],
            'disks.*.total' => ['required', 'numeric', 'min:0'],
            'disks.*.used' => ['required', 'numeric', 'min:0'],
            'network' => ['nullable', 'array'],
            'network.rx_bytes' => ['nullable', 'numeric', 'min:0'],
            'network.tx_bytes' => ['nullable', 'numeric', 'min:0'],
            'processes' => ['nullable', 'array', 'max:20'],
            'processes.*.name' => ['required', 'string', 'max:255'],
            'processes.*.cpu' => ['nullable', 'numeric', 'min:0'],
            'processes.*.mem' => ['nullable', 'numeric', 'min:0'],
        ]);

        if ($validator->fails()) {
            return response()->json(['ok' => false, 'errors' => $validator->errors()], 422);
        }

        $recorder->record($server, $validator->validated());

        return response()->json(['ok' => true, 'interval' => (int) config('pingfox.servers.report_interval', 30)]);
    }
}
