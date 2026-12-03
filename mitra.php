<?php
require 'includes/init.php';
wajib_role('mitra');
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Mitra | Padel Booking</title>
  <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<div class="navbar">
  <span class="brand">🎾 Padel Booking | Mitra</span>
  <span>Halo, <?= e($_SESSION['user']['nama']) ?> <a href="logout.php">Logout</a></span>
</div>

<div class="container">
  <div class="card">
    <h2>Dashboard Mitra</h2>
    <p>Halaman ini dikerjakan Orang 3 (lapangan milik mitra, booking masuk).</p>
  </div>
</div>
</body>
</html>