<?php
require_once 'init.php';
$_SESSION['auth_user'] = null;
header('Location: index.php');
exit;