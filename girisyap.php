<?php
session_start();
include('baglanti.php');

// Formdan gelen verilerin başındaki ve sonundaki boşlukları temizler
$tcno = trim($_POST['tcno']);
$sifre = trim($_POST['sifre']);

$sql = "SELECT * FROM kullanicilar WHERE tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($tcno));

if (sqlsrv_has_rows($result)) {
    $user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

    // Veritabanındaki şifrenin de boşluklarını temizleyip normal (==) eşleştirme yapıyoruz
    if ($sifre == trim($user['sifre'])) {
        
        $_SESSION['user_id'] = trim($user['tc_no']);
        
        // Rolleri küçük harfe çevirerek eşleşmeyi garanti altına alıyoruz
        $rol = strtolower(trim($user['rol']));
        $_SESSION['rol'] = $rol;

        if ($rol == 'doktor') {
            header("Location: doktoranasayfa.php");
        } else if ($rol == 'teknisyen') {
            header("Location: teknisyenanasayfa.php");
        } else {
            header("Location: hastakentonline.php");
        }
        exit();
        
    } else {
        echo "<script>alert('Yanlış şifre! Lütfen boşluk bırakmadığınızdan emin olun.'); window.history.back();</script>";
    }
} else {
    echo "<script>alert('Bu TC numarasıyla kayıtlı bir kullanıcı bulunamadı!'); window.history.back();</script>";
}

sqlsrv_close($conn);
?>