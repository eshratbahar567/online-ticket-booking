<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

$_SESSION = [];
session_destroy();
session_start();
flash('info', 'You have been logged out.');
redirect('auth/login.php');
