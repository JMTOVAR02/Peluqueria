<?php
session_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";
require_once __DIR__ . "/../models/Cliente.php";

$clienteModel = new Cliente($conexion);

$q = trim($_GET["q"] ?? "");

if ($q === "") {
    echo json_encode([]);
    exit;
}

$resultados = $clienteModel->buscarCoincidenciasPorNombre($q);

echo json_encode($resultados);
exit;
?>