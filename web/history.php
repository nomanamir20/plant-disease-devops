<?php
session_start();
require_once 'config.php';
require_once 'db_connect.php';

// Pagination settings
$recordsPerPage = 10;
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$offset = ($page - 1) * $recordsPerPage;

// Get total records count
$totalResult = mysqli_query($conn, "SELECT COUNT(*) as total FROM predictions");
$totalRow    = mysqli_fetch_assoc($totalResult);
$totalRecords = $totalRow['total'];
$totalPages   = ceil($totalRecords / $recordsPerPage);

// Fetch predictions with pagination
$query = "SELECT * FROM predictions 
          ORDER BY created_at DESC 
          LIMIT $recordsPerPage OFFSET $offset";
$result = mysqli_query($conn, $query);

// Handle delete request
if (isset($_GET['delete']) && is_numeric($_GET['delete'])) {
    $deleteId = intval($_GET['delete']);
    mysqli_query($conn, "DELETE FROM predictions WHERE id = $deleteId");
    header('Location: history.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan History — Plant Disease Detector</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            background: linear-gradient(135deg, #1a472a 0%, #2d6a4f 50%, #40916c 100%);
            min-height: 100vh;
        }
        .navbar {
            background: rgba(0,0,0,0.3) !important;
        }
        .card {
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        .table th {
            background: #1b4332;
            color: white;
        }
        .table-hover tbody tr:hover {
            background: #e8f5e9;
        }
        .badge-disease {
            font-size: 0.85rem;
            padding: 6px 12px;
            border-radius: 50px;
        }
        .pagination .page-link {
            color: #1b4332;
        }
        .pagination .page-item.active .page-link {
            background: #1b4332;
            border-color: #1b4332;
        }
        .stats-card {
            border-radius: 15px;
            border: none;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-dark navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4" href="index.php">
            🌿 Plant Disease Detector
        </a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link text-white" href="index.php">Home</a>
            <a class="nav-link text-white" href="compare.php">Compare Models</a>
            <a class="nav-link text-white active" href="history.php">History</a>
        </div>
    </div>
</nav>

<div class="container py-4">

    <!-- Page Title -->
    <div class="text-center text-white mb-4">
        <h2 class="fw-bold">📋 Scan History</h2>
        <p class="lead">All previous plant disease detections</p>
    </div>

    <?php
    // Statistics
    $statsQuery  = mysqli_query($conn, 
        "SELECT COUNT(*) as total FROM predictions");
    $statsRow    = mysqli_fetch_assoc($statsQuery);
    $total       = $statsRow['total'];

    $healthyQuery = mysqli_query($conn, 
        "SELECT COUNT(*) as total FROM predictions 
         WHERE disease LIKE '%healthy%'");
    $healthyRow   = mysqli_fetch_assoc($healthyQuery);
    $healthy      = $healthyRow['total'];

    $diseasedQuery = mysqli_query($conn, 
        "SELECT COUNT(*) as total FROM predictions 
         WHERE disease NOT LIKE '%healthy%'");
    $diseasedRow   = mysqli_fetch_assoc($diseasedQuery);
    $diseased      = $diseasedRow['total'];

    $avgQuery = mysqli_query($conn, 
        "SELECT AVG(confidence) as avg_conf FROM predictions");
    $avgRow   = mysqli_fetch_assoc($avgQuery);
    $avgConf  = round($avgRow['avg_conf'] ?? 0, 1);
    ?>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card stats-card p-3 text-center">
                <div class="fs-1">🔍</div>
                <div class="fs-2 fw-bold text-primary"><?php echo $total; ?></div>
                <div class="text-muted">Total Scans</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card p-3 text-center">
                <div class="fs-1">✅</div>
                <div class="fs-2 fw-bold text-success"><?php echo $healthy; ?></div>
                <div class="text-muted">Healthy Plants</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card p-3 text-center">
                <div class="fs-1">⚠️</div>
                <div class="fs-2 fw-bold text-danger"><?php echo $diseased; ?></div>
                <div class="text-muted">Diseased Plants</div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card stats-card p-3 text-center">
                <div class="fs-1">🎯</div>
                <div class="fs-2 fw-bold text-warning"><?php echo $avgConf; ?>%</div>
                <div class="text-muted">Avg Confidence</div>
            </div>
        </div>
    </div>

    <!-- History Table -->
    <div class="card p-4 mb-4">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-success mb-0">
                📊 Detection History
            </h5>
            <span class="badge bg-success">
                Total: <?php echo $totalRecords; ?> records
            </span>
        </div>

        <?php if ($totalRecords == 0): ?>
        <div class="text-center py-5">
            <div class="fs-1">🌿</div>
            <h5 class="text-muted">No scans yet!</h5>
            <p class="text-muted">Upload a leaf image to get started.</p>
            <a href="index.php" class="btn btn-success">
                🔍 Scan First Leaf
            </a>
        </div>

        <?php else: ?>

        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Image Name</th>
                        <th>Disease Detected</th>
                        <th>Confidence</th>
                        <th>Status</th>
                        <th>Date & Time</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $counter = $offset + 1;
                    while ($row = mysqli_fetch_assoc($result)):
                        $isHealthy = strpos($row['disease'], 'healthy') !== false;
                        $badgeClass = $isHealthy ? 'success' : 'danger';
                        $statusIcon = $isHealthy ? '✅' : '⚠️';
                        $statusText = $isHealthy ? 'Healthy' : 'Diseased';
                        $diseaseDisplay = str_replace(
                            ['_', '___'], 
                            [' ', ' — '], 
                            $row['disease']
                        );
                        $confClass = $row['confidence'] >= 90 ? 'success' : 
                                    ($row['confidence'] >= 70 ? 'warning' : 'danger');
                    ?>
                    <tr>
                        <td><?php echo $counter++; ?></td>
                        <td>
                            <small class="text-muted">
                                <?php echo htmlspecialchars(
                                    substr($row['image_name'], 0, 30) . 
                                    (strlen($row['image_name']) > 30 ? '...' : '')
                                ); ?>
                            </small>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $badgeClass; ?> 
                                         badge-disease">
                                <?php echo $statusIcon . ' ' . 
                                      htmlspecialchars($diseaseDisplay); ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" 
                                     style="height:15px; border-radius:50px;">
                                    <div class="progress-bar bg-<?php echo $confClass; ?>"
                                         style="width:<?php echo $row['confidence']; ?>%">
                                    </div>
                                </div>
                                <span class="text-<?php echo $confClass; ?> fw-bold">
                                    <?php echo $row['confidence']; ?>%
                                </span>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-<?php echo $badgeClass; ?>">
                                <?php echo $statusText; ?>
                            </span>
                        </td>
                        <td>
                            <small>
                                <?php echo date('d M Y', 
                                    strtotime($row['created_at'])); ?>
                                <br>
                                <span class="text-muted">
                                    <?php echo date('h:i A', 
                                        strtotime($row['created_at'])); ?>
                                </span>
                            </small>
                        </td>
                        <td>
                           <button class="btn btn-sm btn-outline-danger delete-btn"
        data-id="<?php echo $row['id']; ?>"
        style="border-radius: 50px;">
    🗑️
</button>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <nav class="mt-3">
            <ul class="pagination justify-content-center">
                <li class="page-item <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page-1; ?>">
                        ← Previous
                    </a>
                </li>
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <li class="page-item <?php echo $page == $i ? 'active' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $i; ?>">
                        <?php echo $i; ?>
                    </a>
                </li>
                <?php endfor; ?>
                <li class="page-item <?php echo $page >= $totalPages ? 'disabled' : ''; ?>">
                    <a class="page-link" href="?page=<?php echo $page+1; ?>">
                        Next →
                    </a>
                </li>
            </ul>
        </nav>
        <?php endif; ?>

        <?php endif; ?>
    </div>

    <!-- Back Button -->
    <div class="text-center">
        <a href="index.php"
           class="btn btn-success fw-bold"
           style="border-radius:50px; padding:12px 40px;">
            🔍 Scan Another Leaf
        </a>
    </div>

</div>


<!-- Custom Delete Modal -->
<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 20px; border: none;">
            <div class="modal-body text-center p-5">
                <div style="font-size: 4rem;">🗑️</div>
                <h4 class="fw-bold mt-3">Delete Record?</h4>
                <p class="text-muted">
                    Are you sure you want to delete this scan record?
                    <br>
                    <strong>This action cannot be undone.</strong>
                </p>
                <div class="d-flex gap-3 justify-content-center mt-4">
                    <button type="button"
                            class="btn btn-secondary fw-bold px-4"
                            style="border-radius: 50px;"
                            data-bs-dismiss="modal">
                        ❌ Cancel
                    </button>
                    <a href="#"
                       id="confirmDelete"
                       class="btn btn-danger fw-bold px-4"
                       style="border-radius: 50px;">
                        🗑️ Yes, Delete
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Custom Delete Modal
document.querySelectorAll('.delete-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        const id = this.getAttribute('data-id');
        document.getElementById('confirmDelete').href = 
            'history.php?delete=' + id;
        const modal = new bootstrap.Modal(
            document.getElementById('deleteModal')
        );
        modal.show();
    });
});
</script>


</body>
</html>