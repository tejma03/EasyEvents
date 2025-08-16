<?php
session_start();
session_unset();    // uklanja sve sesijske promenljive
session_destroy();  // uništava sesiju

header('Location: login_register.php'); // redirekcija na login
exit;
?>
