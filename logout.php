<?php
require_once 'assets/includes/condb.php';
session_unset();
session_destroy();
header("Location: index.php");
exit;
