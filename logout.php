<?php
require_once 'security.php';

start_secure_session();
log_activity('logout', 'User logged out.');
logout_user();

header('Location: login.php');
exit();
?>
