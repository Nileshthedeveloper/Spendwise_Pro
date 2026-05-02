<?php
// ============================================================
// FILE: dashboard.php
// PURPOSE: Main Dashboard - The core page of SpendWise Pro
// DESCRIPTION: This is the main page users see after login.
//              It displays:
//              1. Overview cards (total expenses, this month, etc.)
//              2. Add/Delete expense functionality (AJAX)
//              3. Recent transactions table
//              4. Charts (Pie chart + Bar chart using Chart.js)
//
// KEY CONCEPTS USED:
//   1. Session-based authentication (redirect if not logged in)
//   2. CRUD operations (Create, Read, Delete expenses)
//   3. AJAX with Fetch API (add/delete without page reload)
//   4. SQL Aggregate functions (SUM, COUNT, GROUP BY)
//   5. Chart.js library for data visualization
//   6. Prepared Statements for secure database queries
// ============================================================

// Include database connection
include __DIR__ . '/../backend/db.php';

// --- AUTHENTICATION CHECK ---
// If user is NOT logged in (no session), redirect to login page
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Get the logged-in user's ID from session
$user_id = $_SESSION['user'];

// ============================================================
// SECTION 1: HANDLE AJAX REQUESTS (POST)
// ============================================================
// When JavaScript sends a POST request with an 'action' parameter,
// we handle it here and return JSON response

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {

    // Tell browser we're returning JSON, not HTML
    header('Content-Type: application/json');

    // --- ACTION: Add a new expense ---
    if ($_POST['action'] == 'add_expense') {
        // Sanitize inputs to prevent SQL injection
        $desc        = $conn->real_escape_string($_POST['description']);
        $amount      = floatval($_POST['amount']);  // Convert to number
        $category    = $conn->real_escape_string($_POST['category']);
        $expense_date = $conn->real_escape_string($_POST['expense_date']);

        if (empty($expense_date) || strtotime($expense_date) > strtotime(date('Y-m-d'))) {
            echo json_encode(['success' => false, 'message' => 'Future expense dates are not allowed.']);
            exit;
        }

        // Use Prepared Statement for security
        // The '?' marks are placeholders that get filled safely
        $stmt = $conn->prepare(
            "INSERT INTO expenses (user_id, description, amount, category, expense_date) 
             VALUES (?, ?, ?, ?, ?)"
        );
        // Bind parameters: i=integer, s=string, d=double(decimal)
        $stmt->bind_param("isdss", $user_id, $desc, $amount, $category, $expense_date);

        // Execute and return result as JSON
        echo json_encode(['success' => $stmt->execute()]);
        exit;
    }

    // --- ACTION: Delete an expense ---
    if ($_POST['action'] == 'delete_expense') {
        $id = intval($_POST['id']);  // Convert to integer for safety

        // Only delete if expense belongs to this user (security)
        $stmt = $conn->prepare("DELETE FROM expenses WHERE id=? AND user_id=?");
        $stmt->bind_param("ii", $id, $user_id);

        echo json_encode(['success' => $stmt->execute()]);
        exit;
    }
}

// ============================================================
// SECTION 2: FETCH DATA FOR DASHBOARD DISPLAY
// ============================================================

// --- 2.1: Get user's name ---
$user_query = $conn->query("SELECT full_name FROM users WHERE id=$user_id");
$user = $user_query->fetch_assoc();
$user_name = $user['full_name'] ?? $_SESSION['full_name'] ?? 'User';

// --- 2.2: Total expenses (all time) ---
// SUM() adds up all amounts, ?? 0 means "if null, use 0"
$all_query = $conn->query(
    "SELECT SUM(amount) as total FROM expenses WHERE user_id=$user_id"
);
$all_total = $all_query->fetch_assoc()['total'] ?? 0;

// --- 2.3: This month's expenses ---
// MONTH(expense_date) extracts the month number from the date
// CURDATE() gives today's date
$month_query = $conn->query(
    "SELECT SUM(amount) as total FROM expenses 
     WHERE user_id=$user_id 
     AND MONTH(expense_date) = MONTH(CURDATE()) 
     AND YEAR(expense_date) = YEAR(CURDATE())"
);
$monthly_total = $month_query->fetch_assoc()['total'] ?? 0;

// --- 2.4: Today's expenses ---
$today_query = $conn->query(
    "SELECT SUM(amount) as total FROM expenses 
     WHERE user_id=$user_id 
     AND expense_date = CURDATE()"
);
$today_total = $today_query->fetch_assoc()['total'] ?? 0;

// --- 2.5: Count of total transactions ---
$count_query = $conn->query(
    "SELECT COUNT(*) as cnt FROM expenses WHERE user_id=$user_id"
);
$total_count = $count_query->fetch_assoc()['cnt'] ?? 0;

// --- 2.6: Recent 10 transactions (newest first) ---
// ORDER BY expense_date DESC shows the latest expenses on top
// LIMIT 10 shows only the last 10 records
$transactions = $conn->query(
    "SELECT * FROM expenses 
     WHERE user_id=$user_id 
     ORDER BY expense_date DESC, id DESC 
     LIMIT 10"
);

// --- 2.7: Category-wise totals for Pie Chart ---
// GROUP BY category groups rows by category name
// So we get: Food=450, Travel=1780, Bills=2399, etc.
$cat_query = $conn->query(
    "SELECT category, SUM(amount) as total 
     FROM expenses 
     WHERE user_id=$user_id 
     AND MONTH(expense_date) = MONTH(CURDATE()) 
     GROUP BY category 
     ORDER BY total DESC"
);
$categories = [];
while ($row = $cat_query->fetch_assoc()) {
    $categories[] = $row;
}

// --- 2.8: Monthly totals for Bar Chart (last 6 months) ---
// DATE_FORMAT formats dates like "Apr 2026", "Mar 2026"
// DATE_SUB subtracts 6 months from today
$trend_query = $conn->query(
    "SELECT DATE_FORMAT(expense_date, '%b %Y') as month_label, 
            SUM(amount) as total 
     FROM expenses 
     WHERE user_id=$user_id 
     AND expense_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH) 
     GROUP BY month_label 
     ORDER BY MIN(expense_date)"
);
$monthly_trend = [];
while ($row = $trend_query->fetch_assoc()) {
    $monthly_trend[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | SpendWise Pro</title>

    <!-- External CSS Libraries -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">

    <!-- Chart.js - JavaScript library for creating charts -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>

<body>

    <!-- ============================== -->
    <!-- SIDEBAR NAVIGATION             -->
    <!-- ============================== -->
    <!-- 
        The sidebar contains navigation links.
        On mobile, it's hidden and toggled with a button.
    -->
    <div class="sidebar" id="sidebar">
        <h3 class="text-center text-gradient mb-4 mt-2">
            <i class="fas fa-wallet"></i> SpendWise
        </h3>
        <a href="dashboard.php" class="active">
            <i class="fas fa-chart-pie me-2"></i> Dashboard
        </a>
        <a href="reminders.php">
            <i class="fas fa-bell me-2"></i> Bill Reminders
        </a>
        <hr style="border-color: rgba(255,255,255,0.1);">
        <a href="logout.php" class="text-danger">
            <i class="fas fa-sign-out-alt me-2"></i> Logout
        </a>
    </div>

    <!-- Mobile Menu Button (visible only on small screens) -->
    <button class="mobile-menu-btn" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>

    <!-- ============================== -->
    <!-- MAIN CONTENT AREA              -->
    <!-- ============================== -->
    <div class="main-content w-100">

        <!-- === HEADER: Welcome message + Add Expense button === -->
        <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap">
            <div>
                <h2 class="mb-0">
                    Welcome, <span class="text-gradient"><?= htmlspecialchars($user_name) ?></span>
                </h2>
                <p class="text-muted">Here's your financial summary</p>
            </div>
            <!-- Button to open Add Expense modal -->
            <button class="btn btn-neon" data-bs-toggle="modal" data-bs-target="#addExpenseModal">
                <i class="fas fa-plus me-1"></i> Add Expense
            </button>
        </div>

        <!-- ============================== -->
        <!-- OVERVIEW CARDS (4 cards)       -->
        <!-- ============================== -->
        <!-- 
            These cards show key financial metrics at a glance.
            Bootstrap grid: col-md-3 = 4 cards in a row on desktop
                           col-6 = 2 cards per row on mobile
        -->
        <div class="row g-4 mb-4">

            <!-- Card 1: Total Expenses (All Time) -->
            <div class="col-md-3 col-6">
                <div class="widget-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-1 small">Total Expenses</p>
                            <h3 class="text-warning fw-bold">&#8377;<?= number_format($all_total, 2) ?></h3>
                        </div>
                        <div class="icon-box bg-warning bg-opacity-10 text-warning">
                            <i class="fas fa-receipt"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: This Month's Expenses -->
            <div class="col-md-3 col-6">
                <div class="widget-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-1 small">This Month</p>
                            <h3 class="text-info fw-bold">&#8377;<?= number_format($monthly_total, 2) ?></h3>
                        </div>
                        <div class="icon-box bg-info bg-opacity-10 text-info">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 3: Today's Expenses -->
            <div class="col-md-3 col-6">
                <div class="widget-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-1 small">Today</p>
                            <h3 class="text-success fw-bold">&#8377;<?= number_format($today_total, 2) ?></h3>
                        </div>
                        <div class="icon-box bg-success bg-opacity-10 text-success">
                            <i class="fas fa-clock"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 4: Total Transactions Count -->
            <div class="col-md-3 col-6">
                <div class="widget-card">
                    <div class="d-flex justify-content-between">
                        <div>
                            <p class="text-muted mb-1 small">Transactions</p>
                            <h3 class="text-primary fw-bold"><?= $total_count ?></h3>
                        </div>
                        <div class="icon-box bg-primary bg-opacity-10 text-primary">
                            <i class="fas fa-list"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ============================== -->
        <!-- CHARTS SECTION                 -->
        <!-- ============================== -->
        <!-- 
            Two charts:
            1. Monthly Spending Bar Chart (tracks spending over 6 months)
            2. Category Doughnut Chart (shows category-wise breakdown)
        -->
        <div class="row g-4 mb-4">
            <!-- Bar Chart: Monthly Spending Trend -->
            <div class="col-md-8">
                <div class="glass-card">
                    <h5 class="mb-3">
                        <i class="fas fa-chart-bar text-info"></i> Monthly Spending Trend
                    </h5>
                    <!-- Canvas element where Chart.js renders the chart -->
                    <canvas id="monthlyChart" height="200"></canvas>
                </div>
            </div>

            <!-- Doughnut Chart: Category Breakdown -->
            <div class="col-md-4">
                <div class="glass-card">
                    <h5 class="mb-3">
                        <i class="fas fa-chart-pie text-info"></i> Category Breakdown
                    </h5>
                    <canvas id="categoryChart" height="260"></canvas>
                </div>
            </div>
        </div>

        <!-- ============================== -->
        <!-- RECENT TRANSACTIONS TABLE      -->
        <!-- ============================== -->
        <div class="glass-card mb-4">
            <h5 class="mb-3">
                <i class="fas fa-history text-info"></i> Recent Transactions
            </h5>

            <!-- Category Filter Buttons -->
            <div class="mb-3 d-flex flex-wrap gap-2">
                <button class="btn btn-sm btn-outline-secondary active filter-btn"
                    onclick="filterTable('all', this)">All</button>
                <button class="btn btn-sm btn-outline-secondary filter-btn"
                    onclick="filterTable('Food', this)"> Food</button>
                <button class="btn btn-sm btn-outline-secondary filter-btn"
                    onclick="filterTable('Travel', this)">Travel</button>
                <button class="btn btn-sm btn-outline-secondary filter-btn"
                    onclick="filterTable('Bills', this)">Bills</button>
                <button class="btn btn-sm btn-outline-secondary filter-btn"
                    onclick="filterTable('Shopping', this)">Shopping</button>
                <button class="btn btn-sm btn-outline-secondary filter-btn"
                    onclick="filterTable('Groceries', this)">Groceries</button>
            </div>

            <!-- Transactions Table -->
            <div class="table-responsive">
                <table class="table table-hover table-borderless align-middle" id="expenseTable">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Description</th>
                            <th>Category</th>
                            <th class="text-end">Amount</th>
                            <th class="text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- 
                            PHP while loop: iterates through each expense record
                            fetch_assoc() converts each database row into an array
                        -->
                        <?php if ($transactions && $transactions->num_rows > 0): ?>
                            <?php while ($row = $transactions->fetch_assoc()): ?>
                                <tr data-category="<?= htmlspecialchars($row['category']) ?>">
                                    <td class="text-muted">
                                        <?= date('d M Y', strtotime($row['expense_date'])) ?>
                                    </td>
                                    <td class="fw-bold">
                                        <?= htmlspecialchars($row['description']) ?>
                                    </td>
                                    <td>
                                        <span class="badge"><?= htmlspecialchars($row['category']) ?></span>
                                    </td>
                                    <td class="text-end text-warning fw-bold">
                                        &#8377;<?= number_format($row['amount'], 2) ?>
                                    </td>
                                    <td class="text-end">
                                        <!-- Delete button calls JavaScript function -->
                                        <button class="btn btn-sm btn-outline-danger"
                                            onclick="deleteExpense(<?= $row['id'] ?>)">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="fas fa-inbox fa-2x mb-2 d-block"></i>
                                    No expenses yet. Click "Add Expense" to start tracking!
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div><!-- /main-content -->

    <!-- ============================== -->
    <!-- ADD EXPENSE MODAL (Popup Form) -->
    <!-- ============================== -->
    <!-- 
        Bootstrap Modal: A popup that appears when "Add Expense" is clicked
        data-bs-toggle="modal" and data-bs-target="#addExpenseModal" on the 
        button connect it to this modal
    -->
    <div class="modal fade" id="addExpenseModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content glass-modal">
                <div class="modal-header border-0">
                    <h5 class="modal-title text-gradient">Add New Expense</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <!-- 
                        This form is submitted via JavaScript (AJAX), not traditional POST
                        id="addExpenseForm" is used to attach the JS event listener
                    -->
                    <form id="addExpenseForm">
                        <!-- Description -->
                        <div class="mb-3">
                            <label class="form-label text-muted small">Description</label>
                            <input type="text" name="description" class="form-control glass-input"
                                placeholder="What did you spend on?" required>
                        </div>

                        <!-- Amount -->
                        <div class="mb-3">
                            <label class="form-label text-muted small">Amount (&#8377;)</label>
                            <input type="number" name="amount" class="form-control glass-input"
                                placeholder="0.00" step="0.01" min="1" required>
                        </div>

                        <!-- Category Dropdown -->
                        <div class="mb-3">
                            <label class="form-label text-muted small">Category</label>
                            <select name="category" class="form-control glass-input" required>
                                <option value="Food">Food & Dining</option>
                                <option value="Travel">Travel</option>
                                <option value="Bills">Bills & Utilities</option>
                                <option value="Shopping">Shopping</option>
                                <option value="Entertainment">Entertainment</option>
                                <option value="Groceries">Groceries</option>
                                <option value="Health">Health</option>
                                <option value="Education">Education</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>

                        <!-- Date -->
                        <div class="mb-3">
                            <label class="form-label text-muted small">Date</label>
                            <input type="date" name="expense_date" class="form-control glass-input"
                                value="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d') ?>" required>
                        </div>

                        <!-- Submit Button -->
                        <button type="submit" class="btn btn-neon w-100">
                            <i class="fas fa-plus me-1"></i> Add Expense
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- ============================== -->
    <!-- JAVASCRIPT SECTION             -->
    <!-- ============================== -->
    <!-- Bootstrap JS for modals -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // ============================================================
        // PART 1: CHART.JS CONFIGURATION
        // ============================================================
        // Chart.js is a JavaScript library that creates beautiful charts
        // We use <canvas> elements as containers, then draw charts on them

        // Set default styles for all charts
        Chart.defaults.color = '#94a3b8'; // Text color (grey)
        Chart.defaults.borderColor = 'rgba(255,255,255,0.05)'; // Grid line color

        // --- BAR CHART: Monthly Spending Trend ---
        // PHP's json_encode() converts PHP array to JavaScript array
        const monthlyData = <?= json_encode($monthly_trend) ?>;

        new Chart(document.getElementById('monthlyChart'), {
            type: 'bar', // Type of chart: bar, line, pie, doughnut, etc.
            data: {
                // X-axis labels (month names)
                labels: monthlyData.map(d => d.month_label),
                datasets: [{
                    label: 'Spending (₹)',
                    // Y-axis values (amounts)
                    data: monthlyData.map(d => parseFloat(d.total)),
                    // Visual styling
                    backgroundColor: 'rgba(0, 242, 254, 0.3)', // Bar fill color
                    borderColor: '#00f2fe', // Bar border color
                    borderWidth: 2,
                    borderRadius: 8 // Rounded bar corners
                }]
            },
            options: {
                responsive: true, // Adjusts to container size
                plugins: {
                    legend: {
                        display: false
                    }
                }, // Hide legend
                scales: {
                    y: {
                        beginAtZero: true,
                        // Format Y-axis labels as ₹1,000
                        ticks: {
                            callback: v => '₹' + v.toLocaleString()
                        }
                    }
                }
            }
        });

        // --- DOUGHNUT CHART: Category Breakdown ---
        const catData = <?= json_encode($categories) ?>;
        // Colors for each category slice
        const catColors = [
            '#00f2fe', '#4facfe', '#fbbf24', '#ef4444',
            '#10b981', '#a78bfa', '#f472b6', '#fb923c', '#94a3b8'
        ];

        new Chart(document.getElementById('categoryChart'), {
            type: 'doughnut', // Doughnut = Pie chart with a hole
            data: {
                labels: catData.map(c => c.category),
                datasets: [{
                    data: catData.map(c => parseFloat(c.total)),
                    backgroundColor: catColors.slice(0, catData.length),
                    borderWidth: 0
                }]
            },
            options: {
                responsive: true,
                cutout: '65%', // Size of the hole (65% = thin ring)
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 12,
                            usePointStyle: true
                        }
                    }
                }
            }
        });

        // ============================================================
        // PART 2: AJAX FUNCTIONS (Add & Delete without page reload)
        // ============================================================
        // AJAX = Asynchronous JavaScript And XML
        // It lets us communicate with the server WITHOUT reloading the page
        // We use the modern Fetch API instead of the older XMLHttpRequest

        /**
         * Add Expense via AJAX
         * When the form is submitted, this function:
         * 1. Prevents the default form submission (page reload)
         * 2. Collects all form data
         * 3. Sends it to dashboard.php as a POST request
         * 4. Reloads the page on success to show the new expense
         */
        document.getElementById('addExpenseForm').addEventListener('submit', function(e) {
            e.preventDefault(); // Stop normal form submission

            // FormData collects all input values from the form
            const formData = new FormData(this);
            formData.append('action', 'add_expense'); // Tell PHP which action to perform

            // Fetch API sends the data to the server
            fetch('dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json()) // Parse JSON response
                .then(data => {
                    if (data.success) {
                        location.reload(); // Refresh page to show new expense
                    } else {
                        alert(data.message || 'Failed to add expense. Please try again.');
                    }
                })
                .catch(error => alert('Error: ' + error.message));
        });

        /**
         * Delete Expense via AJAX
         * Called when the trash icon is clicked on a transaction row
         * @param {number} id - The expense ID to delete
         */
        function deleteExpense(id) {
            // Confirm before deleting (shows browser confirmation dialog)
            if (!confirm('Are you sure you want to delete this expense?')) return;

            // Create form data with action and expense ID
            const formData = new FormData();
            formData.append('action', 'delete_expense');
            formData.append('id', id);

            fetch('dashboard.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) location.reload();
                })
                .catch(error => alert('Error: ' + error.message));
        }

        // ============================================================
        // PART 3: TABLE FILTER (Client-side filtering)
        // ============================================================
        /**
         * Filter the transactions table by category
         * This works entirely on the client side (no server request)
         * It simply shows/hides table rows based on their data-category attribute
         * 
         * @param {string} category - The category to filter by ('all' shows everything)
         * @param {HTMLElement} btn - The clicked button element
         */
        function filterTable(category, btn) {
            // Remove 'active' class from all filter buttons
            document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
            // Add 'active' class to the clicked button
            btn.classList.add('active');

            // Loop through all table rows
            document.querySelectorAll('#expenseTable tbody tr').forEach(row => {
                if (category === 'all') {
                    row.style.display = ''; // Show all rows
                } else {
                    // Show only rows matching the selected category
                    row.style.display = row.dataset.category === category ? '' : 'none';
                }
            });
        }

        // ============================================================
        // PART 4: MOBILE SIDEBAR TOGGLE
        // ============================================================
        /**
         * Toggle sidebar visibility on mobile devices
         * Adds/removes the 'sidebar-open' class which controls
         * the CSS transform (slide in/out animation)
         */
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('sidebar-open');
        }
    </script>
</body>

</html>