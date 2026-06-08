<?php
include('baglanti.php');
session_start();

$user_id = $_SESSION['user_id']; 

$sql = "SELECT * FROM kullanicilar WHERE tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($user_id));
$user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);  

$ad_soyad = $user['hasta_isimsoyisim'];
$ad_soyad = str_replace(array('Ö', 'Ü', 'Ş', 'Ç', 'İ', 'Ğ', 'ı'), array('O', 'U', 'S', 'C', 'I', 'G', 'i'), $ad_soyad);
$ad_soyad = strtoupper($ad_soyad); 
$harfler = explode(" ", $ad_soyad); 
$ilk_harfler = (isset($harfler[0][0]) ? $harfler[0][0] : '') . (isset($harfler[1][0]) ? $harfler[1][0] : '');

$bugun = date("Y-m-d");

$sqlTek = "SELECT * FROM teknisyenler WHERE tc_no = ?";
$resultTek = sqlsrv_query($conn, $sqlTek, array($user_id));
$user2 = sqlsrv_fetch_array($resultTek, SQLSRV_FETCH_ASSOC);
$teknisyen_id = $user2['teknisyen_id'];

$teknisyen_sorgu_sql = "
    SELECT t.id, t.tc_no, t.tahlil_kategori, t.tahlil_turu, t.istek_tarihi, k.hasta_isimsoyisim AS hasta_adi
    FROM tahliller t
    JOIN kullanicilar k ON t.tc_no = k.tc_no
    WHERE t.teknisyen_id = ?
    ORDER BY t.istek_tarihi DESC
";
$resultTahlil = sqlsrv_query($conn, $teknisyen_sorgu_sql, array($teknisyen_id));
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
            <div class="headericerik2">
                <div class="header-fotograf"><?php echo $ilk_harfler; ?></div>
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
        </header>

        <div class="icerik">
            <div class="solmenu">
                <div class="profilbaslik">TEKNİSYEN BİLGİLERİ</div>
                <div class="profilfotograf"><div class="pp"><?php echo $ilk_harfler; ?></div></div>
                <div class="profilisim" id="username"><?php echo $user['hasta_isimsoyisim']; ?></div>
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
            <div class="islemsayfasi">
                <div class="tahlilgir">
                    <div class="islembaslik"><h3>Üzerinize Atanmış Tahliller</h3></div>
                    <div class="islemicerik">
                        <div class="kutukategori">
                            <p>HASTA TC NO</p><p>İSİM SOYİSİM</p><p>KATEGORİ</p><p>TÜR</p><p>İSTEK TARİHİ</p><p>İŞLEM</p>
                        </div>
                        <?php if($resultTahlil): while ($row = sqlsrv_fetch_array($resultTahlil, SQLSRV_FETCH_ASSOC)): ?>
                            <?php
                            $tahlil_id = $row['id'];
                            $hasta_tc = $row['tc_no'];

                            $kontrol_sql = "SELECT COUNT(*) AS sonuc_sayisi FROM tahlil_sonuclari WHERE tahlil_id = ?";
                            $kontrol_stmt = sqlsrv_query($conn, $kontrol_sql, array($tahlil_id));
                            $kontrol_data = sqlsrv_fetch_array($kontrol_stmt, SQLSRV_FETCH_ASSOC);
                            $sonuc_var = $kontrol_data['sonuc_sayisi'] > 0;

                            $rapor_sql = "SELECT COUNT(*) AS rapor_sayisi FROM goruntuleme_raporlari WHERE tahlil_id = ?";
                            $rapor_stmt = sqlsrv_query($conn, $rapor_sql, array($tahlil_id));
                            $rapor_data = sqlsrv_fetch_array($rapor_stmt, SQLSRV_FETCH_ASSOC);
                            $rapor_var = $rapor_data['rapor_sayisi'] > 0;

                            $istek_tarih_format = is_object($row['istek_tarihi']) ? $row['istek_tarihi']->format('d.m.Y H:i') : date("d.m.Y H:i", strtotime($row['istek_tarihi']));
                            ?>

                            <div class="tahlil-kart">
                                <div class="tahlil-detay hasta-tc"><?= $row['tc_no'] ?></div>
                                <div class="tahlil-detay hasta-ad"><?= $row['hasta_adi'] ?></div>
                                <div class="tahlil-detay kategori"><?= $row['tahlil_kategori'] ?></div>
                                <div class="tahlil-detay tur"><?= $row['tahlil_turu'] ?></div>
                                <div class="tahlil-detay istek-tarihi"><?= $istek_tarih_format ?></div>

                                <div class="tahlil-islem">
                                    <?php if ($row['tahlil_kategori'] == 'Görüntüleme' || $row['tahlil_kategori'] == 'görüntüleme'): ?>
                                        <form action="tahlil_sonuc_ekle.php" method="GET">
                                            <input type="hidden" name="tahlil_id" value="<?= $tahlil_id ?>">
                                            <input type="hidden" name="tc_no" value="<?= $hasta_tc ?>">
                                            <button class="btn-sonuc-ekle" type="submit" <?= $rapor_var ? 'disabled style="background: #ccc; cursor: not-allowed;"' : '' ?>>
                                                <?= $rapor_var ? 'Rapor Girildi' : 'Rapor Ekle' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form action="tahlil_sonuc_ekle.php" method="GET">
                                            <input type="hidden" name="tahlil_id" value="<?= $tahlil_id ?>">
                                            <input type="hidden" name="tc_no" value="<?= $hasta_tc ?>">
                                            <button class="btn-sonuc-ekle" type="submit" <?= $sonuc_var ? 'disabled style="background: #ccc; cursor: not-allowed;"' : '' ?>>
                                                <?= $sonuc_var ? 'Sonuç Girildi' : 'Sonuç Ekle' ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endwhile; endif; ?>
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

        <script>
            var modal = document.getElementById("changePasswordModal"), btn = document.getElementById("changePasswordBtn"), span = document.getElementsByClassName("close")[0];
            btn.onclick = function () { modal.style.display = "block"; }
            span.onclick = function () { modal.style.display = "none"; }
            window.onclick = function (event) { if (event.target == modal) { modal.style.display = "none"; } }
        </script>
    <script src="script.js"></script>
</body>
</html>
<?php sqlsrv_close($conn); ?>