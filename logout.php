<?php
require 'config.php';
require 'includes/functions.php';

user_logout();
header('Location: login.php');
exit;
