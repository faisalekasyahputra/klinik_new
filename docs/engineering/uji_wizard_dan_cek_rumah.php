<?php
require_once dirname(__DIR__, 2) . '/application/helpers/env_berkas_helper.php'; // lokasi .env (luar akar dulu)
require_once __DIR__ . '/_akun_demo.php'; // akun demo nonaktif sejak migrasi 073: dipinjam selama suite berjalan
date_default_timezone_set('Asia/Jakarta'); // samakan dengan aplikasi (index.php)
/**
 * Dua fitur yang dipakai warga sungguhan hari ini:
 *   1. Cek Data Rumah (Cek_Rtlh) - pencari NIK
 *   2. Wizard pendataan baru (Warga::pendataan) sampai tiket lahir
 * lalu keputusan admin di SESI TERPISAH.
 *
 *   php docs/engineering/uji_wizard_dan_cek_rumah.php
 *
 * Env opsional: UJI_BASE_URL, UJI_ADMIN_EMAIL, UJI_ADMIN_PASSWORD
 *
 * MENGGANTIKAN uji_perjalanan_warga_penuh.php. Harness itu menempuh jalur
 * diagnosa LAMA (/solusi_pembiayaan) yang sudah dimatikan begitu
 * `simperum_mode` bernilai `api` - Program::api_cek_simperum() membalas 409
 * "hanya tersedia melalui Wizard Baru Warga". Production bermode `api`, jadi
 * menguji jalur itu di lokal (yang bermode `simulation`) membuktikan sesuatu
 * yang tidak dipakai siapa pun.
 *
 * MEMBERSIHKAN DIRI SENDIRI. Akun dan seluruh barisnya dihapus di akhir,
 * berhasil maupun gagal. Ini BUKAN pelanggaran §20: yang dihapus hanya yang
 * dibuat oleh jalannya skrip ini sendiri, tidak pernah data demo yang lain.
 * Justru harness yang MENINGGALKAN akun-lah yang bermasalah - kolam NIK
 * fixture cuma lima (SIM-01..SIM-05) dan tiap akun mengikatnya PERMANEN,
 * jadi harness yang tidak bersih-bersih akan menghabiskannya dalam beberapa
 * kali jalan lalu memblokir dirinya sendiri. Itu sudah terjadi sekali.
 */

require __DIR__ . '/lib_wizard_warga.php';

define('BASE', rtrim(getenv('UJI_BASE_URL') ?: 'http://localhost/klinik_new', '/'));
define('ENV_PATH', env_berkas_path(dirname(__DIR__, 2)));
define('ADMIN_EMAIL', getenv('UJI_ADMIN_EMAIL') ?: 'adminkabkota@example.com');
define('ADMIN_SANDI', getenv('UJI_ADMIN_PASSWORD') ?: pinjam_akun_demo(ADMIN_EMAIL));
/* Wilayah akun admin demo #26. Fixture dipilih agar tiketnya mendarat di
   sini, kalau tidak keputusan admin ditolak karena di luar cakupan. */
define('KAB_ADMIN', 3374);
define('STEMPEL', date('ymdHis'));
define('EMAIL', 'warga.uji+' . STEMPEL . '@akunuji.test');
define('SANDI', 'UjiWarga123!');

$total = 0; $gagal = 0; $catatan = [];
function cek($b, $l) {
    global $total, $gagal;
    $total++;
    echo ($b ? '  OK    ' : '  GAGAL ') . $l . "\n";
    if ( ! $b) { $gagal++; }
    return (bool) $b;
}
function wajib($b, $l) {
    if ( ! cek($b, $l)) { fwrite(STDERR, "\nBerhenti: prasyarat gagal.\n"); selesai(1); }
}

class Sesi {
    private $jar; private $token = NULL;
    public function __construct($nama) {
        $this->jar = sys_get_temp_dir() . "/uji_wcr_{$nama}_" . getmypid() . '.txt';
        @unlink($this->jar);
    }
    public function __destruct() { @unlink($this->jar); }

    public function minta($path, ?array $post = NULL, $ikuti = TRUE, $ajax = FALSE) {
        if ($post !== NULL) { $post = $this->token() + $post; }
        $r = $this->kirim($path, $post, $ikuti, $ajax);
        if ($post !== NULL && $r['kode'] === 403 && stripos($r['body'], 'Kedaluwarsa') !== FALSE) {
            $this->token = NULL;
            $r = $this->kirim($path, $this->token() + $post, $ikuti, $ajax);
        }
        return $r;
    }
    public function lupakan_token() { $this->token = NULL; }

    private function token() {
        if ($this->token === NULL) {
            $h = $this->kirim('auth/login')['body'];
            $this->token = [];
            if (preg_match('/name="csrf-token-name" content="([^"]+)"/', $h, $a)
                && preg_match('/name="csrf-token-hash" content="([^"]+)"/', $h, $b)) {
                $this->token = [$a[1] => $b[1]];
            } elseif (preg_match('/name="(csrf_[a-z_]+)"\s+value="([^"]+)"/', $h, $m)) {
                $this->token = [$m[1] => $m[2]];
            }
        }
        return $this->token;
    }

    private function kirim($path, ?array $post = NULL, $ikuti = TRUE, $ajax = FALSE) {
        $ch = curl_init(BASE . '/' . ltrim($path, '/'));
        $opt = [
            CURLOPT_RETURNTRANSFER => TRUE, CURLOPT_COOKIEJAR => $this->jar,
            CURLOPT_COOKIEFILE => $this->jar, CURLOPT_FOLLOWLOCATION => $ikuti,
            CURLOPT_HEADER => TRUE, CURLOPT_TIMEOUT => 60,
        ];
        if ($ajax) { $opt[CURLOPT_HTTPHEADER] = ['X-Requested-With: XMLHttpRequest']; }
        if ($post !== NULL) { $opt[CURLOPT_POST] = TRUE; $opt[CURLOPT_POSTFIELDS] = http_build_query($post); }
        curl_setopt_array($ch, $opt);
        $mentah = (string) curl_exec($ch);
        $potong = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $out = [
            'kode' => (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE),
            'header' => substr($mentah, 0, $potong),
            'body' => substr($mentah, $potong),
        ];
        curl_close($ch);
        return $out;
    }
}

class Db {
    private $m;
    public function __construct(array $env) {
        $this->m = @new mysqli($env['DB_HOST'], $env['DB_USER'], $env['DB_PASS'], $env['DB_NAME']);
        if ($this->m->connect_errno) { fwrite(STDERR, "DB gagal.\n"); exit(1); }
        $this->m->set_charset('utf8mb4');
    }
    public function baris($sql, array $p = []) {
        $s = $this->m->prepare($sql);
        if ($p) { $s->bind_param(str_repeat('s', count($p)), ...$p); }
        $s->execute();
        return $s->get_result()->fetch_assoc();
    }
    public function angka($sql, array $p = []) {
        $r = $this->baris($sql, $p);
        return $r ? (int) array_values($r)[0] : 0;
    }
    public function jalan($sql, array $p = []) {
        $s = $this->m->prepare($sql);
        if ($p) { $s->bind_param(str_repeat('s', count($p)), ...$p); }
        return $s->execute();
    }
}

function env_baca($path) {
    $out = [];
    foreach (file($path, FILE_IGNORE_NEW_LINES) as $b) {
        $b = trim($b);
        if ($b === '' || $b[0] === '#' || strpos($b, '=') === FALSE) { continue; }
        [$k, $v] = explode('=', $b, 2);
        if ( ! array_key_exists(trim($k), $out)) { $out[trim($k)] = trim($v); }
    }
    return $out;
}

$env = env_baca(ENV_PATH);
$db = new Db($env);

/**
 * Hapus SEGALA yang dibuat jalannya skrip ini, lalu keluar.
 * Dipasang juga sebagai shutdown handler supaya kegagalan di tengah tidak
 * meninggalkan akun yang mengunci NIK fixture.
 */
function selesai($kode = NULL) {
    global $db, $total, $gagal, $catatan;
    static $sudah = FALSE;
    if ($sudah) { return; }
    $sudah = TRUE;

    $akun = $db->baris('SELECT id FROM usr_akun WHERE email = ?', [EMAIL]);
    if ($akun) {
        $id = (string) $akun['id'];
        $db->jalan('DELETE FROM sf_riwayat_keputusan_antrean WHERE antrean_id IN (SELECT id FROM sf_antrean_pengajuan WHERE user_id = ?)', [$id]);
        $db->jalan('DELETE FROM sf_rekomendasi_penilaian WHERE penilaian_id IN (SELECT id FROM sf_penilaian_perumahan WHERE user_id = ?)', [$id]);
        $db->jalan('DELETE FROM sf_antrean_pengajuan WHERE user_id = ?', [$id]);
        $db->jalan('DELETE FROM sf_penilaian_perumahan WHERE user_id = ?', [$id]);
        $db->jalan('DELETE FROM sf_profil_warga WHERE user_id = ?', [$id]);
        $db->jalan('DELETE FROM sf_rekaman_simperum WHERE requested_by = ?', [$id]);
        $db->jalan('DELETE FROM aduan WHERE user_id = ?', [$id]);
        $db->jalan('DELETE FROM usr_akun WHERE id = ?', [$id]);
        echo "\n  (bersih-bersih: akun uji #{$id} dan seluruh barisnya dihapus)\n";
    }

    if ($kode === NULL) {
        echo "\n=== {$total} pemeriksaan, {$gagal} merah ===\n";
        if ($catatan) { echo implode("\n", $catatan) . "\n"; }
        exit($gagal === 0 ? 0 : 1);
    }
    exit($kode);
}
register_shutdown_function('selesai', NULL);

/* Batas laju milik skrip ini sendiri. Bentuk kunci sha256("<policy>:<dimensi>:<nilai>")
   sesuai Rate_limiter::resolve() - bukan "<policy>:<ip>" seperti harness lama,
   yang DELETE-nya tidak pernah mengenai baris apa pun. `localhost` di Windows
   masuk sebagai ::1 dan Rate_limiter menghitung IPv6 per blok /64, jadi kunci
   yang sungguh terisi berakhiran 0000000000000000/64, bukan ::1. */
foreach (['127.0.0.1', '::1', '0000000000000000/64'] as $ip) {
    /* `warga_submit` WAJIB ikut: dimensinya ip+account+object (5 per 3600 dtk),
       dan dimensi IP itu yang tersentuh lintas jalan walau tiap jalan memakai
       akun dan draft yang baru. Tanpa baris ini, harness hijau pada jalan
       pertama lalu merah pada jalan berikutnya di jam yang sama - merah yang
       menuduh fitur padahal pengamannya yang bekerja. */
    foreach (['register', 'simperum_lookup', 'warga_lookup', 'rtlh_cek', 'rtlh_cek_harian',
              'warga_submit', 'warga_start_revision', 'admin_queue_decision',
              'rtlh_cek_anon', 'otp_kirim_ip', 'otp_salah_ip'] as $p) {
        $db->jalan('DELETE FROM sys_batas_laju WHERE kunci = ?', [hash('sha256', $p . ':ip:' . $ip)]);
    }
}

/* NIK fixture + tanggal lahirnya dibaca dari berkasnya. Tanggalnya berbeda
   per fixture dan gateway mencocokkan keduanya. */
$UTAMA = []; $CADANGAN = [];
foreach (glob(dirname(__DIR__, 2) . '/application/fixtures/simperum/SIM-*.json') as $f) {
    $j = json_decode((string) file_get_contents($f), TRUE);
    if (($j['status_respons'] ?? '') !== 'found') { continue; }
    if (empty($j['identity']['nik']) || empty($j['identity']['birth_date'])) { continue; }
    /* Wilayah tiket diturunkan dari ISI FIXTURE, bukan dari isian formulir -
       terukur 9 Sep 2026 sesudah perubahan UAT. Fixture yang wilayahnya BUKAN
       KAB melahirkan tiket di luar cakupan admin demo, dan seluruh bagian
       keputusan admin merah walau penegakan cakupannya justru bekerja benar.
       Karena itu yang sewilayah didahulukan, bukan diambil urut nama berkas. */
    if (strpos((string) file_get_contents($f), (string) KAB_ADMIN) !== FALSE) {
        $UTAMA[$j['identity']['nik']] = $j['identity']['birth_date'];
        $NAMA[$j['identity']['nik']] = $j['identity']['full_name'];
    } else {
        $CADANGAN[$j['identity']['nik']] = $j['identity']['birth_date'];
        $NAMA[$j['identity']['nik']] = $j['identity']['full_name'];
    }
}
/* API-01 (Kota Semarang) didahulukan: bentuknya respons GetDataRTLH asli yang TIDAK
   membawa desil sah (di production sekitar 1 dari 5 baris: 0, pecahan, atau kosong). Cek "program ditawarkan" di bawah jadi
   membuktikan desil turunan pendapatan (keputusan 27 Sep 2026), bukan desil fixture. */
$KANDIDAT = ['3399991508850001' => '1985-08-15'] + $UTAMA + $CADANGAN;
/* Nama onboarding = nama fixture: sejak 3 Okt 2026 Cek NIK hanya mengikat NIK kalau nama lengkap akun
   dan tanggal lahir cocok dengan data SIMPERUM (Simperum_gateway::lookup). */
$NAMA['3399991508850001'] = 'SUGENG SINTETIS';

echo "=== WIZARD BARU + CEK DATA RUMAH ===\n";
echo "Target : " . BASE . "\n";
echo "Warga  : " . EMAIL . "\n\n";

$warga = new Sesi('warga');
$admin = new Sesi('admin');

// ---------------------------------------------------------------------------
echo "A. AKUN WARGA\n";
// ---------------------------------------------------------------------------
wajib($KANDIDAT !== [], 'Fixture simulasi tersedia (' . count($KANDIDAT) . ' NIK)');

$r = $warga->minta('Auth/do_register', [
    'email' => EMAIL, 'password' => SANDI, 'password_confirm' => SANDI, 'tos_agree' => '1',
]);
/* ⚠️ KODE 200 DIPERIKSA LEBIH DULU, dan itu bukan formalitas. Asersi di
   bawahnya berbentuk "pesan galat TIDAK ada", dan pesan yang tidak ada
   otomatis benar ketika responsnya KOSONG. Terbukti 9 Sep 2026: Apache lokal
   mati, tiap permintaan membalas HTTP 0 dengan badan kosong, dan harness ini
   melaporkan "Akun baru lahir" OK untuk akun yang tidak pernah lahir. Asersi
   negatif tanpa penjaga positif di depannya adalah hijau yang tidak berarti. */
wajib($r['kode'] === 200,
    'Server menjawab (HTTP ' . $r['kode'] . '). Kode 0 berarti Apache mati, bukan fitur rusak.');
wajib($r['kode'] !== 429, 'Tidak tertahan batas laju pendaftaran');
wajib(stripos($r['body'], 'Pendaftaran tidak dapat diproses') === FALSE, 'Pendaftaran diterima, menunggu kode OTP');
require_once __DIR__ . '/_otp_uji.php';
$r = $warga->minta('Auth/do_verifikasi_email', ['kode_otp' => kode_otp_uji(EMAIL)]);
wajib($r['kode'] === 200 && stripos($r['body'], 'Kode verifikasi') === FALSE, 'Kode OTP diterima, akun baru lahir');

$NIK = NULL; $LAHIR = NULL; $tolak = [];
foreach ($KANDIDAT as $nik => $lahir) {
    $warga->minta('Auth/save_onboarding', [
        'role' => 'warga', 'username' => 'wargauji' . STEMPEL,
        'nama_lengkap' => $NAMA[$nik], 'nik_identitas' => $nik,
        'alamat_domisili' => 'Jl. Uji No. 1, Kota Semarang', 'phone' => '081200000000',
    ]);
    $a = $db->baris('SELECT peran FROM usr_akun WHERE email = ?', [EMAIL]);
    if ($a && $a['peran'] === 'warga') { $NIK = $nik; $LAHIR = $lahir; break; }
    $tolak[$nik] = 'ditolak onboarding';
}
wajib($NIK !== NULL, 'Satu NIK fixture terikat ke akun uji. Ditolak: ' . json_encode($tolak));
echo "  -> NIK {$NIK} (lahir {$LAHIR})\n";

$akun = $db->baris('SELECT id, peran, nik FROM usr_akun WHERE email = ?', [EMAIL]);
cek($akun['peran'] === 'warga', 'DB: peran warga');
cek( ! preg_match('/^[0-9]{16}$/', (string) $akun['nik']), 'DB: NIK terenkripsi, bukan 16 digit polos');

// ---------------------------------------------------------------------------
echo "\nB. CEK DATA RUMAH - TAMU ANONIM\n";
// ---------------------------------------------------------------------------
$tamu = new Sesi('tamu');
$r = $tamu->minta('cek_rtlh');
cek($r['kode'] === 200, 'Halaman terbuka untuk tamu (tidak diusir ke login)');

$r = $tamu->minta('Cek_Rtlh/periksa', ['nik' => $NIK]);
$penanda_hasil = 'NIK ****' . substr($NIK, -4);
cek($r['kode'] === 200 && strpos($r['body'], $penanda_hasil) !== FALSE, 'Tamu melihat hasil dengan NIK tersamar');
// Keputusan user 12 Okt 2026: nama TERSAMAR ikut tampil; nama utuh dan alamat tetap tidak.
cek(preg_match('#>Nama</dt><dd[^>]*>([^<]+)</dd>#', $r['body'], $mn) === 1 && strpos($mn[1], '*') !== FALSE
    && ( ! isset($NAMA[$NIK]) || stripos($r['body'], $NAMA[$NIK]) === FALSE) && strpos($r['body'], '>Alamat</dt>') === FALSE,
    'Hasil tamu memuat nama tersamar, tanpa nama utuh maupun alamat');
cek(stripos($r['body'], 'Masuk untuk melihat hasilnya') === FALSE, 'Hasil tamu tidak diganti permintaan login');

// ---------------------------------------------------------------------------
echo "\nC. CEK DATA RUMAH - SUDAH LOGIN\n";
// ---------------------------------------------------------------------------
$warga->lupakan_token();
$r = $warga->minta('Auth/do_login', ['email' => EMAIL, 'password' => SANDI]);
wajib($r['kode'] === 200, 'Warga masuk');
foreach (['Rekam_Data', 'KemitraanPortal'] as $path) {
    $menu = $warga->minta($path);
    cek($menu['kode'] === 200 && strpos($menu['body'], 'type="password"') !== FALSE
        && strpos($menu['body'], 'akun yang sesuai') !== FALSE,
        'UAT warga: ' . $path . ' meminta login akun yang sesuai');
}
$menu = $warga->minta('tab/pengembang');
cek($menu['kode'] === 200 && strpos($menu['body'], 'Daftar Pengembang Tersertifikasi') !== FALSE
    && strpos($menu['body'], 'Formulir Pendaftaran SRP2') !== FALSE, 'UAT warga 10: menu pilihan pengembang');
foreach (['Pengembang/daftar', 'Pengembang/formulir'] as $path) {
    $menu = $warga->minta($path);
    cek($menu['kode'] === 200 && strpos($menu['body'], 'Akun ini bukan akun pengembang') !== FALSE
        && strpos($menu['body'], 'Kembali ke Beranda') !== FALSE, 'UAT warga 11/12: peringatan dan kembali ke beranda (' . $path . ')');
}
$menu = $warga->minta('tab/bankdata');
cek($menu['kode'] === 200 && strpos($menu['body'], 'Buku Data') !== FALSE
    && strpos($menu['body'], 'dokumen-viewer-root') === FALSE, 'UAT warga 18: kategori Bank Data sebelum flipbook');

$r = $warga->minta('Cek_Rtlh/periksa', ['nik' => '123', 'tgl_lahir' => $LAHIR]);
cek(stripos($r['body'], 'NIK harus 16 digit') !== FALSE, 'NIK cacat ditolak dengan pesan yang jelas');

$profil_sebelum = $db->angka('SELECT COUNT(*) FROM sf_profil_warga WHERE user_id = ?', [(string) $akun['id']]);
$r = $warga->minta('Cek_Rtlh/periksa', ['nik' => $NIK, 'tgl_lahir' => $LAHIR]);
cek($r['kode'] === 200, 'Pencarian NIK dijawab untuk akun yang sudah masuk');
/* Penanda yang SAMA dengan yang dipakai di bagian tamu, cuma kebalikan
   harapannya - jadi kalau blok hasilnya berubah bentuk, dua-duanya merah
   bersamaan dan ketahuan, bukan satu diam-diam lulus. */
cek(strpos($r['body'], $penanda_hasil) !== FALSE,
    "Blok hasil dirender untuk akun yang sudah masuk ({$penanda_hasil})");

/* PENJAGA EFEK SAMPING, dan ini yang paling mudah rusak diam-diam.
   Cek_Rtlh::periksa() memanggil lookup() dengan $requested_by NULL SENGAJA,
   supaya cek cepat tidak menimpa profil pendataan siapa pun. Kalau kelak ada
   yang "merapikan" dengan mengisinya, memeriksa NIK orang lain akan menimpa
   profil warga itu - dan tidak ada yang berteriak. */
cek($db->angka('SELECT COUNT(*) FROM sf_profil_warga WHERE user_id = ?', [(string) $akun['id']]) === $profil_sebelum,
    'Cek cepat TIDAK menulis profil warga (requested_by tetap NULL)');

// ---------------------------------------------------------------------------
echo "\nD. WIZARD BARU SAMPAI TIKET\n";
// ---------------------------------------------------------------------------
$h = $warga->minta('warga/pendataan')['body'];
$form = wizard_form($h);
wajib($form !== NULL, 'Formulir wizard dirender');
/* Prefill otomatis sesudah onboarding (26 Sep 2026) DICABUT 3 Okt 2026: data SIMPERUM baru terbuka
   sesudah nama akun dan tanggal lahir cocok, jadi wizard kembali mulai dari find_data dan Cek NIK
   dengan tanggal lahir adalah satu-satunya jalan maju. Harapan lama di bawah dibalik. */
if (wizard_step($form) === 'find_data') {
    $h = $warga->minta('warga/pendataan',
        wizard_medan($form, ['action' => 'lookup', 'nik' => $NIK, 'birth_date' => $LAHIR]))['body'];
}
cek(wizard_step($form) === 'find_data', 'Onboarding ber-NIK tidak membuka data SIMPERUM tanpa verifikasi (mulai di Cek NIK)');
wajib(wizard_step($h) !== 'find_data', 'Lookup SIMPERUM membawa maju dari find_data');
foreach (['penghasilan_bulanan', 'pekerjaan', 'pendidikan', 'stabilitas_pekerjaan', 'kawasan_perumahan', 'birth_date', 'status_perkawinan', 'jenis_kelamin', 'phone'] as $field) {
    cek(strpos($h, 'name="' . $field . '"') !== FALSE, 'UAT warga 9: data awal memuat ' . $field);
}
cek(strpos($h, 'name="matriks_status_dtks"') === FALSE, 'UAT warga 9: tidak meminta status DTKS');
// Dinas 23 Okt 2026: empat isian matriks tidak ada di SIMPERUM, dicabut dan diturunkan dari data lain.
cek(preg_match('/name="matriks_(kepemilikan_lahan|kondisi_lingkungan|pekerjaan_keuangan|status_keluarga)"/', $h) === 0,
    'Isian Kepemilikan lahan, Kondisi lingkungan, Kondisi finansial, Kondisi keluarga tidak ditanyakan lagi');
cek(strpos($h, 'name="matriks_penghasilan"') === FALSE, 'UAT warga 9: pendapatan angka, bukan pilihan rentang gaji');
$dom_prefill = wizard_dom($h);
$xpath_prefill = new DOMXPath($dom_prefill);
// Sejak 23 Okt 2026 isiannya Status Rumah SIMPERUM (6 pilihan), bukan kategori matriks.
cek($xpath_prefill->query('//select[@name="kepemilikan_rumah"]/option[@selected and @value="owned"]')->length === 1
    && $xpath_prefill->query('//select[@name="kepemilikan_rumah"]/option[@value!=""]')->length === 6
    && $xpath_prefill->query('//select[@name="matriks_rumah_sekarang"]')->length === 0,
    'Status rumah otomatis terpilih dari SIMPERUM dengan 6 pilihan SIMPERUM');
foreach (['pekerjaan', 'pendidikan', 'jenis_kelamin'] as $field) {
    cek($xpath_prefill->query('//select[@name="' . $field . '"]/option[@selected and @value!=""]')->length === 1,
        'SIMPERUM mengisi otomatis ' . $field);
}

/* Isian wilayah berjenjang wajib sejak migrasi 083: kode Kepmendagri sah untuk kabupaten fixture SIMPERUM lokal
   (KodeDagri fixture tiruan, jadi tidak terisi otomatis). Kabupaten draft dipertahankan supaya cakupan uji tetap. */
function wilayah_uji($kab) { $peta = [3301 => ['330101', '3301012001'], 3374 => ['337401', '3374011001']];
  $kab = isset($peta[(int) $kab]) ? (int) $kab : 3374;
  return ['kabupaten_id' => (string) $kab, 'kecamatan_id' => $peta[$kab][0], 'desa_id' => $peta[$kab][1]]; }
$dilewati = [];
$profile_before = $db->baris('SELECT no_hp_ciphertext, asal_isian_json FROM sf_profil_warga WHERE user_id=?', [(string) $akun['id']]);
$source_phone = $xpath_prefill->query('//input[@name="phone"]')->item(0)->getAttribute('value');
$db->jalan('UPDATE sf_profil_warga SET no_hp_ciphertext=NULL WHERE user_id=?', [(string) $akun['id']]);
$h = $warga->minta('warga/pendataan')['body'];
$xpath_account = new DOMXPath(wizard_dom($h));
cek($xpath_account->query('//input[@name="phone" and @value="081200000000"]')->length === 1,
    'Draft lama tanpa HP sumber terisi dari profil akun yang sudah didaftarkan');
cek($xpath_account->query('//input[@name="penghasilan_bulanan" and @value=""]')->length === 1,
    'Rentang penghasilan SIMPERUM tidak dikarang menjadi nominal rupiah');
$corrected = json_decode($profile_before['asal_isian_json'], TRUE);
$corrected['phone'] = ['source' => 'citizen_correction'];
$db->jalan('UPDATE sf_profil_warga SET no_hp_ciphertext=?, asal_isian_json=? WHERE user_id=?',
    [$profile_before['no_hp_ciphertext'], json_encode($corrected), (string) $akun['id']]);
$rumah_awal = $db->baris('SELECT kepemilikan_rumah FROM sf_penilaian_perumahan WHERE user_id=? ORDER BY id DESC LIMIT 1', [(string) $akun['id']])['kepemilikan_rumah'] ?? NULL;
$db->jalan("UPDATE sf_penilaian_perumahan SET kepemilikan_rumah='staying' WHERE user_id=?", [(string) $akun['id']]);
$xpath_corrected = new DOMXPath(wizard_dom($warga->minta('warga/pendataan')['body']));
// Data berbentuk API (API-01) tidak membawa HP, jadi "koreksi" yang dipulihkan kosong: koreksi
// itu tetap harus menang atas HP akun, bukan diisi ulang.
cek($xpath_corrected->query('//input[@name="phone"]')->item(0)->getAttribute('value') === ($profile_before['no_hp_ciphertext'] === NULL ? '' : $source_phone),
    'HP koreksi tersimpan tidak ditimpa HP akun');
cek($xpath_corrected->query('//select[@name="kepemilikan_rumah"]/option[@selected and @value="staying"]')->length === 1,
    'Pilihan status tersimpan tetap menang atas status rumah sumber');
$db->jalan('UPDATE sf_penilaian_perumahan SET kepemilikan_rumah=? WHERE user_id=?', [$rumah_awal, (string) $akun['id']]);
$db->jalan('UPDATE sf_profil_warga SET no_hp_ciphertext=NULL, asal_isian_json=? WHERE user_id=?',
    [$profile_before['asal_isian_json'], (string) $akun['id']]);
$matrix_snapshot = NULL;
for ($i = 0; $i < 14; $i++) {
    $form = wizard_form($h);
    $step = wizard_step($form);
    if ($step === NULL) { break; }
    if ($step === 'preliminary_recommendation') {
        $matrix_snapshot = $db->baris('SELECT matriks_awal_ciphertext FROM sf_penilaian_perumahan WHERE user_id=? ORDER BY id DESC LIMIT 1', [(string) $akun['id']])['matriks_awal_ciphertext'];
        cek(!empty($matrix_snapshot) && strpos($matrix_snapshot, 'PK RTLH') === FALSE, 'Snapshot matriks awal disimpan terenkripsi');
        cek(strpos($h, getenv('UJI_CABANG') === 'tanah' ? 'PB Backlog (Prioritas 1)' : 'PK RTLH (Prioritas 1)') !== FALSE, 'Hasil awal mengikuti kondisi dan prioritas matriks, bukan kandidat FLPP bawaan');
        // UAT dinas warga #10: rekomendasi tampil beserta deskripsi program, dan Status DTKS sudah dihilangkan.
        $deskripsi_katalog = (string) ($db->baris('SELECT deskripsi_singkat FROM sf_program WHERE kode_program = ?', [getenv('UJI_CABANG') === 'tanah' ? 'pb' : 'rtlh'])['deskripsi_singkat'] ?? '');
        // Dibatasi ke blok hasil matriks: carousel program di halaman yang sama juga memuat deskripsi katalog.
        $awal_hasil = strpos($h, 'Hasil berdasarkan matriks program perumahan');
        $blok_hasil = $awal_hasil === FALSE ? '' : substr($h, $awal_hasil, 3000);
        cek($deskripsi_katalog !== '' && strpos($blok_hasil, htmlspecialchars($deskripsi_katalog, ENT_QUOTES)) !== FALSE, 'UAT warga #10: hasil rekomendasi menampilkan deskripsi program dari katalog');
        // Sempit ke "Status DTKS": syarat katalog program (carousel) boleh menyebut DTKS, itu isi dari admin.
        cek($blok_hasil !== '' && stripos($blok_hasil, 'Status DTKS') === FALSE, 'UAT warga #10: hasil rekomendasi tidak lagi menyebut Status DTKS');
    }
    if ($step === 'housing_family_detail') {
        $xpath_detail = new DOMXPath($form->ownerDocument);
        foreach (['bantuan_perumahan', 'tahun_intervensi'] as $field) {
            cek($xpath_detail->query('//*[@name="' . $field . '" and not(ancestor::*[@hidden])]')->length === 1,
                'UAT warga 9: sumber/tahun bantuan terlihat pada kedua cabang (' . $field . ')');
        }
    }
    $dilewati[] = $step;
    if ($step === 'review') { break; }
    $paksa = ['action' => 'save'];
    if ($step === 'housing_family') $paksa = wilayah_uji($db->baris('SELECT kabupaten_id FROM sf_penilaian_perumahan WHERE user_id=? AND status=\'draft\' ORDER BY id DESC LIMIT 1', [(string) $akun['id']])['kabupaten_id'] ?? 3374) + $paksa;
    if ($step === 'housing_family') $paksa += [
        'kepemilikan_rumah'=>getenv('UJI_CABANG') === 'tanah' ? 'staying' : 'owned',
        'penghasilan_bulanan'=>'1200000',
        'matriks_kondisi_lingkungan'=>getenv('UJI_CABANG') === 'tanah' ? 'env_safe' : 'env_slum_uninhabitable',
        'matriks_kepemilikan_lahan'=>'land_legal',
        'matriks_status_keluarga'=>'family_multi_household',
    ];
    if ($step === 'housing_family_detail') $paksa['tanah_lain'] = '1';
    // Cabang layak (uji_hunian_layak_tersimpan.php): semua kondisi baik, sanitasi tidak kritis.
    if (getenv('UJI_CABANG') === 'layak' && $step === 'building_condition') {
        foreach (['kondisi_pondasi', 'kondisi_kolom', 'kondisi_balok', 'kondisi_sloof', 'kondisi_rangka', 'kondisi_lantai', 'kondisi_dinding', 'kondisi_atap'] as $k) { $paksa[$k] = 'good'; }
    }
    if (getenv('UJI_CABANG') === 'layak' && $step === 'sanitation') { $paksa += ['sumber_air' => 'pdam', 'jenis_kloset' => 'swan_neck']; }
    $baru = $warga->minta('warga/pendataan', wizard_medan($form, $paksa))['body'];
    if (wizard_step($baru) === $step) {
        wajib(FALSE, "Wizard mandek di step '{$step}' (tidak maju setelah simpan)");
    }
    $h = $baru;
}
cek(in_array('review', $dilewati, TRUE), 'Wizard tembus sampai review: ' . implode(' -> ', $dilewati));
cek(getenv('UJI_CABANG') === 'tanah'
    ? in_array('candidate_land', $dilewati, TRUE) && ! in_array('building_condition', $dilewati, TRUE)
    : in_array('building_condition', $dilewati, TRUE) && ! in_array('candidate_land', $dilewati, TRUE),
    'UAT warga 9: hanya cabang sesuai pilihan yang dilewati');
cek(array_search('preliminary_recommendation', $dilewati, TRUE) < array_search('housing_family_detail', $dilewati, TRUE), 'UAT warga 9: rekomendasi tampil sebelum data pelengkap');
cek($matrix_snapshot !== NULL && $matrix_snapshot === $db->baris('SELECT matriks_awal_ciphertext FROM sf_penilaian_perumahan WHERE user_id=? ORDER BY id DESC LIMIT 1', [(string) $akun['id']])['matriks_awal_ciphertext'], 'Snapshot awal tidak ditimpa evaluasi data pelengkap');
if (getenv('UJI_CABANG') !== 'layak') { // rumah layak: kartu program dan hasil awal sengaja disembunyikan (PR #108)
cek(strpos($h, 'Rekomendasi awal yang tersimpan') !== FALSE, 'Hasil awal tetap dapat dibuka pada review');
cek(strpos($h, 'Keterangan lengkap program') !== FALSE && strpos($h, 'white-space:pre-line') !== FALSE,
    'Kartu rekomendasi memuat keterangan lengkap program (deskripsi dan syarat, baris baru dipertahankan)');
}

$form = wizard_form($h);
if (getenv('UJI_CABANG') === 'layak') {
    // Dinas 26 Okt 2026: hunian layak tetap tersimpan, sumber bantuan Sudah Layak Huni dan tahun berjalan.
    echo "\nD2. HUNIAN LAYAK TETAP TERSIMPAN\n";
    cek(strpos($h, 'Hunian Anda sudah layak huni') !== FALSE && strpos($h, 'data-simpan-layak') !== FALSE
        && strpos($h, 'name="rekomendasi_id"') === FALSE, 'Review rumah layak: kotak layak huni dan tombol Simpan Data, tanpa pilihan program');
    $sebelum = $db->angka('SELECT COALESCE(MAX(id),0) FROM sf_antrean_pengajuan');
    $r = $warga->minta('warga/pendataan', wizard_medan($form, ['action' => 'submit']));
    $q = $db->baris('SELECT q.id, q.program_id, q.rekomendasi_id, q.status_antrean, a.bantuan_perumahan, a.tahun_intervensi, a.status
        FROM sf_antrean_pengajuan q JOIN sf_penilaian_perumahan a ON a.id = q.penilaian_id WHERE q.id > ? AND q.user_id = ?', [(string) $sebelum, (string) $akun['id']]);
    wajib($q !== NULL, 'Data hunian layak masuk antrean');
    cek($q['program_id'] === NULL && $q['rekomendasi_id'] === NULL && $q['status_antrean'] === 'pending' && $q['status'] === 'submitted',
        'Tercatat tanpa program, status pending, draf terkunci (submitted)');
    cek($q['bantuan_perumahan'] === 'already_habitable' && (int) $q['tahun_intervensi'] === (int) date('Y'),
        'Sumber bantuan otomatis Sudah Layak Huni, tahun bantuan ' . date('Y'));
    cek(strpos($r['body'], 'Data hunian layak huni berhasil dicatat') !== FALSE || strpos($warga->minta('akun')['body'], 'Hunian sudah layak huni') !== FALSE,
        'Warga melihat datanya tercatat sebagai Hunian sudah layak huni');
    $st = $warga->minta('akun')['body'];
    cek(strpos($st, 'Hunian sudah layak huni') !== FALSE && strpos($st, 'Data Sudah Tercatat') !== FALSE, 'Status Pencatatan Data: Hunian sudah layak huni, Data Sudah Tercatat');
    selesai();
    exit($gagal ? 1 : 0);
}
// Keamanan: rumah rusak (ada program RTLH) tidak boleh dikirim sebagai "hunian layak" tanpa program.
$sebelum_palsu = $db->angka('SELECT COALESCE(MAX(id),0) FROM sf_antrean_pengajuan');
$warga->minta('warga/pendataan', array_diff_key(wizard_medan($form, ['action' => 'submit']), ['rekomendasi_id' => 1]));
cek($db->angka('SELECT COUNT(*) FROM sf_antrean_pengajuan WHERE id > ? AND user_id = ?', [(string) $sebelum_palsu, (string) $akun['id']]) === 0,
    'Rumah yang tidak layak huni ditolak bila dikirim tanpa program (server menilai ulang)');
$warga->lupakan_token();
$h = $warga->minta('warga/pendataan')['body'];
$form = wizard_form($h);
$payload = wizard_medan($form, ['action' => 'submit']);
/* Radio ini HANYA dirender kalau ada rekomendasi berstatus eligible/potential
   (pendataan.php). Ketiadaannya berarti mesin rekomendasi tidak menghasilkan
   apa pun - itulah yang terjadi pada jalur isi-manual, karena desil_kesejahteraan
   hanya terisi dari SIMPERUM. Diperiksa terpisah supaya sebabnya terbaca. */
wajib(isset($payload['rekomendasi_id']) && $payload['rekomendasi_id'] !== '',
    'Step review menawarkan program untuk diajukan (rekomendasi_id dirender)');

$sebelum = $db->angka('SELECT COALESCE(MAX(id),0) FROM sf_antrean_pengajuan');
$r = $warga->minta('warga/pendataan', $payload);
preg_match('/tiket ([A-Z0-9\/-]+)/i', $r['body'], $m);
/* Kalau gagal, SEBABNYA ikut dicetak. Submit bisa ditolak karena batas laju
   (`warga_submit`), rekomendasi kedaluwarsa, atau draft berubah - dan merah
   tanpa sebab memaksa penyelidikan ulang dari nol tiap kali. */
$sebab = '';
if (empty($m[1])) {
    $bersih = preg_replace('/\s+/', ' ', strip_tags($r['body']));
    foreach (['Batas pengiriman pengajuan tercapai', 'Pengajuan belum dapat dikirim',
              'rekomendasi tidak dapat diajukan', 'Draft sudah berubah',
              'Terlalu banyak'] as $pola) {
        if (($i = stripos($bersih, $pola)) !== FALSE) {
            $sebab = ' [' . trim(substr($bersih, $i, 90)) . ']';
            break;
        }
    }
    if ($sebab === '') { $sebab = ' [sebab tidak dikenali]'; }
}
cek( ! empty($m[1]), 'Pengajuan terkirim dan bernomor tiket'
    . ( ! empty($m[1]) ? " ({$m[1]})" : $sebab));

$tiket = $db->baris(
    'SELECT q.id, q.status_antrean, q.kabupaten_id, p.kode_program, p.nama_program
     FROM sf_antrean_pengajuan q LEFT JOIN sf_program p ON p.id = q.program_id
     WHERE q.id > ? ORDER BY q.id DESC LIMIT 1', [(string) $sebelum]);
wajib($tiket !== NULL, 'Baris antrean lahir di DB');
cek($tiket['status_antrean'] === 'pending', 'Lahir sebagai pending');
cek( ! empty($tiket['kode_program']), 'Terikat ke program SUNGGUHAN dari sf_program: '
    . $tiket['kode_program'] . ' (' . $tiket['nama_program'] . ')');
$catatan[] = "Program yang diajukan: {$tiket['kode_program']} - {$tiket['nama_program']}";
$catatan[] = "Kabupaten tiket: {$tiket['kabupaten_id']}";
$st = $warga->minta('akun');
cek($st['kode'] === 200 && strpos($st['body'], 'Status Pencatatan Data') !== FALSE && strpos($st['body'], 'Data Sudah Tercatat') !== FALSE
    && strpos($st['body'], 'Menunggu Verifikasi') === FALSE,
    'Dinas 26 Okt: warga melihat "Status Pencatatan Data" dan "Data Sudah Tercatat", bukan "Menunggu Verifikasi"');

// ---------------------------------------------------------------------------
echo "\nE. KEPUTUSAN ADMIN DI SESI TERPISAH\n";
// ---------------------------------------------------------------------------
$r = $admin->minta('Auth/do_login', ['email' => ADMIN_EMAIL, 'password' => ADMIN_SANDI]);
wajib($r['kode'] === 200, 'Admin kab/kota masuk di sesi sendiri');

$d = $admin->minta('Admin_Kabkota');
cek($d['kode'] === 200, 'Dashboard antrean admin terbuka');
cek(strpos($d['body'], (string) $tiket['id']) !== FALSE, "Tiket #{$tiket['id']} terlihat oleh admin wilayahnya");
$detail_matrix = $admin->minta('Admin_Kabkota/detail/' . $tiket['id']);
cek($detail_matrix['kode'] === 200 && strpos($detail_matrix['body'], 'Rekomendasi awal yang tersimpan') !== FALSE
    && strpos($detail_matrix['body'], getenv('UJI_CABANG') === 'tanah' ? 'PB Backlog (Prioritas 1)' : 'PK RTLH (Prioritas 1)') !== FALSE,
    'Admin wilayah melihat snapshot matriks awal yang sama dengan warga');

/* Dua sesi harus benar-benar terpisah. Kalau kuki tertukar, pemeriksaan ini
   merah - dan itu memang tugasnya. */
$cek_silang = $warga->minta('Admin_Kabkota', NULL, FALSE);
cek($cek_silang['kode'] !== 200, 'Sesi warga tetap warga, tidak bisa membuka layar admin');

$admin->lupakan_token();
$admin->minta('Admin_Kabkota/detail/' . $tiket['id']);
$admin->minta('Admin_Kabkota/update_status', [
    'antrean_id' => $tiket['id'], 'status_awal' => 'pending',
    'status' => 'needs_revision', 'catatan_admin' => 'Tinjau ulang oleh harness uji.',
], FALSE);
$b = $db->baris('SELECT status_antrean, reviewed_by, catatan_admin FROM sf_antrean_pengajuan WHERE id = ?', [(string) $tiket['id']]);
cek($b['status_antrean'] === 'needs_revision', 'Keputusan tinjau ulang tersimpan');
cek( ! empty($b['reviewed_by']), 'Pengambil keputusan tercatat');
cek(trim((string) $b['catatan_admin']) !== '', 'Catatan admin tersimpan');

$admin->minta('Admin_Kabkota/update_status', [
    'antrean_id' => $tiket['id'], 'status_awal' => 'pending',
    'status' => 'approved', 'catatan_admin' => '',
], FALSE);
cek($db->baris('SELECT status_antrean FROM sf_antrean_pengajuan WHERE id = ?', [(string) $tiket['id']])['status_antrean'] === 'needs_revision',
    'Transisi dari status yang sudah berubah DITOLAK (tetap needs_revision)');

// ---------------------------------------------------------------------------
echo "
F. UNDUH EXCEL ANTREAN (SUPERADMIN)
";
// ---------------------------------------------------------------------------
$tolak = $warga->minta('Admin/unduh', NULL, FALSE);
cek($tolak['kode'] !== 200 || strpos($tolak['body'], '<Workbook') === FALSE, 'Warga tidak bisa mengunduh Excel antrean');
$tolak = $admin->minta('Admin/unduh', NULL, FALSE);
cek($tolak['kode'] !== 200 || strpos($tolak['body'], '<Workbook') === FALSE, 'Admin kab/kota tidak bisa mengunduh Excel antrean superadmin');
$su = new Sesi('superadmin');
$r = $su->minta('Auth/do_login', ['email' => 'admin@klinikpkp.jatengprov.go.id', 'password' => pinjam_akun_demo('admin@klinikpkp.jatengprov.go.id')]);
wajib($r['kode'] === 200, 'Superadmin masuk');
cek(strpos($su->minta('Admin')['body'], 'Admin/unduh') !== FALSE, 'Tinjau Antrean superadmin punya tombol Unduh Excel');
$x = $su->minta('Admin/unduh?status=needs_revision');
$w = wilayah_uji((int) $tiket['kabupaten_id']);
$nama = $db->baris('SELECT k.nama kec, d.nama desa FROM kecamatan k JOIN desa d ON d.kecamatan_id = k.id WHERE d.id = ?', [$w['desa_id']]);
cek($x['kode'] === 200 && strpos($x['body'], '<Workbook') !== FALSE && strpos($x['body'], 'Desa/Kelurahan') !== FALSE,
    'Superadmin mengunduh Excel antrean dengan kolom wilayah');
// Dinas 26 Okt 2026: isian pendataan lengkap, berlabel seperti Detail Penilaian Warga (bukan kode mentah).
$kondisi_atap = $db->baris('SELECT kondisi_atap FROM sf_penilaian_perumahan WHERE user_id = ? ORDER BY id DESC LIMIT 1', [(string) $akun['id']])['kondisi_atap'] ?? '';
$label_kondisi = ['good' => 'Baik', 'minor_damage' => 'Rusak Ringan (Permukaan)', 'moderate_damage' => 'Rusak Sedang (Material)', 'severe_damage_or_absent' => 'Rusak Berat (Struktur/Tdk Ada)'][$kondisi_atap] ?? '';
cek(strpos($x['body'], '>Kondisi atap<') !== FALSE && strpos($x['body'], '>Sumber air<') !== FALSE && strpos($x['body'], '>Sloof<') !== FALSE
    && strpos($x['body'], '>Lintang<') !== FALSE && $label_kondisi !== '' && strpos($x['body'], htmlspecialchars($label_kondisi, ENT_XML1)) !== FALSE,
    'Excel memuat isian pendataan lengkap berlabel (kondisi atap tiket uji: ' . $label_kondisi . ')');
cek(strpos($x['body'], "<Data ss:Type=\"String\">'-") === FALSE, 'Koordinat negatif tertulis sebagai angka, bukan teks berpetik');
cek($nama && strpos($x['body'], htmlspecialchars($nama['kec'], ENT_XML1)) !== FALSE && strpos($x['body'], htmlspecialchars($nama['desa'], ENT_XML1)) !== FALSE
    && strpos($x['body'], (string) $NIK) !== FALSE,
    'Baris tiket uji memuat kecamatan, desa, dan NIK pemohon');
cek($db->angka("SELECT COUNT(*) FROM sys_jejak_audit WHERE aksi = 'rekap_diunduh' AND objek_tipe = 'sf_antrean_pengajuan' AND created_at >= NOW() - INTERVAL 5 MINUTE") > 0,
    'Unduhan tercatat di jejak audit');

selesai();
