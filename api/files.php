<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/files.php';
require_once dirname(__DIR__) . '/includes/fm_session.php';

ab_session_start();
if (!ab_customer_logged_in() || !($customer = ab_customer())) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => 'Sign in required', 'expired' => true]);
    exit;
}

$cid = (int) $customer['id'];
$method = $_SERVER['REQUEST_METHOD'];

/**
 * Resolve service_id from expiring token (preferred) or legacy service_id + ownership.
 * @return array{ok:bool,service_id?:int,seconds_left?:int,error?:string,expired?:bool}
 */
function ab_files_auth_request(array $src, int $cid): array
{
    $token = (string) ($src['t'] ?? $src['token'] ?? '');
    if ($token !== '') {
        $v = ab_fm_validate_token($token, true);
        if (empty($v['ok'])) {
            return [
                'ok' => false,
                'error' => $v['error'] ?? 'File manager session expired',
                'expired' => true,
            ];
        }
        if ((int) $v['customer_id'] !== $cid) {
            return ['ok' => false, 'error' => 'Forbidden', 'expired' => true];
        }
        // service_id in request must match token (if provided)
        $reqSid = (int) ($src['service_id'] ?? 0);
        if ($reqSid > 0 && $reqSid !== (int) $v['service_id']) {
            return ['ok' => false, 'error' => 'Token does not match this project', 'expired' => true];
        }
        return [
            'ok' => true,
            'service_id' => (int) $v['service_id'],
            'seconds_left' => (int) ($v['seconds_left'] ?? 0),
        ];
    }

    // Legacy: service_id only (still ownership-checked) — discouraged for deep links
    $serviceId = (int) ($src['service_id'] ?? 0);
    if ($serviceId < 1) {
        return ['ok' => false, 'error' => 'Missing file manager token. Open Files from Hosting again.'];
    }
    $root = ab_files_service_root($serviceId, $cid);
    if (empty($root['ok'])) {
        return ['ok' => false, 'error' => $root['error'] ?? 'Forbidden'];
    }
    return ['ok' => true, 'service_id' => $serviceId, 'seconds_left' => null];
}

if ($method === 'GET') {
    $auth = ab_files_auth_request($_GET, $cid);
    if (empty($auth['ok'])) {
        http_response_code(!empty($auth['expired']) ? 401 : 422);
        echo json_encode($auth);
        exit;
    }
    $serviceId = (int) $auth['service_id'];
    $action = (string) ($_GET['action'] ?? 'list');
    $path = (string) ($_GET['path'] ?? '');

    if ($action === 'read') {
        $out = ab_files_read($serviceId, $cid, $path);
    } else {
        $out = ab_files_list($serviceId, $cid, $path);
    }
    if (isset($auth['seconds_left'])) {
        $out['seconds_left'] = $auth['seconds_left'];
    }
    echo json_encode($out);
    exit;
}

if ($method === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? $_SERVER['HTTP_CONTENT_TYPE'] ?? '';
    $isMultipart = str_contains($contentType, 'multipart/form-data');

    if ($isMultipart) {
        $auth = ab_files_auth_request($_POST, $cid);
        if (empty($auth['ok'])) {
            http_response_code(!empty($auth['expired']) ? 401 : 422);
            echo json_encode($auth);
            exit;
        }
        $serviceId = (int) $auth['service_id'];
        $path = (string) ($_POST['path'] ?? '');
        if (empty($_FILES['file'])) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => 'Missing file']);
            exit;
        }
        $f = $_FILES['file'];
        if (($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            echo json_encode(['ok' => false, 'error' => 'Upload error']);
            exit;
        }
        $bin = (string) file_get_contents((string) $f['tmp_name']);
        $name = (string) ($f['name'] ?? 'upload.bin');
        $out = ab_files_upload($serviceId, $cid, $path, $name, $bin);
        if (isset($auth['seconds_left'])) {
            $out['seconds_left'] = $auth['seconds_left'];
        }
        echo json_encode($out);
        exit;
    }

    $raw = json_decode(file_get_contents('php://input') ?: '{}', true);
    if (!is_array($raw)) {
        $raw = $_POST;
    }
    $auth = ab_files_auth_request($raw, $cid);
    if (empty($auth['ok'])) {
        http_response_code(!empty($auth['expired']) ? 401 : 422);
        echo json_encode($auth);
        exit;
    }
    $serviceId = (int) $auth['service_id'];
    $action = (string) ($raw['action'] ?? '');
    $path = (string) ($raw['path'] ?? '');

    $result = match ($action) {
        'write' => ab_files_write($serviceId, $cid, $path, (string) ($raw['content'] ?? ''), (string) ($raw['encoding'] ?? 'utf-8')),
        'mkdir' => ab_files_mkdir($serviceId, $cid, $path, (string) ($raw['name'] ?? '')),
        'create' => ab_files_create_file($serviceId, $cid, $path, (string) ($raw['name'] ?? '')),
        'delete' => ab_files_delete($serviceId, $cid, $path, !empty($raw['is_dir'])),
        default => ['ok' => false, 'error' => 'Unknown action'],
    };
    if (isset($auth['seconds_left'])) {
        $result['seconds_left'] = $auth['seconds_left'];
    }
    echo json_encode($result);
    exit;
}

http_response_code(405);
echo json_encode(['ok' => false, 'error' => 'Method not allowed']);
