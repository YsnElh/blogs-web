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

    $name = isset($_POST['name']) && is_string($_POST['name']) ? $_POST['name'] : '';
    $email = isset($_POST['email']) && is_string($_POST['email']) ? $_POST['email'] : '';
    $subject = isset($_POST['subject']) && is_string($_POST['subject']) ? $_POST['subject'] : '';
    $message = isset($_POST['message']) && is_string($_POST['message']) ? $_POST['message'] : '';

    try {

        require_once '../dbh.inc.php';
        require_once 'contact_modal.inc.php';
        require_once 'contact_contr.inc.php';

        //ERROR HANDLER
        $errors = [];

        if (is_inputs_empty($name, $email, $subject, $message)) {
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
        if (!empty($subject)) {
            if (is_subject_invalid($subject)) {
                $errors["subject_long"] = "Subject is long";
            }
        }
        if (!empty($message)) {
            if (is_message_invalid($message)) {
                $errors["message_lonk"] = "The message is long";
            }
        }

        if ($errors) {
            $_SESSION["register_errors"] = $errors;
            $registerData = [
                "name" => $name,
                "email" => $email,
                "subject" => $subject,
                "message" => $message,
            ];
            $_SESSION["register_data"] = $registerData;
            header("Location: ../../contact");
            die();
        }

        create_msg($pdo, $name, $email, $subject, $message);
        header("Location: ../../contact?success=Message Sent");
        $pdo = null;
        $stmt = null;
        die();
    } catch (PDOException $e) {
        error_log('Contact message submission failed: ' . $e->getMessage());
        http_response_code(500);
        exit('A server error prevented sending your message.');
    }
} else {
    header("Location: ../../index");
    die();
}
