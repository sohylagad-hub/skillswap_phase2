<?php
/* =====================================================================
 * SkillSwap - AJAX endpoint: answer a request (JSON)
 * ---------------------------------------------------------------------
 * POST api/respond.php
 * body: { "request_id": 3, "decision": "accepted" }
 *
 * Accept and Reject on requests.php call this, then reload the XML list.
 * Only the receiver of the request can answer it, and only while it is
 * still pending; both rules are checked here, not in the browser.
 * ===================================================================== */

require_once __DIR__ . '/../includes/data.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_out(['ok' => false, 'error' => 'Please send this action with POST.'], 405);
}

$me = current_user();
if ($me === null) {
    json_out(['ok' => false, 'error' => 'Your session has ended. Please log in again.'], 401);
}

$body = read_json_body();
$requestId = (int) ($body['request_id'] ?? 0);
$decision = (string) ($body['decision'] ?? '');

if ($requestId <= 0) {
    json_out(['ok' => false, 'error' => 'Request not found.'], 422);
}

$result = respond_request($requestId, (int) $me['id'], $decision);

if (!$result['ok']) {
    json_out(['ok' => false, 'error' => $result['error']], 422);
}

json_out([
    'ok'      => true,
    'status'  => $result['status'],
    'pending' => pending_count((int) $me['id']),
]);
