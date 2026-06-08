<?php
include('baglanti.php');
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: girisyap.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// 1. ADIM: Doktor Profil Bilgilerini ve Doktor ID'sini Çekelim
$sql = "SELECT d.doktor_id, d.doktor_isim, d.tc_no, d.bolum_id, b.bolum_isim, d.hastane_id, h.hastane_isim, k.hasta_isimsoyisim, k.hasta_cinsiyet, k.hasta_dog_tar, k.hasta_telefon, k.email, f.fotograf
        FROM doktorlar d 
        JOIN bolumler b ON d.bolum_id = b.bolum_id 
        JOIN hastaneler h ON d.hastane_id = h.hastane_id 
        JOIN kullanicilar k ON d.tc_no = k.tc_no 
        OUTER APPLY (SELECT TOP 1 fotograf FROM fotograflar WHERE doktor_id = d.doktor_id ORDER BY fotograf_id ASC) f
        WHERE d.tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($user_id));
$user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

// KRİTİK DÜZELTME: Doktor ID'sini veritabanından alıp değişkene atadık!
$doktor_id = $user['doktor_id'];

// 2. ADIM: Geçmiş Randevuları Güncelle (tc_no yerine doktor_id olmalı!)
$guncelle_randevular = "UPDATE randevular SET randevu_durumu = 'geçmiş' 
                        WHERE doktor_id = ? AND randevu_tarih < CAST(GETDATE() AS DATE) AND randevu_durumu = 'aktif'";
sqlsrv_query($conn, $guncelle_randevular, array($doktor_id));

// 3. ADIM: Profil Baş Harflerini Ayarlama
$ad_soyad = $user['hasta_isimsoyisim'] ?? 'Doktor';
$ad_soyad = str_replace(array('Ö', 'Ü', 'Ş', 'Ç', 'İ', 'Ğ', 'ı'), array('O', 'U', 'S', 'C', 'I', 'G', 'i'), $ad_soyad);
$ad_soyad = strtoupper($ad_soyad);
$harfler = explode(" ", $ad_soyad);
$ilk_harfler = (isset($harfler[0][0]) ? $harfler[0][0] : '') . (isset($harfler[1][0]) ? $harfler[1][0] : '');
$doktor_fotograf = trim($user['fotograf'] ?? '');
$doktor_fotograf_class = ($doktor_fotograf !== '' && file_exists(__DIR__ . '/img/' . $doktor_fotograf)) ? ' profil-fotolu' : '';

function doktorAvatar($fotograf, $ilk_harfler, $boyutClass = '') {
    $fotograf = trim((string) $fotograf);
    $dosyaYolu = __DIR__ . '/img/' . $fotograf;

    if ($fotograf !== '' && file_exists($dosyaYolu)) {
        return '<img class="doktor-profil-foto ' . htmlspecialchars($boyutClass, ENT_QUOTES, 'UTF-8') . '" src="img/' . htmlspecialchars($fotograf, ENT_QUOTES, 'UTF-8') . '" alt="Doktor profil fotoğrafı">';
    }

    return htmlspecialchars($ilk_harfler, ENT_QUOTES, 'UTF-8');
}

// 4. ADIM: Aktif Randevular (Sadece Bugünün - Sql Saatine Göre)
$sqlAktif = "SELECT r.tc_no, h.hasta_isimsoyisim, h.hasta_dog_tar, h.hasta_cinsiyet, r.randevu_tarih, r.randevu_saat, r.randevu_durumu
            FROM randevular r
            LEFT JOIN hastalar h ON r.tc_no = h.tc_no
            WHERE r.doktor_id = ? 
            AND r.randevu_tarih = CAST(GETDATE() AS DATE) 
            AND r.randevu_durumu = 'aktif'";
$resultAktif = sqlsrv_query($conn, $sqlAktif, array($doktor_id));

// 5. ADIM: İptal Edilen Randevular (Sadece Bugünün)
$sqlIptal = "SELECT r.tc_no, h.hasta_isimsoyisim, h.hasta_dog_tar, h.hasta_cinsiyet, r.randevu_tarih, r.randevu_saat, r.randevu_durumu
             FROM randevular r
             LEFT JOIN hastalar h ON r.tc_no = h.tc_no
             WHERE r.doktor_id = ? 
             AND r.randevu_tarih = CAST(GETDATE() AS DATE) 
             AND r.randevu_durumu = 'iptal'";
$resultIptal = sqlsrv_query($conn, $sqlIptal, array($doktor_id));

// 6. ADIM: Tarih Çevirme Fonksiyonu
function turkceTarih($date) {
    if (!$date) return "-";
    $aylar = array("01" => "Ocak", "02" => "Şubat", "03" => "Mart", "04" => "Nisan", "05" => "Mayıs", "06" => "Haziran", "07" => "Temmuz", "08" => "Ağustos", "09" => "Eylül", "10" => "Ekim", "11" => "Kasım", "12" => "Aralık");
    $time = is_object($date) ? $date->format('Y-m-d') : $date;
    $gun = date("d", strtotime($time));
    $ay = date("m", strtotime($time));
    $yil = date("Y", strtotime($time));
    return "$gun $aylar[$ay] $yil";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HASTAKENT ONLINE</title>
    <link rel="icon" type="image/x-icon" href="img/logo.jpg">
    <link rel="stylesheet" href="styleonline.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" />
</head>
<body>
    <div class="container">
        <header>
            <div class="baslikIsim">
                <img src="img/logo.jpg" alt="logo">
                <h2>HASTAKENT ONLINE</h2>
            </div>
            <div class="headericerik">
                <div class="header-fotograf<?php echo $doktor_fotograf_class; ?>"><?php echo doktorAvatar($doktor_fotograf, $ilk_harfler, 'doktor-profil-foto-kucuk'); ?></div>
                <li class="acilirMenu">
                    <div class="header-isim"><i class="fa-solid fa-chevron-down"></i><a href="" id="username"><?php echo $user['hasta_isimsoyisim']; ?></a></div>
                    <div class="acilirIcerik">
                        <div class="acilirListe">
                            <div class="acilirEleman"><p id="changePasswordBtn">Şifre Değiştir</p><hr></div>
                            <div class="acilirEleman"><p><a href="girisyap.html" style="color: rgb(149, 7, 7);">Çıkış Yap</a></p><hr></div>
                        </div>
                    </div>
                </li>
            </div>
            <div class="menuButonlar">
                <a class="button-link" href="gecmisrandevular.php">Geçmiş<br>Randevular</a>
                <a class="button-link" href="gelecekrandevular.php">Gelecek<br>Randevular</a>
            </div>
        </header>

        <div class="icerik">
            <div class="solmenu">
                <div class="profilbaslik">DOKTOR BİLGİLERİ</div>
                <div class="profilfotograf"><div class="pp<?php echo $doktor_fotograf_class; ?>"><?php echo doktorAvatar($doktor_fotograf, $ilk_harfler, 'doktor-profil-foto-buyuk'); ?></div></div>
                <div class="profilisim" id="username"><?php echo $user['doktor_isim']; ?></div>
                <div class="profilbilgiler"><div class="bilgiismi">Hastane:</div><div class="bilgiicerik"><?php echo $user['hastane_isim']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Bölüm:</div><div class="bilgiicerik"><?php echo $user['bolum_isim']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">TC Kimlik No:</div><div class="bilgiicerik"><?php echo $user['tc_no']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Doğum Tarihi:</div><div class="bilgiicerik"><?php echo is_object($user['hasta_dog_tar']) ? $user['hasta_dog_tar']->format('Y-m-d') : $user['hasta_dog_tar']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Cinsiyet:</div><div class="bilgiicerik"><?php echo $user['hasta_cinsiyet']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">E-posta:</div><div class="bilgiicerik"><?php echo $user['email']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Telefon No:</div><div class="bilgiicerik"><?php echo $user['hasta_telefon']; ?></div></div>
                <div class="altbolge">
                    <a class="button-link" href="girisyap.html">Çıkış Yap</a>
                    <a class="button-link" href="index.html">Sitemizi Ziyaret Et</a>
                </div>
            </div>

            <div class="hayaletdiv2"></div>

            <div class="bugununrandevulari">
                <div class="bugunaktifrandevu">
                    <div class="bugun-kutusu-baslik">Bugünün Randevuları</div>
                    <div class="kutukategori">
                        <p>HASTA TC NO</p><p>İSİM SOYİSİM</p><p>DOĞUM TARİHİ</p><p>CİNSİYET</p><p>RANDEVU TARİHİ</p><p>RANDEVU SAATİ</p><p>İŞLEMLER</p>
                    </div>
                    <?php if($resultAktif): while ($row = sqlsrv_fetch_array($resultAktif, SQLSRV_FETCH_ASSOC)): 
                        $randTarih = is_object($row['randevu_tarih']) ? $row['randevu_tarih']->format('Y-m-d') : $row['randevu_tarih'];
                        $randSaat = is_object($row['randevu_saat']) ? $row['randevu_saat']->format('H:i') : date("H:i", strtotime($row['randevu_saat']));
                    ?>
                        <div class="randevu-kart">
                            <div class="randevu-detay hasta-tc"><?= $row['tc_no'] ?></div>
                            <div class="randevu-detay hasta-ad"><?= $row['hasta_isimsoyisim'] ?></div>
                            <div class="randevu-detay hasta-dogum"><?= turkceTarih($row['hasta_dog_tar']) ?></div>
                            <div class="randevu-detay hasta-cinsiyet"><?= $row['hasta_cinsiyet'] ?></div>
                            <div class="randevu-detay randevu-tarih"><?= turkceTarih($randTarih) ?></div>
                            <div class="randevu-detay randevu-saat"><?= $randSaat ?></div>
                            <div class="randevu-islem">
                                <form action="islem.php" method="GET">
                                    <input type="hidden" name="tc_no" value="<?= $row['tc_no'] ?>">
                                    <input type="hidden" name="tarih" value="<?= $randTarih ?>">
                                    <input type="hidden" name="saat" value="<?= $randSaat ?>">
                                    <button class="randevu-btn" type="submit">İşlem</button>
                                </form>
                                <form action="tahlil.php" method="GET">
                                    <input type="hidden" name="tc_no" value="<?= $row['tc_no'] ?>">
                                    <input type="hidden" name="tarih" value="<?= $randTarih ?>">
                                    <input type="hidden" name="saat" value="<?= $randSaat ?>">
                                    <button class="randevu-btn" type="submit">Tahlil</button>
                                </form>
                            </div>
                        </div>
                    <?php endwhile; endif; ?>
                </div>

                <div id="chatButton" title="Mesajlaşmayı aç">
                    <img src="img/mesajicon4.png" alt="">
                </div>

                <div class="buguniptalrandevu">
                    <div class="bugun-kutusu-baslik2">İptal Edilen Randevular</div>
                    <div class="kutukategori">
                        <p>HASTA TC NO</p><p>İSİM SOYİSİM</p><p>DOĞUM TARİHİ</p><p>CİNSİYET</p><p>RANDEVU TARİHİ</p><p>RANDEVU SAATİ</p><p>İŞLEMLER</p>
                    </div>
                    <?php if($resultIptal): while ($row = sqlsrv_fetch_array($resultIptal, SQLSRV_FETCH_ASSOC)): 
                        $randTarih = is_object($row['randevu_tarih']) ? $row['randevu_tarih']->format('Y-m-d') : $row['randevu_tarih'];
                        $randSaat = is_object($row['randevu_saat']) ? $row['randevu_saat']->format('H:i') : date("H:i", strtotime($row['randevu_saat']));
                    ?>
                        <div class="randevu-kart">
                            <div class="randevu-detay hasta-tc"><?= $row['tc_no'] ?></div>
                            <div class="randevu-detay hasta-ad"><?= $row['hasta_isimsoyisim'] ?></div>
                            <div class="randevu-detay hasta-dogum"><?= turkceTarih($row['hasta_dog_tar']) ?></div>
                            <div class="randevu-detay hasta-cinsiyet"><?= $row['hasta_cinsiyet'] ?></div>
                            <div class="randevu-detay randevu-tarih"><?= turkceTarih($randTarih) ?></div>
                            <div class="randevu-detay randevu-saat"><?= $randSaat ?></div>
                            <div class="randevu-islem randevu-durum"><?= $row['randevu_durumu'] ?></div>
                        </div>
                    <?php endwhile; endif; ?>
                </div>
            </div>

            <div id="changePasswordModal" class="modal">
                <div class="modal-content">
                    <span class="close">&times;</span>
                    <h2>Şifre Değiştir</h2>
                    <form action="sifre_degistir.php" method="POST">
                        <label for="eski_sifre">Eski Şifre:</label>
                        <input type="password" name="eski_sifre" required><br><br>
                        <label for="yeni_sifre">Yeni Şifre:</label>
                        <input type="password" name="yeni_sifre" required><br><br>
                        <label for="yeni_sifre_tekrar">Yeni Şifreyi Tekrar Girin:</label>
                        <input type="password" name="yeni_sifre_tekrar" required><br><br>
                        <button type="submit">Şifreyi Değiştir</button>
                    </form>
                </div>
            </div>

            <script>
                document.getElementById('chatButton').addEventListener('click', () => { window.open('mesajlasma.php'); });
                var modal = document.getElementById("changePasswordModal");
                var btn = document.getElementById("changePasswordBtn");
                var span = document.getElementsByClassName("close")[0];
                btn.onclick = function () { modal.style.display = "block"; }
                span.onclick = function () { modal.style.display = "none"; }
                window.onclick = function (event) { if (event.target == modal) { modal.style.display = "none"; } }
            </script>
        </div>
    </div>
    <script src="script.js"></script>
</body>
</html>
<?php sqlsrv_close($conn); ?>
