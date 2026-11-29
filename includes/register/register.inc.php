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


    $submittedToken = $_POST['_token'] ?? '';
    if (!is_string($submittedToken)
        || empty($_SESSION['_token'])
        || !hash_equals($_SESSION['_token'], $submittedToken)
        || time() >= ($_SESSION['token-expire'] ?? 0)
    ) {
        http_response_code(403);
        die('Form expired. Please reload and try again.');
    }

    $name = isset($_POST['name']) && is_string($_POST['name']) ? $_POST['name'] : '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? $_POST['email'] : '';
    $username = isset($_POST['username']) && is_string($_POST['username']) ? $_POST['username'] : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirmPassword = isset($_POST['cnfm-password']) && is_string($_POST['cnfm-password']) ? $_POST['cnfm-password'] : '';
    $profile_pic = null;
    if (!empty($_FILES['profile-pic']['name'])) {
        $profile_pic = $_FILES['profile-pic'];
    }

    try {

        require_once '../dbh.inc.php';
        require_once 'register_modal.inc.php';
        require_once 'register_contr.inc.php';

        //ERROR HANDLER
        $errors = [];

        if (is_inputs_empty($name, $email, $password, $username)) {
            $errors["empty_inputs"] = "Fill in the required fields (*)!";
        }
        if (!empty($name)) {
            if (is_name_invalid($name)) {
                $errors["name_invalid"] = "Name is invalid!";
            }
        }

        if (!empty($email)) {
            if (is_email_invalid($email)) {
                $errors["invalid_email"] = "Invalid Email used!";
            }
        }


        if (is_username_invalid($username)) {
            $errors["username_invalid"] = "username invalid!";
        }

        if (is_username_taken($pdo, $username)) {
            $errors["username_taken"] = "username already taken!";
        }

        if (is_email_registred($pdo, $email)) {
            $errors["email_registred"] = "Email already registred!";
        }

        if (!empty($profile_pic)) {
            if (is_img_invalid($profile_pic)) {
                $errors["img_invalid"] = "Image is Invalid";
            }
        }

        if (!empty($password)) {
            if (is_password_invalid($password)) {
                $errors["password_invalid"] = "Password is weak!";
            }
        }

        if ($password !== $confirmPassword) {
            $errors['password_mismatch'] = 'Passwords do not match.';
        }

        if ($errors) {
            $_SESSION["register_errors"] = $errors;
            $registerData = [
                "name" => $name,
                "email" => $email,
                "username" => $username
            ];
            $_SESSION["register_data"] = $registerData;
            header("Location: ../../register");

            die();
        }
        // INSERT NEW USER

        $newUser = create_user($pdo, $name, $username, $email, $password, $profile_pic);

        // handle session ID

        session_regenerate_id(true);

        $_SESSION['user_id'] = $newUser['id'];
        $_SESSION['user_name'] = $newUser['name'];
        $_SESSION['username'] = $newUser['username'];
        $_SESSION['user_email'] = $newUser['email'];
        $_SESSION['profile_img'] = $newUser['profile_photo_path'];
        $_SESSION['remember_token'] = $newUser['remember_token'];
        $_SESSION['email_verified_at'] = $newUser['email_verified_at'];
        $_SESSION['isadmin'] = $newUser['isadmin'];

        $_SESSION['last_regeneration'] = time();

        header("Location: ../../account?success=SignUp Success!");
        $pdo = null;
        $stmt = null;
        die();
    } catch (Throwable $e) {
        error_log('Registration request failed: ' . $e->getMessage());
        http_response_code(500);
        exit('A server error prevented registration.');
    }
} else {
    header("Location: ../../index");
    die();
}
