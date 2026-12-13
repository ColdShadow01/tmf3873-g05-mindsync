<?php
// Shared header/footer for auth pages. Usage: auth_header('Title'); ... auth_footer();
function auth_header(string $title): void { ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> — MindSync</title>
    <link rel="stylesheet" href="auth.css">
</head>
<body>
<main class="card">
    <a class="brand" href="../index.php">MindSync</a>
    <p class="tagline">Short notes. Big marks.</p>
    <h1><?= e($title) ?></h1>
<?php }

function auth_footer(): void { ?>
</main>
</body>
</html>
<?php }
