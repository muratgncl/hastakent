<?php
include('baglanti.php');
session_start();

// Oturum kontrolü (Giriş yapılmamışsa atar)
if (!isset($_SESSION['user_id'])) {
    header("Location: girisyap.html");
    exit();
}

$user_id = $_SESSION['user_id'];

// =====================================================================
// IntlDateFormatter gerektirmeyen Türkçe tarih formatlayıcı
// =====================================================================
function turkce_tarih($tarih_str, $saatli = false) {
    if (empty($tarih_str)) return '-';
    $aylar = [
        1 => 'Ocak', 2 => 'Şubat', 3 => 'Mart', 4 => 'Nisan',
        5 => 'Mayıs', 6 => 'Haziran', 7 => 'Temmuz', 8 => 'Ağustos',
        9 => 'Eylül', 10 => 'Ekim', 11 => 'Kasım', 12 => 'Aralık'
    ];
    try {
        $dt = new DateTime($tarih_str);
        $gun  = (int)$dt->format('j');
        $ay   = (int)$dt->format('n');
        $yil  = $dt->format('Y');
        $sonuc = $gun . ' ' . $aylar[$ay] . ' ' . $yil;
        if ($saatli) {
            $sonuc .= ' ' . $dt->format('H:i');
        }
        return $sonuc;
    } catch (Exception $e) {
        return $tarih_str;
    }
}
// =====================================================================

$sql = "SELECT * FROM kullanicilar WHERE tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($user_id));

// ZIRH 1: Kullanıcı veritabanında bulunamazsa çökmeyi önler
if ($result && sqlsrv_has_rows($result)) {
    $user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);
} else {
    $user = array('hasta_isimsoyisim' => 'Kullanici', 'tc_no' => $user_id, 'hasta_cinsiyet' => '-', 'email' => '-', 'hasta_telefon' => '-');
}

// ZIRH 2: İsim veritabanında boş (NULL) kalmışsa PHP 8.2'nin çökmesini engeller
if (empty($user['hasta_isimsoyisim'])) {
    $ad_soyad = 'Kullanici';
} else {
    $ad_soyad = (string)$user['hasta_isimsoyisim'];
}

$ad_soyad = str_replace(array('Ö', 'Ü', 'Ş', 'Ç', 'İ', 'Ğ', 'ı'), array('O', 'U', 'S', 'C', 'I', 'G', 'i'), $ad_soyad);
$ad_soyad = strtoupper($ad_soyad);
$harfler = explode(" ", $ad_soyad);
$ilk_harfler = (isset($harfler[0][0]) ? $harfler[0][0] : '') . (isset($harfler[1][0]) ? $harfler[1][0] : '');

$bugun = date("Y-m-d");

$guncelle_randevular = "UPDATE randevular SET randevu_durumu = 'Geçmiş' WHERE tc_no = ? AND randevu_tarih < ?";
sqlsrv_query($conn, $guncelle_randevular, array($user_id, $bugun));

$sqlRandevular = "
    SELECT h.hastane_isim, b.bolum_isim, d.doktor_isim, r.randevu_tarih, r.randevu_saat, r.randevu_turu, r.randevu_durumu, r.randevu_id
    FROM randevular r
    JOIN hastaneler h ON r.hastane_id = h.hastane_id
    JOIN bolumler b ON r.bolum_id = b.bolum_id
    JOIN doktorlar d ON r.doktor_id = d.doktor_id
    WHERE r.tc_no = ?
    ORDER BY r.randevu_tarih DESC
";
$resultRandevular = sqlsrv_query($conn, $sqlRandevular, array($user_id));

$normalRandevular = [];
$onlineRandevular = [];

if ($resultRandevular) {
    while ($row = sqlsrv_fetch_array($resultRandevular, SQLSRV_FETCH_ASSOC)) {
        $randevu_tarih_str = is_object($row['randevu_tarih']) ? $row['randevu_tarih']->format('Y-m-d') : $row['randevu_tarih'];
        $randevu_saat_str  = is_object($row['randevu_saat'])  ? $row['randevu_saat']->format('H:i')    : $row['randevu_saat'];

        $row['tarih_formatli'] = $randevu_tarih_str;
        $row['saat_formatli']  = $randevu_saat_str;

        if ($row['randevu_turu'] == 'Online') {
            $onlineRandevular[] = $row;
        } else {
            $normalRandevular[] = $row;
        }
    }
}

$hastalik_query = "SELECT * FROM hastaliklar WHERE tc_no = ? ORDER BY hastalik_id DESC";
$hastalik_result = sqlsrv_query($conn, $hastalik_query, array($user_id));

$recete_query = "SELECT * FROM receteler WHERE tc_no = ? ORDER BY recete_id DESC";
$recete_result2 = sqlsrv_query($conn, $recete_query, array($user_id));

$sqlTahliller = "SELECT * FROM tahliller WHERE tc_no = ? ORDER BY istek_tarihi DESC";
$tahlil_result = sqlsrv_query($conn, $sqlTahliller, array($user_id));
?>
<!DOCTYPE html>
<html lang="tr">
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
                <div class="header-fotograf"><?php echo $ilk_harfler; ?></div>
                <li class="acilirMenu">
                    <div class="header-isim"><i class="fa-solid fa-chevron-down"></i><a href="#" class="username"><?php echo $user['hasta_isimsoyisim']; ?></a></div>
                    <div class="acilirIcerik">
                        <div class="acilirListe">
                            <div class="acilirEleman"><p id="changePasswordBtn">Şifre Değiştir</p><hr></div>
                            <div class="acilirEleman"><p id="changeEmailBtn">E-posta Değiştir</p><hr></div>
                            <div class="acilirEleman"><p id="kisiselBtn">Kişisel Bilgi Ekle</p><hr></div>
                            <div class="acilirEleman"><p><a href="girisyap.html" style="color: rgb(149, 7, 7);">Çıkış Yap</a></p><hr></div>
                        </div>
                    </div>
                </li>
            </div>

            <div class="menuButonlar">
                <a class="button-link" href="randevu.php">Hastane<br>Randevusu Al</a>
                <a class="button-link" href="goruntulu.php">Görüntülü Görüşme<br>Randevusu Al</a>
            </div>
        </header>

        <div id="chatButton" title="Mesajlaşmayı aç">
            <img src="img/mesajicon4.png" alt="">
        </div>

        <div class="icerik">
            <div class="solmenu">
                <div class="profilbaslik">KULLANICI BİLGİLERİ</div>
                <div class="profilfotograf"><div class="pp"><?php echo $ilk_harfler; ?></div></div>
                <div class="profilisim username"><?php echo $user['hasta_isimsoyisim']; ?></div>
                <div class="profilbilgiler"><div class="bilgiismi">TC Kimlik No:</div><div class="bilgiicerik"><?php echo $user['tc_no']; ?></div></div>
                <div class="profilbilgiler">
                    <div class="bilgiismi">Doğum Tarihi:</div>
                    <div class="bilgiicerik">
                        <?php
                        // FIX: IntlDateFormatter yerine turkce_tarih() fonksiyonu kullanılıyor
                        $dogum_tarihi_str = is_object($user['hasta_dog_tar'])
                            ? $user['hasta_dog_tar']->format('Y-m-d')
                            : $user['hasta_dog_tar'];
                        echo turkce_tarih($dogum_tarihi_str);
                        ?>
                    </div>
                </div>
                <div class="profilbilgiler"><div class="bilgiismi">Cinsiyet:</div><div class="bilgiicerik"><?php echo $user['hasta_cinsiyet']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">E-posta:</div><div class="bilgiicerik"><?php echo $user['email']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Telefon No:</div><div class="bilgiicerik"><?php echo $user['hasta_telefon']; ?></div></div>

                <div class="altbolge">
                    <a class="button-link" href="girisyap.html">Çıkış Yap</a>
                    <a class="button-link" href="index.html">Sitemizi Ziyaret Et</a>
                </div>
            </div>

            <div class="hayaletdiv2"></div>
            <div class="alticerik">
                <div class="ustkisim">
                    <div class="icerik-kutusu">
                        <div class="icerik-kutusu-baslik">Randevular</div>
                        <div class="icerik-kutusu-icerigi">
                            <div class="bozulma_artik_yeter">
                                <?php
                                $tumRandevular = array_merge($normalRandevular, $onlineRandevular);
                                usort($tumRandevular, function ($a, $b) {
                                    $dateA = strtotime($a['tarih_formatli'] . ' ' . $a['saat_formatli']);
                                    $dateB = strtotime($b['tarih_formatli'] . ' ' . $b['saat_formatli']);
                                    return $dateB - $dateA;
                                });

                                if (empty($tumRandevular)): ?>
                                    <p class="message">Bu alanda kayıt bulunmamaktadır.</p>
                                <?php else: ?>
                                    <?php foreach ($tumRandevular as $row): ?>
                                        <div class="randevukart">
                                            <p><b> <?php echo $row['hastane_isim']; ?> | <?php echo $row['bolum_isim']; ?></b></p>
                                            <p><?php echo $row['doktor_isim']; ?></p>
                                            <?php
                                            // FIX: IntlDateFormatter yerine turkce_tarih() fonksiyonu kullanılıyor
                                            $randevu_datetime_str = $row['tarih_formatli'] . ' ' . $row['saat_formatli'];
                                            $tarih = turkce_tarih($row['tarih_formatli']);
                                            $randevu_datetime = new DateTime($randevu_datetime_str);
                                            $saat = $randevu_datetime->format('H:i');
                                            ?>
                                            <p><strong>Tarih:</strong> <?php echo $tarih; ?></p>
                                            <p><strong>Saat:</strong> <?php echo $saat; ?></p>
                                            <p><strong>Tür:</strong> <?php echo $row['randevu_turu']; ?></p>
                                            <p><strong>Durum:</strong> <?php echo $row['randevu_durumu']; ?></p>
                                            <?php
                                            $simdi = new DateTime();
                                            if ($randevu_datetime > $simdi): ?>
                                                <a href="iptal.php?randevu_id=<?php echo $row['randevu_id']; ?>" class="iptal-button">Randevuyu İptal Et</a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="icerik-kutusu">
                        <div class="icerik-kutusu-baslik">Tahliller</div>
                        <div class="icerik-kutusu-icerigi">
                            <div class="bozulma_artik_yeter">
                                <?php if($tahlil_result): while ($tahlil = sqlsrv_fetch_array($tahlil_result, SQLSRV_FETCH_ASSOC)): ?>
                                    <?php
                                    $tahlil_id = $tahlil['id'];

                                    $kontrol_sql = "SELECT COUNT(*) AS sonuc_sayisi FROM tahlil_sonuclari WHERE tahlil_id = ?";
                                    $kontrol_stmt = sqlsrv_query($conn, $kontrol_sql, array($tahlil_id));
                                    $kontrol_data = sqlsrv_fetch_array($kontrol_stmt, SQLSRV_FETCH_ASSOC);
                                    $sonuc_var = $kontrol_data['sonuc_sayisi'] > 0;

                                    $rapor_sql = "SELECT COUNT(*) AS rapor_sayisi FROM goruntuleme_raporlari WHERE tahlil_id = ?";
                                    $rapor_stmt = sqlsrv_query($conn, $rapor_sql, array($tahlil_id));
                                    $rapor_data = sqlsrv_fetch_array($rapor_stmt, SQLSRV_FETCH_ASSOC);
                                    $rapor_var = $rapor_data['rapor_sayisi'] > 0;

                                    $buton_pasif = $sonuc_var || $rapor_var;
                                    $hasta_tc = $tahlil['tc_no'];
                                    $tahlil_turu_id = $tahlil['tahlil_turu'];
                                    ?>
                                    <div class="tahlil-kart2">
                                        <div class="tahlil-detay2 kategori"><?= ucfirst($tahlil['tahlil_kategori']) ?></div>
                                        <div class="tahlil-detay2 tur"><?= $tahlil['tahlil_turu'] ?></div>
                                        <div class="tahlil-detay2 istek-tarihi">
                                            <?php
                                            // FIX: IntlDateFormatter yerine turkce_tarih() fonksiyonu kullanılıyor
                                            $istek_tarihi_str = is_object($tahlil['istek_tarihi'])
                                                ? $tahlil['istek_tarihi']->format('Y-m-d H:i:s')
                                                : $tahlil['istek_tarihi'];
                                            echo turkce_tarih($istek_tarihi_str, true);
                                            ?>
                                        </div>

                                        <div class="tahlil-islem2">
                                            <?php if ($tahlil['tahlil_kategori'] == 'Görüntüleme' || $tahlil['tahlil_kategori'] == 'görüntüleme'): ?>
                                                <?php if ($rapor_var): ?>
                                                    <form action="gor_rapor.php" method="GET" target="_blank">
                                                        <input type="hidden" name="hasta_tc" value="<?= $hasta_tc ?>">
                                                        <input type="hidden" name="tahlil_id" value="<?= $tahlil_id ?>">
                                                        <input type="hidden" name="tahlil_turu_id" value="<?= $tahlil_turu_id ?>">
                                                        <button class="btn-sonuc-ekle" type="submit">Sonucu Gör</button>
                                                    </form>
                                                <?php else: ?>
                                                    <button class="btn-sonuc-ekle" disabled style="background: #ccc; cursor: not-allowed;">Sonuç Eklenmedi</button>
                                                <?php endif; ?>
                                            <?php else: ?>
                                                <?php if ($sonuc_var): ?>
                                                    <form action="ref_rapor.php" method="GET" target="_blank">
                                                        <input type="hidden" name="hasta_tc" value="<?= $hasta_tc ?>">
                                                        <input type="hidden" name="tahlil_id" value="<?= $tahlil_id ?>">
                                                        <input type="hidden" name="tahlil_turu_id" value="<?= $tahlil_turu_id ?>">
                                                        <button class="btn-sonuc-ekle" type="submit">Sonucu Gör</button>
                                                    </form>
                                                <?php else: ?>
                                                    <button class="btn-sonuc-ekle" disabled style="background: #ccc; cursor: not-allowed;">Sonuç Eklenmedi</button>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endwhile; endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="altkisim">
                    <div class="icerik-kutusu">
                        <div class="icerik-kutusu-baslik">Hastalıklar</div>
                        <div class="icerik-kutusu-icerigi">
                            <?php if (sqlsrv_has_rows($hastalik_result)): ?>
                                <div class="bozulma_artik_yeter">
                                    <?php while ($hastalik = sqlsrv_fetch_array($hastalik_result, SQLSRV_FETCH_ASSOC)): ?>
                                        <div class="hastalikkarti">
                                            <h4><?php echo $hastalik['hastalik_adi']; ?></h4>
                                            <p><strong>Açıklama:</strong> <?php echo $hastalik['hastalik_aciklama']; ?></p>
                                            <p><strong>Teşhis Tarihi:</strong>
                                                <?php
                                                // FIX: IntlDateFormatter yerine turkce_tarih() fonksiyonu kullanılıyor
                                                $teshis_tarihi_str = is_object($hastalik['teshis_tarihi'])
                                                    ? $hastalik['teshis_tarihi']->format('Y-m-d')
                                                    : $hastalik['teshis_tarihi'];
                                                echo turkce_tarih($teshis_tarihi_str);
                                                ?>
                                            </p>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                Bu alanda kayıt bulunmamaktadır.
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="icerik-kutusu">
                        <div class="icerik-kutusu-baslik">Reçeteler</div>
                        <div class="icerik-kutusu-icerigi">
                            <?php if (sqlsrv_has_rows($recete_result2)): ?>
                                <div class="bozulma_artik_yeter">
                                    <?php while ($recete = sqlsrv_fetch_array($recete_result2, SQLSRV_FETCH_ASSOC)): ?>
                                        <div class="hastalikkarti">
                                            <h4><?php echo $recete['ilac_adi']; ?></h4>
                                            <p><strong>Doz:</strong> <?php echo $recete['dozaj']; ?></p>
                                            <p><strong>Sıklık:</strong> <?php echo $recete['kullanım_sıklığı']; ?></p>
                                            <p><strong>Açıklama:</strong> <?php echo $recete['aciklama']; ?></p>
                                        </div>
                                    <?php endwhile; ?>
                                </div>
                            <?php else: ?>
                                Bu alanda kayıt bulunmamaktadır.
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="changePasswordModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h2>Şifre Değiştir</h2>
                <form action="sifre_degistir.php" method="POST">
                    <label for="eski_sifre">Eski Şifre:</label><input type="password" name="eski_sifre" required><br><br>
                    <label for="yeni_sifre">Yeni Şifre:</label><input type="password" name="yeni_sifre" required><br><br>
                    <label for="yeni_sifre_tekrar">Yeni Şifreyi Tekrar Girin:</label><input type="password" name="yeni_sifre_tekrar" required><br><br>
                    <button type="submit">Şifreyi Değiştir</button>
                </form>
            </div>
        </div>

        <div id="changeEmailModal" class="modal">
            <div class="modal-content">
                <span class="close">&times;</span>
                <h2>E-posta Değiştir</h2>
                <form action="eposta_degistir.php" method="POST">
                    <label for="eski_email">Eski E-posta:</label><input type="email" name="eski_email" required><br><br>
                    <label for="yeni_email">Yeni E-posta:</label><input type="email" name="yeni_email" required><br><br>
                    <button type="submit">E-postayı Değiştir</button>
                </form>
            </div>
        </div>

        <div id="kisiselBilgiModal" class="modal">
            <div class="modal-content">
                <span class="close" onclick="closeModal()">&times;</span>
                <h2>Kişisel Bilgi Ekle</h2>
                <form id="kisiselbilgi" action="kisisel_bilgi_kaydet.php" method="POST">
                    <label for="kan_grubu">Kan Grubu:</label>
                    <select id="kan_grubu" name="kan_grubu" required>
                        <option value="">Seçiniz</option><option value="A+">A+</option><option value="A-">A-</option>
                        <option value="B+">B+</option><option value="B-">B-</option><option value="AB+">AB+</option>
                        <option value="AB-">AB-</option><option value="0+">0+</option><option value="0-">0-</option>
                    </select>
                    <label for="boy">Boy (cm):</label><input type="number" id="boy" name="boy" min="100" max="250" required>
                    <label for="kilo">Kilo (kg):</label><input type="number" id="kilo" name="kilo" min="30" max="250" required>
                    <label for="alerji">Alerji Bilgisi:</label><textarea id="alerji" name="alerji" rows="3" placeholder="Yoksa 'Yok' yazın" required></textarea>
                    <button type="submit">Kaydet</button>
                </form>
            </div>
        </div>

        <script>
            document.getElementById('chatButton').addEventListener('click', () => { window.open('mesajlasma.php'); });

            var modal = document.getElementById("changePasswordModal"), btn = document.getElementById("changePasswordBtn"), span = document.getElementsByClassName("close")[0];
            btn.onclick = function () { modal.style.display = "block"; }; span.onclick = function () { modal.style.display = "none"; };

            var modalEmail = document.getElementById("changeEmailModal"), btnEmail = document.getElementById("changeEmailBtn"), spanEmail = modalEmail.getElementsByClassName("close")[0];
            btnEmail.onclick = function () { modalEmail.style.display = "block"; }; spanEmail.onclick = function () { modalEmail.style.display = "none"; };

            var modalBilgi = document.getElementById("kisiselBilgiModal"), btnBilgi = document.getElementById("kisiselBtn"), spanBilgi = modalBilgi.getElementsByClassName("close")[0];
            btnBilgi.onclick = function () { modalBilgi.style.display = "block"; }; spanBilgi.onclick = function () { modalBilgi.style.display = "none"; };

            window.onclick = function (event) {
                if (event.target == modal) { modal.style.display = "none"; }
                if (event.target == modalEmail) { modalEmail.style.display = "none"; }
                if (event.target == modalBilgi) { modalBilgi.style.display = "none"; }
            }
        </script>
    <script src="script.js"></script>
</body>
</html>
<?php sqlsrv_close($conn); ?>
