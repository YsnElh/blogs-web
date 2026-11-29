<?php

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header('Content-Type: application/json; charset=utf-8');
    require_once "../../env.inc.php";
    $allowedOrigins = array(APP_URL, APP_URL);
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    if (in_array($origin, $allowedOrigins)) {
        header('Access-Control-Allow-Origin: ' . $origin);
    } else {
        header('HTTP/1.1 403 Forbidden');
        echo json_encode(['error' => 'Forbidden - Unauthorized origin']);
        die();
    }

    $post_id = $_POST['post_id'] ?? null;
    $isarchived = $_POST['isarchived'] ?? null;
    if (!is_string($post_id) || !ctype_digit($post_id) || (int) $post_id < 1
        || !is_string($isarchived) || !in_array($isarchived, ['0', '1'], true)
    ) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid or missing parameters']);
        die();
    }

    require_once "../../dbh.inc.php";
    require_once '../../config_session.inc.php';

    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        die();
    }

    $user_id = $_SESSION['user_id'];
    require_once '../account_contr.inc.php';

    try {
        $result = update_isarchived($pdo, (int) $post_id, (int) $isarchived, (int) $user_id);
        echo json_encode($result);
    } catch (Exception $e) {
        error_log('Archive status update failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Could not update the post status.']);
    }
} else {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    die();
}
