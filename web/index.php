<?php
session_start();
require_once 'config.php';
require_once 'db_connect.php';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['leaf']) && $_FILES['leaf']['error'] === 0) {

        $file     = $_FILES['leaf'];
        $fileName = basename($file['name']);
        $fileSize = $file['size'];
        $fileTmp  = $file['tmp_name'];

        // Check file size (max 10MB)
        if ($fileSize > MAX_FILE_SIZE) {
            $error = "File too large. Maximum size is 10MB.";
        } else {
            // Read and encode image to base64
            $imgData = file_get_contents($fileTmp);
            $b64     = base64_encode($imgData);

            // Send to Flask API via cURL
            $ch = curl_init(FLASK_URL . '/predict');
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['image' => $b64]));
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 30);
            $response  = curl_exec($ch);
            $curlError = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                $error = "⚠️ Could not connect to Flask API. 
                          Make sure Flask is running on port 5000.";
            } else {
                $result = json_decode($response, true);

               // Check for invalid image
if (isset($result['error']) && 
    $result['error'] === 'not_a_leaf') {
    $error = "🚫 " . $result['message'];

} elseif (isset($result['error']) && 
          $result['error'] === 'low_confidence') {
    $error = "⚠️ Low confidence (" . $result['confidence'] . 
             "%). Please upload a clearer leaf photo.";

                } elseif (isset($result['disease'])) {
                    // Save to MySQL database
                    $disease    = mysqli_real_escape_string(
                                    $conn, $result['disease']);
                    $confidence = floatval($result['confidence']);
                    $treatment  = mysqli_real_escape_string(
                                    $conn, $result['treatment']);

                    $stmt = $conn->prepare("INSERT INTO predictions 
                        (image_name, disease, confidence, treatment) 
                        VALUES (?, ?, ?, ?)");
                    $stmt->bind_param("ssds", 
                        $fileName, $disease, $confidence, $treatment);
                    $stmt->execute();
                    $stmt->close();

                    // Save uploaded image for display
                    $uploadPath = UPLOAD_DIR . time() . '_' . $fileName;
                    move_uploaded_file($fileTmp, $uploadPath);

                    // Store result in session
                    $_SESSION['result']         = $result;
                    $_SESSION['filename']       = $fileName;
                    $_SESSION['uploaded_image'] = $uploadPath;

                    // Redirect to result page
                    header('Location: result.php');
                    exit();

                } else {
                    $error = "❌ Error from Flask API: " . 
                             ($result['message'] ?? 
                              $result['error'] ?? 
                              'Unknown error');
                }
            }
        }
    } else {
        $error = "Please select an image file.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plant Disease Detector</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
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
        .upload-area {
            border: 3px dashed #40916c;
            border-radius: 15px;
            padding: 50px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8f9fa;
        }
        .upload-area:hover {
            border-color: #1b4332;
            background: #e8f5e9;
        }
        .upload-area.dragover {
            border-color: #1b4332;
            background: #e8f5e9;
            transform: scale(1.02);
        }
        .upload-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        #preview {
            max-width: 300px;
            max-height: 300px;
            border-radius: 10px;
            display: none;
            margin: 15px auto;
        }
        .btn-predict {
            background: linear-gradient(135deg, #1b4332, #40916c);
            border: none;
            padding: 12px 40px;
            font-size: 18px;
            border-radius: 50px;
        }
        .btn-predict:hover {
            background: linear-gradient(135deg, #40916c, #1b4332);
            transform: translateY(-2px);
        }
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0; left: 0;
            width: 100%; height: 100%;
            background: rgba(0,0,0,0.75);
            z-index: 9999;
            justify-content: center;
            align-items: center;
            flex-direction: column;
        }
        .loading-overlay.active {
            display: flex;
        }
        .loading-text {
            color: white;
            font-size: 1.2rem;
            margin-top: 20px;
            font-weight: 600;
            text-align: center;
        }
    </style>
</head>
<body>

<!-- Loading Overlay -->
<div class="loading-overlay" id="loadingOverlay">
    <div class="spinner-border text-success"
         style="width:4rem; height:4rem;" role="status">
    </div>
    <div class="loading-text">
        🔍 Analyzing your leaf image...<br>
        <small style="color:rgba(255,255,255,0.7);">
            This may take a few seconds
        </small>
    </div>
</div>

<!-- Navbar -->
<nav class="navbar navbar-dark navbar-expand-lg">
    <div class="container">
        <a class="navbar-brand fw-bold fs-4" href="index.php">
            🌿 Plant Disease Detector
        </a>
        <div class="navbar-nav ms-auto">
            <a class="nav-link text-white active" href="index.php">Home</a>
            <a class="nav-link text-white" href="compare.php">Compare Models</a>
            <a class="nav-link text-white" href="history.php">History</a>
        </div>
    </div>
</nav>

<!-- Main Content -->
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-7">

            <!-- Header -->
            <div class="text-center text-white mb-4">
                <h1 class="display-5 fw-bold">🌱 Leaf Disease Detection</h1>
                <p class="lead">
                    Upload a photo of a plant leaf to get instant disease diagnosis
                </p>
            </div>

            <!-- Upload Card -->
            <div class="card p-4">

                <!-- Error Message -->
                <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" 
                     role="alert">
                    <strong><?php echo htmlspecialchars($error); ?></strong>
                    <button type="button" 
                            class="btn-close" 
                            data-bs-dismiss="alert">
                    </button>
                </div>
                <?php endif; ?>

                <!-- Upload Form -->
                <form method="POST" 
                      enctype="multipart/form-data" 
                      id="uploadForm">

                    <!-- Drag and Drop Area -->
                    <div class="upload-area" 
                         id="uploadArea"
                         onclick="document.getElementById('leaf').click()">
                        <div class="upload-icon">🍃</div>
                        <h4>Drag & Drop your leaf image here</h4>
                        <p class="text-muted">or click to browse files</p>
                        <p class="text-muted small">
                            Supported: JPG, PNG | Max size: 10MB
                        </p>
                        <img id="preview" src="" alt="Preview">
                        <div id="fileName" 
                             class="mt-2 text-success fw-bold"
                             style="display:none;">
                        </div>
                    </div>

                    <!-- Hidden File Input -->
                    <input type="file"
                           id="leaf"
                           name="leaf"
                           accept="image/*"
                           class="d-none"
                           required>

                    <!-- Submit Button -->
                    <div class="text-center mt-4">
                        <button type="submit" 
                                class="btn btn-predict btn-success 
                                       text-white fw-bold" 
                                id="submitBtn">
                            🔍 Detect Disease
                        </button>
                    </div>

                </form>

                <!-- Supported Plants Info -->
                <div class="mt-4 p-3 bg-light rounded">
                    <h6 class="fw-bold text-success">
                        🌿 Supported Plants & Diseases
                    </h6>
                    <div class="row">
                        <div class="col-6">
                            <small>🍅 Tomato — Healthy</small><br>
                            <small>🍅 Tomato — Early Blight</small><br>
                            <small>🍅 Tomato — Late Blight</small>
                        </div>
                        <div class="col-6">
                            <small>🥔 Potato — Healthy</small><br>
                            <small>🥔 Potato — Early Blight</small>
                        </div>
                    </div>
                </div>

                <!-- Warning Note -->
                <div class="mt-3 p-3 bg-warning bg-opacity-10 
                            border border-warning rounded">
                    <small class="text-warning fw-bold">
                        ⚠️ Note: Please upload only clear plant leaf images.
                        Random or non-leaf images will be rejected.
                    </small>
                </div>

            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Image preview
document.getElementById('leaf').addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview  = document.getElementById('preview');
            const icon     = document.querySelector('.upload-icon');
            const fileName = document.getElementById('fileName');

            preview.src          = e.target.result;
            preview.style.display = 'block';
            icon.style.display   = 'none';
            fileName.textContent  = '📎 ' + file.name;
            fileName.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

// Drag and drop
const uploadArea = document.getElementById('uploadArea');

uploadArea.addEventListener('dragover', function(e) {
    e.preventDefault();
    uploadArea.classList.add('dragover');
});

uploadArea.addEventListener('dragleave', function() {
    uploadArea.classList.remove('dragover');
});

uploadArea.addEventListener('drop', function(e) {
    e.preventDefault();
    uploadArea.classList.remove('dragover');
    const file = e.dataTransfer.files[0];
    if (file) {
        document.getElementById('leaf').files = e.dataTransfer.files;
        const reader = new FileReader();
        reader.onload = function(e) {
            const preview  = document.getElementById('preview');
            const icon     = document.querySelector('.upload-icon');
            const fileName = document.getElementById('fileName');

            preview.src           = e.target.result;
            preview.style.display = 'block';
            icon.style.display    = 'none';
            fileName.textContent  = '📎 ' + file.name;
            fileName.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

// Loading overlay on submit
document.getElementById('uploadForm').addEventListener('submit', function(e) {
    const fileInput = document.getElementById('leaf');
    if (!fileInput.files[0]) {
        e.preventDefault();
        alert('Please select a leaf image first!');
        return;
    }
    document.getElementById('loadingOverlay').classList.add('active');
    document.getElementById('submitBtn').disabled = true;
    document.getElementById('submitBtn').innerHTML =
        '<span class="spinner-border spinner-border-sm me-2"></span> Analyzing...';
});

// Auto hide alerts after 6 seconds
document.querySelectorAll('.alert-dismissible').forEach(function(alert) {
    setTimeout(function() {
        const closeBtn = alert.querySelector('.btn-close');
        if (closeBtn) closeBtn.click();
    }, 6000);
});
</script>

</body>
</html>