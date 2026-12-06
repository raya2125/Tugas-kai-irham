<?php
require_once __DIR__ . '/includes/auth.php';

if (current_user()) {
    redirect('pages/dashboard.php');
} else {
    redirect('login.php');
}
