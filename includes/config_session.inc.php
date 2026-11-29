<?php

// ini_set('session.use_only_cookies',1);
// ini_set('session.use_strict_mode',1);


// session_set_cookie_params([
//     'lifetime' => 1800,
//     'domain' => 'haino.blog',
//     'path'=>'/',
//     'secure'=>true,
//     'httponly'=>true,
// ]);

ini_set('session.use_only_cookies', '1');
ini_set('session.use_strict_mode', '1');

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();


function regenerate_session_id()
{
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

function regenerate_session_id_loggedIn()
{
    regenerate_session_id();
}

function regSessID()
{

    $interval = 60 * 30;

    if (isset($_SESSION["user_id"])) {
        if (!isset($_SESSION['last_regeneration'])) {
            regenerate_session_id_loggedIn();
        } else {
            if (time() - $_SESSION['last_regeneration'] >= $interval) {
                regenerate_session_id_loggedIn();
            }
        }
    } else {

        if (!isset($_SESSION['last_regeneration'])) {
            regenerate_session_id();
        } else {
            if (time() - $_SESSION['last_regeneration'] >= $interval) {
                regenerate_session_id();
            }
        }
    }
}
// regSessID();
