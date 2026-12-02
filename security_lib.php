<?php
/**
 * Shared authentication rate-limiting, admin authorization, and CSRF helpers.
 */

function security_client_ip(): string {
    $ip = trim((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'));
    return $ip !== '' ? substr($ip, 0, 45) : '0.0.0.0';
}

function security_csrf_token(string $key = 'csrf_token'): string {
    if (empty($_SESSION[$key]) || !is_string($_SESSION[$key])) {
        $_SESSION[$key] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$key];
}

function security_verify_csrf(string $key, $supplied): bool {
    return is_string($supplied)
        && $supplied !== ''
        && !empty($_SESSION[$key])
        && is_string($_SESSION[$key])
        && hash_equals($_SESSION[$key], $supplied);
}

function security_json_error(string $message, int $status = 400): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'error',
        'message' => $message,
        'msg' => $message,
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

function security_require_admin(mysqli $conn, bool $json = false, string $loginRedirect = '/admin/panel.php', string $forbiddenRedirect = ''): string {
    if (empty($_SESSION['user'])) {
        if ($json) {
            security_json_error('Bạn chưa đăng nhập.', 403);
        }
        header('Location: ' . $loginRedirect);
        exit;
    }
    $username = (string)$_SESSION['user'];
    $stmt = $conn->prepare('SELECT is_admin FROM account WHERE username = ? LIMIT 1');
    if (!$stmt) {
        if ($json) {
            security_json_error('Lỗi xác thực quản trị.', 500);
        }
        exit('Lỗi xác thực.');
    }
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$row) {
        unset($_SESSION['user'], $_SESSION['username'], $_SESSION['user_id'], $_SESSION['id'], $_SESSION['is_admin']);
        if ($json) {
            security_json_error('Phiên đăng nhập không hợp lệ.', 403);
        }
        header('Location: ' . $loginRedirect);
        exit;
    }
    if ((int)$row['is_admin'] !== 1) {
        if ($json) {
            security_json_error('Không có quyền!', 403);
        }
        if ($forbiddenRedirect !== '') {
            header('Location: ' . $forbiddenRedirect);
            exit;
        }
        http_response_code(403);
        exit('Không có quyền!');
    }
    return $username;
}

function security_require_admin_json_post(mysqli $conn, string $csrfKey): array {
    header('Content-Type: application/json; charset=utf-8');
    security_require_admin($conn, true);
    $data = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($data)) {
        security_json_error('Dữ liệu không hợp lệ.', 400);
    }
    $supplied = $data['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
    if (!security_verify_csrf($csrfKey, $supplied)) {
        security_json_error('Phiên làm việc không hợp lệ. Vui lòng tải lại trang.', 403);
    }
    return $data;
}

function security_rate_limit_ensure_table(mysqli $conn): void {
    static $ensured = false;
    if ($ensured) {
        return;
    }
    $conn->query(
        'CREATE TABLE IF NOT EXISTS auth_rate_limits ('
        . 'bucket VARCHAR(128) NOT NULL PRIMARY KEY,'
        . 'hits INT UNSIGNED NOT NULL DEFAULT 0,'
        . 'window_start INT UNSIGNED NOT NULL,'
        . 'blocked_until INT UNSIGNED NOT NULL DEFAULT 0'
        . ') ENGINE=InnoDB DEFAULT CHARSET=utf8mb4'
    );
    $ensured = true;
}

function security_rate_limit_blocked_seconds(mysqli $conn, string $bucket): int {
    try {
        security_rate_limit_ensure_table($conn);
        $stmt = $conn->prepare('SELECT blocked_until FROM auth_rate_limits WHERE bucket = ? LIMIT 1');
        if (!$stmt) {
            return 0;
        }
        $stmt->bind_param('s', $bucket);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        $now = time();
        $until = (int)($row['blocked_until'] ?? 0);
        return $until > $now ? ($until - $now) : 0;
    } catch (Throwable $e) {
        error_log('Rate limit read error: ' . $e->getMessage());
        return 0;
    }
}

function security_rate_limit_hit(mysqli $conn, string $bucket, int $maxHits, int $windowSec, int $blockSec): int {
    try {
        security_rate_limit_ensure_table($conn);
        $now = time();
        $hits = 1;
        $windowStart = $now;
        $blockedUntil = 0;

        $stmt = $conn->prepare('SELECT hits, window_start, blocked_until FROM auth_rate_limits WHERE bucket = ? LIMIT 1');
        if ($stmt) {
            $stmt->bind_param('s', $bucket);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($row) {
                $existingUntil = (int)$row['blocked_until'];
                if ($existingUntil > $now) {
                    return $existingUntil - $now;
                }
                if ((int)$row['window_start'] + $windowSec > $now) {
                    $windowStart = (int)$row['window_start'];
                    $hits = (int)$row['hits'] + 1;
                }
            }
        }
        if ($hits >= $maxHits) {
            $blockedUntil = $now + $blockSec;
        }

        $up = $conn->prepare(
            'INSERT INTO auth_rate_limits (bucket, hits, window_start, blocked_until) VALUES (?, ?, ?, ?) '
            . 'ON DUPLICATE KEY UPDATE hits = VALUES(hits), window_start = VALUES(window_start), blocked_until = VALUES(blocked_until)'
        );
        if ($up) {
            $up->bind_param('siii', $bucket, $hits, $windowStart, $blockedUntil);
            $up->execute();
            $up->close();
        }
        if (random_int(1, 50) === 1) {
            $cutoff = $now - max($windowSec, 3600);
            $prune = $conn->prepare('DELETE FROM auth_rate_limits WHERE window_start < ? AND blocked_until < ?');
            if ($prune) {
                $prune->bind_param('ii', $cutoff, $now);
                $prune->execute();
                $prune->close();
            }
        }
        return $blockedUntil > $now ? ($blockedUntil - $now) : 0;
    } catch (Throwable $e) {
        error_log('Rate limit write error: ' . $e->getMessage());
        return 0;
    }
}

function security_rate_limit_clear(mysqli $conn, string $bucket): void {
    try {
        security_rate_limit_ensure_table($conn);
        $stmt = $conn->prepare('DELETE FROM auth_rate_limits WHERE bucket = ?');
        if ($stmt) {
            $stmt->bind_param('s', $bucket);
            $stmt->execute();
            $stmt->close();
        }
    } catch (Throwable $e) {
        error_log('Rate limit clear error: ' . $e->getMessage());
    }
}
