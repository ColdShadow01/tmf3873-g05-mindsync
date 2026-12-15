<?php http_response_code(403); ?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>403 Forbidden — MindSync</title>
  <style>
    body { margin: 0; font-family: system-ui, sans-serif; background: #0f172a; color: #f8fafc; display: flex; align-items: center; justify-content: center; min-height: 100vh; text-align: center; }
    .card { background: #1e293b; border: 1px solid #334155; padding: 2.5rem; border-radius: 1rem; max-width: 440px; }
    h1 { font-size: 3.5rem; margin: 0; color: #f87171; }
    h2 { margin: 0.5rem 0 1rem; font-size: 1.35rem; }
    p { color: #94a3b8; line-height: 1.5; margin-bottom: 1.75rem; }
    a { display: inline-block; background: #6366f1; color: #fff; text-decoration: none; padding: 0.7rem 1.4rem; border-radius: 0.5rem; font-weight: 600; }
    a:hover { background: #4f46e5; }
  </style>
</head>
<body>
  <div class="card">
    <h1>403</h1>
    <h2>Access Forbidden</h2>
    <p>You do not have permission to view this directory or protected system file.</p>
    <?php $homeUrl = ($_SERVER['HTTP_HOST'] ?? '') === 'localhost' ? '/tmf3873-g05-mindsync/index.php' : '/index.php'; ?>
    <a href="<?= htmlspecialchars($homeUrl, ENT_QUOTES, 'UTF-8') ?>">Return to MindSync Home</a>
  </div>
</body>
</html>