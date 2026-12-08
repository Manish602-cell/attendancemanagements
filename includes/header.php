<?php
// includes/header.php - Shared HTML Header Template
require_once __DIR__ . '/../config/auth.php';
$baseUrl = getBaseUrl();
$settings = getSystemSettings();
$pageTitle = $pageTitle ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — <?= htmlspecialchars($settings['institution_name'] ?? 'College Management') ?></title>
  
  <!-- FontAwesome 6 Icons CDN -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <!-- Main Stylesheet -->
  <link rel="stylesheet" href="<?= $baseUrl ?>assets/css/style.css">
</head>
<body>
<div class="app-container">
