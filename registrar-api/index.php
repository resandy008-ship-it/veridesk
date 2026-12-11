<?php
/*
 * University Registrar API (DEMO). A small, separate service that VeriDesk calls over HTTP.
 * All data is fictional. It has real failure modes on purpose: not found, wrong key, outage, slow answers.
 *
 *   GET  /health
 *   GET  /records/{country}/{number}         exact lookup
 *   GET  /search?country=IN&name=...          candidates by name (for misread numbers)
 *   GET  /outage                              current outage state
 *   POST /outage   {"on": true|false, "minutes": 5}   turn the simulated outage on (it ends by itself) or off
 * Every call needs the header  X-Api-Key: <REGISTRAR_API_KEY>
 */

const STATE_FILE = __DIR__.'/storage/state.json';

function respond(int $code, array $body): never
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

function state(): array
{
    return is_file(STATE_FILE) ? (json_decode(file_get_contents(STATE_FILE), true) ?: []) : [];
}

function outageUntil(): int
{
    $until = (int) (state()['until'] ?? 0);

    return $until > time() ? $until : 0;
}

function normalize(string $s): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $s));
}

$path = '/'.trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$method = $_SERVER['REQUEST_METHOD'];

if ($path === '/' || $path === '/health') {
    respond(200, ['service' => 'University Registrar API (demo, fictional data)', 'ok' => true]);
}

$key = getenv('REGISTRAR_API_KEY') ?: 'demo-registrar-key';
if (! hash_equals($key, $_SERVER['HTTP_X_API_KEY'] ?? '')) {
    respond(401, ['error' => 'invalid_api_key']);
}

if ($path === '/outage') {
    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?: [];
        $minutes = max(1, min(30, (int) ($input['minutes'] ?? 5)));
        file_put_contents(STATE_FILE, json_encode(['until' => ($input['on'] ?? false) ? time() + $minutes * 60 : 0]));
    }
    $until = outageUntil();
    respond(200, ['outage' => $until > 0, 'until' => $until ?: null]);
}

if (outageUntil()) {
    respond(503, ['error' => 'registry_unavailable', 'message' => 'The registrar database is down for maintenance. Try again later.']);
}

usleep(random_int(150, 450) * 1000); // a real registry is never instant

$records = json_decode(file_get_contents(__DIR__.'/data/records.json'), true)['records'];

if ($method === 'GET' && preg_match('#^/records/([A-Za-z]{2})/(.+)$#', $path, $m)) {
    foreach ($records as $r) {
        if ($r['country'] === strtoupper($m[1]) && normalize($r['number']) === normalize(urldecode($m[2]))) {
            respond(200, ['record' => $r]);
        }
    }
    respond(404, ['error' => 'record_not_found', 'message' => 'No graduate with this number in the registry.']);
}

if ($method === 'GET' && $path === '/search') {
    $country = strtoupper($_GET['country'] ?? '');
    $name = strtolower(trim($_GET['name'] ?? ''));
    if (strlen($name) < 3) {
        respond(422, ['error' => 'name_too_short']);
    }
    $hits = [];
    foreach ($records as $r) {
        if ($country && $r['country'] !== $country) {
            continue;
        }
        similar_text($name, strtolower($r['full_name']), $pct);
        if ($pct >= 70) {
            $hits[] = ['number' => $r['number'], 'full_name' => $r['full_name'], 'institution' => $r['institution'], 'graduation_year' => $r['graduation_year'], 'similarity' => round($pct)];
        }
    }
    usort($hits, fn ($a, $b) => $b['similarity'] <=> $a['similarity']);
    respond(200, ['candidates' => array_slice($hits, 0, 5)]);
}

respond(404, ['error' => 'unknown_endpoint']);
