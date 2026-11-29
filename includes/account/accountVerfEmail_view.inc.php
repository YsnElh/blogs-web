<?php

declare(strict_types=1);

$token = $_GET['uuid'] ?? '';
if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/i', $token)) {
    echo '<h2>This verification link is invalid.</h2>';
    die();
}

require_once './includes/dbh.inc.php';
require_once 'account_modal.inc.php';
require_once 'account_contr.inc.php';

$verificationUser = find_verification_user($pdo, $token);
if (!$verificationUser || empty($verificationUser['verification_sent_at'])) {
    echo '<h2>This verification link is invalid or has expired.</h2>';
    die();
}

if (time() > strtotime($verificationUser['verification_sent_at']) + (24 * 3600)) {
    echo '<h2>Link Expired!!</h2>';
    closeWindow();
    die();
}

if (!empty($verificationUser['email_verified_at'])) {
    echo '<h2>This email address is already verified.</h2>';
    closeWindow();
    die();
}

if (isset($_SESSION['user_id']) && (int) $_SESSION['user_id'] === (int) $verificationUser['id']) {
    $_SESSION['email_verified_at'] = verify_email($pdo, (string) $verificationUser['id']);
} else {
    verify_email($pdo, (string) $verificationUser['id']);
}
echo '<h2>Email Verified</h2>';
closeWindow();
die();

echo '<h1 class="display-3">Email Verification in process...</h1>';
echo '<img src="./img/loading.gif" width="200px" alt="">';

echo '';

function closeWindow()
{
    echo '<p>You can close this tab or <a href="/">return to the blog</a>.</p>';
}

$pdo = null;
$stmt = null;
die();
