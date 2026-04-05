<?php
require_once 'auth_session.php';

$portal = isset($_GET['portal']) && $_GET['portal'] === 'admin' ? 'admin' : 'user';
$redirect = $portal === 'admin' ? 'admin-login.php' : 'user-login.php';

eco_logout_session($portal);

header("Location: $redirect");
exit();
?>
