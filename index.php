<?php
// ====================================================================
// The Matrix - Index Router
// ====================================================================

require_once 'config.php';

if (is_authenticated()) {
    header('Location: dashboard.php');
    exit;
} else {
    header('Location: login.php');
    exit;
}
