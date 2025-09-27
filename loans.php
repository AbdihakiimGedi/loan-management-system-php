<?php
session_start();
include "db.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$msg = "";

// ======================
// Handle Add Loan
// ======================
if (isset($_POST['add_loan'])) {
    $type = $_POST['type'];
    $person_name = $_POST['person_name'];
    $amount = $_POST['amount'];
    $interest = $_POST['interest'] ?: null;
    $start_date = $_POST['start_date'];
    $due_date = $_POST['due_date'];

    $stmt = $conn->prepare("INSERT INTO loans (user_id, type, person_name, amount, interest, start_date, due_date) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("issdsss", $user_id, $type, $person_name, $amount, $interest, $start_date, $due_date);
    $stmt->execute();
    $msg = "Loan for <b>" . htmlspecialchars($person_name) . "</b> added successfully!";
}

// ======================
// Handle Edit Loan
// ======================
if (isset($_POST['edit_loan'])) {
    $loan_id = intval($_POST['loan_id']);
    $type = $_POST['type'];
    $person_name = $_POST['person_name'];
    $amount = $_POST['amount'];
    $interest = $_POST['interest'] ?: null;
    $start_date = $_POST['start_date'];
    $due_date = $_POST['due_date'];

    $stmt = $conn->prepare("UPDATE loans SET type=?, person_name=?, amount=?, interest=?, start_date=?, due_date=? WHERE id=? AND user_id=?");
    $stmt->bind_param("ssdsssii", $type, $person_name, $amount, $interest, $start_date, $due_date, $loan_id, $user_id);
    $stmt->execute();
    $msg = "Loan for <b>" . htmlspecialchars($person_name) . "</b> updated successfully!";
}

// ======================
// Handle Delete Loan
// ======================
if (isset($_GET['delete'])) {
    $loan_id = intval($_GET['delete']);
    $person = $conn->query("SELECT person_name FROM loans WHERE id=$loan_id AND user_id=$user_id")->fetch_assoc();
    $person_name = $person['person_name'] ?? "Unknown";

    $stmt = $conn->prepare("DELETE FROM loans WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $loan_id, $user_id);
    $stmt->execute();
    $msg = "Loan with <b>" . htmlspecialchars($person_name) . "</b> deleted successfully!";
}

// ======================
// Handle Mark Paid/Unpaid
// ======================
if (isset($_GET['status']) && isset($_GET['id'])) {
    $loan_id = intval($_GET['id']);
    $status = $_GET['status'] === 'paid' ? 'paid' : 'unpaid';

    $stmt = $conn->prepare("UPDATE loans SET status = ? WHERE id = ? AND user_id = ?");
    $stmt->bind_param("sii", $status, $loan_id, $user_id);
    $stmt->execute();
    $msg = "Loan status updated to <b>" . ucfirst($status) . "</b>!";
}

// ======================
// Filtering
// ======================
$where = "WHERE user_id=" . intval($user_id);
if (!empty($_GET['filter_type'])) {
    $filter = $_GET['filter_type'];
    if ($filter == "taken" || $filter == "given") {
        $where .= " AND type='" . $conn->real_escape_string($filter) . "'";
    }
}
if (!empty($_GET['filter_status'])) {
    $filter = $_GET['filter_status'];
    if ($filter == "paid" || $filter == "unpaid") {
        $where .= " AND status='" . $conn->real_escape_string($filter) . "'";
    }
}

// ======================
// Fetch Loans (Oldest First)
// ======================
$result = $conn->query("SELECT * FROM loans $where ORDER BY created_at ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Manage Loans</title>
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    .table td, .table th { vertical-align: middle; }
    .modal .form-label { font-weight: 600; }
  </style>
</head>
<body class="bg-light">
  <!-- Navbar -->
  <nav class="navbar navbar-dark bg-dark shadow">
    <div class="container-fluid">
      <a href="dashboard.php" class="navbar-brand">💰 Loan Management</a>
      <span class="text-white">Welcome, <?= htmlspecialchars($_SESSION['username']) ?> | 
        <a href="logout.php" class="text-warning">Logout</a></span>
    </div>
  </nav>

  <div class="container mt-4 mb-5">
    <h2 class="mb-3">📋 My Loans</h2>

    <!-- Toast Message -->
    <?php if ($msg): ?>
      <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 1080;">
        <div id="successToast" class="toast align-items-center text-bg-success border-0 show" role="alert" aria-live="assertive" aria-atomic="true">
          <div class="d-flex">
            <div class="toast-body"><?= $msg ?></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
          </div>
        </div>
      </div>
    <?php endif; ?>

    <!-- Filters -->
    <form method="get" class="row mb-3 g-2">
      <div class="col-md-3">
        <select name="filter_type" class="form-select">
          <option value="">All Types</option>
          <option value="taken" <?= ($_GET['filter_type'] ?? '')=='taken'?'selected':'' ?>>Taken</option>
          <option value="given" <?= ($_GET['filter_type'] ?? '')=='given'?'selected':'' ?>>Given</option>
        </select>
      </div>
      <div class="col-md-3">
        <select name="filter_status" class="form-select">
          <option value="">All Status</option>
          <option value="paid" <?= ($_GET['filter_status'] ?? '')=='paid'?'selected':'' ?>>Paid</option>
          <option value="unpaid" <?= ($_GET['filter_status'] ?? '')=='unpaid'?'selected':'' ?>>Unpaid</option>
        </select>
      </div>
      <div class="col-md-3 d-flex gap-2">
        <button class="btn btn-primary" type="submit">Filter</button>
        <a href="loans.php" class="btn btn-secondary">Reset</a>
      </div>
    </form>

    <!-- Add Loan Button -->
    <button type="button" class="btn btn-success mb-3 shadow" data-bs-toggle="modal" data-bs-target="#addLoanModal"> Add Loan</button>

    <!-- Loans Table -->
    <div class="card shadow">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-dark">
              <tr>
                <th>ID</th>
                <th>Type</th>
                <th>Person</th>
                <th>Amount</th>
                <th>Interest</th>
                <th>Total</th>
                <th>Start Date</th>
                <th>Due Date</th>
                <th>Reminder</th>
                <th>Status</th>
                <th style="min-width: 210px;">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($row = $result->fetch_assoc()): ?>
                <?php 
                  $amount = $row['amount'];
                  $interest = $row['interest'];
                  $total = $interest !== null ? $amount + ($amount * $interest / 100) : null;

                  $due_date = new DateTime($row['due_date']);
                  $today = new DateTime();
                  $interval = $today->diff($due_date);
                  $days_left = (int)$interval->format('%r%a'); 
                  if ($days_left < 0) {
                      $reminder_text = "Overdue by " . abs($days_left) . " days";
                      $reminder_class = "text-danger fw-bold";
                  } elseif ($days_left <= 3) {
                      $reminder_text = "Due in $days_left days";
                      $reminder_class = "text-danger fw-bold";
                  } else {
                      $reminder_text = "Due in $days_left days";
                      $reminder_class = "text-success fw-bold";
                  }
                ?>
                <tr>
                  <td><?= $row['id'] ?></td>
                  <td><?= ucfirst(htmlspecialchars($row['type'])) ?></td>
                  <td><?= htmlspecialchars($row['person_name']) ?></td>
                  <td>$<?= number_format($amount, 2) ?></td>
                  <td><?= $interest !== null ? htmlspecialchars($interest) . "%" : "-" ?></td>
                  <td><?= $total !== null ? "$" . number_format($total, 2) : "-" ?></td>
                  <td><?= htmlspecialchars($row['start_date']) ?></td>
                  <td><?= htmlspecialchars($row['due_date']) ?></td>
                  <td class="<?= $reminder_class ?>"><?= $reminder_text ?></td>
                  <td>
                    <span class="badge <?= $row['status']=='paid' ? 'bg-success' : 'bg-danger' ?>">
                      <?= ucfirst(htmlspecialchars($row['status'])) ?>
                    </span>
                  </td>
                  <td>
                    <a href="?id=<?= $row['id'] ?>&status=<?= $row['status']=='paid'?'unpaid':'paid' ?>" class="btn btn-sm btn-warning me-1">Mark <?= $row['status']=='paid'?'Unpaid':'Paid' ?></a>
                    <button type="button" class="btn btn-sm btn-info me-1 edit-open-btn"
                      data-bs-toggle="modal"
                      data-bs-target="#editModal"
                      data-id="<?= $row['id'] ?>"
                      data-type="<?= htmlspecialchars($row['type'], ENT_QUOTES) ?>"
                      data-person="<?= htmlspecialchars($row['person_name'], ENT_QUOTES) ?>"
                      data-amount="<?= htmlspecialchars($row['amount'], ENT_QUOTES) ?>"
                      data-interest="<?= htmlspecialchars($row['interest'], ENT_QUOTES) ?>"
                      data-start="<?= htmlspecialchars($row['start_date'], ENT_QUOTES) ?>"
                      data-due="<?= htmlspecialchars($row['due_date'], ENT_QUOTES) ?>"
                    >Edit</button>
                    <a href="?delete=<?= $row['id'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete loan with <?= addslashes(htmlspecialchars($row['person_name'])) ?>?')">Delete</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>

  <!-- ======================
       Modals
       ====================== -->

  <!-- Edit Loan Modal -->
  <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <form method="post" class="modal-content shadow-lg">
        <div class="modal-header bg-primary text-white">
          <h5 class="modal-title"> Edit Loan</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <input type="hidden" name="loan_id" id="edit_loan_id" value="">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Type</label>
              <select name="type" id="edit_type" class="form-select" required>
                <option value="taken">Taken</option>
                <option value="given">Given</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Person Name</label>
              <input type="text" name="person_name" id="edit_person" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Amount</label>
              <input type="number" step="0.01" name="amount" id="edit_amount" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Interest (%)</label>
              <input type="number" step="0.01" name="interest" id="edit_interest" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Start Date</label>
              <input type="date" name="start_date" id="edit_start" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Due Date</label>
              <input type="date" name="due_date" id="edit_due" class="form-control" required>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="edit_loan" class="btn btn-primary">💾 Update Loan</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Add Loan Modal -->
  <div class="modal fade" id="addLoanModal" tabindex="-1" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-lg modal-dialog-centered">
      <form method="post" class="modal-content shadow-lg">
        <div class="modal-header bg-success text-white">
          <h5 class="modal-title"> Add Loan</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Type</label>
              <select name="type" class="form-select" required>
                <option value="taken">Taken</option>
                <option value="given">Given</option>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">Person Name</label>
              <input type="text" name="person_name" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Amount</label>
              <input type="number" step="0.01" name="amount" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Interest (%)</label>
              <input type="number" step="0.01" name="interest" class="form-control">
            </div>
            <div class="col-md-6">
              <label class="form-label">Start Date</label>
              <input type="date" name="start_date" class="form-control" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">Due Date</label>
              <input type="date" name="due_date" class="form-control" required>
            </div>
          </div>
        </div>
        <div class="modal-footer">
          <button type="submit" name="add_loan" class="btn btn-success">💾 Save Loan</button>
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
        </div>
      </form>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
  <script>
    // Populate edit modal
    var editModalEl = document.getElementById('editModal');
    editModalEl.addEventListener('show.bs.modal', function (event) {
      var button = event.relatedTarget;
      if (!button) return;
      document.getElementById('edit_loan_id').value = button.getAttribute('data-id') || '';
      document.getElementById('edit_type').value = button.getAttribute('data-type') || 'taken';
      document.getElementById('edit_person').value = button.getAttribute('data-person') || '';
      document.getElementById('edit_amount').value = button.getAttribute('data-amount') || '';
      document.getElementById('edit_interest').value = button.getAttribute('data-interest') || '';
      document.getElementById('edit_start').value = button.getAttribute('data-start') || '';
      document.getElementById('edit_due').value = button.getAttribute('data-due') || '';
    });

    // Auto-hide toast
    document.addEventListener('DOMContentLoaded', function () {
      var toastEl = document.getElementById('successToast');
      if (toastEl) {
        setTimeout(function(){ 
          var toast = bootstrap.Toast.getOrCreateInstance(toastEl);
          toast.hide();
        }, 3500);
      }
    });
  </script>
</body>
</html>
