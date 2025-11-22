<?php
$config = require __DIR__ . '/app.php';
$db = $config['db'];
$dsn = "mysql:host={$db['host']};dbname={$db['dbname']};charset={$db['charset']}";
$options = [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES=>false];
try {
  $pdo = new PDO($dsn, $db['user'], $db['pass'], $options);
} catch (Exception $e){
  exit('DB connection failed: ' . $e->getMessage());
}
