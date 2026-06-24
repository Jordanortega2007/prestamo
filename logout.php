<?php
require_once 'config.php';
require_once 'middleware.php';
require_once 'lib/auditoria.php';
auditoria_registrar('Cierre de sesión', 'Usuario cerró sesión');
setcookie('jwt', '', time() - 3600, '/');
session_destroy();
redirect('login.php');
