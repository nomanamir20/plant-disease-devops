// ===== Loading Overlay =====
function showLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.classList.add('active');
    }
}

function hideLoading() {
    const overlay = document.getElementById('loadingOverlay');
    if (overlay) {
        overlay.classList.remove('active');
    }
}

// ===== Image Preview =====
function setupImagePreview() {
    const fileInput = document.getElementById('leaf');
    if (!fileInput) return;

    fileInput.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            showImagePreview(file);
        }
    });
}

function showImagePreview(file) {
    const reader = new FileReader();
    reader.onload = function(e) {
        const preview = document.getElementById('preview');
        const icon    = document.querySelector('.upload-icon');
        const text    = document.querySelector('.upload-text');

        if (preview) {
            preview.src = e.target.result;
            preview.style.display = 'block';
        }
        if (icon) icon.style.display = 'none';
        if (text) text.style.display = 'none';

        // Show file name
        const fileName = document.getElementById('fileName');
        if (fileName) {
            fileName.textContent = '📎 ' + file.name;
            fileName.style.display = 'block';
        }
    };
    reader.readAsDataURL(file);
}

// ===== Drag and Drop =====
function setupDragDrop() {
    const uploadArea = document.getElementById('uploadArea');
    if (!uploadArea) return;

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
        if (file && file.type.startsWith('image/')) {
            const fileInput = document.getElementById('leaf');
            fileInput.files = e.dataTransfer.files;
            showImagePreview(file);
        }
    });
}

// ===== Form Submit with Loading =====
function setupFormSubmit() {
    const form = document.getElementById('uploadForm');
    if (!form) return;

    form.addEventListener('submit', function(e) {
        const fileInput = document.getElementById('leaf');
        if (!fileInput.files[0]) {
            e.preventDefault();
            alert('Please select a leaf image first!');
            return;
        }
        showLoading();
    });
}

// ===== Auto hide alerts =====
function setupAlerts() {
    const alerts = document.querySelectorAll('.alert-dismissible');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const closeBtn = alert.querySelector('.btn-close');
            if (closeBtn) closeBtn.click();
        }, 5000);
    });
}

// ===== Initialize all =====
document.addEventListener('DOMContentLoaded', function() {
    setupImagePreview();
    setupDragDrop();
    setupFormSubmit();
    setupAlerts();
});