<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../modules/libraries/Auth.php';
require_once __DIR__ . '/../../modules/libraries/Session.php';

Session::start();

$auth = new Auth();
$auth->logout();

header('Location: ' . base_url(''));
exit;
?>