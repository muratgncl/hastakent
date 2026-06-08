<?php
session_start();
include('baglanti.php');

$user_id = $_SESSION['user_id'];

$sql = "SELECT 
            teknisyenler.teknisyen_id,
            teknisyenler.isimsoyisim,
            teknisyenler.tc_no,
            teknisyenler.hastane_id,
            teknisyenler.izin_gunu,
            teknisyenler.tek_tur,
            hastaneler.hastane_isim,
            kullanicilar.hasta_isimsoyisim,
            kullanicilar.hasta_cinsiyet,
            kullanicilar.hasta_dog_tar,
            kullanicilar.hasta_telefon,
            kullanicilar.email
        FROM teknisyenler
        JOIN hastaneler ON teknisyenler.hastane_id = hastaneler.hastane_id
        JOIN kullanicilar ON teknisyenler.tc_no = kullanicilar.tc_no
        WHERE teknisyenler.tc_no = ?";

$result = sqlsrv_query($conn, $sql, array($user_id));
$user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

$hasta_tc = $_POST['hasta_tc'];
$tahlil_id = $_POST['tahlil_id'];
$tahlil_turu_id = $_POST['tahlil_turu_id'];

$goruntuleme_idler = [9, 10, 11, 12];

if (in_array($tahlil_turu_id, $goruntuleme_idler)) {
    $cekim_turu_map = [
        9 => 'Röntgen',
        10 => 'MR',
        11 => 'BT',
        12 => 'Ultrason'
    ];

    $cekim_turu = $cekim_turu_map[$tahlil_turu_id];
    $cekim_tarihi = date('Y-m-d');
    $teknik_bilgi = $_POST['teknik_bilgi'] ?? '';
    $bulgular = $_POST['bulgular'] ?? '';
    $sonuc_degerlendirme = $_POST['sonuc_degerlendirme'] ?? '';
    $oneriler = $_POST['oneriler'] ?? '';
    $imza = "Uzm. " . $_POST['imza'];

    $sqlInsert = "INSERT INTO goruntuleme_raporlari 
        (tahlil_id, hasta_tc, cekim_tarihi, cekim_turu, teknik_bilgi, bulgular, sonuc_degerlendirme, oneriler, imza) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
    sqlsrv_query($conn, $sqlInsert, array($tahlil_id, $hasta_tc, $cekim_tarihi, $cekim_turu, $teknik_bilgi, $bulgular, $sonuc_degerlendirme, $oneriler, $imza));

    exit;
}

foreach ($_POST['deger'] ?? [] as $parametre_id => $deger) {
    $sqlInsert = "INSERT INTO tahlil_sonuclari (tahlil_id, hasta_id, tahlil_turu_id, parametre_id, deger, tarih) VALUES (?, ?, ?, ?, ?, GETDATE())";
    sqlsrv_query($conn, $sqlInsert, array($tahlil_id, $hasta_tc, $tahlil_turu_id, $parametre_id, $deger));
}

foreach ($_POST['deger_metni'] ?? [] as $parametre_id => $deger_metni) {
    // Kategorik değerleri referans metin olarak kaydet
    $sqlInsert = "INSERT INTO tahlil_sonuclari (tahlil_id, hasta_id, tahlil_turu_id, parametre_id, referans_deger_metni, tarih) VALUES (?, ?, ?, ?, ?, GETDATE())";
    sqlsrv_query($conn, $sqlInsert, array($tahlil_id, $hasta_tc, $tahlil_turu_id, $parametre_id, $deger_metni));
}

sqlsrv_close($conn);
exit;
?>