<?php
include_once '../config.php';

session_start();

if (!isset($_SESSION["usuario"]) || $_SESSION["rol"] !== true) {
    session_destroy();
    header("Location: ../public/pagina_login.php");
}

?>