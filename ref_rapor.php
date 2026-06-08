<?php
session_start();
include('baglanti.php');
require_once('tcpdf/tcpdf.php');
ob_clean(); 

if (!isset($_SESSION['user_id'])) {
    die("Oturum bulunamadı, lütfen giriş yapın.");
}

$user_id = (string)$_SESSION['user_id'];

// ZIRH 1: URL'den gelen parametreleri zorla string ve integer yapıyoruz. trim() ile görünmez boşlukları siliyoruz.
$hasta_tc = isset($_GET['hasta_tc']) ? trim((string)$_GET['hasta_tc']) : '';
$tahlil_id = isset($_GET['tahlil_id']) ? (int)$_GET['tahlil_id'] : 0;
$tahlil_turu_id = isset($_GET['tahlil_turu_id']) ? (int)$_GET['tahlil_turu_id'] : 0;

if (empty($hasta_tc) || $tahlil_id === 0) {
    die("Eksik veya geçersiz rapor bilgisi!");
}

$sql = "SELECT 
            teknisyenler.teknisyen_id, teknisyenler.isimsoyisim, teknisyenler.tc_no, teknisyenler.hastane_id,
            teknisyenler.izin_gunu, teknisyenler.tek_tur, hastaneler.hastane_isim, kullanicilar.hasta_isimsoyisim,
            kullanicilar.hasta_cinsiyet, kullanicilar.hasta_dog_tar, kullanicilar.hasta_telefon, kullanicilar.email
        FROM teknisyenler
        JOIN hastaneler ON teknisyenler.hastane_id = hastaneler.hastane_id
        JOIN kullanicilar ON teknisyenler.tc_no = kullanicilar.tc_no
        WHERE teknisyenler.tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($user_id));
$user = $result ? sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC) : [];

// ZIRH 2: CHAR(11) kaynaklı eşleşmeme sorununu CAST ile çözüyoruz.
$sql2 = "SELECT hasta_isimsoyisim, hasta_dog_tar, hasta_cinsiyet FROM hastalar WHERE CAST(tc_no AS VARCHAR) = ?";
$result2 = sqlsrv_query($conn, $sql2, array($hasta_tc));
$hasta = $result2 ? sqlsrv_fetch_array($result2, SQLSRV_FETCH_ASSOC) : [];

$sql3 = "SELECT tahlil_turu, istek_tarihi, isteyen_doktor FROM tahliller WHERE id = ?";
$result3 = sqlsrv_query($conn, $sql3, array($tahlil_id));
$tahlil = $result3 ? sqlsrv_fetch_array($result3, SQLSRV_FETCH_ASSOC) : [];

$isteyen_doktor = isset($tahlil['isteyen_doktor']) ? (int)$tahlil['isteyen_doktor'] : 0;

$sql4 = "SELECT doktor_isim, bolum_id, hastane_id FROM doktorlar WHERE doktor_id = ?";
$result4 = sqlsrv_query($conn, $sql4, array($isteyen_doktor));
$doktor = $result4 ? sqlsrv_fetch_array($result4, SQLSRV_FETCH_ASSOC) : [];

$bolum_id = isset($doktor['bolum_id']) ? (string)$doktor['bolum_id'] : '';
$hastane_id = isset($doktor['hastane_id']) ? (string)$doktor['hastane_id'] : '';

$sql5 = "SELECT bolum_isim FROM bolumler WHERE bolum_id = ?";
$result5 = sqlsrv_query($conn, $sql5, array($bolum_id));
$bolum = $result5 ? sqlsrv_fetch_array($result5, SQLSRV_FETCH_ASSOC) : [];

$sql6 = "SELECT hastane_isim FROM hastaneler WHERE hastane_id = ?";
$result6 = sqlsrv_query($conn, $sql6, array($hastane_id));
$hastane = $result6 ? sqlsrv_fetch_array($result6, SQLSRV_FETCH_ASSOC) : [];

// ZIRH 3: Tahlil sonuçlarında hem parametrenin referansını hem de teknisyenin girdiği metni ayrı ayrı AS ile isimlendirerek çekiyoruz
$sqlParam = "SELECT p.isim AS parametre, ts.deger, p.birim, p.referans_min, p.referans_max, 
                    ts.referans_deger_metni AS sonuc_metni, p.referans_deger_metni AS ref_metni, p.kategorik_mi 
             FROM tahlil_sonuclari ts
             JOIN parametreler p ON ts.parametre_id = p.id
             WHERE ts.tahlil_id = ?";
$resultParam = sqlsrv_query($conn, $sqlParam, array($tahlil_id));

$sonuclar = [];
if($resultParam){
    while ($row = sqlsrv_fetch_array($resultParam, SQLSRV_FETCH_ASSOC)) {
        if ($row['kategorik_mi'] == 1) {
            $referans_metni = !empty($row['ref_metni']) ? $row['ref_metni'] : '-';
            $deger = !empty($row['sonuc_metni']) ? $row['sonuc_metni'] : '-'; 
        } else {
            $referans_metni = $row['referans_min'] . ' - ' . $row['referans_max'];
            $deger = $row['deger'];
        }
        $sonuclar[] = [
            'parametre' => $row['parametre'],
            'deger' => $deger,
            'birim' => $row['birim'],
            'referans_araligi' => $referans_metni
        ];
    }
}

$pdf = new TCPDF();
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->AddPage();

$pageWidth = $pdf->getPageWidth();
$logoWidth = 30;
$x = ($pageWidth - $logoWidth) / 2;

// Logonun yolunu kontrol et, yoksa hata vermesin
$logoPath = __DIR__ . '/img/logo2.jpg';
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, $x, 10, $logoWidth);
}

$pdf->Ln(30);
$pdf->SetFont('dejavusans', 'B', 12);
$pdf->SetFont('dejavusans', '', 8);
$pdf->Ln(5);

$x1 = 15; $x2 = 110; $h = 7;

$hasta_dog_tar = isset($hasta['hasta_dog_tar']) ? (is_object($hasta['hasta_dog_tar']) ? $hasta['hasta_dog_tar']->format('Y-m-d') : $hasta['hasta_dog_tar']) : '-';
$istek_tarihi = isset($tahlil['istek_tarihi']) ? (is_object($tahlil['istek_tarihi']) ? $tahlil['istek_tarihi']->format('Y-m-d H:i:s') : $tahlil['istek_tarihi']) : '-';

$pdf->SetX($x1); $pdf->Cell(40, $h, "Hasta Adi:"); $pdf->Cell(50, $h, $hasta['hasta_isimsoyisim'] ?? '-');
$pdf->SetX($x2); $pdf->Cell(40, $h, "TC No:"); $pdf->Cell(50, $h, $hasta_tc);
$pdf->Ln($h);

$pdf->SetX($x1); $pdf->Cell(40, $h, "Dogum Tarihi:"); $pdf->Cell(50, $h, $hasta_dog_tar);
$pdf->SetX($x2); $pdf->Cell(40, $h, "Cinsiyet:"); $pdf->Cell(50, $h, $hasta['hasta_cinsiyet'] ?? '-');
$pdf->Ln($h);

$pdf->SetX($x1); $pdf->Cell(40, $h, "Tahlil Tarihi:"); $pdf->Cell(50, $h, $istek_tarihi);
$pdf->SetX($x2); $pdf->Cell(40, $h, "Hastane Adi:"); $pdf->Cell(50, $h, $hastane['hastane_isim'] ?? '-');
$pdf->Ln($h);

$pdf->SetX($x1); $pdf->Cell(40, $h, "Bolum Adi:"); $pdf->Cell(50, $h, $bolum['bolum_isim'] ?? '-');
$pdf->SetX($x2); $pdf->Cell(40, $h, "Doktor Adi:"); $pdf->Cell(50, $h, $doktor['doktor_isim'] ?? '-');
$pdf->Ln($h);

$width = $pdf->getPageWidth();
$margin = 15;
$y = $pdf->GetY();
$pdf->Line($margin, $y, $width - $margin, $y);
$pdf->Ln(2);

$pdf->SetFont('dejavusans', 'B', 12);
$tahlil_turu_isim = $tahlil['tahlil_turu'] ?? 'Tahlil';
$pdf->Cell(0, 10, $tahlil_turu_isim . ' Sonuc Raporu', 0, 1, 'C');
$pdf->Ln(10);

$pageWidth = $pdf->getPageWidth() - $pdf->getMargins()['left'] - $pdf->getMargins()['right'];
$col1 = $pageWidth * 0.40; $col2 = $pageWidth * 0.20; $col3 = $pageWidth * 0.20; $col4 = $pageWidth * 0.20;

$pdf->SetFillColor(200, 200, 200);
$pdf->SetFont('dejavusans', 'B', 10);
$pdf->Cell($col1, 7, 'Parametre', 1, 0, 'C', 1);
$pdf->Cell($col2, 7, 'Deger', 1, 0, 'C', 1);
$pdf->Cell($col3, 7, 'Birim', 1, 0, 'C', 1);
$pdf->Cell($col4, 7, 'Referans Araligi', 1, 1, 'C', 1);

$pdf->SetFont('dejavusans', '', 9);
foreach ($sonuclar as $sonuc) {
    $pdf->Cell($col1, 7, $sonuc['parametre'] ?? '-', 1, 0, 'C');
    $pdf->Cell($col2, 7, $sonuc['deger'] ?? '-', 1, 0, 'C');
    $pdf->Cell($col3, 7, $sonuc['birim'] ?? '-', 1, 0, 'C');
    $pdf->Cell($col4, 7, $sonuc['referans_araligi'] ?? '-', 1, 1, 'C');
}

$pdf->SetY(-30);
$startX = $pdf->getMargins()['left'];
$endX = $pdf->getPageWidth() - $pdf->getMargins()['right'];
$pdf->Line($startX, $pdf->GetY(), $endX, $pdf->GetY());
$pdf->Ln(1);
$pdf->SetFont('dejavusans', '', 8);
$pdf->Cell(0, 5, 'Olusturulma Tarihi: ' . date('d.m.Y H:i'), 0, 0, 'R');

$pdf->Output('tahlil_raporu.pdf', 'I');
exit;
?>