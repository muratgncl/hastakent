<?php
include('baglanti.php');
session_start();

$user_id = $_SESSION['user_id'];  

$sql = "SELECT * FROM kullanicilar WHERE tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($user_id));
$user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC); 

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $eski_sifre = $_POST['eski_sifre'];
    $yeni_sifre = $_POST['yeni_sifre'];
    $yeni_sifre_tekrar = $_POST['yeni_sifre_tekrar'];

    if ($eski_sifre == $user['sifre']) {
        if ($yeni_sifre == $yeni_sifre_tekrar) {
            $update_sql = "UPDATE kullanicilar SET sifre = ? WHERE tc_no = ?";
            if (sqlsrv_query($conn, $update_sql, array($yeni_sifre, $user_id))) {
                echo "<script>alert('Şifre başarıyla değiştirildi!'); window.location.href = 'hastakentonline.php';</script>";
            } else {
                echo "<script>alert('Hata oluştu!'); window.history.back();</script>";
            }
        } else {
            echo "<script>alert('Yeni şifreler uyuşmuyor!'); window.history.back();</script>";
        }
    } else {
        echo "<script>alert('Eski şifre yanlış!'); window.history.back();</script>";
    }
}
sqlsrv_close($conn);
?>