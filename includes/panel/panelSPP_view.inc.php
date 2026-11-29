<?php
require_once __DIR__ . '/../html_helpers.inc.php';

function formatDateTime($dt){
    if (!$dt) {
        return "Not Set";
    }
    $dateTime  = new DateTime($dt);
    return $dateTime->format('j F Y, g:i A');
}
//SPP: Single Pending Post
require_once "./includes/dbh.inc.php";
require_once 'panel_modal.inc.php';
require_once 'panel_contr.inc.php';

$id = $_GET['id'] ?? null;
if (!is_numeric($id) || empty($id)) {
    $pdo = null;
    $stmt = null;
    header("Location: ../../panel?manage-posts");
    die();
}

$post = [];
if ($id) {
    $post = get_single_pen_post($pdo,intval($id));
}
function print_single_pen_post(){
    global $post;
    if (count($post) > 0) {
        echo '<div>';
        foreach ($post as $p) {
            echo '<h2 class="tm-color-primary">' . escape_html($p['title']) . '</h2>';
            echo '<img src="./post_imgs/' . escape_html($p['post_img']) . '" class="val-post-img" alt="' . escape_html($p['title']) . ' post image">';
            echo '<p><b>Description: </b>' . escape_html($p['description']) . '</p>';
            echo '<p><b>Text: </b>' . nl2br(escape_html($p['text'])) . '</p>';
            echo '<p><b>Date Creation: </b>' . escape_html(formatDateTime($p['created_at'])) . '</p>';
            echo '<p><b>Last Update Date: </b>' . escape_html(formatDateTime($p['updated_at'])) . '</p>';
            echo '<p><b>User Name: </b>' . escape_html($p['user_name']) . '</p>';
            echo '<p><b>User Email: </b>' . escape_html($p['user_email']) . '</p>';
            echo '<form action="./includes/panel/panel.inc.php" method="POST">';
            echo '<input type="hidden" name="post-id" value="' . (int) $p['id'] . '">';
            echo '<input type="hidden" name="form-name" value="approve-post">';
            echo '<button class="btn btn-outline-info m-1">Approve</button>';
            echo '</form>';
            echo '<form action="./includes/panel/panel.inc.php" method="POST">';
            echo '<input type="hidden" name="post-id" value="' . (int) $p['id'] . '">';
            echo '<input type="hidden" name="form-name" value="del-post">';
            echo '<button class="btn btn-outline-danger m-1">Delete</button>';
            echo '</form>';
        }
        echo '</div>';

    }else{
        $pdo = null;
        $stmt = null;
        header("Location: ../../panel?manage-posts");
        die();
    }
}
