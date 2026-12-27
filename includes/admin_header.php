<?php

include_once 'config.php';
include_once 'auth.php';

requireLogin('../login.php');

// Maintenance mode check (non-admin users blocked)
if (getSystemSetting('maintenance_mode', '0') === '1') {
    $userRole = $_SESSION['user_data']['role'] ?? 'customer';
    if ($userRole !== 'admin') {
        http_response_code(503);
        echo '<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Under Maintenance</title>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Merriweather:ital,wght@0,700;1,400&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: "Inter", system-ui, -apple-system, sans-serif;
      background: linear-gradient(135deg, #f8f9fa 0%, #e8f0e9 100%);
      color: #232c25;
      min-height: 100vh;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 2rem;
    }
    .maintenance-card {
      background: #ffffff;
      border-radius: 16px;
      box-shadow: 0 8px 32px rgba(46, 111, 64, 0.12);
      padding: 3rem 2.5rem;
      max-width: 520px;
      width: 100%;
      text-align: center;
      border: 1px solid rgba(46, 111, 64, 0.1);
    }
    .maintenance-icon {
      width: 80px;
      height: 80px;
      margin: 0 auto 1.5rem;
      background: linear-gradient(135deg, #2e6f40 0%, #1f4d2c 100%);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      color: #fff;
      font-size: 2rem;
      box-shadow: 0 4px 16px rgba(46, 111, 64, 0.3);
    }
    .maintenance-title {
      font-family: "Merriweather", Georgia, serif;
      font-size: 1.75rem;
      font-weight: 700;
      color: #2e6f40;
      margin-bottom: 0.75rem;
    }
    .maintenance-subtitle {
      color: #5c685e;
      font-size: 1rem;
      line-height: 1.6;
      margin-bottom: 1.5rem;
    }
    .maintenance-divider {
      width: 60px;
      height: 3px;
      background: linear-gradient(90deg, #2e6f40, #c89531);
      margin: 0 auto 1.5rem;
      border-radius: 2px;
    }
    .maintenance-badge {
      display: inline-flex;
      align-items: center;
      gap: 0.5rem;
      background: rgba(46, 111, 64, 0.08);
      color: #2e6f40;
      padding: 0.5rem 1rem;
      border-radius: 999px;
      font-size: 0.85rem;
      font-weight: 600;
    }
    .maintenance-badge i {
      font-size: 0.75rem;
    }
  </style>
</head>
<body>
  <div class="maintenance-card">
    <div class="maintenance-icon">
      <i class="fa-solid fa-screwdriver-wrench"></i>
    </div>
    <h1 class="maintenance-title">Under Maintenance</h1>
    <div class="maintenance-divider"></div>
    <p class="maintenance-subtitle">We are currently performing scheduled maintenance to improve your experience. We will be back shortly. Thank you for your patience!</p>
    <span class="maintenance-badge"><i class="fa-solid fa-circle-notch fa-spin"></i> Maintenance in progress</span>
  </div>
</body>
</html>';
        exit;
    }
}

$currentPage = basename($_SERVER['PHP_SELF']);
$pageTitleMap = [
  'dashboard.php' => 'Dashboard',
  'orders.php' => 'Orders',
  'payments.php' => 'Payments',
  'deliveries.php' => 'Delivery',
  'menus.php' => 'Menu',
  'reports.php' => 'Reports',
  'settings.php' => 'Settings',
  'profile.php' => 'Profile',
  'login.php' => 'Login',
  'register.php' => 'Register'
];
$pageTitle = $pageTitleMap[$currentPage] ?? 'GoBinalot';
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo $pageTitle; ?></title>

  <!-- Bootstrap 5 CSS CDN -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- FontAwesome Icons CDN -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

  <!-- Google Fonts (Merriweather & Inter) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Merriweather:ital,wght@0,700;1,400&display=swap" rel="stylesheet">

  <link rel="icon" type="image/png" href="../img/logo.jpg">   

  <!-- DataTables CSS -->
  <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.bootstrap5.min.css">

  <link rel="stylesheet" href="../css/style.css?v=2">
</head>
<body>

  <?php if (isset($_SESSION['toast'])): ?>
    <div class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;">
      <?php $toastType = $_SESSION['toast']['type']; $toastType = in_array($toastType, ['success', 'info', 'warning', 'danger'], true) ? $toastType : 'danger'; ?>
      <div class="toast align-items-center text-bg-<?= htmlspecialchars($toastType) ?> border-0" role="alert" aria-live="assertive" aria-atomic="true">
        <div class="d-flex">
          <div class="toast-body">
            <?= htmlspecialchars($_SESSION['toast']['message']); ?>
          </div>
          <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
        </div>
      </div>
    </div>
    <?php unset($_SESSION['toast']); ?>
  <?php endif; ?>

  <header class="topbar">
    <div class="d-flex align-items-center gap-3">
      <button class="sidebar-toggle-btn" id="sidebarToggleBtn" aria-label="Toggle Sidebar">
        <i class="fa-solid fa-bars"></i>
      </button>
      <a class="navbar-brand d-flex align-items-center gap-2" href="<?= ($_SESSION['user_data']['role'] == 'admin' ? 'dashboard.php' : ($_SESSION['user_data']['role'] == 'rider' ? 'my_deliveries.php' : 'my_orders.php')); ?> ">
        <img id="restaurant-logo" src="../img/logo.jpg" alt="Binalot sa Bukid Logo" style="height: 40px; width: auto;">
        <span class="fw-bold fs-5 text-success font-heading d-none d-sm-inline"><?= htmlspecialchars(getSystemSetting('website_name', 'GoBinalot')) ?></span>
      </a>
    </div>

    <div class="ms-auto d-flex align-items-center gap-3">
      <!-- Quick Notifications -->
      <div class="dropdown">
        <button class="btn btn-light rounded-circle position-relative" type="button" id="notifBellBtn" data-bs-toggle="dropdown">
          <i class="fa-regular fa-bell text-secondary"></i>
          <span id="notifBadge" class="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle d-flex align-items-center justify-content-center" style="width:1rem;height:1rem;min-width:1rem;line-height:1;display:none;font-size:0.75rem;font-weight:700;"></span>
        </button>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 p-2" style="width: 320px;">
          <li class="dropdown-header fw-bold d-flex justify-content-between align-items-center">
            Recent Notifications
            <button type="button" id="notifMarkAllRead" class="btn btn-link btn-sm p-0 small text-muted">Mark all as read</button>
          </li>
          <li>
            <div id="notifList" class="p-1">
              <div class="dropdown-item text-center text-muted small py-2">Loading notifications...</div>
            </div>
          </li>
          <li id="notifEmpty" class="dropdown-item text-center text-muted small py-2" style="display:none;">No new alerts.</li>
        </ul>
      </div>

      <!-- Profile Dropdown -->
      <div class="dropdown">
        <a href="#" class="d-flex align-items-center gap-2 text-decoration-none dropdown-toggle" data-bs-toggle="dropdown">
          <div class="user-avatar-initials rounded-circle d-flex align-items-center justify-content-center" style="width:38px;height:38px;font-size:0.85rem;font-weight:700;color:#fff;background:var(--primary-color,#2e6f40);">
            <?= htmlspecialchars(strtoupper(substr($_SESSION['user_data']['first_name'] ?? '', 0, 1) . substr($_SESSION['user_data']['last_name'] ?? '', 0, 1)) ?: 'U') ?>
          </div>
          <span class="fw-semibold small text-dark d-none d-lg-inline"><?= $_SESSION['user_data']['first_name'] . ' ' . $_SESSION['user_data']['last_name']; ?></span>
        </a>
        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
          <li><a class="dropdown-item small" href="profile.php"><i class="fa-regular fa-user me-2"></i>Profile</a></li>
          <li><hr class="dropdown-divider"></li>
          <li><a class="dropdown-item small text-danger logout-confirm" href="../logout.php"><i class="fa-solid fa-right-from-bracket me-2"></i>Logout</a></li>
        </ul>
      </div>
    </div>
  </header>

<?php include('sidebar.php'); ?>

  <!-- Bootstrap 5 JS Bundle with Popper -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

  <!-- Custom Script to Auto-Show Toasts -->
  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const toastElList = document.querySelectorAll('.toast:not([data-manual-toast="true"])');
      const toastList = [...toastElList].map(toastEl => new bootstrap.Toast(toastEl));
      toastList.forEach(toast => toast.show());

      // Notifications
      const notifBellBtn = document.getElementById('notifBellBtn');
      const notifBadge = document.getElementById('notifBadge');
      const notifList = document.getElementById('notifList');
      const notifEmpty = document.getElementById('notifEmpty');
      const notifMarkAllRead = document.getElementById('notifMarkAllRead');
      const currentRole = <?= json_encode($_SESSION['user_data']['role'] ?? 'customer') ?>;

      const notifIconMap = {
        'Order Received': ['fa-utensils', 'text-success'],
        'New Order Received': ['fa-utensils', 'text-success'],
        'Payment Submitted': ['fa-credit-card', 'text-warning'],
        'Payment Approved': ['fa-credit-card', 'text-success'],
        'Payment Rejected': ['fa-credit-card', 'text-danger'],
        'Rider Assigned': ['fa-motorcycle', 'text-primary'],
        'New Delivery Assigned': ['fa-motorcycle', 'text-primary'],
        'Order Being Prepared': ['fa-fire', 'text-warning'],
        'Order Completed': ['fa-circle-check', 'text-success'],
        'Order Cancelled': ['fa-ban', 'text-danger'],
        'Order Picked Up': ['fa-motorcycle', 'text-info'],
        'Pickup Confirmed': ['fa-box-open', 'text-success'],
        'Out for Delivery': ['fa-motorcycle', 'text-warning'],
        'Order Delivered': ['fa-house', 'text-success'],
        'Delivery Cancelled': ['fa-ban', 'text-danger'],
      };

      function notifIcon(title) {
        const entry = notifIconMap[title] || ['fa-bell', 'text-secondary'];
        return '<i class="fa-solid ' + entry[0] + ' me-2 ' + entry[1] + '"></i>';
      }

      function notifLink(n) {
        const t = (n.title || '');
        if (currentRole === 'customer') return '../gb/my_orders.php';
        if (currentRole === 'rider') return '../gb/my_deliveries.php';
        if (t.indexOf('Payment') !== -1) return '../gb/payments.php';
        if (t.indexOf('Delivery') !== -1 || t.indexOf('Picked Up') !== -1 || t === 'Out for Delivery') return '../gb/deliveries.php';
        return '../gb/orders.php';
      }

      function isEmptyVal(v) {
        return v === null || v === undefined || v === '';
      }

      function escapeHtml(text) {
        if (!text) return '';
        return String(text)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      function fetchNotifications() {
        fetch('../includes/actions.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
          body: 'form_type=get_notifications'
        })
        .then(r => r.json())
        .then(data => {
          if (!data || !data.success) return;
          const unread = parseInt(data.unread_count || 0, 10);
          if (notifBadge) {
            notifBadge.textContent = unread;
            notifBadge.style.display = unread > 0 ? '' : 'none';
          }
          renderNotifications(data.notifications || []);
        })
        .catch(function () {});
      }

      function renderNotifications(notifications) {
        if (!notifList || !notifEmpty) return;
        if (!notifications || notifications.length === 0) {
          notifList.innerHTML = '';
          notifEmpty.style.display = '';
          return;
        }
        notifEmpty.style.display = 'none';
        notifList.innerHTML = notifications.map(function (n, idx) {
          const isRead = !isEmptyVal(n.is_read) && n.is_read !== '0';
          const rowClass = isRead ? 'bg-light' : 'bg-success-subtle';
          const orderLink = notifLink(n);
          const separator = idx > 0 ? ' border-top border-secondary border-opacity-25' : '';
          return '<a class="dropdown-item small text-wrap py-2 ' + rowClass + separator + '" ' +
            'data-notification-id="' + (n.id || '') + '" ' +
            'href="' + orderLink + '">' +
            notifIcon(n.title) +
            '<div><div class="fw-semibold">' + escapeHtml(n.title) + '</div><div class="text-muted small">' + escapeHtml(n.message) + '</div></div>' +
            '<div class="text-muted small mt-1">' + escapeHtml(n.created_at || '') + '</div>' +
            '</a>';
        }).join('');
      }

      if (notifBellBtn) {
        notifBellBtn.addEventListener('click', fetchNotifications);
      }
      fetchNotifications();

      if (notifMarkAllRead) {
        notifMarkAllRead.addEventListener('click', function (e) {
          e.preventDefault();
          fetch('../includes/actions.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
            body: 'form_type=mark_all_notifications_read'
          })
          .then(r => r.json())
          .then(data => {
            if (data && data.success) {
              fetchNotifications();
            }
          })
          .catch(function () {});
        });
      }

      // Single notification click: mark as read then navigate
      $(document).on('click', '#notifList .dropdown-item', function (e) {
        e.preventDefault();
        const $row = $(this);
        const notificationId = $row.data('notification-id');
        const orderLink = $row.attr('href');
        if (!notificationId) {
          if (orderLink) window.location.href = orderLink;
          return;
        }
        fetch('../includes/actions.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
          },
          body: 'form_type=mark_notification_read&notification_id=' + notificationId
        })
        .then(r => r.json())
        .then(function () {
          if (orderLink) window.location.href = orderLink;
          fetchNotifications();
        })
        .catch(function () {
          if (orderLink) window.location.href = orderLink;
        });
      });
    });
  </script>