<?php
session_start();
include('baglanti.php');

if (!isset($_SESSION['user_id'])) {
    echo "<script>alert('Lütfen giriş yapın.'); window.location.href='girisyap.html';</script>";
    exit;
}

$user_id = $_SESSION['user_id'];
$sql = "SELECT * FROM kullanicilar WHERE tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($user_id));
$user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
$tc_no = $user['tc_no'];

// POST değerlerini doğrula (HATA BURADAYDI: hastane ve bolum VARCHAR olduğu için intval ile 0 oluyordu, düzelttik)
$doktor_id  = isset($_POST['secili_doktor']) ? intval($_POST['secili_doktor']) : 0;
$hastane_id = isset($_POST['hastane'])       ? $_POST['hastane'] : '';
$bolum_id   = isset($_POST['bolum'])         ? $_POST['bolum'] : '';
$gun        = isset($_POST['gun'])           ? $_POST['gun'] : '';
$saat       = isset($_POST['saat'])          ? $_POST['saat'] : '';

// Zorunlu alan kontrolü
if (!$doktor_id || empty($hastane_id) || empty($bolum_id) || empty($gun) || empty($saat)) {
    echo "<script>alert('Lütfen tüm alanları doldurun.'); window.location.href='randevu.php';</script>";
    exit;
}

// Tarih geçmiş mi kontrolü
if ($gun < date('Y-m-d')) {
    echo "<script>alert('Geçmiş bir tarih seçtiniz. Lütfen tekrar deneyin.'); window.location.href='randevu.php';</script>";
    exit;
}

// Çakışan randevu kontrolü (aynı doktor, tarih, saat dolu mu?)
$sqlKontrol = "SELECT COUNT(*) AS sayi FROM randevular 
               WHERE doktor_id = ? AND randevu_tarih = ? AND randevu_saat = ? AND randevu_durumu = 'aktif'";
$kontrolResult = sqlsrv_query($conn, $sqlKontrol, array($doktor_id, $gun, $saat));
$kontrolRow = sqlsrv_fetch_array($kontrolResult, SQLSRV_FETCH_ASSOC);
if ($kontrolRow['sayi'] > 0) {
    echo "<script>alert('Bu saat dolu. Lütfen başka bir saat seçin.'); window.location.href='randevu.php';</script>";
    exit;
}

// Randevuyu kaydet
$sqlInsert = "INSERT INTO randevular (tc_no, doktor_id, hastane_id, bolum_id, randevu_tarih, randevu_saat, randevu_turu, randevu_durumu) 
              VALUES (?, ?, ?, ?, ?, ?, 'Hastane', 'aktif')";
$params = array($tc_no, $doktor_id, $hastane_id, $bolum_id, $gun, $saat);

if (sqlsrv_query($conn, $sqlInsert, $params)) {
    echo "<script>alert('Randevunuz başarıyla oluşturuldu!'); window.location.href='hastakentonline.php';</script>";
} else {
    echo "<script>alert('Kayıt sırasında bir hata oluştu.'); window.location.href='randevu.php';</script>";
}
?>