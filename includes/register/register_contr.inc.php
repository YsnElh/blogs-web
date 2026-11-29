<?php

declare(strict_types=1);

function is_inputs_empty(string $name, string $email, string $pwd, string $username)
{
    if (empty($name) || empty($email) || empty($pwd) || empty($username)) {
        return true;
    } else {
        return false;
    }
}

function is_name_invalid(string $name)
{
    $regex = '/^[a-zA-Z\x{00C0}-\x{00FF}\s]{1,30}$/u';
    return !preg_match($regex, $name);
}

function is_username_invalid(string $username)
{
    $regex = '/^(?!\.)(?!.*\.$)(?=.*[a-z].*[a-z])[a-z0-9._]{5,20}$/';
    return !preg_match($regex, $username);
}

function is_username_taken(object $pdo, string $username)
{
    if (get_username($pdo, $username)) {
        return true;
    } else {
        return false;
    }
}

function is_email_invalid(string $email)
{

    if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    } else {
        return true;
    }
}

function is_email_registred(object $pdo, string $email)
{
    if (get_email($pdo, $email)) {
        return true;
    } else {
        return false;
    }
}

function is_img_invalid($img)
{
    if (is_uploaded_file($img['tmp_name'])) {
        $allowedExtensions = ['jpg', 'jpeg', 'png'];
        $fileExtension = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));

        if (!in_array($fileExtension, $allowedExtensions)) {
            return true;
        }

        $maxFileSize = 2 * 1024 * 1024; // 2MB
        if ($img['size'] > $maxFileSize) {
            return true;
        }
        $maxDimension = 3000;
        $imgInfo = @getimagesize($img['tmp_name']);
        $expectedMime = in_array($fileExtension, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'image/png';
        if ($imgInfo === false || $imgInfo['mime'] !== $expectedMime || $imgInfo[0] > $maxDimension || $imgInfo[1] > $maxDimension || $imgInfo[0] !== $imgInfo[1]) {
            return true;
        }

        return false;
    } else {
        return true;
    }
}

function is_input_img_empty($profile_pic)
{
    if (empty($profile_pic)) {
        return true;
    } else {
        return false;
    }
}

function is_password_invalid(string $pwd)
{

    $regex = '/^(?=.*[A-Za-z])(?=.*\d).{8,}$/';
    return strlen($pwd) > 72 || !preg_match($regex, $pwd);
}

function create_user(object $pdo, string $name, string $username, string $email, string $pwd, $img)
{
    $imageName = handleImage($img, $name);
    try {
        return set_user($pdo, $name, $username, $email, $pwd, $imageName);
    } catch (Throwable $e) {
        if ($imageName !== 'profile-img.png') {
            $imagePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'profile_images' . DIRECTORY_SEPARATOR . basename($imageName);
            if (is_file($imagePath)) {
                unlink($imagePath);
            }
        }
        throw $e;
    }
}

function handleImage($img, $name): string
{
    $projectDirectory = dirname(__DIR__, 2);
    $imageFolder = $projectDirectory . DIRECTORY_SEPARATOR . 'profile_images' . DIRECTORY_SEPARATOR;
    if (!is_dir($imageFolder) && !mkdir($imageFolder, 0755, true) && !is_dir($imageFolder)) {
        throw new RuntimeException('Could not create the profile image directory.');
    }

    $defaultImage = $projectDirectory . DIRECTORY_SEPARATOR . 'img' . DIRECTORY_SEPARATOR . 'profile-img.png';
    $newImagePath = $imageFolder . 'profile-img.png';
    if (!is_file($newImagePath) && !copy($defaultImage, $newImagePath)) {
        throw new RuntimeException('Could not install the default profile image.');
    }

    if (isset($img['tmp_name']) && is_uploaded_file($img['tmp_name'])) {
        $imageExtension = strtolower(pathinfo($img['name'], PATHINFO_EXTENSION));
        $imageName = bin2hex(random_bytes(16)) . '.' . $imageExtension;
        $imagePath = $imageFolder . $imageName;

        if (!move_uploaded_file($img['tmp_name'], $imagePath)) {
            throw new RuntimeException('Could not save the uploaded profile image.');
        }

        return $imageName;
    } else {
        return "profile-img.png";
    }
}

function get_usernames_json(object $pdo)
{
    $res = get_usernames($pdo);
    return json_encode($res);
}
