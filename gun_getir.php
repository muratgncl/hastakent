<?php
include('baglanti.php');
header('Content-Type: application/json; charset=utf-8'); 

if (!isset($_GET['doktor_id'])) { echo json_encode(['error' => 'doktor_id parametresi eksik']); exit; }

$doktorID = (int) $_GET['doktor_id']; 

$sonuc = sqlsrv_query($conn, "SELECT * FROM randevular WHERE doktor_id = ?", array($doktorID));
$randevular = [];

if ($sonuc) {
    while ($satir = sqlsrv_fetch_array($sonuc, SQLSRV_FETCH_ASSOC)) {
        $randevular[] = [
            'randevu_id' => $satir['randevu_id'],
            'randevu_tarih' => is_object($satir['randevu_tarih']) ? $satir['randevu_tarih']->format('Y-m-d') : $satir['randevu_tarih'],
            'randevu_saat' => is_object($satir['randevu_saat']) ? $satir['randevu_saat']->format('H:i:s') : $satir['randevu_saat'],
            'bolum_id' => $satir['bolum_id'],
            'hastane_id' => $satir['hastane_id'],
            'doktor_id' => $satir['doktor_id'],
            'randevu_durumu' => $satir['randevu_durumu']
        ];
    }
    echo json_encode($randevular);
} else {
    echo json_encode(['error' => 'Sorgu hatası.']);
}
?>