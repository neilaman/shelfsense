<?php
require __DIR__ . '/includes/bootstrap.php';
if (user()) log_action('logout');
$_SESSION = []; session_destroy();
session_start(); flash('You have been logged out.');
redirect('login.php');
