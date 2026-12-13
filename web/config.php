<?php
define('FLASK_URL', getenv('FLASK_URL') ?: 'http://api:5000');
define('APP_NAME', 'Plant Disease Detector');
define('UPLOAD_DIR', 'uploads/');
define('MAX_FILE_SIZE', 10 * 1024 * 1024);
?>