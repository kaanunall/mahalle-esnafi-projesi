<?php
ob_start();
session_start();
require_once 'baglan.php';
require_once 'fonksiyonlar.php'; 

// ID tanımlamalarını en başta yapalım
$u_id = $_SESSION['user_id'] ?? null;
$e_id = $_SESSION['esnaf_id'] ?? null;
$rol = $_SESSION['rol'] ?? 0;
$user_id = $u_id ?: $e_id;

// --- 1. BÖLÜM: ADRES İŞLEMLERİ ---

if (isset($_POST['asil_adres_guncelle'])) {
    if (!$u_id) { header("Location: giris.php"); exit; }
    
    $il = htmlspecialchars($_POST['il']);
    $ilce = htmlspecialchars($_POST['ilce']);
    $mahalle = htmlspecialchars($_POST['mahalle']);
    $sokak = htmlspecialchars($_POST['sokak']);
    $bina_no = htmlspecialchars($_POST['bina_no']);

    $guncelle = $db->prepare("UPDATE kullanici_giris SET asıl_il = ?, asıl_ilce = ?, asıl_mahalle = ?, asıl_sokak = ?, asıl_bina_no = ? WHERE user_id = ?");
    $sonuc = $guncelle->execute([$il, $ilce, $mahalle, $sokak, $bina_no, $u_id]);

    header("Location: hesabim.php?durum=" . ($sonuc ? "ok" : "no"));
    exit;
}

if (isset($_POST['ek_adres_kaydet'])) {
    if (!$user_id) { header("Location: giris.php"); exit; }
    
    $baslik = htmlspecialchars($_POST['adres_basligi']);
    $il = htmlspecialchars($_POST['il']);
    $ilce = htmlspecialchars($_POST['ilce']);
    $mahalle = htmlspecialchars($_POST['mahalle']);
    $sokak = htmlspecialchars($_POST['sokak']);
    $bina_no = htmlspecialchars($_POST['bina_no']);

    if ($u_id) {
        $ekle = $db->prepare("INSERT INTO kullanici_adresler SET user_id=?, adres_basligi=?, il=?, ilce=?, mahalle=?, sokak=?, bina_no=?");
        $sonuc = $ekle->execute([$u_id, $baslik, $il, $ilce, $mahalle, $sokak, $bina_no]);
    } else {
        $ekle = $db->prepare("INSERT INTO kullanici_adresler SET esnaf_id=?, adres_basligi=?, il=?, ilce=?, mahalle=?, sokak=?, bina_no=?");
        $sonuc = $ekle->execute([$e_id, $baslik, $il, $ilce, $mahalle, $sokak, $bina_no]);
    }

    header("Location: hesabim.php?durum=" . ($sonuc ? "ok" : "no"));
    exit;
}

if (isset($_GET['adres_sil'])) {
    if (!$user_id) { header("Location: giris.php"); exit; }
    
    $adres_id = $_GET['adres_sil'];
    if ($u_id) {
        $sil = $db->prepare("DELETE FROM kullanici_adresler WHERE adres_id=? AND user_id=?");
        $sonuc = $sil->execute([$adres_id, $u_id]);
    } else {
        $sil = $db->prepare("DELETE FROM kullanici_adresler WHERE adres_id=? AND esnaf_id=?");
        $sonuc = $sil->execute([$adres_id, $e_id]);
    }
    header("Location: hesabim.php?durum=" . ($sonuc ? "silindi" : "hata"));
    exit;
}

// --- GÜVENLİK GÜNCELLEME VE DOĞRULAMA ---
if (isset($_POST['dogrulama_iste'])) {
    if (!$user_id) { header("Location: giris.php"); exit; }

    $islem_turu = $_POST['islem_turu']; 
    $yeni_veri = htmlspecialchars($_POST['yeni_veri']);
    
    if ($u_id) {
        $sorgu = $db->prepare("SELECT email, ad_soyad FROM kullanici_giris WHERE user_id = ?");
        $sorgu->execute([$u_id]);
        $tablo = "kullanici_giris";
        $id_sutun = "user_id";
    } else {
        $sorgu = $db->prepare("SELECT eg.email, e.dukkan_adi as ad_soyad FROM esnaf_giris eg JOIN esnaflar e ON eg.dukkan_id = e.dukkan_id WHERE eg.esnaf_id = ?");
        $sorgu->execute([$e_id]);
        $tablo = "esnaf_giris";
        $id_sutun = "esnaf_id";
    }
    
    $bilgi = $sorgu->fetch(PDO::FETCH_ASSOC);
    $mevcut_email = $bilgi['email'];
    $isim = $bilgi['ad_soyad'];

    $kod = rand(100000, 999999);
    $son_tarih = date("Y-m-d H:i:s", strtotime('+10 minutes'));

    $kod_guncelle = $db->prepare("UPDATE $tablo SET dogrulama_kod = ?, kod_son_tarih = ?, kod_durum = 0 WHERE $id_sutun = ?");
    $kod_sonuc = $kod_guncelle->execute([$kod, $son_tarih, $user_id]);

    if ($kod_sonuc) {
        $mail_durum = mailGonder($mevcut_email, $isim, $kod);
        if ($mail_durum) {
            $_SESSION['gecici_islem'] = ['tur' => $islem_turu, 'veri' => $yeni_veri];
            header("Location: dogrulama.php?islem=" . $islem_turu);
        } else {
            header("Location: hesabim.php?durum=mailhata");
        }
    } else {
        header("Location: hesabim.php?durum=hata");
    }
    exit;
}

// --- 2. BÖLÜM: KONUM VE MAHALLE ---
if (isset($_GET['mahalle_sec'])) {
    $secilen = htmlspecialchars($_GET['mahalle_sec']);
    $kaydedilecek = ($secilen == 'tum') ? null : $secilen;

    if ($u_id) {
        $db->prepare("UPDATE kullanici_giris SET son_secilen_mahalle = ? WHERE user_id = ?")->execute([$kaydedilecek, $u_id]);
    } elseif ($e_id) {
        $db->prepare("UPDATE esnaf_giris SET son_secilen_mahalle = ? WHERE esnaf_id = ?")->execute([$kaydedilecek, $e_id]);
    }
    
    $_SESSION['son_secilen_mahalle'] = $kaydedilecek;
    header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'index.php'));
    exit;
}

// --- 3. BÖLÜM: SEPET SİSTEMİ ---
if (isset($_GET['sepet_ekle'])) {
    $urun_id = $_GET['sepet_ekle'];
    $sepet_tipi = $_GET['tip'] ?? 'normal'; 
    
    $urun_sor = $db->prepare("SELECT u.*, e.dukkan_adi FROM urunler u JOIN esnaflar e ON u.dukkan_id = e.dukkan_id WHERE u.urun_id = ?");
    $urun_sor->execute([$urun_id]);
    $urun = $urun_sor->fetch(PDO::FETCH_ASSOC);

    if ($urun) {
        $sepet_key = $urun_id . "_" . $sepet_tipi;
        if (!isset($_SESSION['sepet'][$sepet_key])) {
            $_SESSION['sepet'][$sepet_key] = [
                'urun_id' => $urun_id,
                'ad' => $urun['urun_adi'],
                'fiyat' => $urun['fiyat'],
                'foto' => $urun['urun_foto'],
                'dukkan_adi' => $urun['dukkan_adi'],
                'dukkan_id' => $urun['dukkan_id'],
                'tip' => $sepet_tipi,
                'adet' => 1
            ];
        } else {
            $_SESSION['sepet'][$sepet_key]['adet']++;
        }

        if ($user_id) {
            $sutun = $u_id ? "user_id" : "esnaf_id";
            $kontrol = $db->prepare("SELECT * FROM sepet WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?");
            $kontrol->execute([$user_id, $urun_id, $sepet_tipi]);

            if ($kontrol->rowCount() > 0) {
                $db->prepare("UPDATE sepet SET adet = adet + 1 WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $urun_id, $sepet_tipi]);
            } else {
                $db->prepare("INSERT INTO sepet SET $sutun = ?, urun_id = ?, adet = 1, sepet_tipi = ?")->execute([$user_id, $urun_id, $sepet_tipi]);
            }
        }
    }
    
    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        header("Location: " . ($_SERVER['HTTP_REFERER'] ?? 'sepetim.php'));
    }
    exit;
}

if (isset($_GET['sepet_sil'])) {
    $id = $_GET['sepet_sil']; 
    if (isset($_SESSION['sepet'][$id])) {
        $urun_id_parca = $_SESSION['sepet'][$id]['urun_id'];
        $tip_parca = $_SESSION['sepet'][$id]['tip'];
        
        unset($_SESSION['sepet'][$id]);

        if ($user_id) {
            $sutun = $u_id ? "user_id" : "esnaf_id";
            $db->prepare("DELETE FROM sepet WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $urun_id_parca, $tip_parca]);
        }
    }
    header("Location: sepetim.php");
    exit;
}

if (isset($_GET['sepet_artir'])) {
    $id = $_GET['sepet_artir']; 
    if (isset($_SESSION['sepet'][$id])) {
        $_SESSION['sepet'][$id]['adet']++;
        if ($user_id) {
            $urun_id_parca = $_SESSION['sepet'][$id]['urun_id'];
            $tip_parca = $_SESSION['sepet'][$id]['tip'];
            $sutun = $u_id ? "user_id" : "esnaf_id";
            $db->prepare("UPDATE sepet SET adet = adet + 1 WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $urun_id_parca, $tip_parca]);
        }
    }
    header("Location: sepetim.php");
    exit;
}

if (isset($_GET['sepet_azalt'])) {
    $id = $_GET['sepet_azalt'];
    if (isset($_SESSION['sepet'][$id])) {
        $sutun = $u_id ? "user_id" : "esnaf_id";
        $urun_id_parca = $_SESSION['sepet'][$id]['urun_id'];
        $tip_parca = $_SESSION['sepet'][$id]['tip'];

        if ($_SESSION['sepet'][$id]['adet'] > 1) {
            $_SESSION['sepet'][$id]['adet']--;
            if ($user_id) {
                $db->prepare("UPDATE sepet SET adet = adet - 1 WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $urun_id_parca, $tip_parca]);
            }
        } else {
            unset($_SESSION['sepet'][$id]);
            if ($user_id) {
                $db->prepare("DELETE FROM sepet WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $urun_id_parca, $tip_parca]);
            }
        }
    }
    header("Location: sepetim.php");
    exit;
}

// --- 4. BÖLÜM: SİPARİŞİ TAMAMLA (KRİTİK GÜNCELLEME) ---

if (isset($_POST['sepet_onayla'])) {
    if (!$user_id) { header("Location: giris.php"); exit; }
    
    $teslimat_adresi = htmlspecialchars($_POST['secili_adres_metni'] ?? 'Adres Seçilmedi');
    $siparis_notu = htmlspecialchars($_POST['siparis_notu'] ?? '');
    $odeme_yontemi = htmlspecialchars($_POST['odeme_yontemi'] ?? 'kapida'); 
    $secili_urun_keys = $_POST['secili_urunler'] ?? []; 

    if (empty($secili_urun_keys)) { header("Location: sepetim.php?durum=urusecilmedi"); exit; }

    // --- GENEL HAZIRLIK ---
    $ortak_siparis_no = rand(100000, 999999);

    // Müşteri bilgisini çek (Bildirim için)
    $musteri_sor = $db->prepare("SELECT ad_soyad, telefon, email FROM kullanici_giris WHERE user_id = ?");
    $musteri_sor->execute([$user_id]);
    $musteri_bilgi = $musteri_sor->fetch(PDO::FETCH_ASSOC);
    $musteri_adi   = $musteri_bilgi['ad_soyad'] ?? 'Bir Müşteri';
    $musteri_tel   = $musteri_bilgi['telefon']  ?? 'Belirtilmemiş';
    $musteri_email = $musteri_bilgi['email']    ?? 'Belirtilmemiş';

    // Online kart ise verileri session'a koyup odeme.php'ye yolla
    if ($odeme_yontemi == 'online_kart') {
        $_SESSION['siparis_hazirlik'] = [
            'siparis_no' => $ortak_siparis_no,
            'teslimat_adresi' => $teslimat_adresi,
            'siparis_notu' => $siparis_notu,
            'odeme_yontemi' => $odeme_yontemi,
            'secili_urun_keys' => $secili_urun_keys,
            'teslim_tarihleri' => $_POST['teslim_tarihleri'] ?? [],
            'teslim_saatleri' => $_POST['teslim_saatleri'] ?? []
        ];
        header("Location: odeme.php?siparis_no=$ortak_siparis_no");
        exit;
    }

    // --- KAPIDA ÖDEME İSE DİREKT DB KAYIT ---
    $hata_var = false;
    foreach ($secili_urun_keys as $key) {
        $urun = null;
        
        // 1. Önce Session'dan al
        if (isset($_SESSION['sepet'][$key])) {
            $urun = $_SESSION['sepet'][$key];
        } else {
            // 2. Session yoksa DB sepetinden kurtar (GÜVENLİK)
            $parca = explode('_', $key);
            $tmp_u_id = $parca[0];
            $tmp_tip = $parca[1] ?? 'normal';
            $sutun = $u_id ? "user_id" : "esnaf_id";
            
            $s_sor = $db->prepare("SELECT s.*, u.urun_adi, u.fiyat, u.dukkan_id FROM sepet s JOIN urunler u ON s.urun_id = u.urun_id WHERE s.$sutun = ? AND s.urun_id = ? AND s.sepet_tipi = ?");
            $s_sor->execute([$user_id, $tmp_u_id, $tmp_tip]);
            $db_sepet = $s_sor->fetch(PDO::FETCH_ASSOC);
            if ($db_sepet) {
                $urun = ['urun_id' => $db_sepet['urun_id'], 'ad' => $db_sepet['urun_adi'], 'fiyat' => $db_sepet['fiyat'], 'dukkan_id' => $db_sepet['dukkan_id'], 'adet' => $db_sepet['adet'], 'tip' => $db_sepet['sepet_tipi']];
            }
        }

        if ($urun) {
            $toplam_fiyat = $urun['fiyat'] * $urun['adet'];
            $t_tarih = ($urun['tip'] == 'ayir') ? ($_POST['teslim_tarihleri'][$key] ?? null) : null;
            $t_saat  = ($urun['tip'] == 'ayir') ? ($_POST['teslim_saatleri'][$key] ?? null) : null;

            $siparis_ekle = $db->prepare("INSERT INTO siparisler SET 
                siparis_no = ?, user_id = ?, dukkan_id = ?, urun_id = ?, urun_adi = ?, 
                adet = ?, fiyat = ?, toplam_fiyat = ?, teslimat_adresi = ?, 
                sepet_tipi = ?, teslim_tarihi = ?, teslim_saati = ?, siparis_notu = ?, 
                durum = 'beklemede', odeme_yontemi = ?, odeme_durumu = 'beklemede'");
            
            $sonuc = $siparis_ekle->execute([
                $ortak_siparis_no, $user_id, $urun['dukkan_id'], $urun['urun_id'], $urun['ad'], 
                $urun['adet'], $urun['fiyat'], $toplam_fiyat, $teslimat_adresi, 
                $urun['tip'], $t_tarih, $t_saat, trim($siparis_notu), $odeme_yontemi
            ]);

            if ($sonuc) {
                // BİLDİRİM EKLE (Dükkan Sahibi İçin)
                $bildirim_mesaj = json_encode([
                    'baslik' => 'Kapıda Ödeme Siparişi',
                    'ad'     => $musteri_adi,
                    'tel'    => $musteri_tel,
                    'email'  => $musteri_email,
                    'adres'  => $teslimat_adresi,
                    'urun'   => $urun['ad'] ?? $urun['urun_adi'] ?? 'İsimsiz Ürün',
                    'adet'   => $urun['adet'],
                    'not'    => trim($siparis_notu),
                ], JSON_UNESCAPED_UNICODE);
                $bildirim_ekle = $db->prepare("INSERT INTO bildirimler SET dukkan_id = ?, mesaj = ?");
                $bildirim_ekle->execute([$urun['dukkan_id'], $bildirim_mesaj]);

                // Dükkan satış sayısını artır
                $db->prepare("UPDATE esnaflar SET toplam_satis = toplam_satis + ? WHERE dukkan_id = ?")->execute([$urun['adet'], $urun['dukkan_id']]);
                
                unset($_SESSION['sepet'][$key]);
                $sutun = $u_id ? "user_id" : "esnaf_id";
                $db->prepare("DELETE FROM sepet WHERE $sutun = ? AND urun_id = ? AND sepet_tipi = ?")->execute([$user_id, $urun['urun_id'], $urun['tip']]);
            } else { $hata_var = true; }
        }
    }

    if (!$hata_var) {
        header("Location: hesabim.php?durum=siparisalindi");
    } else { header("Location: sepetim.php?durum=hata"); }
    exit;
}

// --- 5. BÖLÜM: ESNAF VE ÜRÜN İŞLEMLERİ ---
if (isset($_POST['urun_kaydet'])) {
    if (!$e_id) { exit("Yetkisiz!"); }
    $yeni_urun_id = rand(1111111, 9999999);
    $dukkan_id = $_POST['dukkan_id'];
    $urun_adi = htmlspecialchars($_POST['urun_adi']);
    $fiyat = number_format((float)$_POST['fiyat'], 2, '.', '');
    $stok = $_POST['stok_miktari'];
    $tazelik = htmlspecialchars($_POST['tazelik_gunu']);
    $urun_aciklama = isset($_POST['urun_aciklama']) ? htmlspecialchars($_POST['urun_aciklama']) : '';
    $ayirt_edilebilir = isset($_POST['ayirt_edilebilir']) ? 1 : 0; 
    $urun_foto = "";
    if (isset($_FILES['urun_foto']) && $_FILES['urun_foto']['size'] > 0) {
        $dosya_adi = time() . "-" . $_FILES['urun_foto']['name'];
        if (move_uploaded_file($_FILES['urun_foto']['tmp_name'], 'img/urunler/' . $dosya_adi)) { $urun_foto = $dosya_adi; }
    }
    $ekle = $db->prepare("INSERT INTO urunler SET urun_id=?, dukkan_id=?, urun_adi=?, urun_aciklama=?, fiyat=?, stok_miktari=?, tazelik_gunu=?, ayirt_edilebilir=?, urun_foto=?");
    $sonuc = $ekle->execute([$yeni_urun_id, $dukkan_id, $urun_adi, $urun_aciklama, $fiyat, $stok, $tazelik, $ayirt_edilebilir, $urun_foto]);
    header("Location: index.php?durum=" . ($sonuc ? "uruneklendi" : "hata"));
    exit;
}

if (isset($_POST['esnaf_vitrin_guncelle'])) {
    if (!$e_id) { exit; }
    $d_adi = htmlspecialchars($_POST['dukkan_adi']);
    $e_tipi = htmlspecialchars($_POST['esnaf_tipi']);
    $d_aciklama = htmlspecialchars($_POST['dukkan_aciklama']);
    $ilce = htmlspecialchars($_POST['ilce']);
    $mahalle = htmlspecialchars($_POST['mahalle']);

    $esnaf_sor = $db->prepare("SELECT dukkan_id FROM esnaf_giris WHERE esnaf_id = ?");
    $esnaf_sor->execute([$e_id]);
    $d_id = $esnaf_sor->fetch(PDO::FETCH_ASSOC)['dukkan_id'];

    $parametreler = [$d_adi, $e_tipi, $d_aciklama, $ilce, $mahalle];
    $logo_sql = "";
    if (isset($_FILES['dukkan_logo']) && $_FILES['dukkan_logo']['error'] == 0) {
        $yeni_ad = "logo_" . time() . "." . pathinfo($_FILES['dukkan_logo']['name'], PATHINFO_EXTENSION);
        if (move_uploaded_file($_FILES['dukkan_logo']['tmp_name'], 'img/dukkanlar/' . $yeni_ad)) {
            $logo_sql = ", dukkan_logo = ?"; $parametreler[] = $yeni_ad; 
        }
    }
    $parametreler[] = $d_id;
    $guncelle = $db->prepare("UPDATE esnaflar SET dukkan_adi=?, esnaf_tipi=?, dukkan_aciklama=?, ilce=?, mahalle=? $logo_sql WHERE dukkan_id=?");
    $sonuc = $guncelle->execute($parametreler);
    header("Location: hesabim.php?durum=" . ($sonuc ? "ok" : "hata"));
    exit;
}

// --- 6. BÖLÜM: YORUM VE DEĞERLENDİRME ---
if (isset($_POST['yorum_kaydet'])) {
    if (!$u_id) { header("Location: giris.php"); exit; }
    
    $dukkan_id = $_POST['dukkan_id'];
    $puan = (int)$_POST['puan'];
    $yorum_metni = htmlspecialchars($_POST['yorum_metni']);
    
    if ($puan >= 1 && $puan <= 5) {
        $ekle = $db->prepare("INSERT INTO dukkan_yorumlar SET dukkan_id=?, user_id=?, puan=?, yorum_metni=?");
        $sonuc = $ekle->execute([$dukkan_id, $u_id, $puan, $yorum_metni]);
        
        if ($sonuc) {
            // Ortalama puanı ve toplam yorum sayısını güncelle
            $hesapla = $db->prepare("SELECT AVG(puan) as ort, COUNT(*) as top FROM dukkan_yorumlar WHERE dukkan_id=?");
            $hesapla->execute([$dukkan_id]);
            $ist = $hesapla->fetch(PDO::FETCH_ASSOC);
            
            $db->prepare("UPDATE esnaflar SET ortalama_puan=?, toplam_yorum=? WHERE dukkan_id=?")->execute([$ist['ort'], $ist['top'], $dukkan_id]);
        }
    }
    
    header("Location: dukkan.php?id=" . $dukkan_id);
    exit;
}

// --- 7. BÖLÜM: ÜRÜN MODAL AJAX Endpoint ---
if (isset($_GET['urun_modal_getir'])) {
    header('Content-Type: application/json');
    $urun_id = (int)$_GET['urun_modal_getir'];
    
    $sorgu = $db->prepare("
        SELECT u.*, e.dukkan_adi, e.esnaf_tipi, e.mahalle, e.sokak, 
               e.ortalama_puan as esnaf_puan, e.toplam_yorum as esnaf_yorum_sayisi
        FROM urunler u 
        JOIN esnaflar e ON u.dukkan_id = e.dukkan_id 
        WHERE u.urun_id = ?
    ");
    $sorgu->execute([$urun_id]);
    $urun = $sorgu->fetch(PDO::FETCH_ASSOC);
    
    if ($urun) {
        $yorumSor = $db->prepare("SELECT y.puan, y.yorum_metni, k.ad_soyad as musteri_adi 
                                  FROM urun_yorumlar y 
                                  JOIN kullanici_giris k ON y.user_id = k.user_id 
                                  WHERE y.urun_id = ? 
                                  ORDER BY y.yorum_id DESC LIMIT 5");
        $yorumSor->execute([$urun_id]);
        $urun['yorumlar'] = $yorumSor->fetchAll(PDO::FETCH_ASSOC);

        // Kullanıcı giriş yaptıysa modalda "Yorum Yap" formunu göstermek için user_id bilsin
        $urun['giren_user'] = $_SESSION['user_id'] ?? null;

        echo json_encode(['status' => 'success', 'data' => $urun]);
    } else {
        echo json_encode(['status' => 'error']);
    }
    exit;
}

// --- 8. BÖLÜM: PROFİL FOTOĞRAFI GÜNCELLEME ---
if (isset($_POST['profil_foto_guncelle'])) {
    if (!$u_id) { header("Location: giris.php"); exit; }
    
    if (isset($_FILES['profil_foto']) && $_FILES['profil_foto']['error'] == 0) {
        $dosya_uzantisi = pathinfo($_FILES['profil_foto']['name'], PATHINFO_EXTENSION);
        $yeni_ad = "user_" . $u_id . "_" . time() . "." . $dosya_uzantisi;
        $hedef_klasor = 'img/kullanicilar/';
        
        if (!file_exists($hedef_klasor)) {
            mkdir($hedef_klasor, 0777, true);
        }
        
        if (move_uploaded_file($_FILES['profil_foto']['tmp_name'], $hedef_klasor . $yeni_ad)) {
            $db->prepare("UPDATE kullanici_giris SET logo = ? WHERE user_id = ?")->execute([$yeni_ad, $u_id]);
            header("Location: hesabim.php?durum=fotoguncellendi");
        } else {
            header("Location: hesabim.php?durum=fotohata");
        }
    } else {
        header("Location: hesabim.php?durum=fotosecilmedi");
    }
    exit;
}

// --- 9. BÖLÜM: ÜRÜN YORUMU KAYDET ---
if (isset($_POST['urun_yorumu_kaydet'])) {
    if (!$u_id) { header("Location: giris.php"); exit; }
    
    $urun_id = (int)$_POST['urun_id'];
    $puan = (int)$_POST['puan'];
    $yorum_metni = trim($_POST['yorum_metni']);
    
    if ($puan >= 1 && $puan <= 5) {
        $sonuc = $db->prepare("INSERT INTO urun_yorumlar (urun_id, user_id, puan, yorum_metni) VALUES (?, ?, ?, ?)")
                   ->execute([$urun_id, $u_id, $puan, $yorum_metni]);
        
        if ($sonuc) {
            // Ürünün ortalama puanını ve toplam yorum sayısını güncelle
            $hesapla = $db->prepare("SELECT AVG(puan) as ort, COUNT(*) as top FROM urun_yorumlar WHERE urun_id=?");
            $hesapla->execute([$urun_id]);
            $ist = $hesapla->fetch(PDO::FETCH_ASSOC);
            
            $db->prepare("UPDATE urunler SET ortalama_puan=?, toplam_yorum=? WHERE urun_id=?")
               ->execute([$ist['ort'], $ist['top'], $urun_id]);
        }
    }
    
    header("Location: index.php?durum=yorum_eklendi");
    exit;
}

ob_end_flush();
?>
