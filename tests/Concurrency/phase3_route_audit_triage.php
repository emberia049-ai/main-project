<?php

/**
 * Phase 3 route audit triage (source-level only).
 *
 * Reads the 280-row route/writer manifest and records, per row, whether the
 * registered middleware performs an authentication/authorization gate and whether
 * a state-changing operation lacks such a gate (highest-risk bucket).
 *
 * This is middleware triage ONLY. It executes no route and proves no object
 * ownership, transaction safety or business behavior. HTTP verification stays NOT_RUN.
 */

$root = dirname(__DIR__, 2);
$manifest = $root.'/docs/audit/PHASE3_ROUTE_WRITER_MANIFEST_2026-12-03.csv';
$out = $root.'/docs/audit/PHASE3_ROUTE_AUDIT_TRIAGE_2026-12-04.csv';

$handle = fopen($manifest, 'r');
$header = fgetcsv($handle);
$rows = [];
while (($data = fgetcsv($handle)) !== false) {
    if (count($data) !== count($header)) { continue; }
    $rows[] = array_combine($header, $data);
}
fclose($handle);

$gateTokens = ['Authenticate', 'IsAdmin', 'IsSeller', 'IsCustomer', 'IsDeliveryMan', 'IsStaff',
    'PermissionMiddleware', 'seller', 'deliveryman', 'auth:', 'verified', 'BlockUnapprovedPaymentRoutes',
    'EnsureApiCartIdentity', 'PreventBackHistory'];

$isGated = static function (string $middleware) use ($gateTokens): bool {
    foreach ($gateTokens as $token) {
        if (stripos($middleware, $token) !== false) { return true; }
    }
    return false;
};

$summary = ['total' => count($rows), 'not_run' => 0, 'not_run_gated' => 0, 'not_run_ungated' => 0, 'not_run_ungated_state_changing' => 0];
$flagged = [];
$triage = [['method', 'uri', 'name', 'operation', 'source_trace_status', 'verification', 'auth_gate_present', 'risk_flag', 'note']];

foreach ($rows as $row) {
    $gate = $isGated((string) ($row['middleware'] ?? ''));
    $stateChanging = stripos((string) ($row['operation'] ?? ''), 'STATE') !== false || stripos((string) ($row['operation'] ?? ''), 'WRITE') !== false || stripos((string) ($row['operation'] ?? ''), 'MUTAT') !== false;
    $risk = 'NORMAL';
    if (($row['verification'] ?? '') === 'NOT_RUN') {
        $summary['not_run']++;
        if ($gate) { $summary['not_run_gated']++; $risk = 'GATED_HTTP_NOT_RUN'; }
        else {
            $summary['not_run_ungated']++;
            if ($stateChanging) {
                $summary['not_run_ungated_state_changing']++;
                $risk = 'HIGH_UNGATED_STATE_CHANGE';
                $flagged[] = $row['method'].' '.$row['uri'];
            } else {
                $risk = 'REVIEW_UNGATED';
            }
        }
    }
    $triage[] = [$row['method'], $row['uri'], $row['name'], $row['operation'], $row['source_trace_status'],
        $row['verification'], $gate ? 'yes' : 'no', $risk, 'Middleware triage only; authenticated HTTP behavior NOT_RUN.'];
}

$fh = fopen($out, 'w');
foreach ($triage as $line) { fputcsv($fh, $line); }
fclose($fh);

$summary['high_risk_ungated_state_change_routes'] = $flagged;
$summary['report'] = 'docs/audit/PHASE3_ROUTE_AUDIT_TRIAGE_2026-12-04.csv';
echo json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n";
