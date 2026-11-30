<?php include '../includes/admin_header.php'; ?>
<?php
// ---- Dashboard data (dynamic from DB) ----
$dashboardStats = ['today' => 0, 'pending' => 0, 'preparing_delivering' => 0, 'completed' => 0];
try {
  $dashboardStats['today'] = (int) $conn->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn();
  $dashboardStats['pending'] = (int) $conn->query("SELECT COUNT(*) FROM orders WHERE order_status = 'Pending'")->fetchColumn();
  $dashboardStats['preparing_delivering'] = (int) $conn->query("SELECT COUNT(*) FROM orders WHERE order_status IN ('Preparing','Assigned','Picked Up','Out for Delivery')")->fetchColumn();
  $dashboardStats['completed'] = (int) $conn->query("SELECT COUNT(*) FROM orders WHERE order_status = 'Completed'")->fetchColumn();
} catch (\PDOException $e) {}

$salesScope = "order_status IN ('Paid','Preparing','Out for Delivery','Delivered','Completed')";
$dailySales = 0.0; $dailySalesPrev = 0.0;
$weeklySales = 0.0; $weeklySalesPrev = 0.0;
$monthlySales = 0.0; $monthlySalesPrev = 0.0;
try {
  $dailySales = (float) $conn->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(created_at) = CURDATE() AND $salesScope")->fetchColumn();
  $dailySalesPrev = (float) $conn->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE DATE(created_at) = DATE_SUB(CURDATE(), INTERVAL 1 DAY) AND $salesScope")->fetchColumn();
  $weeklySales = (float) $conn->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND $salesScope")->fetchColumn();
  $weeklySalesPrev = (float) $conn->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND created_at < DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND $salesScope")->fetchColumn();
  $monthlySales = (float) $conn->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE YEAR(created_at) = YEAR(CURDATE()) AND MONTH(created_at) = MONTH(CURDATE()) AND $salesScope")->fetchColumn();
  $monthlySalesPrev = (float) $conn->query("SELECT COALESCE(SUM(total_amount),0) FROM orders WHERE YEAR(created_at) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND MONTH(created_at) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH)) AND $salesScope")->fetchColumn();
} catch (\PDOException $e) {}

$recentOrders = [];
try {
  $stmt = $conn->prepare("
    SELECT o.id, o.order_number, o.total_amount, o.order_status, o.created_at, o.order_type,
           u.first_name, u.last_name,
           GROUP_CONCAT(CONCAT(oi.quantity, 'x ', oi.item_name) SEPARATOR ', ') as items_summary,
           pay.payment_status
    FROM orders o
    JOIN users u ON u.id = o.user_id
    LEFT JOIN order_items oi ON oi.order_id = o.id
    LEFT JOIN (
      SELECT p1.* FROM payments p1
      INNER JOIN (SELECT order_id, MAX(id) AS max_id FROM payments GROUP BY order_id) p2
        ON p1.id = p2.max_id
    ) pay ON pay.order_id = o.id
    GROUP BY o.id
    ORDER BY o.created_at DESC
    LIMIT 8
  ");
  $stmt->execute();
  $recentOrders = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (\PDOException $e) {
  $recentOrders = [];
}

function dashboardMoney($value) {
  return '₱' . number_format((float) $value, 2);
}

function dashboardPctChange($current, $previous) {
  if ($previous <= 0) {
    return $current > 0 ? '+100.0%' : '—';
  }
  $pct = (($current - $previous) / $previous) * 100;
  return ($pct >= 0 ? '+' : '') . number_format($pct, 1) . '%';
}

$orderBadgeClass = [
  'Pending' => 'bg-warning text-dark',
  'Paid' => 'bg-success',
  'Preparing' => 'bg-warning text-dark',
  'Assigned' => 'bg-primary',
  'Picked Up' => 'bg-info text-dark',
  'Out for Delivery' => 'bg-warning text-dark',
  'Delivered' => 'bg-success',
  'Completed' => 'bg-success',
  'Cancelled' => 'bg-danger',
];

?><main class="main-content">
  <div class="tab-content">

    <!-- TAB 1: DASHBOARD OVERVIEW -->
    <div class="tab-pane fade show active" id="dashboard-tab">
      <div class="page-header d-flex justify-content-between align-items-center">
        <div>
          <h1 class="dashboard-heading">Dashboard Overview</h1>
          <p class="page-subtitle">Daily summaries and real-time activity performance.</p>
        </div>
      </div>

      <!-- Stat Cards -->
      <div class="row g-3 mb-3">
        <div class="col-sm-6 col-xl-3">
          <div class="stat-card d-flex align-items-center justify-content-between p-3">
            <div>
              <span class="text-muted small fw-semibold">Orders Received Today</span>
              <h4 class="fw-bold text-dark mt-1 mb-0"><?= htmlspecialchars((string) $dashboardStats['today']) ?></h4>
            </div>
            <div class="stat-icon-wrapper bg-light-success">
              <i class="fa-solid fa-receipt"></i>
            </div>
          </div>
        </div>

        <div class="col-sm-6 col-xl-3">
          <div class="stat-card d-flex align-items-center justify-content-between p-3">
            <div>
              <span class="text-muted small fw-semibold">Pending Orders & Payments</span>
              <h4 class="fw-bold text-dark mt-1 mb-0"><?= htmlspecialchars((string) $dashboardStats['pending']) ?></h4>
            </div>
            <div class="stat-icon-wrapper bg-light-warning">
              <i class="fa-solid fa-wallet"></i>
            </div>
          </div>
        </div>

        <div class="col-sm-6 col-xl-3">
          <div class="stat-card d-flex align-items-center justify-content-between p-3">
            <div>
              <span class="text-muted small fw-semibold">Preparing / Delivering</span>
              <h4 class="fw-bold text-dark mt-1 mb-0"><?= htmlspecialchars((string) $dashboardStats['preparing_delivering']) ?></h4>
            </div>
            <div class="stat-icon-wrapper bg-light-primary">
              <i class="fa-solid fa-kitchen-set"></i>
            </div>
          </div>
        </div>

        <div class="col-sm-6 col-xl-3">
          <div class="stat-card d-flex align-items-center justify-content-between p-3">
            <div>
              <span class="text-muted small fw-semibold">Completed Orders</span>
              <h4 class="fw-bold text-dark mt-1 mb-0"><?= htmlspecialchars((string) $dashboardStats['completed']) ?></h4>
            </div>
            <div class="stat-icon-wrapper bg-light-danger">
              <i class="fa-solid fa-circle-check"></i>
            </div>
          </div>
        </div>
      </div>

      <!-- Sales Summary Cards -->
      <div class="row g-3 mb-3">
        <div class="col-md-4">
          <div class="table-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="fw-bold text-success mb-0">Daily Sales</h6>
              <span class="badge bg-success-subtle text-success border border-success-subtle">Today</span>
            </div>
            <h3 class="fw-bold text-dark mb-1"><?= dashboardMoney($dailySales) ?></h3>
            <small class="text-muted"><?= dashboardPctChange($dailySales, $dailySalesPrev) ?> vs yesterday</small>
          </div>
        </div>

        <div class="col-md-4">
          <div class="table-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="fw-bold text-success mb-0">Weekly Sales</h6>
              <span class="badge bg-primary-subtle text-primary border border-primary-subtle">This Week</span>
            </div>
            <h3 class="fw-bold text-dark mb-1"><?= dashboardMoney($weeklySales) ?></h3>
            <small class="text-muted"><?= dashboardPctChange($weeklySales, $weeklySalesPrev) ?> from last week</small>
          </div>
        </div>

        <div class="col-md-4">
          <div class="table-card p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h6 class="fw-bold text-success mb-0">Monthly Sales</h6>
              <span class="badge bg-warning-subtle text-warning border border-warning-subtle">This Month</span>
            </div>
            <h3 class="fw-bold text-dark mb-1"><?= dashboardMoney($monthlySales) ?></h3>
            <small class="text-muted"><?= dashboardPctChange($monthlySales, $monthlySalesPrev) ?> from last month</small>
          </div>
        </div>
      </div>

      <!-- Recent Orders Table -->
      <div class="table-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-3">
          <h5 class="fw-bold text-success mb-0">Recent Orders</h5>
          <span class="badge bg-success-subtle text-success border border-success-subtle">Live Updates</span>
        </div>

        <div class="table-responsive">
          <table class="table table-hover align-middle table-sm mb-0 datatable-table">
            <thead class="table-light">
              <tr>
                <th>Order ID</th>
                <th>Customer</th>
                <th>Items</th>
                <th>Total</th>
                <th>Payment</th>
                <th>Status</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($recentOrders)) : ?>
                <?php foreach ($recentOrders as $order) : ?>
                  <?php
                    $orderNumber = !empty($order['order_number']) ? $order['order_number'] : ('#GB-' . str_pad((string) $order['id'], 6, '0', STR_PAD_LEFT));
                    $customerName = trim((($order['first_name'] ?? '') . ' ' . ($order['last_name'] ?? '')));
                    $itemsSummary = !empty($order['items_summary']) ? $order['items_summary'] : '—';
                    $orderTotal = dashboardMoney($order['total_amount'] ?? 0);
                    $orderStatus = $order['order_status'] ?? '—';
                    $orderBadge = $orderBadgeClass[$orderStatus] ?? 'bg-secondary';
                    $paymentStatus = $orderStatus === 'Pending' ? 'Pending' : 'Paid';
                    $paymentBadge = $orderStatus === 'Pending' ? 'bg-warning text-dark' : 'bg-success';
                    $orderJson = json_encode($order);
                  ?>
                  <tr>
                    <td class="fw-bold"><?= htmlspecialchars($orderNumber) ?></td>
                    <td><?= htmlspecialchars($customerName ?: 'Customer') ?></td>
                    <td><?= htmlspecialchars($itemsSummary) ?></td>
                    <td><?= htmlspecialchars($orderTotal) ?></td>
                    <td><span class="badge <?= $paymentBadge ?>"><?= htmlspecialchars($paymentStatus) ?></span></td>
                    <td><span class="badge <?= $orderBadge ?>"><?= htmlspecialchars($orderStatus) ?></span></td>
                    <td><button type="button" class="btn btn-xs btn-outline-secondary btn-view-order" data-bs-toggle="modal" data-bs-target="#viewOrderModal" data-order='<?= $orderJson ?>'><i class="fa-solid fa-eye"></i></button></td>
                  </tr>
                <?php endforeach; ?>
              <?php else : ?>
                <tr>
                  <td colspan="7" class="text-center text-muted py-3">No recent orders.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </div>
</main>

<!-- MODAL 2: ORDER DETAILS -->
<div class="modal fade" id="viewOrderModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow-sm">
      <div class="modal-header border-0 pb-2">
        <h5 class="modal-title fw-bold text-success" id="modalOrderTitle">Order Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body p-3">
        <div class="mb-3 pb-2 border-bottom">
          <span class="text-muted small">Customer Name:</span>
          <div class="fw-bold" id="modalCustName"></div>
        </div>

        <div class="mb-3">
          <span class="text-muted small">Items Ordered:</span>
          <ul class="list-group list-group-flush small" id="modalOrderItems">
            <li class="list-group-item text-center text-muted small">Loading items...</li>
          </ul>
        </div>

        <div class="d-flex justify-content-between fw-bold fs-6 pt-2 border-top">
          <span>Total:</span>
          <span class="text-success" id="modalOrderTotal">₱0.00</span>
        </div>
      </div>
    </div>
  </div>
</div>

<?php include '../includes/admin_footer.php'; ?>

<script>
  function escapeHtml(text) {
    return String(text)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#039;');
  }

  function money(value) {
    return '₱' + parseFloat(value || 0).toFixed(2);
  }

  $('#viewOrderModal').on('show.bs.modal', function (event) {
    const $trigger = $(event.relatedTarget);
    if (!$trigger.length) return;
    const order = $trigger.data('order');
    if (!order || !order.id) return;

    const $modal = $(this);
    const orderNumber = order.order_number || ('#GB-' + String(order.id).padStart(6, '0'));
    const customerName = ((order.first_name || '') + ' ' + (order.last_name || '')).trim() || 'Customer';
    const totalAmount = parseFloat(order.total_amount || 0);

    $modal.find('#modalOrderTitle').text('Order #' + escapeHtml(orderNumber));
    $modal.find('#modalCustName').text(escapeHtml(customerName));
    $modal.find('#modalOrderTotal').text(money(totalAmount));

    const $itemsBody = $modal.find('#modalOrderItems');
    $itemsBody.html('<li class="list-group-item text-center text-muted small">Loading items...</li>');

    $.ajax({
      url: '../includes/actions.php',
      type: 'POST',
      dataType: 'json',
      data: { form_type: 'get_order_items', order_id: order.id },
      success: function (response) {
        if (!response || !response.success || !Array.isArray(response.items)) {
          $itemsBody.html('<li class="list-group-item text-center text-muted small">Unable to load items.</li>');
          return;
        }
        if (!response.items.length) {
          $itemsBody.html('<li class="list-group-item text-center text-muted small">No items found.</li>');
          return;
        }
        $itemsBody.html(response.items.map(function (item) {
          const unitPrice = parseFloat(item.unit_price || 0);
          const qty = parseInt(item.quantity || 1, 10);
          const itemSubtotal = parseFloat(item.subtotal || unitPrice * qty);
          return `<li class="list-group-item d-flex justify-content-between px-0"><span>${escapeHtml(item.item_name)} x${qty}</span><span>${money(itemSubtotal)}</span></li>`;
        }).join(''));
      },
      error: function () {
        $itemsBody.html('<li class="list-group-item text-center text-muted small">Unable to load items.</li>');
      }
    });
  });
</script>