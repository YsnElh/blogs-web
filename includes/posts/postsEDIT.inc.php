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

    require_once '../dbh.inc.php';
    require_once '../config_session.inc.php';
    $submittedToken = $_POST['token'] ?? '';
    if (!isset($_SESSION['user_id']) || !is_string($submittedToken)
        || empty($_SESSION['token'])
        || !hash_equals($_SESSION['token'], $submittedToken)
        || time() >= ($_SESSION['token-expire'] ?? 0)
    ) {
        http_response_code(403);
        die('Form expired. Please reload and try again.');
    }
    unset($_SESSION['token'], $_SESSION['token-expire']);
    require_once 'posts_modal.inc.php';
    require_once 'posts_contr.inc.php';

    $user_name = $_SESSION["user_name"] ?? '';
    $user_id = (int) $_SESSION['user_id'];
    $post_id = filter_input(INPUT_POST, 'post_id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
    $title = isset($_POST['title']) && is_string($_POST['title']) ? $_POST['title'] : '';
    $description = isset($_POST['description']) && is_string($_POST['description']) ? $_POST['description'] : '';
    $text = isset($_POST['text']) && is_string($_POST['text']) ? $_POST['text'] : '';
    $post_img = $_FILES['post-img'] ?? ['name' => '', 'tmp_name' => '', 'error' => UPLOAD_ERR_NO_FILE, 'size' => 0];
    $post_old_img = isset($_POST['post_old_img']) && is_string($_POST['post_old_img']) ? $_POST['post_old_img'] : '';

    $categs1 = array();
    $categs1 = $_POST['categs'] ?? [];
    $categs1 = is_array($categs1)
        ? array_values(array_filter($categs1, static fn($id) => is_scalar($id) && ctype_digit((string) $id)))
        : [];
    $categs2 = $_POST['new_categ_value'] ?? [];
    $categs2 = is_array($categs2)
        ? array_values(array_filter($categs2, static fn($name) => is_string($name)))
        : [];

    try {

        $errors = [];

        if (is_inputs_empty_EDIT($title, $description, $text)) {
            $errors["empty_inputs"] = "Fill in the required fields! Follow the instructions";
        }

        if (checkCategsNbr($categs1, $categs2)) {
            $errors["categs_error"] = "The categories are required! Follow the instructions";
        }
        if (checkCategs2Length($categs2)) {
            $errors["categs2_error"] = "Some new Categories are long";
        }

        if (is_id_notexist($pdo, $categs1)) {
            $errors["dev_tools_err"] = "Stop messing with the devtools!!";;
        }

        if (!empty($title)) {
            if (is_title_invalid($title)) {
                $errors["title_invalid"] = "Title is invalid!";
            }
        }

        if (!empty($description)) {
            if (is_description_invalid($description)) {
                $errors["description_invalid"] = "Description is invalid!";
            }
        }

        if (!empty($text)) {
            $textCheck = is_text_invalid($text);
            if ($textCheck['status']) {
                $errors["text"] = $textCheck['msg'];
            }
        }

        if (!checkUserHasPost($pdo, $post_id, $user_id)) {
            $errors["user_post_own"] = "You can't update this post";
        }

        if (($post_img['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file($post_img['tmp_name'] ?? '')) {
            $resImgCheck = is_img_invalid($post_img);
            if ($resImgCheck['status']) {
                $errors["img_invalid"] = $resImgCheck['msg'];
            }
        }

        if ($errors) {
            $_SESSION["register_errors_edit"] = $errors;
            $registerData = [
                "title" => $title,
                "description" => $description,
                "text" => $text,
                "categs1" => $categs1,
                "categs2" => $categs2
            ];

            $_SESSION["register_data_edit"] = $registerData;
            header("Location: ../../edit-post?post-id=$post_id");
            die();
        }

        $msgUpdate = update_post($pdo, $title, $description, $post_img, $text, $user_id, $post_id, $user_name, $post_old_img);
        $newCategIDs = array();
        $removedCategIDs = array();

        if (count($categs2) > 0) {
            $categs2Un = array_unique($categs2);
            $categs2UnLwr = array_map('strtolower', $categs2Un);
            $dbCategs = get_categs_ids($pdo);

            foreach ($dbCategs as $dbCateg) {
                $dbCategName = strtolower($dbCateg['name']);
                if (in_array($dbCategName, $categs2UnLwr)) {
                    $removedCategIDs[] = $dbCateg['id'];
                    $categs2UnLwr = array_diff($categs2UnLwr, [$dbCategName]);
                }
            }

            foreach ($categs2UnLwr as $categ) {
                $newCategID = create_new_categ($pdo, $categ);
                $newCategIDs[] = $newCategID;
            }
        }
        $checkNbrCategNewAdded = array_unique(array_merge($newCategIDs, $removedCategIDs));
        $needTobeAdded = 4 - count($checkNbrCategNewAdded);

        $randomCategAdded = [];

        if ($needTobeAdded > 0) {
            if ($needTobeAdded > count($categs1)) {
                $randomCategAdded = $categs1;
            } else {
                if ($categs1) {
                    $randomKeys = array_rand($categs1, min($needTobeAdded, count($categs1)));
                    $randomKeys = is_array($randomKeys) ? $randomKeys : [$randomKeys];
                    $randomCategAdded = array_intersect_key($categs1, array_flip($randomKeys));
                }
            }
        }

        $combinedCategIDs = array_merge($randomCategAdded, $checkNbrCategNewAdded);
        $totalIdsCategsunique = array_unique($combinedCategIDs);
        assign_ids_post_edit($pdo, $post_id, $totalIdsCategsunique);

        header("Location: ../../account?search=pending");
        $pdo = null;
        $stmt = null;
        die();
    } catch (Throwable $e) {
        error_log('Post update failed: ' . $e->getMessage());
        $_SESSION['register_errors_edit'] = ['server_error' => 'The post could not be updated. Please try again.'];
        header("Location: ../../edit-post?post-id=" . (int) $post_id);
        die();
    }
} else {
    header("Location: ../../index");
    die();
}
