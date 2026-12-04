<?php

/**
 * Phase 3 route audit — source-level pass.
 *
 * For each row in the route/writer manifest this resolves the route controller
 * method and records whether the source enforces authorization and transaction
 * boundaries: an authentication/authorization middleware gate, in-controller
 * abort_unless/abort/auth checks, a Gate/ can()/authorize call, ownership scoping,
 * and a DB transaction. It writes a per-route verdict.
 *
 * This inspects source only. It executes no route and proves no object ownership at
 * runtime; authenticated HTTP behavior remains NOT_RUN.
 */

$root = dirname(__DIR__, 2);
$manifest = $root.'/docs/audit/PHASE3_ROUTE_WRITER_MANIFEST_2026-12-03.csv';
$out = $root.'/docs/audit/PHASE3_ROUTE_AUDIT_SOURCE_2026-12-04.csv';

$handle = fopen($manifest, 'r');
$header = fgetcsv($handle);
$rows = [];
while (($data = fgetcsv($handle)) !== false) {
    if (count($data) !== count($header)) { continue; }
    $rows[] = array_combine($header, $data);
}
fclose($handle);

$gateTokens = ['Authenticate', 'IsAdmin', 'IsSeller', 'IsCustomer', 'IsDeliveryMan', 'IsStaff',
    'PermissionMiddleware', 'auth:', 'verified', 'BlockUnapprovedPaymentRoutes', 'EnsureApiCartIdentity'];

$isGated = static function (string $middleware) use ($gateTokens): bool {
    foreach ($gateTokens as $token) {
        if (stripos($middleware, $token) !== false) { return true; }
    }
    return false;
};

$methodBody = static function (string $action) use ($root): ?string {
    if (!str_contains($action, '@')) { return null; }
    [$class, $method] = explode('@', $action, 2);
    $relative = 'app/'.str_replace('\\', '/', preg_replace('/^App\\\\/', '', $class)).'.php';
    $path = $root.'/'.$relative;
    if (!is_file($path)) { return null; }
    $source = file_get_contents($path);
    if (!preg_match('/function\s+'.preg_quote($method, '/').'\s*\(/', $source, $start)) { return null; }
    $from = $start[0] !== '' ? strpos($source, $start[0]) : false;
    if ($from === false) { return null; }
    $rest = substr($source, $from);
    if (preg_match('/\n\s{4}(?:public|private|protected)\s+function\s+/', $rest, $end, PREG_OFFSET_CAPTURE, 1)) {
        $rest = substr($rest, 0, $end[0][1]);
    }

    return $rest;
};

$summary = ['total' => count($rows), 'sources_resolved' => 0, 'sources_missing' => 0];
$buckets = [];
$csv = [['method', 'uri', 'operation', 'gate', 'source_resolved', 'abort_checks', 'can_or_authorize', 'ownership_scope', 'transaction', 'verdict']];

foreach ($rows as $row) {
    $gate = $isGated((string) ($row['middleware'] ?? ''));
    $body = $methodBody((string) ($row['action'] ?? ''));
    $resolved = $body !== null;
    $resolved ? $summary['sources_resolved']++ : $summary['sources_missing']++;
    $body = $body ?? '';
    $hasAbort = (bool) preg_match('/abort(_unless|_if)?\s*\(/', $body);
    $hasCan = (bool) preg_match('/->can\(|authorize\(|Gate::|->hasPermissionTo\(|->hasRole\(/', $body);
    $hasOwnership = (bool) preg_match('/->user_id|user\(\)->id|auth\(\)->id|owned\(|restrictToSeller|->where\([\'"]seller_id/', $body);
    $hasTransaction = (bool) preg_match('/DB::transaction|->transaction\(/', $body);
    $stateChanging = stripos((string) ($row['operation'] ?? ''), 'STATE') !== false || stripos((string) ($row['operation'] ?? ''), 'WRITE') !== false || stripos((string) ($row['operation'] ?? ''), 'MUTAT') !== false;

    if ($gate && ($hasAbort || $hasCan || $hasOwnership)) {
        $verdict = 'GATED_AND_SCOPED';
    } elseif ($gate) {
        $verdict = 'GATED_MIDDLEWARE_ONLY';
    } elseif ($hasCan || $hasAbort || $hasOwnership) {
        $verdict = 'IN_CONTROLLER_AUTH';
    } elseif ($stateChanging) {
        $verdict = 'REVIEW_UNGUARDED_STATE_CHANGE';
    } else {
        $verdict = 'REVIEW';
    }
    $buckets[$verdict] = ($buckets[$verdict] ?? 0) + 1;

    $csv[] = [$row['method'], $row['uri'], $row['operation'], $gate ? 'yes' : 'no', $resolved ? 'yes' : 'no',
        $hasAbort ? 'yes' : 'no', $hasCan ? 'yes' : 'no', $hasOwnership ? 'yes' : 'no', $hasTransaction ? 'yes' : 'no', $verdict];
}

$fh = fopen($out, 'w');
foreach ($csv as $line) { fputcsv($fh, $line); }
fclose($fh);

$summary['verdicts'] = $buckets;
$summary['report'] = 'docs/audit/PHASE3_ROUTE_AUDIT_SOURCE_2026-12-04.csv';
$summary['note'] = 'Source inspection only; authenticated HTTP behavior NOT_RUN for every row.';
echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
