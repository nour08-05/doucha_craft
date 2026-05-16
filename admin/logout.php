<?php
// admin/logout.php
require_once __DIR__ . '/../db/config.php';
session_start();
session_destroy();
header('Location: login.php');
exit;
