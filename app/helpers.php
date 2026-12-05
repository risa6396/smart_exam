<?php
require_once __DIR__ . '/db.php';

function is_logged_in(){ return isset($_SESSION['user']); }
function current_user(){ return $_SESSION['user'] ?? null; }
function require_login(){
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function flash($msg=null){
    if($msg){ $_SESSION['flash']=$msg; return; }
    if(isset($_SESSION['flash'])) { $m = $_SESSION['flash']; unset($_SESSION['flash']); return $m; }
    return null;
}
?>
