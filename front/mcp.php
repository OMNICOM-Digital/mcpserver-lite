<?php

/**
 * MCP endpoint: POST https://<glpi-url>/plugins/mcpserverlite/front/mcp.php
 *
 * Stateless JSON-RPC 2.0 over HTTP: one request in, one response out
 * ("Streamable HTTP" MCP transport, no SSE streaming in this skeleton).
 *
 * Deliberately does not use GLPI's normal Html::header() page bootstrap |
 * this behaves like a clean API endpoint, not an HTML page. Auth is done
 * entirely via OAuthTokenAuth against the Authorization header (OAuth is
 * the only supported auth path).
 *
 * Read-only by construction: ToolRegistry contains no write tool, and no
 * tool creates, updates or deletes GLPI data. (Since 1.1.1 the only write is
 * hook.php removing a deactivated user's OAuth tokens, on an administrator's
 * own change in GLPI.)
 */

use GlpiPlugin\Mcpserverlite\FullVersion;
use GlpiPlugin\Mcpserverlite\OAuthTokenAuth;
use GlpiPlugin\Mcpserverlite\ToolRegistry;
use GlpiPlugin\Mcpserverlite\Tools\TicketTools;

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    // We don't support the optional GET-based SSE stream some Streamable
    // HTTP clients probe for | 405 is the spec-correct way to say "POST
    // only", distinct from a malformed-JSON-RPC-body error.
    header('Allow: POST');
    http_response_code(405);
    exit;
}

function mcp_error_response($id, int $code, string $message, string $authError = ''): void
{
    if ($code === 401) {
        global $CFG_GLPI;
        // 1.1.1: a token that is valid for an account
        // that may no longer sign in gets RFC 6750's invalid_token with one
        // fixed description (the reason itself is not disclosed).
        header('WWW-Authenticate: Bearer resource_metadata="' . $CFG_GLPI['url_base']
            . '/plugins/mcpserverlite/front/oauth-protected-resource.php"'
            . ($authError !== '' ? ', error="invalid_token", error_description="' . $authError . '"' : ''));
    }
    http_response_code($code >= 400 && $code < 600 ? $code : 500);
    echo json_encode([
        'jsonrpc' => '2.0',
        'id'      => $id,
        'error'   => ['code' => $code, 'message' => $message],
    ]);
    exit;
}

/**
 * 1.1.2. Text of a handler's exception for the client.
 * GLPI throws database errors as RuntimeException with the whole SQL statement
 * in the message (DBmysql::doQuery(), 11.0/bugfixes); those are logged in
 * files/_log/mcpserverlite.log and replaced.
 */
function mcp_public_message(Throwable $e, string $toolName): string
{
    if (!str_starts_with($e->getMessage(), 'MySQL ')) {
        return $e->getMessage();
    }
    Toolbox::logInFile(
        'mcpserverlite',
        sprintf("Database error in tool %s: %s (%s:%d)\n", $toolName, $e->getMessage(), $e->getFile(), $e->getLine()),
        true
    );
    return "database error while running $toolName; details are in the plugin log";
}

$raw = file_get_contents('php://input');
$req = json_decode($raw, true);

// 1.1.2: a non-string method is an invalid request,
// not a TypeError (HTTP 500) in str_starts_with() below.
if (!is_array($req) || !isset($req['method']) || !is_string($req['method'])) {
    mcp_error_response($req['id'] ?? null, 400, 'invalid_json_rpc_request');
}

$id     = $req['id'] ?? null;
$method = $req['method'];
$params = $req['params'] ?? [];

// JSON-RPC notifications (no response expected/allowed) | most importantly
// "notifications/initialized", which MCP clients send right after a
// successful initialize handshake. Answering these with a JSON-RPC error
// (our old default: branch did) can make a client treat the connection as
// broken and never proceed to call tools/list.
if (str_starts_with($method, 'notifications/')) {
    http_response_code(202);
    exit;
}

// OAuth is the only auth path | the incoming bearer must be a real GLPI
// OAuth access token, resolved to whichever GLPI user actually
// authenticated (works for any number of people, no admin pre-mapping).
try {
    OAuthTokenAuth::authenticate();
} catch (Exception $oauthException) {
    if ($oauthException->getMessage() === 'oauth_user_not_allowed') {
        mcp_error_response(
            $id,
            401,
            'oauth_user_not_allowed: the GLPI account cannot sign in. Contact your GLPI administrator.',
            'The GLPI account cannot sign in. Contact your GLPI administrator.'
        );
    }
    mcp_error_response($id, 401, 'authentication_failed');
}

try {
    switch ($method) {
        case 'initialize':
            $result = [
                'protocolVersion' => $params['protocolVersion'] ?? '2025-06-18',
                'serverInfo'      => ['name' => 'glpi-mcp-lite', 'version' => PLUGIN_MCPSERVERLITE_VERSION],
                'capabilities'    => ['tools' => new stdClass()],
                'instructions'    => FullVersion::instructions(),
            ];
            break;

        case 'tools/list':
            $result = ['tools' => ToolRegistry::toMcpList()];
            break;

        case 'tools/call':
            $toolName = $params['name'] ?? '';
            $toolArgs = $params['arguments'] ?? [];
            $tool     = ToolRegistry::get($toolName);

            if ($tool === null) {
                mcp_error_response($id, 404, "unknown_tool: $toolName");
            }

            // Interface check: Standard (central) vs Self-Service (helpdesk)
            // tool visibility. Re-checked here, not just at tools/list time,
            // since nothing stops a client from calling a tool name it never
            // fetched from tools/list.
            if (!ToolRegistry::isAllowedForInterface($toolName)) {
                mcp_error_response($id, 403, "tool_not_available_for_interface: $toolName");
            }

            if (!is_array($toolArgs)) {
                $toolArgs = [];
            }

            $callResult = call_user_func($tool['handler'], $toolArgs);

            $result = [
                'content' => [
                    ['type' => 'text', 'text' => json_encode($callResult)],
                ],
                'isError' => false,
            ];
            // 1.3.1: a ticket with attachments gets a second text block, the
            // notice that Lite cannot read them (see FullVersion).
            if (in_array($toolName, TicketTools::ATTACHMENT_NOTICE_TOOLS, true)) {
                $notice = TicketTools::attachmentNoticeFor((int) ($toolArgs['id'] ?? $toolArgs['ticket_id'] ?? 0));
                if ($notice !== null) {
                    $result['content'][] = ['type' => 'text', 'text' => $notice];
                }
            }
            break;

        default:
            mcp_error_response($id, 400, "unsupported_method: $method");
    }
} catch (Exception $e) {
    // Tool-level failure: surface it as an MCP tool error, not a transport
    // error, so the AI model sees the message and can react/retry.
    echo json_encode([
        'jsonrpc' => '2.0',
        'id'      => $id,
        'result'  => [
            'content' => [[
                'type' => 'text',
                'text' => mcp_public_message($e, is_string($toolName ?? null) ? $toolName : ''),
            ]],
            'isError' => true,
        ],
    ]);
    exit;
} catch (Throwable $e) {
    // PHP \Error subclasses (TypeError, ValueError, ...) are not
    // \Exceptions, so a handler hitting one used to escape this file as an
    // uncaught fatal | the client saw a raw HTTP 500 / "server isn't
    // responding" instead of an MCP tool error.
    // The detail stays server-side (no internals to the caller); the
    // caller gets a clean tool error naming the tool. Details go to
    // files/_log/mcpserverlite.log, forced because it is always an unexpected fault.
    Toolbox::logInFile(
        'mcpserverlite',
        sprintf(
            "Unhandled %s in tool %s: %s (%s:%d)\n",
            get_class($e),
            $toolName ?? '(none)',
            $e->getMessage(),
            $e->getFile(),
            $e->getLine()
        ),
        true
    );
    echo json_encode([
        'jsonrpc' => '2.0',
        'id'      => $id,
        'result'  => [
            'content' => [[
                'type' => 'text',
                'text' => 'internal error while running ' . ($toolName ?? 'the tool')
                    . '; check the arguments and the plugin log',
            ]],
            'isError' => true,
        ],
    ]);
    exit;
}

echo json_encode([
    'jsonrpc' => '2.0',
    'id'      => $id,
    'result'  => $result,
]);
