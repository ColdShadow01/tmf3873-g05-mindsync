<?php

$host = 'sql104.infinityfree.com';
$db = 'if0_43701964_mindsync';
$user = 'if0_43701964';
$pass = 'DanishWan123456';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
$pdo = new PDO($dsn, $user, $pass, $options);
    } catch (PDOException $e) {
    http_response_code(500);
    die('DB Error: ' . $e->getMessage());

}