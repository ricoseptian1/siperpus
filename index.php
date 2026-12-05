<?php
require 'config.php';
if (!empty($_SESSION['admin_id'])) {
    header('Location: pages/dashboard.php');
} else {
    header('Location: login.php');
}
exit;
