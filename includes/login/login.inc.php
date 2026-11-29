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

    $login_idn = isset($_POST['login-idn']) && is_string($_POST['login-idn']) ? $_POST['login-idn'] : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

    try {

        require_once '../dbh.inc.php';
        require_once 'login_modal.inc.php';
        require_once 'login-contr.inc.php';

        //ERROR HANDLER
        $errors = [];

        if (is_inputs_empty($login_idn, $password)) {
            $errors["empty_inputs"] = "Fill in the required fields (*)!";
        }

        $result = get_user($pdo, $login_idn);

        if (is_login_idn_wrong($result)) {
            $errors["login_incorrect"] = "Incorrect Login info!";
        }

        if (!is_login_idn_wrong($result) && is_password_wrong($password, $result['password'])) {
            $errors["login_incorrect"] = "Incorrect Login info!";
        }


        require_once '../config_session.inc.php';


        if ($errors) {

            $_SESSION["errors_login"] = $errors;
            header("Location: ../../login");
            die();
        }

        //var_dump($result);

        session_regenerate_id(true);

        $_SESSION['user_id'] = $result['id'];
        $_SESSION['user_name'] = $result['name'];
        $_SESSION['username'] = $result['username'];
        $_SESSION['user_email'] = $result['email'];
        $_SESSION['profile_img'] = $result['profile_photo_path'];
        $_SESSION['remember_token'] = $result['remember_token'];
        $_SESSION['email_verified_at'] = $result['email_verified_at'];
        $_SESSION['isadmin'] = $result['isadmin'];

        $_SESSION['last_regeneration'] = time();

        header("Location: ../../account?success=Login Success!");
        $pdo = null;
        $stmt = null;
        die();
    } catch (PDOException $e) {
        error_log('Login request failed: ' . $e->getMessage());
        http_response_code(500);
        exit('A server error prevented sign in.');
    }
} else {
    header("Location: ../../index");
    die();
}
