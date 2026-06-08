<?php
session_start();
include("baglanti.php");

$tc_no = $_SESSION['user_id']; 

$kan_grubu = $_POST['kan_grubu'];
$boy = $_POST['boy'];
$kilo = $_POST['kilo'];
$alerji = $_POST['alerji'];

$sql = "INSERT INTO kisiselbilgiler (tc_no, kan_grubu, boy, kilo, alerji) VALUES (?, ?, ?, ?, ?)";
$result = sqlsrv_query($conn, $sql, array($tc_no, $kan_grubu, $boy, $kilo, $alerji));

if ($result) {
    echo "<script>alert('Kişisel bilgiler başarıyla kaydedildi.'); window.location.href='hastakentonline.php';</script>";
} else {
    echo "Hata oluştu.";
}

sqlsrv_close($conn);
?>