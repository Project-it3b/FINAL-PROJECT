<?php
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/functions.php';

function current_user() { return $_SESSION['user'] ?? null; }
function require_login() { if (!current_user()) redirect('index.php'); }
function is_admin()    { return (current_user()['role'] ?? '') === 'admin'; }
function is_owner()    { return (current_user()['role'] ?? '') === 'stall_owner'; }
function my_stall_id() { return (int)(current_user()['stall_id'] ?? 0); }