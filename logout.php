<?php
require_once 'backend/Auth.php';
Auth::logout();
header('Location: login.php');
exit;
