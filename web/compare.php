<?php
session_start();
require_once 'config.php';

// Fetch model accuracies from Flask API
$accuracies = null;
$error = null;

$ch = curl_init(FLASK_URL . '/compare');
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
$response  = curl_exec($ch);
$curlError = curl_error($ch);
curl_close($ch);

if ($curlError) {
    $error = "Could not connect to Flask API. Make sure Flask is running.";
} else {
    $accuracies = json_decode($response, true);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Model Comparison — Plant Disease Detector</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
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
        .chart-container {
            position: relative;
            height: 400px;
        }
        .model-card {
            border-radius: 15px;
            transition: transform 0.3s ease;
        }
        .model-card:hover {
            transform: translateY(-5px);
        }
        .accuracy-badge {
            font-size: 1.8rem;
            font-weight: bold;
        }
        .winner-crown {
            font-size: 2rem;
        }
        .table th {
            background: #1b4332;
            color: white;
        }
        .progress {
            height: 20px;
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
            <a class="nav-link text-white active" href="compare.php">Compare Models</a>
            <a class="nav-link text-white" href="history.php">History</a>
        </div>
    </div>
</nav>

<div class="container py-4">

    <!-- Page Title -->
    <div class="text-center text-white mb-4">
        <h2 class="fw-bold">📊 Model Accuracy Comparison</h2>
        <p class="lead">Comparing CNN vs Classical ML Models on PlantVillage Dataset</p>
    </div>

    <?php if ($error): ?>
    <div class="alert alert-danger text-center">
        <strong>⚠️ Error:</strong> <?php echo htmlspecialchars($error); ?>
    </div>
    <?php else: ?>

    <?php
    $cnn = $accuracies['cnn'] ?? 0;
    $svm = $accuracies['svm'] ?? 0;
    $knn = $accuracies['knn'] ?? 0;
    $rf  = $accuracies['rf']  ?? 0;
    ?>

    <!-- Model Cards Row -->
    <div class="row g-3 mb-4">

        <!-- CNN Card -->
        <div class="col-md-3">
            <div class="card model-card p-3 text-center border-success border-3">
                <div class="winner-crown">👑</div>
                <h5 class="fw-bold text-success">CNN</h5>
                <small class="text-muted">MobileNetV2</small>
                <div class="accuracy-badge text-success mt-2">
                    <?php echo $cnn; ?>%
                </div>
                <span class="badge bg-success mt-2">Best Model</span>
                <div class="progress mt-2">
                    <div class="progress-bar bg-success"
                         style="width:<?php echo $cnn; ?>%"></div>
                </div>
            </div>
        </div>

        <!-- SVM Card -->
        <div class="col-md-3">
            <div class="card model-card p-3 text-center">
                <div class="winner-crown">🥈</div>
                <h5 class="fw-bold text-primary">SVM</h5>
                <small class="text-muted">RBF Kernel</small>
                <div class="accuracy-badge text-primary mt-2">
                    <?php echo $svm; ?>%
                </div>
                <span class="badge bg-primary mt-2">2nd Place</span>
                <div class="progress mt-2">
                    <div class="progress-bar bg-primary"
                         style="width:<?php echo $svm; ?>%"></div>
                </div>
            </div>
        </div>

        <!-- Random Forest Card -->
        <div class="col-md-3">
            <div class="card model-card p-3 text-center">
                <div class="winner-crown">🥉</div>
                <h5 class="fw-bold text-warning">Random Forest</h5>
                <small class="text-muted">100 Trees</small>
                <div class="accuracy-badge text-warning mt-2">
                    <?php echo $rf; ?>%
                </div>
                <span class="badge bg-warning mt-2">3rd Place</span>
                <div class="progress mt-2">
                    <div class="progress-bar bg-warning"
                         style="width:<?php echo $rf; ?>%"></div>
                </div>
            </div>
        </div>

        <!-- KNN Card -->
        <div class="col-md-3">
            <div class="card model-card p-3 text-center">
                <div class="winner-crown">4️⃣</div>
                <h5 class="fw-bold text-danger">KNN</h5>
                <small class="text-muted">k=5 Neighbors</small>
                <div class="accuracy-badge text-danger mt-2">
                    <?php echo $knn; ?>%
                </div>
                <span class="badge bg-danger mt-2">4th Place</span>
                <div class="progress mt-2">
                    <div class="progress-bar bg-danger"
                         style="width:<?php echo $knn; ?>%"></div>
                </div>
            </div>
        </div>

    </div>

    <!-- Bar Chart -->
    <div class="card p-4 mb-4">
        <h5 class="fw-bold text-success mb-3">
            📈 Accuracy Comparison Chart
        </h5>
        <div class="chart-container">
            <canvas id="accuracyChart"></canvas>
        </div>
    </div>

    <!-- Detailed Table -->
    <div class="card p-4 mb-4">
        <h5 class="fw-bold text-success mb-3">
            📋 Detailed Model Information
        </h5>
        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead>
                    <tr>
                        <th>Model</th>
                        <th>Type</th>
                        <th>Algorithm</th>
                        <th>Features</th>
                        <th>Accuracy</th>
                        <th>Rank</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-success">
                        <td><strong>👑 CNN</strong></td>
                        <td>Deep Learning</td>
                        <td>MobileNetV2 Transfer Learning</td>
                        <td>Raw Pixels (224×224)</td>
                        <td><strong><?php echo $cnn; ?>%</strong></td>
                        <td><span class="badge bg-success">1st</span></td>
                    </tr>
                    <tr>
                        <td><strong>🥈 SVM</strong></td>
                        <td>Classical ML</td>
                        <td>Support Vector Machine (RBF)</td>
                        <td>HOG Features</td>
                        <td><strong><?php echo $svm; ?>%</strong></td>
                        <td><span class="badge bg-primary">2nd</span></td>
                    </tr>
                    <tr>
                        <td><strong>🥉 Random Forest</strong></td>
                        <td>Ensemble ML</td>
                        <td>100 Decision Trees</td>
                        <td>HOG Features</td>
                        <td><strong><?php echo $rf; ?>%</strong></td>
                        <td><span class="badge bg-warning">3rd</span></td>
                    </tr>
                    <tr>
                        <td><strong>4️⃣ KNN</strong></td>
                        <td>Classical ML</td>
                        <td>K-Nearest Neighbors (k=5)</td>
                        <td>HOG Features</td>
                        <td><strong><?php echo $knn; ?>%</strong></td>
                        <td><span class="badge bg-danger">4th</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Why CNN Wins -->
    <div class="card p-4 mb-4">
        <h5 class="fw-bold text-success mb-3">
            🧠 Why CNN Outperforms Classical Models?
        </h5>
        <div class="row">
            <div class="col-md-6">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item">
                        ✅ Learns features automatically from raw pixels
                    </li>
                    <li class="list-group-item">
                        ✅ Pre-trained on 1.2M ImageNet images
                    </li>
                    <li class="list-group-item">
                        ✅ Captures complex spatial patterns
                    </li>
                </ul>
            </div>
            <div class="col-md-6">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item">
                        ❌ Classical models rely on manual HOG features
                    </li>
                    <li class="list-group-item">
                        ❌ HOG loses spatial color information
                    </li>
                    <li class="list-group-item">
                        ❌ KNN suffers from curse of dimensionality
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <?php endif; ?>

    <!-- Back Button -->
    <div class="text-center">
        <a href="index.php"
           class="btn btn-success fw-bold"
           style="border-radius:50px; padding:12px 40px;">
            🔍 Scan a Leaf
        </a>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Bar Chart using Chart.js
const ctx = document.getElementById('accuracyChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: ['CNN (MobileNetV2)', 'SVM (RBF)', 'Random Forest', 'KNN (k=5)'],
        datasets: [{
            label: 'Test Accuracy (%)',
            data: [
                <?php echo $cnn; ?>,
                <?php echo $svm; ?>,
                <?php echo $rf; ?>,
                <?php echo $knn; ?>
            ],
            backgroundColor: [
                'rgba(40, 167, 69, 0.8)',
                'rgba(0, 123, 255, 0.8)',
                'rgba(255, 193, 7, 0.8)',
                'rgba(220, 53, 69, 0.8)'
            ],
            borderColor: [
                'rgba(40, 167, 69, 1)',
                'rgba(0, 123, 255, 1)',
                'rgba(255, 193, 7, 1)',
                'rgba(220, 53, 69, 1)'
            ],
            borderWidth: 2,
            borderRadius: 10
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                callbacks: {
                    label: function(context) {
                        return context.parsed.y + '%';
                    }
                }
            }
        },
        scales: {
            y: {
                beginAtZero: false,
                min: 50,
                max: 100,
                ticks: {
                    callback: function(value) {
                        return value + '%';
                    }
                },
                grid: { color: 'rgba(0,0,0,0.1)' }
            },
            x: {
                grid: { display: false }
            }
        }
    }
});
</script>
</body>
</html>