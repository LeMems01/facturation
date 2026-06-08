<?php
if (!defined('BASE_PATH')) define('BASE_PATH', realpath(dirname(__DIR__)));
require_once BASE_PATH . '/auth/session.php';
deconnecter_utilisateur();
header('Location: ' . BASE_URL . 'auth/login.php');
exit;
