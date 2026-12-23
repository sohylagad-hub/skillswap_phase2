<?php
/* =====================================================================
 * SkillSwap - AJAX endpoint: requests list (XML)
 * ---------------------------------------------------------------------
 * GET api/requests.php?box=received   (or box=sent)
 *
 * Answers with XML, which js/app.js parses with DOMParser and renders into
 * the request cards on requests.php. This is the XML half of the
 * "XML or JSON based AJAX" requirement.
 *
 * Answer shape:
 * <requests box="received" received-count="1" sent-count="0" pending-count="1">
 *   <request id="1" status="pending" created-at="20 Dec 2026"
 *            other-id="2" other-name="Ahmed Hassan" other-major="Computer Engineering"
 *            offered-skill="C++" requested-skill="Photoshop">
 *     <message>Hi Sara! ...</message>
 *   </request>
 * </requests>
 *
 * The document is built with DOMDocument, so every value is escaped
 * correctly even when a student types < or & in a message.
 * ===================================================================== */

require_once __DIR__ . '/../includes/data.php';

$me = current_user();
if ($me === null) {
    header('Content-Type: application/xml; charset=utf-8');
    http_response_code(401);
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<error>Your session has ended. Please log in again.</error>';
    exit;
}

$box = ((string) ($_GET['box'] ?? 'received')) === 'sent' ? 'sent' : 'received';
$rows = requests_for((int) $me['id'], $box);
$counts = request_counts((int) $me['id']);

$document = new DOMDocument('1.0', 'UTF-8');
$document->formatOutput = true;

$root = $document->createElement('requests');
$root->setAttribute('box', $box);
$root->setAttribute('received-count', (string) $counts['received']);
$root->setAttribute('sent-count', (string) $counts['sent']);
$root->setAttribute('pending-count', (string) pending_count((int) $me['id']));
$document->appendChild($root);

foreach ($rows as $row) {
    $node = $document->createElement('request');
    $node->setAttribute('id', (string) $row['id']);
    $node->setAttribute('status', (string) $row['status']);
    $node->setAttribute('created-at', format_date((string) $row['created_at']));
    $node->setAttribute('other-id', (string) $row['from_id'] === (string) $me['id'] ? (string) $row['to_id'] : (string) $row['from_id']);
    $node->setAttribute('other-name', (string) $row['other_name']);
    $node->setAttribute('other-major', (string) $row['other_major']);
    $node->setAttribute('offered-skill', (string) $row['offered_skill']);
    $node->setAttribute('requested-skill', (string) $row['requested_skill']);

    if ((string) $row['message'] !== '') {
        $message = $document->createElement('message');
        $message->appendChild($document->createTextNode((string) $row['message']));
        $node->appendChild($message);
    }

    $root->appendChild($node);
}

xml_out($document);
