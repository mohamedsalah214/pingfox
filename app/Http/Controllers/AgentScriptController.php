<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/**
 * Serves the agent scripts so servers can install them with one command.
 * They contain no secrets: the token is passed at install time.
 */
class AgentScriptController extends Controller
{
    public function linux(): Response
    {
        return $this->script('pingfox-agent.sh', 'text/x-shellscript; charset=utf-8');
    }

    public function windows(): Response
    {
        return $this->script('pingfox-agent.ps1', 'text/plain; charset=utf-8');
    }

    protected function script(string $file, string $type): Response
    {
        return response(file_get_contents(resource_path("agent/{$file}")), 200, [
            'Content-Type' => $type,
            'Cache-Control' => 'no-cache',
        ]);
    }
}
