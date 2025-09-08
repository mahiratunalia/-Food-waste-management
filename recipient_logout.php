<?php
session_start();
session_destroy();
header('Location: recipient_login.php');
exit();