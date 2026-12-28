<?php
require_once dirname(__DIR__, 2) . '/application/helpers/env_berkas_helper.php'; // lokasi .env (luar akar dulu)
require_once __DIR__ . '/_mfa_uji.php'; // kode MFA uji untuk login staf (lihat login())
date_default_timezone_set('Asia/Jakarta'); // samakan dengan aplikasi (index.php)
/**
 * Uji AKSES STAF - `Admin_Users::ubah_status/buka_kunci/reset_sandi` dan layar
 * bacanya `Admin_Audit`.
 *
 *   php docs/engineering/uji_akses_staf.php
 *
 * Layar ini lahir 3 Agt 2026 sebagai satu-satunya cara mencabut akses tanpa
 * menyentuh DB. Yang dijaga di sini bukan "tombolnya ada", melainkan lima janji
 * yang rusaknya SENYAP - semuanya tetap membalas 200 dan tetap terlihat benar
 * dari layar:
 *
 *   1. SAKLARNYA TIDAK BERBOHONG. `status` sempat cuma DITULIS, tidak pernah
 *      DIBACA saat login. Menonaktifkan akun mengubah badge dan tidak mengubah
 *      apa pun yang lain. Karena itu tiap perubahan status di sini diikuti
 *      LOGIN SUNGGUHAN, bukan sekadar SELECT ke kolomnya.
 *   2. PELINDUNGNYA BENAR-BENAR MENAHAN. Superadmin terakhir dan akun sendiri
 *      tidak boleh dicabut aksesnya; keduanya tidak punya jalan pulih lewat
 *      aplikasi.
 *   3. PERAN LAIN TIDAK BISA MENYENTUHNYA - dan buktinya keadaan DB, BUKAN kode
 *      HTTP. Permintaan non-AJAX dari peran yang salah DIALIHKAN, jadi curl yang
 *      mengikuti redirect menerima 200 dari halaman lain. Uji yang berhenti di
 *      "kodenya bukan 200" akan hijau untuk endpoint yang sepenuhnya terbuka.
 *   4. JEJAKNYA LENGKAP DUA ARAH. Yang berhasil DAN yang ditolak. Jejak yang
 *      cuma merekam keberhasilan tidak bisa menjawab "siapa yang mencoba
 *      mematikan panel ini" - dan justru itu yang perlu terlihat.
 *   5. SANDI TIDAK IKUT TERCATAT. Jejak audit dibaca orang yang tidak selalu
 *      berhak tahu isinya. Diperiksa dengan menyapu SEMUA kolom, bukan hanya
 *      kolom yang kebetulan diingat.
 *
 * Data & akun dibuat sendiri, dibersihkan sendiri (termasuk baris
 * `sys_jejak_audit` yang ditimbulkannya). Email uji berakhiran @example.test
 * supaya sensus kebocoran di jalankan_semua.php bisa melihatnya.
 *
 * PERINGATAN SATU-SATUNYA: pemeriksaan "superadmin terakhir" TIDAK BISA
 * dipentaskan tanpa menyentuh baris nyata. Penjaganya menghitung superadmin
 * yang MASIH BISA MASUK di seluruh tabel, jadi selama masih ada satu superadmin
 * lain yang aktif, cabang itu tidak pernah tereksekusi - termasuk akun yang
 * sedang menjalankan tindakannya sendiri. Karena itu berkas ini menonaktifkan
 * SEMENTARA setiap superadmin lain, mengirim SATU permintaan, lalu memulihkan
 * nilainya persis semula (dan memulihkannya lagi lewat shutdown handler kalau
 * prosesnya mati di tengah). Perintah pemulihan manualnya dicetak SEBELUM
 * jendela itu dibuka - kalau sesuatu terjadi, barisnya sudah ada di layar.
 */

define('BASE_URL', rtrim(getenv('UJI_BASE_URL') ?: 'http://localhost/klinik_new', '/'));
define('APP_ROOT', dirname(__DIR__, 2));
define('ENV_PATH', env_berkas_path(APP_ROOT));
define('CAP', 'UJI-AKSES-' . date('YmdHis'));

define('SANDI', 'UjiAkses!2026');
define('SANDI_BARU', 'SandiBaru!' . date('YmdHis'));
define('SANDI_PENDEK', 'abc1234');           // 7 karakter - harus ditolak.

$GLOBALS['uji_total'] = 0;
$GLOBALS['uji_gagal'] = 0;
$GLOBALS['users'] = [];
$GLOBALS['emails'] = [];
$GLOBALS['jar'] = [];
$GLOBALS['pulih_admin'] = [];   // id => status asli, selama jendela "superadmin terakhir"

function cek($kondisi, $label) {
    $GLOBALS['uji_total']++;
    echo ($kondisi ? '  OK    ' : '  GAGAL ') . $label . "\n";
    if ( ! $kondisi) { $GLOBALS['uji_gagal']++; }
    return (bool) $kondisi;
}

function wajib($kondisi, $label) {
    if ( ! cek($kondisi, $label)) {
        bersihkan();
        fwrite(STDERR, "Berhenti: prasyarat gagal.\n");
        exit(1);
    }
}

/** Parser .env milik index.php: kemunculan PERTAMA menang, baris '#' dilewati. */
function env_config($path) {
    $out = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES) as $baris) {
        $baris = trim($baris);
        if ($baris === '' || $baris[0] === '#' || strpos($baris, '=') === FALSE) { continue; }
        [$k, $v] = explode('=', $baris, 2);
        $k = trim($k);
        if ( ! isset($out[$k])) { $out[$k] = trim($v); }
    }
    return $out;
}

function q($sql, $params = []) {
    $stmt = $GLOBALS['db']->prepare($sql);
    if ( ! $stmt) { fwrite(STDERR, $GLOBALS['db']->error . "\n"); exit(1); }
    if ($params) { $stmt->bind_param(str_repeat('s', count($params)), ...$params); }
    $stmt->execute();
    $res = $stmt->get_result();
    $out = $res ? $res->fetch_assoc() : NULL;
    $id = $stmt->insert_id;
    $stmt->close();
    return $out ?: ['__id' => $id];
}

function tulis($sql, $params = []) { return (int) (q($sql, $params)['__id'] ?? 0); }
function nilai($sql, $params = []) { $r = q($sql, $params); return $r && ! isset($r['__id']) ? reset($r) : NULL; }

function kolom($id, $nama) { return nilai("SELECT `{$nama}` FROM usr_akun WHERE id=?", [$id]); }

function sesi($nama) {
    if ( ! isset($GLOBALS['jar'][$nama])) {
        $GLOBALS['jar'][$nama] = tempnam(sys_get_temp_dir(), 'ujas_');
    }
    return $GLOBALS['jar'][$nama];
}

function http($nama, $path, ?array $post = NULL, $ajax = FALSE) {
    $ch = curl_init(BASE_URL . '/' . ltrim($path, '/'));
    $opt = [
        CURLOPT_RETURNTRANSFER => TRUE,
        CURLOPT_COOKIEJAR      => sesi($nama),
        CURLOPT_COOKIEFILE     => sesi($nama),
        CURLOPT_FOLLOWLOCATION => TRUE,
        CURLOPT_TIMEOUT        => 30,
    ];
    if ($ajax) { $opt[CURLOPT_HTTPHEADER] = ['X-Requested-With: XMLHttpRequest']; }
    if ($post !== NULL) { $opt[CURLOPT_POST] = TRUE; $opt[CURLOPT_POSTFIELDS] = http_build_query($post); }
    curl_setopt_array($ch, $opt);
    $body = (string) curl_exec($ch);
    $info = curl_getinfo($ch);
    curl_close($ch);
    return ['code' => (int) $info['http_code'], 'body' => $body, 'url' => (string) $info['url']];
}

/**
 * Token CSRF dari DUA bentuk yang beredar di repo ini, dan BERHENTI FATAL kalau
 * tidak ketemu.
 *
 * Kenapa dua: shell admin (`admin/layouts/head.php`) TIDAK memasang meta CSRF -
 * tokennya cuma ada sebagai <input> di dalam formulir. Shell portal
 * (`layouts/head.php`) sebaliknya: meta ada, formulir tidak selalu. Peran non-
 * admin yang hendak menembak endpoint admin cuma bisa mengambil tokennya dari
 * meta portal, jadi harness yang hanya mengenal satu bentuk tidak akan pernah
 * bisa membuktikan butir 8 sama sekali.
 *
 * Kenapa fatal, bukan string kosong: POST tanpa token DITOLAK CSRF sebelum
 * controller mana pun berjalan - dan penolakan itu tidak mengubah apa-apa. Uji
 * tulis yang kehilangan tokennya karena itu jadi HIJAU HAMPA: ia mengira sudah
 * membuktikan "endpointnya menahan", padahal yang ditahan cuma tokennya sendiri.
 */
function csrf($nama, $path) {
    $r = http($nama, $path);
    if (preg_match('/name="csrf_kpkp_token"\s+value="([^"]+)"/', $r['body'], $m)) { return $m[1]; }
    if (preg_match('/<meta\s+name="csrf-token-hash"\s+content="([^"]+)"/', $r['body'], $m)) { return $m[1]; }

    bersihkan();
    fwrite(STDERR, "FATAL: token CSRF tidak ditemukan di /{$path} (sesi '{$nama}', kode {$r['code']}).\n"
        . "Tanpa token, setiap POST di berkas ini ditolak CSRF dan seluruh uji tulis lulus hampa.\n");
    exit(1);
}

/**
 * Login dengan JAR BARU tiap panggilan.
 *
 * Sesi lama yang masih hidup membuat "berhasil masuk" tidak berarti apa-apa:
 * gerbang status/kunci hanya dibaca SAAT login, jadi memakai ulang jar akan
 * membuat akun yang sudah dinonaktifkan tetap terlihat bisa bekerja.
 *
 * Header AJAX wajib: hanya cabang itu yang membalas JSON. Tanpa itu balasannya
 * HTML, json_decode NULL, dan harness melaporkan "gagal" untuk login yang
 * sebenarnya berhasil.
 */
function coba_login($email, $sandi) {
    static $n = 0;
    $nama = 'coba' . (++$n);
    $r = http($nama, 'Auth/do_login', [
        'csrf_kpkp_token' => csrf($nama, 'Auth/login'),
        'email' => $email, 'password' => $sandi,
    ], TRUE);
    $j = json_decode($r['body'], TRUE);
    // Peran staf wajib MFA (28 Des 2026): sandi benar sendirian membalas 'mfa_required', bukan
    // 'success'. Diselesaikan di sini supaya $masuk tetap berarti "berhasil masuk seutuhnya",
    // bukan tertahan palsu oleh langkah yang memang disengaja ada.
    if (($j['status'] ?? '') === 'mfa_required') {
        $r2 = http($nama, 'Auth/do_verifikasi_mfa', [
            'csrf_kpkp_token' => csrf($nama, 'Auth/verifikasi_mfa'),
            'kode_mfa' => kode_mfa_uji($email),
        ], TRUE);
        $j = json_decode($r2['body'], TRUE);
    }
    return [($j['status'] ?? '') === 'success', (string) ($j['message'] ?? '')];
}

/** Login yang sesinya DIPAKAI seterusnya (pelaku tindakan). Peran staf (admin/admin_kabkota/
    admin_bidang) wajib MFA sejak 28 Des 2026 - kode uji dibaca dari application/cache/otp_uji/
    (lihat _mfa_uji.php), bukan email sungguhan, jadi langkah kedua ini transparan di sini. */
function login($nama, $email, $sandi = SANDI) {
    $r = http($nama, 'Auth/do_login', [
        'csrf_kpkp_token' => csrf($nama, 'Auth/login'),
        'email' => $email, 'password' => $sandi,
    ], TRUE);
    $status = json_decode($r['body'], TRUE)['status'] ?? '';
    if ($status === 'mfa_required') {
        $r2 = http($nama, 'Auth/do_verifikasi_mfa', [
            'csrf_kpkp_token' => csrf($nama, 'Auth/verifikasi_mfa'),
            'kode_mfa' => kode_mfa_uji($email),
        ], TRUE);
        $status = json_decode($r2['body'], TRUE)['status'] ?? '';
    }
    return $status === 'success';
}

function buat_akun($peran, $suffix) {
    $email = 'uji_akses_' . $suffix . '_' . time() . '_' . count($GLOBALS['users']) . '@example.test';
    $id = tulis(
        'INSERT INTO usr_akun (email,kata_sandi,nama,nama_pengguna,peran,status,profil_lengkap,created_at)
         VALUES (?,?,?,?,?, "active",1,NOW())',
        [$email, password_hash(SANDI, PASSWORD_BCRYPT), 'Uji Akses ' . $suffix,
         'uji_akses_' . $suffix . '_' . mt_rand(10000, 99999), $peran]
    );
    $GLOBALS['users'][] = $id;
    $GLOBALS['emails'][] = $email;
    return [$id, $email];
}

/** Berapa baris jejak untuk satu aksi atas satu objek, sejak uji ini mulai. */
function jejak($aksi, $objek_id) {
    return (int) nilai(
        "SELECT COUNT(*) c FROM sys_jejak_audit
         WHERE aksi=? AND objek_tipe='usr_akun' AND objek_id=? AND created_at >= ?",
        [$aksi, (string) $objek_id, MULAI]);
}

function bersihkan() {
    if (empty($GLOBALS['db'])) { return; }

    // Pemulihan superadmin lain didahulukan: kalau prosesnya mati di dalam
    // jendela, ini satu-satunya yang benar-benar mendesak.
    foreach ($GLOBALS['pulih_admin'] as $id => $status) {
        q('UPDATE usr_akun SET status=? WHERE id=?', [$status, $id]);
    }
    $GLOBALS['pulih_admin'] = [];

    // Jejak audit dihapus SEBELUM akunnya: FK-nya ON DELETE SET NULL, jadi
    // menghapus user duluan mengosongkan pelaku_id dan barisnya jadi lebih sulit
    // dikenali. Dicocokkan lewat email pelaku DAN objek, karena satu tindakan
    // bisa punya salah satunya saja.
    foreach ($GLOBALS['users'] as $id) {
        q("DELETE FROM sys_jejak_audit WHERE objek_tipe='usr_akun' AND objek_id=?", [(string) $id]);
    }
    foreach ($GLOBALS['emails'] as $email) {
        q('DELETE FROM sys_jejak_audit WHERE pelaku_email=?', [$email]);
    }
    foreach ($GLOBALS['users'] as $id) { q('DELETE FROM usr_akun WHERE id=?', [$id]); }
    foreach ($GLOBALS['jar'] as $j) { @unlink($j); }
}
register_shutdown_function('bersihkan');

// ==========================================================================

if ( ! is_file(ENV_PATH)) { die(".env tidak ditemukan.\n"); }
$env = env_config(ENV_PATH);
$GLOBALS['db'] = new mysqli($env['DB_HOST'], $env['DB_USER'], $env['DB_PASS'] ?? '', $env['DB_NAME']);
if ($GLOBALS['db']->connect_error) { die("Koneksi DB gagal.\n"); }

// Satu detik mundur: created_at berpresisi detik, dan baris pertama bisa lahir
// pada detik yang sama dengan penanda ini.
define('MULAI', date('Y-m-d H:i:s', time() - 1));

echo "=== UJI AKSES STAF (nonaktif / kunci / reset sandi / jejak audit) ===\n";
echo 'Target: ' . BASE_URL . " | DB: {$env['DB_NAME']}\n\n";

wajib((int) nilai("SELECT COUNT(*) c FROM information_schema.TABLES
    WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='sys_jejak_audit'") === 1,
    'Tabel sys_jejak_audit ada (migrasi 20260701000033 sudah jalan)');

[$idA, $emailA] = buat_akun('admin', 'pelaku');        // superadmin pelaku
[$idB, $emailB] = buat_akun('admin', 'sasaran_super'); // sasaran pelindung "superadmin terakhir"
[$idS, $emailS] = buat_akun('admin_bidang', 'staf');   // akun staf yang dikelola
[$idM, $emailM] = buat_akun('mahasiswa', 'mahasiswa'); // peran yang tidak berhak

wajib(login('a', $emailA), 'Login superadmin pelaku');
$layar = http('a', 'Admin_Users');
wajib($layar['code'] === 200 && strpos($layar['url'], 'Auth/login') === FALSE
    && strpos($layar['body'], 'Daftar Pengguna') !== FALSE, 'Layar Manajemen Pengguna terbuka');

[$masuk, ] = coba_login($emailS, SANDI);
wajib($masuk, 'Akun staf bisa masuk sebelum diapa-apakan (dasar pembanding)');

// ===================================================== 1. NONAKTIF = TIDAK MASUK
echo "\n== 1. Dinonaktifkan: bukan cuma kolomnya yang berubah ==\n";
$r = http('a', 'Admin_Users/ubah_status', [
    'csrf_kpkp_token' => csrf('a', 'Admin_Users'), 'id' => $idS, 'status' => 'nonaktif',
]);
cek($r['code'] === 200, 'Permintaan nonaktifkan diterima server');
cek(kolom($idS, 'status') === 'nonaktif', 'Kolom status menjadi nonaktif');
[$masuk, $pesan] = coba_login($emailS, SANDI);
cek( ! $masuk, 'Akun nonaktif BENAR-BENAR tidak bisa login lagi');
cek(stripos($pesan, 'dinonaktifkan') !== FALSE, 'Penolakannya menyebut sebab yang benar (bukan "password salah")');

// ===================================================== 2. AKTIF LAGI = BISA MASUK
echo "\n== 2. Diaktifkan kembali ==\n";
http('a', 'Admin_Users/ubah_status', [
    'csrf_kpkp_token' => csrf('a', 'Admin_Users'), 'id' => $idS, 'status' => 'active',
]);
cek(kolom($idS, 'status') === 'active', 'Kolom status kembali active');
[$masuk, ] = coba_login($emailS, SANDI);
cek($masuk, 'Akun yang diaktifkan kembali bisa login');

// ===================================================== 9. GET TIDAK MENULIS
echo "\n== 9. GET ke endpoint tulis ditolak ==\n";
foreach (['ubah_status', 'buka_kunci', 'reset_sandi', 'reset_nik', 'update_role', 'create_staff'] as $ep) {
    // Sejak kebijakan metode HTTP (poin 12.4) endpoint POST-only menjawab GET dengan 405 + Allow: POST
    // (dulu 404 dari penjaga di handler). Seragam 405 untuk seluruh endpoint tulis Admin_Users.
    cek(http('a', 'Admin_Users/' . $ep . '?id=' . $idS . '&status=nonaktif')['code'] === 405,
        "GET Admin_Users/{$ep} dibalas 405 - hanya POST yang boleh menulis");
}
cek(kolom($idS, 'status') === 'active', 'GET tadi tidak mengubah status akun staf');

// ===================================================== 10. POST TANPA CSRF
echo "\n== 10. POST tanpa token CSRF ==\n";
$hash_sebelum = (string) kolom($idS, 'kata_sandi');
http('a', 'Admin_Users/ubah_status', ['id' => $idS, 'status' => 'nonaktif']);
http('a', 'Admin_Users/reset_sandi', ['id' => $idS, 'password' => SANDI_BARU]);
cek(kolom($idS, 'status') === 'active', 'POST ubah_status tanpa token tidak mengubah status');
cek((string) kolom($idS, 'kata_sandi') === $hash_sebelum, 'POST reset_sandi tanpa token tidak mengubah sandi');

// ===================================================== 3a. TERKUNCI
echo "\n== 3. Akun terkunci ==\n";
/**
 * Kunci dipasang LANGSUNG ke DB, bukan dengan lima kali salah sandi lewat HTTP.
 * Yang diuji berkas ini adalah tombol BUKA KUNCI-nya; menempuh ulang mekanisme
 * penguncian cuma menyalin cakupan uji lain dan menambah sebab merah yang bukan
 * miliknya.
 */
/* Sejak 3 Okt 2026 (perbaikan keamanan sedang, penguncian oleh orang lain) login TIDAK lagi
   menolak akun berpenanda kunci: kunci per akun bisa dipasang siapa saja yang tahu email korban,
   jadi penebak ditahan per pasangan IP + nama masuk. Penanda lama (baris yang terkunci sebelum
   rilis) tetap terlihat admin dan tetap bisa dibuka tombolnya; yang diuji di bawah tombol itu. */
q('UPDATE usr_akun SET gagal_masuk=5, terkunci_sampai=DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id=?', [$idS]);
[$masuk, ] = coba_login($emailS, SANDI);
cek($masuk, 'Penanda kunci lama tidak menahan pemilik yang sandinya benar');
q('UPDATE usr_akun SET gagal_masuk=5, terkunci_sampai=DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE id=?', [$idS]);

// ===================================================== 8. PERAN LAIN NIHIL EFEK
echo "\n== 8. Peran bukan admin: dibuktikan lewat DB, bukan kode HTTP ==\n";
wajib(login('m', $emailM), 'Login mahasiswa');
$tok_m = csrf('m', '/');   // token dari meta portal - shell admin tidak memasangnya
$hash_sebelum = (string) kolom($idS, 'kata_sandi');
$kunci_sebelum = (string) kolom($idS, 'terkunci_sampai');

$tolak = http('m', 'Admin_Users/ubah_status', ['csrf_kpkp_token' => $tok_m, 'id' => $idS, 'status' => 'nonaktif']);
http('m', 'Admin_Users/buka_kunci', ['csrf_kpkp_token' => $tok_m, 'id' => $idS]);
http('m', 'Admin_Users/reset_sandi', ['csrf_kpkp_token' => $tok_m, 'id' => $idS, 'password' => SANDI_BARU]);

// Sengaja dicatat sebagai pemeriksaan tersendiri: inilah alasan sisa blok ini
// membaca DB. Peran yang salah DIALIHKAN, dan curl yang mengikuti redirect
// menerima 200 dari halaman lain - "bukan 200" bukan bukti apa pun di sini.
cek($tolak['code'] === 200 && strpos($tolak['url'], 'Admin_Users') === FALSE,
    'Permintaan peran salah dibalas 200 dari halaman lain (kode HTTP tidak membuktikan apa-apa)');
cek(kolom($idS, 'status') === 'active', 'Mahasiswa tidak berhasil menonaktifkan akun staf');

/* BUTIR 24 PUTARAN 2 - yang salah peran TIDAK BOLEH dilempar ke halaman masuk.
   Sampai 10 Agt 2026 keduanya diperlakukan sama, sehingga orang yang sudah
   login diminta login lagi tanpa penjelasan. Sekarang ia mendarat di layar yang
   menyebutkan bahwa yang tidak cocok adalah PERANNYA, bukan sesinya.

   Diperiksa dari ISI HALAMAN, bukan kode HTTP - alasannya sama dengan blok di
   atas: permintaan yang dialihkan tetap berbalas 200 dari halaman lain. */
$salah_peran = http('m', 'Admin_Users');
cek(strpos($salah_peran['url'], 'Auth/login') === FALSE,
    'Yang SUDAH login tidak dilempar ke halaman masuk lagi');
cek(strpos($salah_peran['body'], 'bukan untuk peran Anda') !== FALSE,
    'Mendarat di layar akses ditolak yang menjelaskan sebabnya');
cek(strpos($salah_peran['body'], 'tidak perlu login ulang') !== FALSE,
    'Layar itu menegaskan sesinya masih sehat - inti kebingungannya');
cek(strpos($salah_peran['body'], 'Auth/logout') !== FALSE,
    'Ada jalan keluar ke akun lain, jadi bukan jalan buntu');
cek((string) kolom($idS, 'terkunci_sampai') === $kunci_sebelum && (int) kolom($idS, 'gagal_masuk') === 5,
    'Mahasiswa tidak berhasil membuka kunci akun staf');
cek((string) kolom($idS, 'kata_sandi') === $hash_sebelum, 'Mahasiswa tidak berhasil mengganti sandi akun staf');
cek((int) nilai('SELECT COUNT(*) c FROM sys_jejak_audit WHERE pelaku_id=? AND created_at >= ?', [$idM, MULAI]) === 0,
    'Nol jejak audit atas nama mahasiswa (tindakannya memang tidak pernah berjalan)');

// ===================================================== 3b. BUKA KUNCI
http('a', 'Admin_Users/buka_kunci', ['csrf_kpkp_token' => csrf('a', 'Admin_Users'), 'id' => $idS]);
cek((int) kolom($idS, 'gagal_masuk') === 0 && kolom($idS, 'terkunci_sampai') === NULL,
    'buka_kunci mengosongkan penghitung gagal dan masa kunci');
[$masuk, ] = coba_login($emailS, SANDI);
cek($masuk, 'Setelah buka_kunci, akun bisa login lagi');

// ===================================================== 5. SANDI TERLALU PENDEK
echo "\n== 5. Reset sandi < 8 karakter ditolak ==\n";
$hash_sebelum = (string) kolom($idS, 'kata_sandi');
http('a', 'Admin_Users/reset_sandi', [
    'csrf_kpkp_token' => csrf('a', 'Admin_Users'), 'id' => $idS, 'password' => SANDI_PENDEK,
]);
cek((string) kolom($idS, 'kata_sandi') === $hash_sebelum, 'Sandi pendek ditolak dan HASH TIDAK BERUBAH');
cek(jejak('sandi_direset', $idS) === 0, 'Penolakan tidak meninggalkan jejak "sandi_direset" palsu');
[$masuk, ] = coba_login($emailS, SANDI_PENDEK);
cek( ! $masuk, 'Sandi pendek yang ditolak tidak pernah berlaku');
// Panjang saja tidak cukup: aturan sandi_kuat, sama dengan reset oleh admin bidang (29 Sep 2026).
http('a', 'Admin_Users/reset_sandi', [
    'csrf_kpkp_token' => csrf('a', 'Admin_Users'), 'id' => $idS, 'password' => 'sandilemahsekali',
]);
cek((string) kolom($idS, 'kata_sandi') === $hash_sebelum, 'Sandi panjang tanpa huruf besar, angka, dan simbol ditolak');

// ===================================================== 4. RESET SANDI SAH
echo "\n== 4. Reset sandi sah ==\n";
http('a', 'Admin_Users/reset_sandi', [
    'csrf_kpkp_token' => csrf('a', 'Admin_Users'), 'id' => $idS, 'password' => SANDI_BARU,
]);
cek((string) kolom($idS, 'kata_sandi') !== $hash_sebelum, 'Hash sandi berubah');
[$masuk, ] = coba_login($emailS, SANDI_BARU);
cek($masuk, 'Sandi BARU berlaku');
[$masuk, ] = coba_login($emailS, SANDI);
cek( ! $masuk, 'Sandi LAMA tidak berlaku lagi');

// ===================================================== 7. AKUN SENDIRI
echo "\n== 7. Pelindung: akun sendiri tidak bisa dinonaktifkan ==\n";
$r = http('a', 'Admin_Users/ubah_status', [
    'csrf_kpkp_token' => csrf('a', 'Admin_Users'), 'id' => $idA, 'status' => 'nonaktif',
]);
cek(kolom($idA, 'status') === 'active', 'Superadmin tidak bisa menonaktifkan akunnya sendiri');
cek(jejak('tindakan_diri_sendiri_ditolak', $idA) === 1, 'Percobaan atas akun sendiri tercatat sebagai _ditolak');
[$masuk, ] = coba_login($emailA, SANDI);
cek($masuk, 'Pelaku masih bisa masuk sesudah percobaan itu ditolak');
// Sesi tunggal (migrasi 059): login percobaan di atas menggantikan token klien 'a',
// jadi klien 'a' wajib masuk ulang sebelum dipakai lagi.
wajib(login('a', $emailA), 'Login ulang superadmin pelaku sesudah sesinya digantikan');

// ============================================ 6. PENGUNCIAN TOTAL PANEL
echo "
== 6. Pelindung: panel tidak bisa dikunci dari semua orang ==
";
/**
 * YANG DIUJI DI SINI BUKAN tombol Nonaktifkan, melainkan UBAH ROLE.
 *
 * Versi pertama berkas ini memanggungkan penjaga superadmin-terakhir di
 * `ubah_status` dengan menonaktifkan setiap superadmin lain untuk satu
 * permintaan. Dua hal membuatnya tidak sahih:
 *
 * 1. Cabang itu TIDAK BISA DICAPAI lewat HTTP. Pelakunya sendiri selalu
 *    terhitung sebagai "admin lain yang masih bisa masuk" - menurut definisi ia
 *    sedang masuk - jadi target tidak pernah menjadi yang terakhir. Kalau
 *    targetnya diri sendiri, penjaga akun-sendiri menyala lebih dulu.
 * 2. Memarkir SEMUA superadmin lain ikut memarkir pelakunya, dan sejak
 *    pemeriksaan status per-permintaan dipasang di MY_Controller, itu memutus
 *    sesi pelaku di tengah jalan. Uji yang harus membunuh dirinya sendiri untuk
 *    memanggungkan sebuah cabang sedang memberi tahu bahwa cabang itu fiktif.
 *
 * Lubang penguncian yang BENAR-BENAR bisa terjadi ada di `update_role`:
 * superadmin menurunkan role DIRINYA SENDIRI menjadi warga. Tidak ada penjaga
 * akun-sendiri di sana - "mengubah role" tidak terlihat seperti mencabut akses
 * sampai akibatnya terjadi - dan sesudahnya tidak ada satu akun pun yang bisa
 * membuka panel, termasuk untuk membatalkannya.
 *
 * Dipanggungkan dengan memarkir superadmin lain SELAIN pelaku, jadi sesi
 * pelaku tetap hidup dan skenarionya persis seperti di dunia nyata: satu-satunya
 * superadmin menurunkan dirinya sendiri.
 */
$lain = [];
$res = $GLOBALS['db']->query("SELECT id, status FROM usr_akun WHERE peran='admin' AND id <> " . (int) $idA);
foreach ($res ?: [] as $row) { $lain[(int) $row['id']] = $row['status']; }

echo "  ! " . count($lain) . " superadmin lain diparkir SEMENTARA (pelaku TIDAK ikut diparkir).
";
echo "    Pulihkan manual bila proses ini mati di tengah:
";
foreach ($lain as $id => $st) {
    echo "      UPDATE usr_akun SET status=" . ($st === NULL ? 'NULL' : "'" . $st . "'") . " WHERE id={$id};
";
}
$GLOBALS['pulih_admin'] = $lain;
foreach (array_keys($lain) as $id) { q("UPDATE usr_akun SET status='nonaktif' WHERE id=?", [$id]); }

$r = http('a', 'Admin_Users/update_role', [
    'csrf_kpkp_token' => csrf('a', 'Admin_Users'), 'id' => $idA, 'role' => 'warga',
]);

foreach ($lain as $id => $st) { q('UPDATE usr_akun SET status=? WHERE id=?', [$st, $id]); }
$GLOBALS['pulih_admin'] = [];

cek(kolom($idA, 'peran') === 'admin',
    'Superadmin TERAKHIR tidak bisa menurunkan role dirinya sendiri');
cek(jejak('role_diubah_ditolak', $idA) === 1, 'Percobaan itu tercatat sebagai _ditolak');
cek(jejak('role_diubah', $idA) === 0, 'Tidak ada jejak keberhasilan yang menyertainya');
cek(strpos($r['body'], 'satu-satunya Super Admin') !== FALSE,
    'Alasannya disampaikan ke pelaku, bukan gagal senyap');
[$masuk, ] = coba_login($emailA, SANDI);
cek($masuk, 'Pelaku masih bisa masuk - panelnya selamat');
wajib(login('a', $emailA), 'Login ulang superadmin pelaku sesudah sesinya digantikan (sesi tunggal)');
$pulih = TRUE;
foreach ($lain as $id => $st) { if (kolom($id, 'status') !== $st) { $pulih = FALSE; } }
cek($pulih, 'Status superadmin lain dipulihkan persis semula');

// ============================================ 6b. ROLE DITURUNKAN = SESI BERAKHIR
echo "\n== 6b. Role yang diturunkan tidak tertinggal di sesi yang sedang berjalan ==\n";
// Jelajah superadmin 1 Okt 2026: sesi B tetap memegang role admin sesudah diturunkan,
// lalu lewat update_role menaikkan dirinya lagi.
wajib(login('b', $emailB), 'Login superadmin sasaran (sesi berjalan)');
wajib(http('b', 'Admin_Users')['code'] === 200, 'Sesi sasaran membuka Admin_Users sebelum diturunkan');
http('a', 'Admin_Users/update_role', ['csrf_kpkp_token' => csrf('a', 'Admin_Users'), 'id' => $idB, 'role' => 'warga']);
cek(kolom($idB, 'peran') === 'warga', 'Role sasaran turun menjadi warga');
$sesiB = http('b', 'Admin_Users');
cek(strpos($sesiB['body'], 'Daftar Pengguna') === FALSE, 'Sesi lama sasaran tidak lagi membuka Admin_Users');
http('b', 'Admin_Users/update_role', ['csrf_kpkp_token' => csrf('b', 'Auth/login'), 'id' => $idB, 'role' => 'admin']);
cek(kolom($idB, 'peran') === 'warga', 'Sesi lama sasaran tidak bisa menaikkan dirinya lagi');
http('a', 'Admin_Users/update_role', ['csrf_kpkp_token' => csrf('a', 'Admin_Users'), 'id' => $idB, 'role' => 'admin']);
wajib(kolom($idB, 'peran') === 'admin', 'Role sasaran dipulihkan ke admin');

// ===================================================== 11 & 12. JEJAK AUDIT
echo "\n== 11-12. Jejak audit: yang berhasil DAN yang ditolak ==\n";
foreach (['akun_dinonaktifkan' => $idS, 'akun_diaktifkan' => $idS,
          'kunci_dibuka' => $idS, 'sandi_direset' => $idS] as $aksi => $objek) {
    cek(jejak($aksi, $objek) === 1, "Jejak '{$aksi}' tercatat tepat satu kali");
}
foreach (['tindakan_diri_sendiri_ditolak' => $idA, 'role_diubah_ditolak' => $idA] as $aksi => $objek) {
    cek(jejak($aksi, $objek) === 1, "Jejak percobaan DITOLAK '{$aksi}' tercatat");
}
cek((int) nilai('SELECT COUNT(*) c FROM sys_jejak_audit WHERE pelaku_id=? AND created_at >= ? AND (pelaku_email<>? OR pelaku_peran<>?)',
    [$idA, MULAI, $emailA, 'admin']) === 0,
    'Pelaku setiap jejak diambil dari sesi (email + role tersalin apa adanya)');

// ===================================================== 13. SANDI TIDAK BOCOR
echo "\n== 13. Sandi tidak pernah masuk jejak audit ==\n";
/**
 * Disapu SEMUA kolom lewat CONCAT_WS, bukan hanya `ringkasan` dan `detail_json`.
 * Kebocoran yang mungkin terjadi justru lewat kolom yang tidak diingat saat
 * menulis ujinya - dan menyebutkan kolom satu per satu berarti daftar itu harus
 * ikut diperbarui setiap kali skemanya tumbuh.
 */
$sapu = "SELECT COUNT(*) c FROM sys_jejak_audit WHERE CONCAT_WS('|',
    COALESCE(pelaku_email,''), COALESCE(pelaku_peran,''), aksi, COALESCE(objek_tipe,''),
    COALESCE(objek_id,''), ringkasan, COALESCE(detail_json,''), COALESCE(ip,'')) LIKE ?";
foreach (['sandi baru' => SANDI_BARU, 'sandi awal' => SANDI, 'sandi pendek' => SANDI_PENDEK] as $label => $s) {
    cek((int) nilai($sapu, ['%' . $s . '%']) === 0, "Nol baris jejak memuat {$label}");
}
cek((int) nilai($sapu, ['%$2y$%']) === 0, 'Nol baris jejak memuat hash bcrypt');

// ===================================================== 14. LAYAR JEJAK AUDIT
echo "\n== 14-15. Layar Admin_Audit ==\n";
/**
 * Dicari lewat ?q= supaya barisnya tidak perlu kebetulan berada di halaman 1,
 * dan yang dicocokkan adalah RINGKASAN UTUH - bukan alamat emailnya saja.
 * Kotak pencarian ikut mencetak kata kunci yang diketik, jadi memeriksa
 * "emailnya ada di halaman" akan hijau bahkan ketika nol baris ditemukan.
 */
$ringkasan_s = 'Menonaktifkan akun ' . $emailS;
$ringkasan_b = 'DITOLAK: menurunkan role Super Admin terakhir (' . $emailA . ')';

$audit = http('a', 'Admin_Audit?q=' . urlencode($emailS));
cek($audit['code'] === 200 && strpos($audit['url'], 'Admin_Audit') !== FALSE, 'Superadmin membuka layar Jejak Audit');
cek(strpos($audit['body'], 'Riwayat Tindakan') !== FALSE, 'Layarnya benar-benar layar jejak audit');
cek(strpos($audit['body'], $ringkasan_s) !== FALSE, 'Ringkasan tindakan yang barusan dicatat tampil apa adanya');

$audit_b = http('a', 'Admin_Audit?q=' . urlencode($emailA));
cek(strpos($audit_b['body'], $ringkasan_b) !== FALSE, 'Percobaan yang DITOLAK ikut tampil di layar yang sama');

// ===================================================== 15. PERAN LAIN
$audit_m = http('m', 'Admin_Audit?q=' . urlencode($emailS));
cek(strpos($audit_m['body'], $ringkasan_s) === FALSE
    && strpos($audit_m['body'], 'Riwayat Tindakan') === FALSE
    && strpos($audit_m['url'], 'Admin_Audit') === FALSE,
    'Mahasiswa tidak kebagian ISI layar jejak audit (dibuktikan dari isinya, bukan kodenya)');
cek($audit_m['code'] === 200, 'Padahal balasannya tetap 200 - sekali lagi, kode HTTP bukan bukti');

// ===================================================== BERSIH
echo "\n== Bersih-bersih ==\n";
bersihkan();
$sisa_akun = (int) nilai('SELECT COUNT(*) c FROM usr_akun WHERE email LIKE ?', ['uji_akses_%@example.test']);
$sisa_jejak = (int) nilai('SELECT COUNT(*) c FROM sys_jejak_audit WHERE pelaku_email LIKE ?', ['uji_akses_%@example.test']);
$GLOBALS['users'] = $GLOBALS['emails'] = [];
cek($sisa_akun === 0, 'Akun uji dibersihkan');
cek($sisa_jejak === 0, 'Baris sys_jejak_audit buatan uji ini dibersihkan');

/* ============================================================================
   NILAI `role` DI DB HARUS SELALU PERAN SAH, ATAU NULL.

   Ditemukan 13 Agt 2026 di DB lokal: satu baris ber-role
   `pages/pengembang/pengembang` - PATH VIEW yang bocor ke kolom peran.
   Production BERSIH, dan ketiga jalur penulis kini sudah memvalidasi
   (Admin_Users::ubah_role lewat in_array, create_staff lewat in_list,
   Auth::onboarding lewat daftar tiga peran), jadi baris itu artefak dari
   sebelum penjaga-penjaga tersebut ada.

   Penjaga ini bukan untuk memperbaiki masa lalu, melainkan supaya kejadian
   serupa TERLIHAT SEBELUM SAMPAI PRODUCTION. Role sampah tidak menghasilkan
   galat apa pun: `dashboard_home()` cuma mengembalikan 'akun', menunya kosong,
   dan orangnya mengira dirinya salah klik.

   NULL SENGAJA DIIZINKAN. Itu keadaan sah "sudah mendaftar, belum memilih
   peran" yang memang ditulis Auth.php saat registrasi. Menyapunya jadi 'warga'
   berarti memberi peran kepada orang yang belum pernah memilihnya.

   Daftar peran DIBACA dari config/roles.php, bukan diketik ulang di sini,
   supaya menambah peran baru tidak membuat penjaga ini merah palsu.
   ============================================================================ */
echo "\n== Nilai role di DB ==\n";
$cfg_roles = (string) @file_get_contents(APP_ROOT . '/application/config/roles.php');
$peran_sah = [];
if (preg_match("/available_roles'\]\s*=\s*\[(.*?)\];/s", $cfg_roles, $m_roles)) {
    preg_match_all("/'([a-z_]+)'\s*=>/", $m_roles[1], $m_keys);
    $peran_sah = $m_keys[1];
}
wajib(count($peran_sah) >= 6,
    'PRASYARAT: daftar peran terbaca dari config/roles.php (dapat: ' . count($peran_sah) . ')');

$daftar = "'" . implode("','", $peran_sah) . "'";
$jml_aneh = (int) nilai("SELECT COUNT(*) c FROM usr_akun
                          WHERE peran IS NOT NULL AND peran NOT IN ({$daftar})");
if ($jml_aneh > 0) {
    $aneh = q("SELECT id, email, peran FROM usr_akun
                WHERE peran IS NOT NULL AND peran NOT IN ({$daftar}) LIMIT 1");
    echo '  DIAG baris pertama: id=' . ($aneh['id'] ?? '?')
       . ' email=' . ($aneh['email'] ?? '?')
       . ' role=' . var_export($aneh['peran'] ?? NULL, TRUE) . "\n";
}
cek($jml_aneh === 0,
    'Nol baris usr_akun ber-role di luar config/roles.php (dapat: ' . $jml_aneh . ')');

/* NULL boleh, TAPI hanya bagi yang belum menyelesaikan onboarding. Role NULL
   pada akun yang mengaku profilnya lengkap berarti salah satu dari keduanya
   berbohong, dan itu tidak akan pernah bersuara sendiri. */
$null_tapi_lengkap = (int) nilai('SELECT COUNT(*) c FROM usr_akun
                                   WHERE peran IS NULL AND profil_lengkap = 1');
cek($null_tapi_lengkap === 0,
    'Nol akun ber-role NULL yang mengaku profilnya lengkap (dapat: ' . $null_tapi_lengkap . ')');

// ============================================ 12. RESET SANDI AKUN SENDIRI
echo "\n== 12. Reset sandi akun sendiri: konfirmasinya sampai ==\n";
/* reset_sandi mengosongkan hash sesi sasaran. Kalau sasarannya diri sendiri,
   dulu pemeriksa sesi tunggal menimpa flash sukses dengan "Sesi Anda telah
   berakhir" dan pelaku tidak tahu resetnya berhasil. */
[$idD, $emailD] = buat_akun('admin', 'diri_sendiri');
wajib(login('d', $emailD), 'PRASYARAT: superadmin kedua masuk');
$hash_lama = (string) kolom($idD, 'kata_sandi');
$r = http('d', 'Admin_Users/reset_sandi', [
    'csrf_kpkp_token' => csrf('d', 'Admin_Users'), 'id' => $idD, 'password' => SANDI_BARU,
]);
cek((string) kolom($idD, 'kata_sandi') !== $hash_lama, 'PRASYARAT: sandi akun sendiri benar-benar diganti');
cek(strpos($r['body'], 'Password Anda sudah diganti') !== FALSE && strpos($r['body'], 'Sesi Anda telah berakhir') === FALSE,
    'Pelaku melihat konfirmasi sandi diganti, bukan pesan sesi berakhir');
cek(http('d', 'Admin_Users')['url'] !== BASE_URL . '/Admin_Users', 'Sesi pelaku memang sudah berakhir sesudah reset');

echo "\nRINGKASAN: {$GLOBALS['uji_total']} pemeriksaan, {$GLOBALS['uji_gagal']} gagal\n";
exit($GLOBALS['uji_gagal'] > 0 ? 1 : 0);
