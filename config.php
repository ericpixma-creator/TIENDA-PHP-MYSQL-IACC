<?php
declare(strict_types=1);
// Editar solo estos parámetros según XAMPP/MySQL. No publicar credenciales reales.
const DB_HOST = '127.0.0.1';
const DB_PORT = '3306';
const DB_NAME = 'TIENDA';
const DB_USER = 'root';
const DB_PASS = ''; // XAMPP local por defecto; en producción usar un usuario restringido.

function db(): PDO {
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
