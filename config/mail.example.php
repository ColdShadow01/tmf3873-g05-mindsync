<?php
// Copy this file to config/mail.php and fill in your real SMTP / Gmail App Password credentials.
return [
    'host'       => 'smtp.gmail.com',
    'username'   => 'your-mindsync-email@gmail.com',
    'password'   => 'your-16-char-app-password',
    'encryption' => 'tls',
    'port'       => 587,
    'from_email' => 'your-mindsync-email@gmail.com',
    'from_name'  => 'MindSync Team',
];