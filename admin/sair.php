<?php
// /var/www/planeta_pet/admin/sair.php
session_start();
session_destroy();
header("Location: login.php");
exit;