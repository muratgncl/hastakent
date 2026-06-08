<?php
session_start();
include('baglanti.php');

$ktcno = $_POST['tc_no'] ?? '';
$kisimsoyisim = $_POST['isimsoyisim'] ?? '';
$kcinsiyet = $_POST['cinsiyet'] ?? '';
$ktelefon_no = $_POST['telefon_no'] ?? '';
$kdogtar = $_POST['dogtar'] ?? '';
$doktor_id = isset($_POST['secili_doktor']) ? intval($_POST['secili_doktor']) : 0;
$hastane_id = $_POST['hastane'] ?? '';
$bolum_id = $_POST['bolum'] ?? '';
$gun = $_POST['gun'] ?? '';
$saat = $_POST['saat'] ?? '';

if (
    empty($ktcno) || empty($kisimsoyisim) || empty($kcinsiyet) ||
    empty($ktelefon_no) || empty($kdogtar) || !$doktor_id ||
    empty($hastane_id) || empty($bolum_id) || empty($gun) || empty($saat)
) {
    echo "<script>alert('Lütfen tüm alanları doldurun.'); window.location.href = 'girissizgoruntulu.php';</script>";
    exit;
}

$kontrol = sqlsrv_query($conn, "SELECT * FROM hastalar WHERE tc_no = ?", array($ktcno));

if ($kontrol && !sqlsrv_has_rows($kontrol)) {
    $sqlHasta = "INSERT INTO hastalar (tc_no, hasta_isimsoyisim, hasta_cinsiyet, hasta_telefon, hasta_dog_tar)
                 VALUES (?, ?, ?, ?, ?)";
    $hastaParams = array($ktcno, $kisimsoyisim, $kcinsiyet, $ktelefon_no, $kdogtar);

    if (!sqlsrv_query($conn, $sqlHasta, $hastaParams)) {
        echo "<script>alert('Hasta eklenirken hata oluştu.'); window.location.href = 'girissizgoruntulu.php';</script>";
        exit;
    }
}

$sqlRandevu = "INSERT INTO randevular (tc_no, doktor_id, hastane_id, bolum_id, randevu_tarih, randevu_saat, randevu_turu, randevu_durumu)
               VALUES (?, ?, ?, ?, ?, ?, 'Online', 'aktif')";
$randevuParams = array($ktcno, $doktor_id, $hastane_id, $bolum_id, $gun, $saat);

if (sqlsrv_query($conn, $sqlRandevu, $randevuParams)) {
    echo "<script>alert('Randevu başarıyla kaydedildi!'); window.location.href = 'girisyap.php';</script>";
} else {
    echo "<script>alert('Randevu eklenirken hata oluştu.'); window.location.href = 'girissizgoruntulu.php';</script>";
}

sqlsrv_close($conn);
?>
