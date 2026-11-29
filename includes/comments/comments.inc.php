<?php

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    require_once "../env.inc.php";
    $allowedOrigins = array(APP_URL, APP_URL);
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';

    if (in_array($origin, $allowedOrigins)) {
        header('Access-Control-Allow-Origin: ' . $origin);
    } else {
        header('HTTP/1.1 403 Forbidden');
        die();
    }

    require_once '../config_session.inc.php';
    require_once '../dbh.inc.php';
    require_once 'comments-modal.inc.php';
    require_once 'comments_contr.inc.php';

    $post_id = filter_input(INPUT_POST, 'post-id', FILTER_VALIDATE_INT);
    $comment_id = filter_input(INPUT_POST, 'comment-id', FILTER_VALIDATE_INT);
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../../login?error-cmnt");
        die();
    }

    if ($post_id && $comment_id) {
        try {
            delete_user_comment($pdo, $comment_id, (int) $_SESSION['user_id'], $post_id);
            header("Location: ../../singlepost?id=$post_id&del-cmnt-success=Comment Deleted");
            die();
        } catch (PDOException $e) {
            error_log('Comment deletion failed: ' . $e->getMessage());
            header('Location: ../../singlepost?id=' . $post_id . '&error-del-cmnt=something went wrong! Try again');
            die();
        }
    } else {
        header("Location: ../../singlepost?id=$post_id&error-del-cmnt=something went wrong!");
        die();
    }
} else {
    header("Location: ../../index");
    die();
}
