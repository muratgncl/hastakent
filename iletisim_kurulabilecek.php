<?php
session_start();
header("Content-Type: application/json");

if (!isset($_SESSION['user_id'])) { echo json_encode(["error" => "Giriş yapılmamış."]); exit; }

$tc = $_SESSION['user_id'];
require_once 'baglanti.php';

try {
    $rolSorgu = sqlsrv_query($conn, "SELECT rol FROM kullanicilar WHERE tc_no = ?", array($tc));
    $kullanici = sqlsrv_fetch_array($rolSorgu, SQLSRV_FETCH_ASSOC);

    if (!$kullanici) { echo json_encode(["error" => "Kullanıcı bulunamadı."]); exit; }

    $rol = $kullanici['rol'];
    $sohbetler = [];
    $iletisime_aciklar = [];

    if ($rol === 'Hasta') {
        $query = "
            SELECT d.doktor_id, d.doktor_isim, d.tc_no as doktor_tc, f.fotograf, b.bolum_isim, h.hastane_isim, MAX(r.randevu_id) as son_randevu_id
            FROM randevular r
            JOIN doktorlar d ON r.doktor_id = d.doktor_id
            LEFT JOIN fotograflar f ON d.doktor_id = f.doktor_id
            LEFT JOIN bolumler b ON d.bolum_id = b.bolum_id
            LEFT JOIN hastaneler h ON d.hastane_id = h.hastane_id
            WHERE r.tc_no = ?
            GROUP BY d.doktor_id, d.doktor_isim, d.tc_no, f.fotograf, b.bolum_isim, h.hastane_isim
        ";
        $sorgu = sqlsrv_query($conn, $query, array($tc));
    } else if ($rol === 'Doktor') {
        $query = "
            SELECT h.tc_no as doktor_tc, h.hasta_isimsoyisim as doktor_isim, NULL as fotograf, '' as bolum_isim, '' as hastane_isim, MAX(r.randevu_id) as son_randevu_id
            FROM randevular r
            JOIN hastalar h ON r.tc_no = h.tc_no
            WHERE r.doktor_id = (SELECT doktor_id FROM doktorlar WHERE tc_no = ?)
            GROUP BY h.tc_no, h.hasta_isimsoyisim
        ";
        $sorgu = sqlsrv_query($conn, $query, array($tc));
    } else { echo json_encode(["error" => "Bu kullanıcı rolü için sohbetler tanımlı değil."]); exit; }

    if($sorgu) {
        while ($row = sqlsrv_fetch_array($sorgu, SQLSRV_FETCH_ASSOC)) {
            
            $kontrol_sql = "SELECT COUNT(*) as adet FROM mesajlar WHERE (gonderen_tc_no = ? AND alici_tc_no = ?) OR (gonderen_tc_no = ? AND alici_tc_no = ?)";
            $kontrol = sqlsrv_query($conn, $kontrol_sql, array($tc, $row['doktor_tc'], $row['doktor_tc'], $tc));
            $sonuc = sqlsrv_fetch_array($kontrol, SQLSRV_FETCH_ASSOC);

            $kisi = [
                'doktor_id' => $row['doktor_id'] ?? null,
                'doktor_isim' => $row['doktor_isim'],
                'doktor_tc' => $row['doktor_tc'],
                'fotograf' => $row['fotograf'],
                'bolum_isim' => $row['bolum_isim'],
                'hastane_isim' => $row['hastane_isim'],
                'son_randevu_id' => $row['son_randevu_id']
            ];

            if ($sonuc["adet"] > 0) {
                $sohbetler[] = $kisi;
            } else {
                $iletisime_aciklar[] = $kisi;
            }
        }
    }

    echo json_encode([ "sohbetler" => $sohbetler, "iletisime_aciklar" => $iletisime_aciklar ]);

} catch (Exception $e) { echo json_encode(["error" => "Veritabanı hatası: " . $e->getMessage()]); }
?>