<?php
session_start();
include('baglanti.php');
require_once('tcpdf/tcpdf.php');
ob_clean();

if (!isset($_SESSION['user_id'])) {
    die("Oturum bulunamadı, lütfen giriş yapın.");
}

$user_id = (string)$_SESSION['user_id'];

// ZIRH 1: URL'den gelen parametreleri korumaya alıyoruz
$hasta_tc = isset($_GET['hasta_tc']) ? (string)$_GET['hasta_tc'] : '';
$tahlil_id = isset($_GET['tahlil_id']) ? (int)$_GET['tahlil_id'] : 0;
$tahlil_turu_id = isset($_GET['tahlil_turu_id']) ? (int)$_GET['tahlil_turu_id'] : 0;

if (empty($hasta_tc) || $tahlil_id === 0) {
    die("Eksik veya geçersiz rapor bilgisi!");
}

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
$user = $result ? sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC) : [];

$sql2 = "SELECT hasta_isimsoyisim, hasta_dog_tar, hasta_cinsiyet FROM hastalar WHERE tc_no = ?";
$result2 = sqlsrv_query($conn, $sql2, array($hasta_tc));
$hasta = $result2 ? sqlsrv_fetch_array($result2, SQLSRV_FETCH_ASSOC) : [];
$hasta_dog_tar = isset($hasta['hasta_dog_tar']) ? (is_object($hasta['hasta_dog_tar']) ? $hasta['hasta_dog_tar']->format('Y-m-d') : $hasta['hasta_dog_tar']) : '-';

$sql3 = "SELECT tahlil_turu, istek_tarihi, isteyen_doktor FROM tahliller WHERE id = ?";
$result3 = sqlsrv_query($conn, $sql3, array($tahlil_id));
$tahlil = $result3 ? sqlsrv_fetch_array($result3, SQLSRV_FETCH_ASSOC) : [];
$istek_tarihi = isset($tahlil['istek_tarihi']) ? (is_object($tahlil['istek_tarihi']) ? $tahlil['istek_tarihi']->format('Y-m-d H:i:s') : $tahlil['istek_tarihi']) : '-';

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

// Görüntüleme Raporu
$sqlRapor = "SELECT TOP 1 cekim_tarihi, cekim_turu, teknik_bilgi, bulgular, sonuc_degerlendirme, oneriler, imza
             FROM goruntuleme_raporlari
             WHERE hasta_tc = ? AND tahlil_id = ?
             ORDER BY id DESC";
$stmt2 = sqlsrv_query($conn, $sqlRapor, array($hasta_tc, $tahlil_id));
$rapor = $stmt2 ? sqlsrv_fetch_array($stmt2, SQLSRV_FETCH_ASSOC) : [];
$cekim_tarihi = isset($rapor['cekim_tarihi']) ? (is_object($rapor['cekim_tarihi']) ? $rapor['cekim_tarihi']->format('Y-m-d') : $rapor['cekim_tarihi']) : '-';

$pdf = new TCPDF();
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);
$pdf->AddPage();

$pageWidth = $pdf->getPageWidth();
$logoWidth = 30;
$x = ($pageWidth - $logoWidth) / 2;

$logoPath = __DIR__ . '/img/logo2.jpg';
if (file_exists($logoPath)) {
    $pdf->Image($logoPath, $x, 10, $logoWidth);
}

$pdf->Ln(30);
$pdf->SetFont('dejavusans', 'B', 12);
$pdf->SetFont('dejavusans', '', 8);
$pdf->Ln(5);

$x1 = 15; $x2 = 110; $h = 7;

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
$tahlil_turu_isim = $tahlil['tahlil_turu'] ?? 'Görüntüleme';
$pdf->Cell(0, 10, $tahlil_turu_isim . ' Sonuc Raporu', 0, 1, 'C');
$pdf->Ln(10);

$pageWidth = $pdf->getPageWidth() - $pdf->getMargins()['left'] - $pdf->getMargins()['right'];
$col1 = $pageWidth * 0.20;
$col2 = $pageWidth * 0.80;

$pdf->SetFillColor(200, 200, 200);
$pdf->SetFont('dejavusans', 'B', 10);
$pdf->Cell($col1, 7, 'Baslik', 1, 0, 'C', 1);
$pdf->Cell($col2, 7, 'Aciklama', 1, 1, 'C', 1);

// ZIRH 3: Rapor verilerini null hatasına karşı koruduk
$sutunbaslik = [
    ["baslik" => "Çekim Tarihi:", "deger" => $cekim_tarihi],
    ["baslik" => "Teknik Bilgi:", "deger" => $rapor['teknik_bilgi'] ?? '-'],
    ["baslik" => "Bulgular:", "deger" => $rapor['bulgular'] ?? '-'],
    ["baslik" => "Değerlendirme:", "deger" => $rapor['sonuc_degerlendirme'] ?? '-'],
    ["baslik" => "Öneriler:", "deger" => $rapor['oneriler'] ?? '-'],
    ["baslik" => "İmza:", "deger" => $rapor['imza'] ?? '-']
];
$pdf->Ln(10);

$pdf->SetFont('dejavusans', '', 9);
foreach ($sutunbaslik as $satir) {
    $x = $pdf->GetX();
    $y = $pdf->GetY();
    $pdf->Cell($col1, 7, $satir['baslik'], 0, 0, 'C');
    $pdf->MultiCell($col2, 7, $satir['deger'], 0, 'L');
    $pdf->Ln(5);
    $pdf->SetXY($x, $pdf->GetY()); 
}

$pdf->SetY(-30);
$startX = $pdf->getMargins()['left'];
$endX = $pdf->getPageWidth() - $pdf->getMargins()['right'];
$pdf->Line($startX, $pdf->GetY(), $endX, $pdf->GetY());
$pdf->Ln(1);
$pdf->SetFont('dejavusans', '', 8);
$pdf->Cell(0, 5, 'Olusturulma Tarihi: ' . date('d.m.Y H:i'), 0, 0, 'R');

$pdf->Output('goruntuleme_raporu.pdf', 'I');
exit;
?>