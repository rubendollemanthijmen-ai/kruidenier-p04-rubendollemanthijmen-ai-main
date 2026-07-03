<?php
include 'inc/init.php';

if (isIngelogd()) {
    redirect('dashboard.php');
}

redirect('login.php');
