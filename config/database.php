<?php
function getPDO() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $host = getenv('MYSQLHOST') ?: 'localhost';
            $dbname = getenv('MYSQLDATABASE') ?: 'ceh';
            $user = getenv('MYSQLUSER') ?: 'root';
            $pass = getenv('MYSQLPASSWORD') ?: 'root';
            $port = getenv('MYSQLPORT') ?: '3306';
            
            $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";
            $pdo = new PDO($dsn, $user, $pass);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            die("Ошибка подключения к БД: " . $e->getMessage());
        }
    }
    return $pdo;
}
?>