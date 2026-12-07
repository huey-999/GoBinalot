<?php
include '../includes/config.php';
include '../includes/auth.php';
requireLogin('../login.php');
if (($_SESSION['user_data']['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// ---- Date range resolution ----
$range = $_GET['range'] ?? 'today';
$validRanges = ['today', 'week', 'month', 'custom'];
if (!in_array($range, $validRanges, true)) {
    $range = 'today';
}
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');

function isValidDate(string $d): bool {
    return (bool) preg_match('/^\d{4}-\d{2}-\d{2}$/', $d);
}

$whereDate = "DATE(o.created_at) = CURDATE()";
$bind = [];
if ($range === 'custom' && isValidDate($from) && isValidDate($to)) {
    $whereDate = "DATE(o.created_at) BETWEEN :from AND :to";
    $bind[':from'] = $from;
    $bind[':to'] = $to;
} else {
    switch ($range) {
        case 'week':
            $whereDate = "o.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)";
            break;
        case 'month':
            $whereDate = "YEAR(o.created_at) = YEAR(CURDATE()) AND MONTH(o.created_at) = MONTH(CURDATE())";
            break;
        case 'today':
        default:
            $range = 'today';
            $whereDate = "DATE(o.created_at) = CURDATE()";
            break;
    }
}

$salesScope = "order_status IN ('Paid','Preparing','Out for Delivery','Delivered','Completed')";

// ---- Stat cards (filtered by date range) ----
$totalSales = 0.0;
$completedOrders = 0;
$totalOrders = 0;
$avgRating = null;
try {
    $stmt = $conn->prepare("SELECT COALESCE(SUM(o.total_amount),0) FROM orders o WHERE $salesScope AND $whereDate");
    $stmt->execute($bind);
    $totalSales = (float) $stmt->fetchColumn();
} catch (\PDOException $e) {
    $totalSales = 0.0;
}
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM orders o WHERE o.order_status = 'Completed' AND $whereDate");
    $stmt->execute($bind);
    $completedOrders = (int) $stmt->fetchColumn();
} catch (\PDOException $e) {
    $completedOrders = 0;
}
try {
    $stmt = $conn->prepare("SELECT COUNT(*) FROM orders o WHERE $whereDate");
    $stmt->execute($bind);
    $totalOrders = (int) $stmt->fetchColumn();
} catch (\PDOException $e) {
    $totalOrders = 0;
}
try {
    $stmt = $conn->prepare("SELECT AVG((f.food_rating + f.delivery_rating + f.service_rating) / 3) FROM feedback f JOIN orders o ON o.id = f.order_id WHERE $whereDate");
    $stmt->execute($bind);
    $avgRow = $stmt->fetchColumn();
    $avgRating = $avgRow !== false ? (float) $avgRow : null;
} catch (\PDOException $e) {
    $avgRating = null;
}

function reportMoney($value) {
    return '₱' . number_format((float) $value, 2);
}

// ---- Sales Report table ----
$salesRows = [];
try {
    $sql = "
        SELECT DATE(o.created_at) AS report_date,
               SUM(CASE WHEN o.order_status = 'Completed' THEN 1 ELSE 0 END) AS completed_orders,
               COUNT(*) AS order_count,
               COALESCE(SUM(p.paid_amount), 0) AS payment_total,
               COALESCE(SUM(CASE WHEN $salesScope THEN o.total_amount ELSE 0 END), 0) AS sales
        FROM orders o
        LEFT JOIN (
            SELECT order_id, SUM(amount) AS paid_amount
            FROM payments
            WHERE payment_status = 'approved'
            GROUP BY order_id
        ) p ON p.order_id = o.id
        WHERE $whereDate
        GROUP BY DATE(o.created_at)
        ORDER BY report_date DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute($bind);
    $salesRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {
    $salesRows = [];
}

// ---- Customer Feedback ----
$feedbackRows = [];
$pct5 = $pct4 = $pct3 = null;
$feedbackCount = 0;
try {
    $sql = "
        SELECT f.id, f.food_rating, f.delivery_rating, f.service_rating, f.comment,
               o.order_number, o.id AS order_id, o.created_at,
               u.first_name, u.last_name
        FROM feedback f
        JOIN orders o ON o.id = f.order_id
        JOIN users u ON u.id = o.user_id
        WHERE $whereDate
        ORDER BY o.created_at DESC
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute($bind);
    $feedbackRows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $feedbackCount = count($feedbackRows);
    $n5 = $n4 = $n3 = 0;
    foreach ($feedbackRows as $fr) {
        $overall = ((float) $fr['food_rating'] + (float) $fr['delivery_rating'] + (float) $fr['service_rating']) / 3.0;
        if ($overall >= 4.5) { $n5++; }
        elseif ($overall >= 3.5) { $n4++; }
        else { $n3++; }
    }
    if ($feedbackCount > 0) {
        $pct5 = round(($n5 / $feedbackCount) * 100);
        $pct4 = round(($n4 / $feedbackCount) * 100);
        $pct3 = round(($n3 / $feedbackCount) * 100);
    }
} catch (\PDOException $e) {
    $feedbackRows = [];
    $feedbackCount = 0;
    $pct5 = $pct4 = $pct3 = null;
}

// ---- Export CSV ----
if (($_GET['export'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="gobinalot_report_' . date('Ymd_His') . '.csv"');
    header('Cache-Control: no-cache');
    $out = fopen('php://output', 'w');

    // Report title
    fputcsv($out, ['Reports & Feedbacks']);

    // Date range summary
    $rangeLabel = ['today' => 'Today', 'week' => 'This Week', 'month' => 'This Month', 'custom' => 'Custom Range'][$range] ?? 'Today';
    $rangeText = $rangeLabel;
    if ($range === 'custom' && !empty($from) && !empty($to)) {
        $rangeText .= ' | From: ' . date('Y-m-d', strtotime($from)) . ' to ' . date('Y-m-d', strtotime($to));
    }
    fputcsv($out, ['Date Range: ' . $rangeText]);

    // Stat cards
    fputcsv($out, ['Total Sales: ' . number_format((float) $totalSales, 2)]);
    fputcsv($out, ['Completed Orders: ' . (int) $completedOrders]);
    fputcsv($out, ['Total Orders: ' . (int) $totalOrders]);
    fputcsv($out, ['Avg Rating: ' . ($avgRating !== null ? number_format($avgRating, 1) . '/5' : '—')]);

    // Empty separator
    fputcsv($out, []);

    // Section header: Sales Report
    fputcsv($out, ['Sales Report']);

    // Column headers for sales data
    fputcsv($out, ['Section', 'Date', 'Completed Orders', 'Order Count', 'Payment Total', 'Sales']);

    // Sales data rows
    foreach ($salesRows as $r) {
        fputcsv($out, [
            'Sales Report',
            date('Y-m-d', strtotime($r['report_date'])),
            (int) $r['completed_orders'],
            (int) $r['order_count'],
            number_format((float) $r['payment_total'], 2),
            number_format((float) $r['sales'], 2),
        ]);
    }

    // Empty separator between sections
    fputcsv($out, []);

    // Section header: Customer Feedback
    fputcsv($out, ['Customer Feedback']);

    // Rating summary rows
    fputcsv($out, ['5-Star Reviews: ' . ($pct5 !== null ? $pct5 . '%' : '—')]);
    fputcsv($out, ['4-Star Reviews: ' . ($pct4 !== null ? $pct4 . '%' : '—')]);
    fputcsv($out, ['3-Star or Below: ' . ($pct3 !== null ? $pct3 . '%' : '—')]);

    // Empty separator before data rows
    fputcsv($out, []);

    // Column headers for feedback data
    fputcsv($out, ['Section', 'Date', 'Rating', 'Comment']);

    // Feedback data rows
    foreach ($feedbackRows as $fr) {
        $overall = ((float) $fr['food_rating'] + (float) $fr['delivery_rating'] + (float) $fr['service_rating']) / 3.0;
        fputcsv($out, [
            'Customer Feedback',
            date('Y-m-d', strtotime($fr['created_at'])),
            number_format($overall, 1),
            htmlspecialchars_decode($fr['comment'] ?? '', ENT_QUOTES)
        ]);
    }

    fclose($out);
    exit;
}

// ---- Filter URL for export/print ----
$filterQuery = http_build_query(array_filter([
    'range' => $range,
    'from' => $from,
    'to' => $to,
], fn($v) => $v !== '' && $v !== null));
$exportUrl = 'reports.php?export=csv' . ($filterQuery ? '&' . $filterQuery : '');

include '../includes/admin_header.php';
?>
<main class="main-content">
  <div class="tab-content">
    <div class="tab-pane fade show active" id="reports-tab">
      <div class="page-header d-flex justify-content-between align-items-center">
        <div>
          <h1 class="dashboard-heading">Reports &amp; Feedback</h1>
          <p class="page-subtitle">Track sales performance and customer satisfaction.</p>
        </div>

        <div class="d-flex gap-2">
          <a href="<?= htmlspecialchars($exportUrl) ?>" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-file-csv me-1"></i> Export CSV</a>
          <button class="btn btn-success btn-sm" onclick="window.print()"><i class="fa-solid fa-print me-1"></i> Print Report</button>
        </div>
      </div>

      <!-- Print Header Labels -->
      <div class="print-header-section d-none d-print-block mb-3">
        <h5 class="fw-bold text-success mb-0 print-label">Reports & Feedbacks</h5>
        <p class="print-date-range small text-muted mb-0">
          Date Range: <?= ucfirst(str_replace('_', ' ', $range)) ?>
          <?= $range === 'custom' ? ' | From: ' . date('M d, Y', strtotime($from)) . ' to ' . date('M d, Y', strtotime($to)) : '' ?>
        </p>
      </div>

      <!-- Date Range -->
      <div class="table-card p-3 mb-3 date-range-section">
        <form method="GET" action="reports.php" class="row g-2 align-items-end">
          <input type="hidden" name="export" value="">
          <div class="col-md-3">
            <label class="form-label small text-muted mb-1">Date Range</label>
            <select class="form-select form-select-sm" name="range">
              <option value="today" <?= $range === 'today' ? 'selected' : '' ?>>Today</option>
              <option value="week" <?= $range === 'week' ? 'selected' : '' ?>>This Week</option>
              <option value="month" <?= $range === 'month' ? 'selected' : '' ?>>This Month</option>
              <option value="custom" <?= $range === 'custom' ? 'selected' : '' ?>>Custom Range</option>
            </select>
          </div>

          <div class="col-md-3 date-range-input" id="rangeFromGroup" hidden>
            <label class="form-label small text-muted mb-1">From</label>
            <input type="date" class="form-control form-control-sm" name="from" value="<?= htmlspecialchars($from) ?>">
          </div>

          <div class="col-md-3 date-range-input" id="rangeToGroup" hidden>
            <label class="form-label small text-muted mb-1">To</label>
            <input type="date" class="form-control form-control-sm" name="to" value="<?= htmlspecialchars($to) ?>">
          </div>

          <div class="col-md-3">
            <div class="d-flex gap-2">
              <button class="btn btn-success btn-sm w-100">Apply</button>
              <a class="btn btn-outline-secondary btn-sm w-100" href="reports.php">Reset</a>
            </div>
          </div>
        </form>
      </div>

      <!-- Stat Cards -->
<div class="row g-3 mb-3 print-stat-row">
        <div class="col-sm-6 col-xl-3">
          <div class="stat-card p-3">
            <span class="text-muted small fw-semibold">Total Sales</span>
            <h4 class="fw-bold text-dark mt-1 mb-0"><?= reportMoney($totalSales) ?></h4>
          </div>
        </div>

        <div class="col-sm-6 col-xl-3">
          <div class="stat-card p-3">
            <span class="text-muted small fw-semibold">Completed Orders</span>
            <h4 class="fw-bold text-dark mt-1 mb-0"><?= $completedOrders ?></h4>
          </div>
        </div>

        <div class="col-sm-6 col-xl-3">
          <div class="stat-card p-3">
            <span class="text-muted small fw-semibold">Total Orders</span>
            <h4 class="fw-bold text-dark mt-1 mb-0"><?= $totalOrders ?></h4>
          </div>
        </div>

        <div class="col-sm-6 col-xl-3">
          <div class="stat-card p-3">
            <span class="text-muted small fw-semibold">Avg. Rating</span>
            <h4 class="fw-bold text-dark mt-1 mb-0"><?= $avgRating !== null ? number_format($avgRating, 1) . '/5' : '—' ?></h4>
          </div>
        </div>
      </div>

      <!-- Sales Report -->
      <div class="table-card p-3 mb-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="fw-bold text-success mb-0">Sales Report</h5>
        </div>

        <div class="table-responsive">
          <?php if (!empty($salesRows)) : ?>
            <table class="table report-table align-middle table-sm mb-0">
              <thead class="table-light">
                <tr>
                  <th>Date</th>
                  <th>Completed Orders</th>
                  <th>Order Count</th>
                  <th>Payment Total</th>
                  <th>Sales</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($salesRows as $r) : ?>
                  <?php
                    $reportDate = date('M d, Y', strtotime($r['report_date']));
                    $completedOrders = (int) $r['completed_orders'];
                    $orderCount = (int) $r['order_count'];
                    $paymentTotal = reportMoney($r['payment_total']);
                    $sales = reportMoney($r['sales']);
                  ?>
                  <tr>
                    <td class="fw-bold"><?= htmlspecialchars($reportDate) ?></td>
                    <td><?= $completedOrders ?></td>
                    <td><?= $orderCount ?></td>
                    <td><?= htmlspecialchars($paymentTotal) ?></td>
                    <td><?= htmlspecialchars($sales) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          <?php else : ?>
            <div class="text-center text-muted py-3">No sales records for the selected range.</div>
          <?php endif; ?>
        </div>
      </div>

      <!-- Customer Feedback -->
      <div class="table-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="fw-bold text-success mb-0">Customer Feedback</h5>
        </div>
        <?php if (!empty($feedbackRows)) : ?>
          <div class="row g-3 mb-3 print-rating-row">
            <div class="col-md-4">
              <div class="border rounded p-3 h-100">
                <div class="small text-muted">5-Star Reviews</div>
                <div class="fw-bold fs-5 mt-1"><?= $pct5 !== null ? $pct5 . '%' : '—' ?></div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="border rounded p-3 h-100">
                <div class="small text-muted">4-Star Reviews</div>
                <div class="fw-bold fs-5 mt-1"><?= $pct4 !== null ? $pct4 . '%' : '—' ?></div>
              </div>
            </div>

            <div class="col-md-4">
              <div class="border rounded p-3 h-100">
                <div class="small text-muted">3-Star or Below</div>
                <div class="fw-bold fs-5 mt-1"><?= $pct3 !== null ? $pct3 . '%' : '—' ?></div>
              </div>
            </div>
          </div>

          <div class="table-responsive">
            <table class="table report-table align-middle table-sm mb-0">
              <thead class="table-light">
                <tr>
                  <th>Order ID</th>
                  <th>Customer</th>
                  <th>Rating</th>
                  <th>Comment</th>
                  <th>Date</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($feedbackRows as $fr) : ?>
                  <?php
                    $overall = ((float) $fr['food_rating'] + (float) $fr['delivery_rating'] + (float) $fr['service_rating']) / 3.0;
                    if ($overall >= 4.5) { $badge = 'bg-success'; }
                    elseif ($overall >= 3.5) { $badge = 'bg-warning text-dark'; }
                    else { $badge = 'bg-danger'; }
                    $orderNumber = !empty($fr['order_number']) ? $fr['order_number'] : ('#GB-' . str_pad((string) $fr['order_id'], 6, '0', STR_PAD_LEFT));
                    $customerName = trim((($fr['first_name'] ?? '') . ' ' . ($fr['last_name'] ?? '')));
                    $feedbackDate = date('M d, Y', strtotime($fr['created_at']));
                  ?>
                  <tr>
                    <td class="fw-bold"><?= htmlspecialchars($orderNumber) ?></td>
                    <td><?= htmlspecialchars($customerName ?: 'Customer') ?></td>
                    <td><span class="badge <?= $badge ?>"><?= number_format($overall, 1) ?></span></td>
                    <td><?= htmlspecialchars($fr['comment'] ?? '') ?></td>
                    <td><?= htmlspecialchars($feedbackDate) ?></td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        <?php else : ?>
          <div class="table-responsive">
            <div class="text-center text-muted py-3">No feedback records for the selected range.</div>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</main>

<style>
  @media print {
    @page { size: A4; margin: 12mm 12mm 14mm 12mm; }

    body { background: #fff !important; }

    /* Hide all UI chrome for a clean data-only printout */
    .topbar,
    #sidebar,
    .page-header,
    .dashboard-heading,
    .btn, .btn-close,
    .dt-container,
    .dataTables_wrapper,
    .datatable-table_wrapper,
    .modal { display: none !important; }

    /* Hide date range filter section (rendered as text summary instead) */
    .date-range-section { display: none !important; }

    /* Print-only header labels */
    .print-header-section { margin-bottom: 10mm !important; page-break-inside: avoid !important; }
    .print-label {
      font-size: 12pt !important;
      font-weight: 700 !important;
      color: #000 !important;
      margin-bottom: 4px !important;
      display: block !important;
    }
    .print-date-range {
      font-size: 10pt !important;
      color: #333 !important;
      margin-bottom: 6px !important;
      display: block !important;
    }

    /* Show stat cards */
    .stat-card {
      display: block !important;
    }

    /* Force stat cards and rating cards into one row each */
    .print-stat-row,
    .print-rating-row {
      display: flex !important;
      flex-wrap: nowrap !important;
      gap: 8px !important;
      margin-bottom: 10px !important;
    }
    .print-stat-row > [class*="col"],
    .print-rating-row > [class*="col"] {
      flex: 1 1 0 !important;
      width: auto !important;
      max-width: none !important;
      display: block !important;
    }
    .print-stat-row .stat-card,
    .print-rating-row .border {
      border: 1px solid #000 !important;
      border-radius: 0 !important;
      background: #fff !important;
      box-shadow: none !important;
      padding: 6px !important;
    }
    .print-stat-row .text-muted,
    .print-rating-row .text-muted {
      color: #333 !important;
    }
    .print-stat-row h4,
    .print-rating-row .fw-bold {
      color: #000 !important;
      font-size: 10pt !important;
    }

    /* Section titles (Sales Report, Customer Feedback) */
    .fw-bold.text-success.mb-0 {
      font-size: 12pt !important;
      font-weight: 700 !important;
      color: #000 !important;
      margin-bottom: 6px !important;
    }

    /* Format tables for print - simple clean borders */
    table { border-collapse: collapse !important; width: 100% !important; }
    th, td { border: 1px solid #000 !important; color: #000 !important; padding: 4px 6px !important; font-size: 10pt !important; }
    th { background: #f0f0f0 !important; font-weight: 700 !important; }
    tr { page-break-inside: avoid !important; }
    thead { display: table-header-group !important; }

    /* Simplify table cards to plain containers */
    .table-card {
      border: none !important;
      box-shadow: none !important;
      background: transparent !important;
      padding: 0 !important;
      margin: 0 !important;
      page-break-inside: avoid !important;
    }

    /* Ensure empty state messages print */
    .table-responsive { overflow: visible !important; margin-bottom: 14mm !important; }
    .table-responsive > .text-center.text-muted.py-3 {
      visibility: visible !important;
      display: block !important;
    }
  }
</style>

<?php include '../includes/admin_footer.php'; ?>

<script>
  function escapeHtml(text) {
    return String(text == null ? '' : text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  // Preserve current filters on Export CSV
  document.querySelectorAll('a[href*="export=csv"]').forEach(function (link) {
    link.addEventListener('click', function () {
      const params = new URLSearchParams(window.location.search);
      params.set('export', 'csv');
      link.href = 'reports.php?' + params.toString();
    });
  });

  // Toast on successful Apply (page reloads, shown via session toast if you wire $_SESSION['toast'])
  document.querySelectorAll('form button[type="submit"]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      if (typeof showToast === 'function') {
        showToast('Report filters applied.', 'success');
      }
    });
  });

  // Show From/To date inputs only when Custom Range is selected
  (function () {
    var rangeSelect = document.querySelector('select[name="range"]');
    var fromGroup = document.getElementById('rangeFromGroup');
    var toGroup = document.getElementById('rangeToGroup');
    var fromInput = document.querySelector('input[name="from"]');
    var toInput = document.querySelector('input[name="to"]');

    if (!rangeSelect || !fromGroup || !toGroup) return;

    function toggleDateInputs() {
      var isCustom = rangeSelect.value === 'custom';
      if (isCustom) {
        fromGroup.removeAttribute('hidden');
        toGroup.removeAttribute('hidden');
        if (fromInput) fromInput.removeAttribute('disabled');
        if (toInput) toInput.removeAttribute('disabled');
      } else {
        fromGroup.setAttribute('hidden', '');
        toGroup.setAttribute('hidden', '');
        if (fromInput) fromInput.setAttribute('disabled', '');
        if (toInput) toInput.setAttribute('disabled', '');
      }
    }

    rangeSelect.addEventListener('change', toggleDateInputs);
    toggleDateInputs();
  })();
</script>
