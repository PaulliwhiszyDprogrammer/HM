<?php
// If you deploy this app in a subdirectory (e.g. http://localhost/circuityard-php),
// set BASE_URL to that path, e.g. '/circuityard-php'. Leave it as '' if the app is
// served from the web root — which is what you get by default if you follow the
// README's instructions to run it with PHP's built-in server.
define('BASE_URL', '/circuityard-php');

define('UPLOAD_URL', BASE_URL . '/assets/uploads/listings');
define('UPLOAD_DIR', __DIR__ . '/../assets/uploads/listings');
?>