<?php
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    header('Content-Type: application/json; charset=utf-8');
    require_once "../env.inc.php";
    $allowedOrigins = array(APP_URL, APP_URL);
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    if (in_array($origin, $allowedOrigins)) {
        header('Access-Control-Allow-Origin: ' . $origin);
    } else {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Request origin was rejected.']);
        exit;
    }

    require_once '../config_session.inc.php';

    if (!isset($_SESSION['user_id'], $_SESSION['user_email'], $_SESSION['remember_token'], $_SESSION['user_name'])) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Please sign in again.']);
        exit;
    }

    $email = (string) $_SESSION['user_email'];
    $token = (string) $_SESSION['remember_token'];
    $user_id = (string) $_SESSION['user_id'];
    $name = (string) $_SESSION['user_name'];

    try {

        require_once '../dbh.inc.php';
        require_once 'account_modal.inc.php';
        require_once 'account_contr.inc.php';

        if (is_inputs_invalid($email, $token, $user_id, $name)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Could not process this request.']);
            exit;
        }

        $lastSent = get_verf_sent($pdo, $user_id);
        if ($lastSent && time() < strtotime($lastSent) + 60) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Please wait a minute before requesting another email.']);
            exit;
        }

        require_once "../glob_funcs.inc.php";
        $verificationLink = APP_URL . "/verify-email?uuid=" . rawurlencode($token);
        $msg = sendVerificationEmail($email, $verificationLink, strtoupper($name));
        if ($msg === 'Email sent successfully') {
            update_sent_vef_at($pdo, $user_id);
            echo json_encode(['success' => true, 'message' => 'Verification email sent.']);
        } else {
            http_response_code(502);
            echo json_encode(['success' => false, 'message' => 'The verification email could not be sent. Please try again later.']);
        }
    } catch (PDOException $e) {
        error_log('Email verification request failed: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'A server error prevented the email from being sent.']);
    }
} else {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
}
