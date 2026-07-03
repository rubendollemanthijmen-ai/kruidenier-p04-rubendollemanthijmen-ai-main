<?php
include 'inc/init.php';

// Sessie leegmaken, daarna terug naar login.
session_unset();
session_destroy();

header('location: login.php');
exit;
