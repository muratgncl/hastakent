<?php
include('baglanti.php');

// HATA BURADAYDI: hastane ve bölüm ID'leri harf içerdiği için integer'a dönüştürülmemesi gerekiyordu.
$hastane_id = isset($_GET['hastane_id']) ? $_GET['hastane_id'] : '';
$bolum_id   = isset($_GET['bolum_id'])   ? $_GET['bolum_id'] : '';
$doktor_id  = isset($_GET['doktor_id'])  ? intval($_GET['doktor_id'])  : 0;

if (empty($hastane_id) || empty($bolum_id) || !$doktor_id) {
    echo json_encode([]);
    exit;
}

// Dolu günleri getir
$sql_tarihler = "SELECT DISTINCT randevu_tarih FROM randevular 
                 WHERE hastane_id = ? AND bolum_id = ? AND doktor_id = ? AND randevu_durumu = 'aktif'";
$result_tarih = sqlsrv_query($conn, $sql_tarihler, array($hastane_id, $bolum_id, $doktor_id));

$dolmus_gunler = [];
if ($result_tarih) {
    while ($row = sqlsrv_fetch_array($result_tarih, SQLSRV_FETCH_ASSOC)) {
        $dolmus_gunler[] = is_object($row['randevu_tarih'])
            ? $row['randevu_tarih']->format('Y-m-d')
            : $row['randevu_tarih'];
    }
}

// Belirli bir tarih için dolu saatleri getir
if (isset($_GET['tarih']) && !empty($_GET['tarih'])) {
    $secilen_tarih = $_GET['tarih'];

    $sql_saatler = "SELECT randevu_saat FROM randevular 
                    WHERE hastane_id = ? AND bolum_id = ? AND doktor_id = ? 
                    AND randevu_tarih = ? AND randevu_durumu = 'aktif'";
    $result_saat = sqlsrv_query($conn, $sql_saatler, array($hastane_id, $bolum_id, $doktor_id, $secilen_tarih));
    
    $dolu_saatler = [];
    if ($result_saat) {
        while ($row = sqlsrv_fetch_array($result_saat, SQLSRV_FETCH_ASSOC)) {
            $dolu_saatler[] = is_object($row['randevu_saat'])
                ? $row['randevu_saat']->format('H:i')
                : date('H:i', strtotime($row['randevu_saat']));
        }
    }

    echo json_encode(['dolu_saatler' => $dolu_saatler]);
    exit;
}

echo json_encode(['dolu_gunler' => $dolmus_gunler]);
exit;
?>