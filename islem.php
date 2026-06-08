<?php
include('baglanti.php');
session_start();

$user_id = $_SESSION['user_id'];

$sql = "SELECT d.doktor_id, d.doktor_isim, d.tc_no, d.bolum_id, b.bolum_isim, d.hastane_id, h.hastane_isim, k.hasta_isimsoyisim, k.hasta_cinsiyet, k.hasta_dog_tar, k.hasta_telefon, k.email 
        FROM doktorlar d
        JOIN bolumler b ON d.bolum_id = b.bolum_id
        JOIN hastaneler h ON d.hastane_id = h.hastane_id
        JOIN kullanicilar k ON d.tc_no = k.tc_no
        WHERE d.tc_no = ?";
$result = sqlsrv_query($conn, $sql, array($user_id));
$user = sqlsrv_fetch_array($result, SQLSRV_FETCH_ASSOC);

$ad_soyad = $user['hasta_isimsoyisim'];
$ad_soyad = str_replace(array('Ö', 'Ü', 'Ş', 'Ç', 'İ', 'Ğ', 'ı'), array('O', 'U', 'S', 'C', 'I', 'G', 'i'), $ad_soyad);
$ad_soyad = strtoupper($ad_soyad);
$harfler = explode(" ", $ad_soyad);
$ilk_harfler = (isset($harfler[0][0]) ? $harfler[0][0] : '') . (isset($harfler[1][0]) ? $harfler[1][0] : '');

$bugun = date("Y-m-d");
$hasta_tc = $_GET['tc_no'];
$randevu_tarih = $_GET['tarih'];
$randevu_saat = $_GET['saat'];

$sqlHasta = "SELECT * FROM kullanicilar WHERE tc_no = ?";
$resultHasta = sqlsrv_query($conn, $sqlHasta, array($hasta_tc));
$hasta = sqlsrv_fetch_array($resultHasta, SQLSRV_FETCH_ASSOC);

$hasta_adsoyad = str_replace(['Ö', 'Ü', 'Ş', 'Ç', 'İ', 'Ğ', 'ı'], ['O', 'U', 'S', 'C', 'I', 'G', 'i'], strtoupper($hasta['hasta_isimsoyisim']));
$hasta_harfler = explode(" ", $hasta_adsoyad);
$hasta_ilk_harfler = (isset($hasta_harfler[0][0]) ? $hasta_harfler[0][0] : '') . (isset($hasta_harfler[1][0]) ? $hasta_harfler[1][0] : '');

function turkceTarih($date) {
    $aylar = array("01" => "Ocak", "02" => "Şubat", "03" => "Mart", "04" => "Nisan", "05" => "Mayıs", "06" => "Haziran", "07" => "Temmuz", "08" => "Ağustos", "09" => "Eylül", "10" => "Ekim", "11" => "Kasım", "12" => "Aralık");
    $time = is_object($date) ? $date->format('Y-m-d') : $date;
    $gun = date("d", strtotime($time));
    $ay = date("m", strtotime($time));
    $yil = date("Y", strtotime($time));
    return "$gun $aylar[$ay] $yil";
}

$hastalik_query = "SELECT * FROM hastaliklar WHERE tc_no = ? ORDER BY hastalik_id DESC";
$hastalik_result = sqlsrv_query($conn, $hastalik_query, array($hasta_tc));

$recete_query = "SELECT * FROM receteler WHERE tc_no = ? ORDER BY recete_id DESC";
$recete_result = sqlsrv_query($conn, $recete_query, array($hasta_tc));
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
            <div class="menuButonlar">
                <a class="button-link" href="doktoranasayfa.php">Bugünün<br>Randevuları</a>
                <a class="button-link" href="gelecekrandevular.php">Gelecek<br>Randevular</a>
            </div>
        </header>

        <div class="icerik">
            <div class="solmenu">
                <div class="profilbaslik">HASTANIN BİLGİLERİ</div>
                <div class="profilfotograf"><div class="pp"><?php echo $hasta_ilk_harfler; ?></div></div>
                <div class="profilisim" id="username"><?= $hasta['hasta_isimsoyisim']; ?></div>
                <div class="profilbilgiler"><div class="bilgiismi">TC Kimlik No:</div><div class="bilgiicerik"><?= $hasta['tc_no']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Doğum Tarihi:</div><div class="bilgiicerik"><?= turkceTarih($hasta['hasta_dog_tar']) ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Cinsiyet:</div><div class="bilgiicerik"><?= $hasta['hasta_cinsiyet']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">E-Posta:</div><div class="bilgiicerik"><?= $hasta['email']; ?></div></div>
                <div class="profilbilgiler"><div class="bilgiismi">Telefon No:</div><div class="bilgiicerik"><?= $hasta['hasta_telefon']; ?></div></div>
                <div class="altbolge">
                    <a class="button-link" href="girisyap.html">Çıkış Yap</a>
                    <a class="button-link" href="index.html">Sitemizi Ziyaret Et</a>
                </div>
            </div>

            <div class="hayaletdiv2"></div>

            <div class="islemsayfasi">
                <div class="hastalikgir">
                    <div class="islembaslik">
                        <h3>HASTALIKLAR</h3>
                        <button onclick="openModalCustom('hastalikModal')"> + Hastalık </button>
                    </div>
                    <div class="islemicerik">
                        <div class="hastalik-cards">
                            <?php if($hastalik_result): while ($hastalik = sqlsrv_fetch_array($hastalik_result, SQLSRV_FETCH_ASSOC)): ?>
                                <div class="hastalikkarti">
                                    <h4><?php echo $hastalik['hastalik_adi']; ?></h4>
                                    <p><strong>Açıklama:</strong> <?php echo $hastalik['hastalik_aciklama']; ?></p>
                                    <p><strong>Teşhis Tarihi:</strong> <?php echo is_object($hastalik['teshis_tarihi']) ? $hastalik['teshis_tarihi']->format('Y-m-d') : $hastalik['teshis_tarihi']; ?></p>
                                </div>
                            <?php endwhile; endif; ?>
                        </div>
                    </div>
                </div>

                <div class="recetegir">
                    <div class="islembaslik">
                        <h3>REÇETELER</h3>
                        <button onclick="openModalCustom('receteModal')"> + Reçete </button>
                    </div>
                    <div class="islemicerik">
                        <div class="recete-cards">
                            <?php if($recete_result): while ($recete = sqlsrv_fetch_array($recete_result, SQLSRV_FETCH_ASSOC)): ?>
                                <div class="hastalikkarti">
                                    <h4><?php echo $recete['ilac_adi']; ?></h4>
                                    <p><strong>Doz:</strong> <?php echo $recete['dozaj']; ?></p>
                                    <p><strong>Sıklık:</strong> <?php echo $recete['kullanım_sıklığı'] ?? $recete['kullanim_sikligi']; ?></p>
                                    <p><strong>Açıklama:</strong> <?php echo $recete['aciklama']; ?></p>
                                </div>
                            <?php endwhile; endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <div id="hastalikModal" class="custom-modal">
                <div class="modal-content2">
                    <span class="close" onclick="closeModalCustom('hastalikModal')">&times;</span>
                    <h2>Hastalık Ekle</h2>
                    <form id="hastalikForm" action="hastalik_ekle.php" method="POST">
                        <div id="hastalikInputs">
                            <input type="hidden" name="tc_no" value="<?= $hasta_tc ?>">
                            <input type="hidden" name="tarih" value="<?= $randevu_tarih ?>">
                            <input type="hidden" name="saat" value="<?= $randevu_saat ?>">
                            <input type="text" name="hastalik[]" placeholder="Hastalık Adı" required />
                            <textarea name="hastalikAciklama[]" placeholder="Açıklama" rows="4" required></textarea><br><br>
                        </div>
                        <button type="button" class="eklemebutonu" onclick="ekleInput('hastalikInputs', 'Hastalık Adı')">+ Hastalık Ekle</button>
                        <button type="submit" class="kaydetmebutonu">Kaydet</button>
                    </form>
                </div>
            </div>

            <div id="receteModal" class="custom-modal">
                <div class="modal-content2">
                    <span class="close" onclick="closeModalCustom('receteModal')">&times;</span>
                    <h2>Reçete Yaz</h2>
                    <form id="receteForm" action="recete_ekle.php" method="POST">
                        <input type="hidden" name="tc_no" value="<?= $hasta_tc ?>">
                        <input type="hidden" name="tarih" value="<?= $randevu_tarih ?>">
                        <input type="hidden" name="saat" value="<?= $randevu_saat ?>">
                        <div id="ilacInputs">
                            <div class="ilac-item">
                                <div class="ilac-row">
                                    <input type="text" name="ilac[]" placeholder="İlaç Adı" required>
                                    <select name="siklik[]">
                                        <option value="" disabled selected>Sıklık</option>
                                        <option value="gün">Gün</option>
                                        <option value="hafta">Hafta</option>
                                        <option value="ay">Ay</option>
                                    </select>
                                    <select name="dozaj[]">
                                        <option value="" disabled selected>Doz</option>
                                        <option value="1">1</option><option value="2">2</option><option value="3">3</option>
                                        <option value="4">4</option><option value="5">5</option><option value="6">6</option>
                                        <option value="7">7</option><option value="8">8</option><option value="9">9</option><option value="10">10</option>
                                    </select>
                                    <textarea name="receteAciklama[]" placeholder="Açıklama" rows="4" required></textarea><br><br>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="eklemebutonu" onclick="ekleIlac()">+ İlaç Ekle</button>
                        <button type="submit" class="kaydetmebutonu">Kaydet</button>
                    </form>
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
                document.addEventListener("DOMContentLoaded", function () {
                    const closeButtons = document.querySelectorAll(".close");
                    closeButtons.forEach(btn => {
                        btn.onclick = function () {
                            btn.closest(".modal, .custom-modal").style.display = "none";
                        };
                    });
                });

                function openModalCustom(id) { document.getElementById(id).style.display = "block"; }
                function closeModalCustom(id) { document.getElementById(id).style.display = "none"; }
                window.addEventListener("click", function (event) {
                    if (event.target.classList.contains('custom-modal') || event.target.classList.contains('modal')) {
                        event.target.style.display = "none";
                    }
                });

                function ekleInput(parentId, placeholder) {
                    const container = document.getElementById(parentId);
                    const wrapper = document.createElement("div"); wrapper.classList.add("hastalik-item");
                    const input = document.createElement("input"); input.type = "text"; input.name = "hastalik[]"; input.placeholder = placeholder; input.required = true;
                    const textarea = document.createElement("textarea"); textarea.name = "hastalikAciklama[]"; textarea.placeholder = "Açıklama"; textarea.rows = 4; textarea.required = true; textarea.style.resize = "none"; 
                    wrapper.appendChild(input); wrapper.appendChild(textarea); container.appendChild(wrapper);
                }

                function ekleIlac() {
                    const ilacInputs = document.getElementById("ilacInputs");
                    const newIlacItem = document.createElement("div"); newIlacItem.classList.add("ilac-item");
                    newIlacItem.innerHTML = `
                        <div class="ilac-row">
                            <input type="text" name="ilac[]" placeholder="İlaç Adı" required>
                            <select name="siklik[]"><option value="" disabled selected>Sıklık</option><option value="gün">Gün</option><option value="hafta">Hafta</option><option value="ay">Ay</option></select>
                            <select name="dozaj[]"><option value="" disabled selected>Doz</option><option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="4">4</option><option value="5">5</option><option value="6">6</option><option value="7">7</option><option value="8">8</option><option value="9">9</option><option value="10">10</option></select>
                            <textarea name="receteAciklama[]" placeholder="Açıklama" rows="4" required></textarea><br><br>
                        </div>`;
                    ilacInputs.appendChild(newIlacItem);
                }

                document.addEventListener("DOMContentLoaded", function () {
                    const modal = document.getElementById("changePasswordModal");
                    const btn = document.getElementById("changePasswordBtn");
                    if(btn) btn.onclick = function () { modal.style.display = "block"; }
                });

                document.getElementById("hastalikForm").addEventListener("submit", function (e) {
                    e.preventDefault(); 
                    const formData = new FormData(this);
                    fetch('hastalik_ekle.php', { method: 'POST', body: formData })
                        .then(response => response.text())
                        .then(data => { alert("Hastalık başarıyla kaydedildi!"); closeModalCustom('hastalikModal'); location.reload(); })
                        .catch(error => console.error('Hata:', error));
                });

                document.getElementById("receteForm").addEventListener("submit", function (e) {
                    e.preventDefault();
                    var formData = new FormData(this);
                    fetch("recete_ekle.php", { method: "POST", body: formData })
                        .then(response => response.text())
                        .then(data => { alert("Reçete başarıyla kaydedildi!"); closeModalCustom('receteModal'); location.reload(); })
                        .catch(error => console.error('Error:', error));
                });
            </script>
        </div>
    </div>
    <script src="script.js"></script>
</body>
</html>
<?php sqlsrv_close($conn); ?>