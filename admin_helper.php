<?php
/**
 * Admin Helper Functions
 */

function isAdmin() {
    return isset($_SESSION['is_admin']) && $_SESSION['is_admin'] == 1;
}

function requireAdmin() {
    if (!isset($_SESSION['user_id'])) {
        // Works whether called from root OR admin/ subfolder
        $login = (strpos($_SERVER['SCRIPT_FILENAME'], DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR) !== false)
            ? '../login.php'
            : 'login.php';
        header('Location: ' . $login);
        exit();
    }

    if (!isAdmin()) {
        $index = (strpos($_SERVER['SCRIPT_FILENAME'], DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR) !== false)
            ? '../index.php'
            : 'index.php';
        header('Location: ' . $index);
        exit();
    }
}

function requireLogin() {
    if (!isset($_SESSION['user_id'])) {
        $login = (strpos($_SERVER['SCRIPT_FILENAME'], DIRECTORY_SEPARATOR . 'admin' . DIRECTORY_SEPARATOR) !== false)
            ? '../login.php'
            : 'login.php';
        header('Location: ' . $login);
        exit();
    }
}
?>
