<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

// ======================================================
// FUTUR-X / API / get_fases.php
// Proxy seguro para blueprint/data/*.json
// Soporta multiidioma (EN, ES, KR)
// ======================================================

header('Content-Type: application/json; charset=utf-8');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");

$basePath = realpath(__DIR__ . '/../blueprint/data/');
if (!$basePath) {
    http_response_code(500);
    echo json_encode(["error" => "Data directory not found"]);
    exit;
}

// idioma (?lang=en)
$lang = isset($_GET['lang']) ? strtolower($_GET['lang']) : 'en';
$allowed = ['en','es','kr'];
if (!in_array($lang, $allowed)) $lang = 'en';

// prioriza fases_{lang}.json → luego fases.json
$targetFiles = [
    $basePath . "/fases_{$lang}.json",
    $basePath . "/fases.json"
];

$file = null;
foreach ($targetFiles as $f) {
    if (file_exists($f)) { $file = $f; break; }
}

if (!$file) {
    http_response_code(404);
    echo json_encode(["error" => "No phases file found"]);
    exit;
}

// seguridad extra
if (strpos(realpath($file), $basePath) !== 0) {
    http_response_code(403);
    echo json_encode(["error" => "Access denied"]);
    exit;
}

// leer contenido
$content = file_get_contents($file);
if (!$content) {
    http_response_code(204); // sin contenido
    echo json_encode(["warning" => "Empty file"]);
    exit;
}

// mostrar json
echo $content;
exit;
