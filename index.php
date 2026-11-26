<?php
require_once __DIR__ . '/config/app.php';

redirect(empty($_SESSION['admin_id']) ? 'login.php' : 'dashboard.php');
