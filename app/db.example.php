<?php
// db.example.php -- copy this file to db.php and put your own MySQL login in it:
//   cp app/db.example.php app/db.php
// db.php is listed in .gitignore, so real credentials are never committed.
// Every page does: require __DIR__ . '/db.php';
// CS 273 Phase 7   Ayman Kaouch   Pool League Fargo Rating Tracker

$host     = 'localhost';
$dbname   = 'FargoLeague';                    // database name from schema/schema.sql
$charset  = 'utf8mb4';
$username = 'your_mysql_username';            // placeholder
$password = 'your_mysql_password';            // placeholder

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // throw exceptions on SQL errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // rows as $row['FirstName']
    PDO::ATTR_EMULATE_PREPARES   => false,                   // real prepared statements
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (\PDOException $e) {
    // Never show error details to users in production
    error_log($e->getMessage());
    die('Database connection failed. Please try again later.');
}
