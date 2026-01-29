<?php
session_start();
session_destroy();

if (isset($_GET['redirect']) && $_GET['redirect'] == 'user') {
    header('Location: user_login.php');
} else {
    header('Location: index.html');
}
exit;
?>