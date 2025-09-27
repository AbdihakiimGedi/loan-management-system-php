<?php
session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Fetch stats
$total_taken = $conn->query("SELECT SUM(amount) AS total FROM loans WHERE user_id=$user_id AND type='taken'")->fetch_assoc()['total'] ?? 0;
$total_given = $conn->query("SELECT SUM(amount) AS total FROM loans WHERE user_id=$user_id AND type='given'")->fetch_assoc()['total'] ?? 0;
$total_unpaid = $conn->query("SELECT COUNT(*) AS cnt FROM loans WHERE user_id=$user_id AND status='unpaid'")->fetch_assoc()['cnt'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
  <style>
    .navbar-profile {
      display: flex;
      align-items: center;
      gap: 1rem; /* Space between username and logout */
    }
    .navbar-profile i {
      font-size: 1.2rem;
    }
  </style>
</head>
<body>
  <nav class="navbar navbar-dark bg-dark shadow">
    <div class="container-fluid justify-content-between">
      <span class="navbar-brand">💰 Loan Management</span>
      <div class="navbar-profile text-white">
        <i class="fa-solid fa-user"></i>
        <span><?= htmlspecialchars($_SESSION['username']) ?></span>
        <a href="logout.php" class="text-warning">Logout</a>
      </div>
    </div>
  </nav>

  <div class="container mt-5">
    <h2>Dashboard</h2>
    <div class="row g-4">
      <div class="col-md-4">
        <div class="card text-center shadow">
          <div class="card-body">
            <h5>Total Loans Taken</h5>
            <p class="fs-4 text-danger">$<?= number_format($total_taken, 2) ?></p>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card text-center shadow">
          <div class="card-body">
            <h5>Total Loans Given</h5>
            <p class="fs-4 text-success">$<?= number_format($total_given, 2) ?></p>
          </div>
        </div>
      </div>
      <div class="col-md-4">
        <div class="card text-center shadow">
          <div class="card-body">
            <h5>Unpaid Loans</h5>
            <p class="fs-4 text-warning"><?= $total_unpaid ?></p>
          </div>
        </div>
      </div>
    </div>
    <a href="loans.php" class="btn btn-primary mt-4">Manage Loans</a>
  </div>
</body>
</html>
