<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['error' => 'Giriş yapılmamış.']);
    exit;
}

require_once 'baglanti.php';

$gonderen_tc = $_SESSION['user_id'];
$alici_tc = $_POST['alici_tc_no'] ?? null;
$mesaj_text = $_POST['mesaj_text'] ?? null;

if (!$alici_tc || !$mesaj_text) {
    echo json_encode(['error' => 'Eksik veri gönderildi.']);
    exit;
}

$sql = "INSERT INTO mesajlar (gonderen_tc_no, alici_tc_no, mesaj_text, gonderme_tarihi) VALUES (?, ?, ?, GETDATE())";
$stmt = sqlsrv_query($conn, $sql, array($gonderen_tc, $alici_tc, $mesaj_text));

if ($stmt) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['error' => 'Mesaj gönderme hatası.']);
}

sqlsrv_close($conn);
?>