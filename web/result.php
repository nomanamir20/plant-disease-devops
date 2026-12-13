<?php
session_start();

// Redirect if no result in session
if (!isset($_SESSION['result'])) {
    header('Location: index.php');
    exit();
}

$result   = $_SESSION['result'];
$filename = $_SESSION['filename'] ?? 'Unknown';

$disease    = $result['disease'] ?? 'Unknown';
$confidence = $result['confidence'] ?? 0;
$heatmap    = $result['heatmap'] ?? '';
$treatment  = $result['treatment'] ?? 'No treatment info available.';

// Format disease name for display
$diseaseDisplay = str_replace(['_', '___'], [' ', ' — '], $disease);

// Set badge color based on disease
if (strpos($disease, 'healthy') !== false || strpos($disease, 'Healthy') !== false) {
    $badgeClass = 'success';
    $icon = '✅';
    $status = 'Healthy Plant';
} else {
    $badgeClass = 'danger';
    $icon = '⚠️';
    $status = 'Disease Detected';
}

// Set confidence color
if ($confidence >= 90) {
    $confClass = 'success';
} elseif ($confidence >= 70) {
    $confClass = 'warning';
} else {
    $confClass = 'danger';
}

// Format treatment text
$treatmentLines = explode('\n', $treatment);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detection Result — Plant Disease Detector</title>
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
        .image-card {
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .image-card img {
            width: 100%;
            height: 280px;
            object-fit: cover;
        }
        .image-label {
            background: rgba(0,0,0,0.7);
            color: white;
            text-align: center;
            padding: 8px;
            font-weight: bold;
        }
        .disease-badge {
            font-size: 1.1rem;
            padding: 10px 20px;
            border-radius: 50px;
        }
        .confidence-bar {
            height: 25px;
            border-radius: 50px;
            font-weight: bold;
        }
        .treatment-item {
            padding: 8px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .treatment-item:last-child {
            border-bottom: none;
        }
        .btn-scan {
            background: linear-gradient(135deg, #1b4332, #40916c);
            border: none;
            padding: 12px 40px;
            font-size: 18px;
            border-radius: 50px;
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
            <a class="nav-link text-white" href="history.php">History</a>
        </div>
    </div>
</nav>

<div class="container py-4">

    <!-- Page Title -->
    <div class="text-center text-white mb-4">
        <h2 class="fw-bold">🔬 Detection Result</h2>
        <p class="text-white-50">File: <?php echo htmlspecialchars($filename); ?></p>
    </div>

    <!-- Status Banner -->
    <div class="row justify-content-center mb-4">
        <div class="col-lg-10">
            <div class="alert alert-<?php echo $badgeClass; ?> text-center fs-5 fw-bold rounded-pill">
                <?php echo $icon; ?> <?php echo $status; ?>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-lg-10">

            <!-- Images Row -->
            <div class="row g-3 mb-4">

                <!-- Original Image -->
                <div class="col-md-6">
                    <div class="image-card">
                        <div class="image-label">📷 Original Leaf Image</div>
                        <?php if (isset($_SESSION['uploaded_image'])): ?>
                        <img src="<?php echo $_SESSION['uploaded_image']; ?>"
                             alt="Original Leaf">
                        <?php else: ?>
                        <div class="bg-secondary d-flex align-items-center 
                                    justify-content-center" style="height:280px">
                            <span class="text-white">Image not available</span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Grad-CAM Heatmap -->
                <div class="col-md-6">
                    <div class="image-card">
                        <div class="image-label">🔥 Grad-CAM Heatmap</div>
                        <?php if ($heatmap): ?>
                        <img src="data:image/png;base64,<?php echo $heatmap; ?>"
                             alt="Grad-CAM Heatmap">
                        <?php else: ?>
                        <div class="bg-secondary d-flex align-items-center 
                                    justify-content-center" style="height:280px">
                            <span class="text-white">Heatmap not available</span>
                        </div>
                        <?php endif; ?>
                    </div>
                    <small class="text-white-50">
                        🔴 Red = High disease focus | 🔵 Blue = Low focus
                    </small>
                </div>

            </div>

            <!-- Result Card -->
            <div class="card p-4 mb-4">

                <!-- Disease Name -->
                <div class="text-center mb-3">
                    <h5 class="text-muted mb-2">Detected Disease</h5>
                    <span class="badge bg-<?php echo $badgeClass; ?> disease-badge">
                        <?php echo $icon . ' ' . htmlspecialchars($diseaseDisplay); ?>
                    </span>
                </div>

                <hr>

                <!-- Confidence Score -->
                <div class="mb-3">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="fw-bold">Confidence Score</span>
                        <span class="fw-bold text-<?php echo $confClass; ?>">
                            <?php echo $confidence; ?>%
                        </span>
                    </div>
                    <div class="progress" style="height: 25px; border-radius: 50px;">
                        <div class="progress-bar bg-<?php echo $confClass; ?> 
                                    progress-bar-striped progress-bar-animated"
                             style="width: <?php echo $confidence; ?>%; 
                                    border-radius: 50px; font-weight: bold;">
                            <?php echo $confidence; ?>%
                        </div>
                    </div>
                </div>

            </div>

            <!-- Treatment Card -->
            <div class="card p-4 mb-4">
                <h5 class="fw-bold text-success mb-3">
                    💊 Treatment & Recommendations
                </h5>
                <div class="treatment-content">
                    <?php foreach ($treatmentLines as $line): ?>
                        <?php $line = trim($line); ?>
                        <?php if (!empty($line)): ?>
                            <div class="treatment-item">
                                <?php if (preg_match('/^\d+\./', $line)): ?>
                                    <span class="badge bg-success me-2">
                                        <?php echo substr($line, 0, 2); ?>
                                    </span>
                                    <?php echo htmlspecialchars(substr($line, 2)); ?>
                                <?php else: ?>
                                    <strong><?php echo htmlspecialchars($line); ?></strong>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="text-center">
                <a href="index.php" class="btn btn-scan btn-success text-white fw-bold me-3">
                    🔍 Scan Another Leaf
                </a>
                <a href="history.php" class="btn btn-outline-light fw-bold" 
                   style="border-radius: 50px; padding: 12px 30px;">
                    📋 View History
                </a>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>