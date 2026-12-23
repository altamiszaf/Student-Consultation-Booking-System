<?php
http_response_code(404);
$pageTitle='Page not found'; $base='';
require 'includes/header.php';
?>
<div class="content-card text-center py-5"><div class="display-3 fw-bold text-primary">404</div><h2>Page not found</h2><p class="text-secondary">The page you requested could not be found.</p><a class="btn btn-primary" href="index.php">Back to home</a></div>
<?php require 'includes/footer.php'; ?>
