<?php

require __DIR__ . '/vendor/autoload.php';

use Medoo\Medoo;

$db = new Medoo([
    'type' => 'sqlite',
    'database' => __DIR__ . '/database.db',
    'option' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ],
]);

$db->pdo->exec('PRAGMA foreign_keys = ON');
