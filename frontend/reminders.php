<?php
include __DIR__ . '/../backend/db.php';
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user'];

@$conn->query("CREATE TABLE IF NOT EXISTS reminders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    due_date DATE NOT NULL,
    amount DECIMAL(12,2) DEFAULT 0.00,
    status ENUM('pending','paid','overdue') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    if ($_POST['action'] == 'add_reminder') {
        $title = $conn->real_escape_string(trim($_POST['title'] ?? ''));
        $due_date = $conn->real_escape_string($_POST['due_date'] ?? '');
        $amount = floatval($_POST['amount'] ?? 0);

        if ($title === '' || $due_date === '' || $amount <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid reminder details.']);
            exit;
        }

        $stmt = $conn->prepare("INSERT INTO reminders (user_id, title, due_date, amount) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("issd", $user_id, $title, $due_date, $amount);
        echo json_encode(['success' => $stmt->execute()]);
        exit;
    }

    if ($_POST['action'] == 'mark_paid') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("UPDATE reminders SET status='paid' WHERE id=? AND user_id=?");
        $stmt->bind_param("ii", $id, $user_id);
        echo json_encode(['success' => $stmt->execute()]);
        exit;
    }

    if ($_POST['action'] == 'delete_reminder') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM reminders WHERE id=? AND user_id=?");
        $stmt->bind_param("ii", $id, $user_id);
        echo json_encode(['success' => $stmt->execute()]);
        exit;
    }
}

$conn->query("UPDATE reminders SET status='overdue' WHERE user_id=$user_id AND due_date < CURDATE() AND status='pending'");

$pending = $conn->query("SELECT * FROM reminders WHERE user_id=$user_id AND status='pending' ORDER BY due_date ASC");
$overdue = $conn->query("SELECT * FROM reminders WHERE user_id=$user_id AND status='overdue' ORDER BY due_date ASC");
$paid = $conn->query("SELECT * FROM reminders WHERE user_id=$user_id AND status='paid' ORDER BY due_date DESC LIMIT 10");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bill Reminders | SpendWise Pro</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="sidebar" id="sidebar">
        <h3 class="text-center text-gradient mb-4 mt-2"><i class="fas fa-wallet"></i> SpendWise</h3>
        <a href="dashboard.php"><i class="fas fa-chart-pie me-2"></i> Dashboard</a>
        <a href="reminders.php" class="active"><i class="fas fa-bell me-2"></i> Bill Reminders</a>
        <hr style="border-color: rgba(255,255,255,0.1);">
        <a href="logout.php" class="text-danger"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
    </div>
    <button class="mobile-menu-btn" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>

    <div class="main-content w-100">
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="text-gradient mb-0">Bill Reminders</h2>
                <p class="text-muted">Track upcoming and overdue bill payments</p>
            </div>
            <button class="btn btn-neon" data-bs-toggle="modal" data-bs-target="#addReminderModal">
                <i class="fas fa-plus me-1"></i> Add Reminder
            </button>
        </div>

        <?php if ($overdue && $overdue->num_rows > 0): ?>
            <div class="glass-card mb-4">
                <h5 class="mb-3 text-danger"><i class="fas fa-exclamation-triangle me-1"></i>Overdue Bills</h5>
                <div class="row g-3">
                    <?php while ($r = $overdue->fetch_assoc()): ?>
                    <div class="col-md-4">
                        <div class="widget-card border border-danger border-opacity-25">
                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($r['title']) ?></h6>
                            <p class="text-danger mb-1 small">Due: <?= date('d M Y', strtotime($r['due_date'])) ?></p>
                            <h5 class="text-danger fw-bold">&#8377;<?= number_format($r['amount'], 2) ?></h5>
                            <div class="d-flex gap-2 mt-3">
                                <button class="btn btn-sm btn-success" onclick="markPaid(<?= $r['id'] ?>)">Mark Paid</button>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteReminder(<?= $r['id'] ?>)">Delete</button>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="glass-card mb-4">
            <h5 class="mb-3"><i class="fas fa-clock text-warning me-1"></i>Upcoming Bills</h5>
            <?php if ($pending && $pending->num_rows > 0): ?>
                <div class="row g-3">
                    <?php while ($r = $pending->fetch_assoc()):
                        $days_left = (strtotime($r['due_date']) - strtotime(date('Y-m-d'))) / 86400;
                        $urgency = $days_left <= 3 ? 'danger' : ($days_left <= 7 ? 'warning' : 'info');
                    ?>
                    <div class="col-md-4">
                        <div class="widget-card">
                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($r['title']) ?></h6>
                            <p class="text-<?= $urgency ?> mb-1 small">
                                Due: <?= date('d M Y', strtotime($r['due_date'])) ?> (<?= max(0, ceil($days_left)) ?> days)
                            </p>
                            <h5 class="text-warning fw-bold">&#8377;<?= number_format($r['amount'], 2) ?></h5>
                            <div class="d-flex gap-2 mt-3">
                                <button class="btn btn-sm btn-success" onclick="markPaid(<?= $r['id'] ?>)">Mark Paid</button>
                                <button class="btn btn-sm btn-outline-danger" onclick="deleteReminder(<?= $r['id'] ?>)">Delete</button>
                            </div>
                        </div>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="text-muted text-center py-3 mb-0">No upcoming bills.</p>
            <?php endif; ?>
        </div>

        <?php if ($paid && $paid->num_rows > 0): ?>
            <div class="glass-card">
                <h5 class="mb-3"><i class="fas fa-check-circle text-success me-1"></i>Recently Paid</h5>
                <div class="table-responsive">
                    <table class="table table-hover table-borderless align-middle">
                        <thead>
                            <tr><th>Title</th><th>Due Date</th><th class="text-end">Amount</th></tr>
                        </thead>
                        <tbody>
                        <?php while ($r = $paid->fetch_assoc()): ?>
                            <tr>
                                <td class="fw-bold"><?= htmlspecialchars($r['title']) ?></td>
                                <td class="text-muted"><?= date('d M Y', strtotime($r['due_date'])) ?></td>
                                <td class="text-end text-success fw-bold">&#8377;<?= number_format($r['amount'], 2) ?></td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="modal fade" id="addReminderModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content glass-modal">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-gradient">Add Bill Reminder</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <form id="addReminderForm">
                        <div class="mb-3">
                            <label class="form-label text-muted small">Bill Title</label>
                            <input type="text" name="title" class="form-control glass-input" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small">Due Date</label>
                            <input type="date" name="due_date" class="form-control glass-input" min="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label text-muted small">Amount (&#8377;)</label>
                            <input type="number" name="amount" class="form-control glass-input" step="0.01" min="1" required>
                        </div>
                        <button type="submit" class="btn btn-neon w-100">Add Reminder</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function postData(data, callback) {
            const fd = new FormData();
            for (const key in data) fd.append(key, data[key]);
            fetch('reminders.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(callback)
                .catch(e => alert('Error: ' + e.message));
        }

        document.getElementById('addReminderForm').addEventListener('submit', function(e) {
            e.preventDefault();
            const fd = new FormData(this);
            fd.append('action', 'add_reminder');
            fetch('reminders.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(d => {
                    if (d.success) {
                        location.reload();
                    } else {
                        alert(d.message || 'Failed to add reminder.');
                    }
                });
        });

        function markPaid(id) {
            postData({ action: 'mark_paid', id: id }, d => { if (d.success) location.reload(); });
        }

        function deleteReminder(id) {
            if (!confirm('Delete this reminder?')) return;
            postData({ action: 'delete_reminder', id: id }, d => { if (d.success) location.reload(); });
        }

        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('sidebar-open');
        }
    </script>
</body>
</html>

