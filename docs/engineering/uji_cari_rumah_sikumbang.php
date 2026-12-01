<?php
date_default_timezone_set('Asia/Jakarta'); // samakan dengan aplikasi (index.php)
/**
 * Penjaga pencarian rumah SIKUMBANG - butir A3 revisi dinas.
 *
 *   php docs/engineering/uji_cari_rumah_sikumbang.php
 *
 * 🔻 USANG SEBAGIAN SEJAK 13 Agt 2026 - JANGAN PERCAYA HIJAU/MERAHNYA UNTUK
 * cari_wil() TANPA MEMBACA INI DULU. Kontrak endpoint itu berubah total:
 * Index::cari_wil() tidak lagi menerima `page`/`limit` dan mengiris SATU
 * halaman - sekarang ia SELALU mengembalikan SEMUA hasil (sampai
 * SIK_MAKS_BONGKAH) sekaligus, dipotong per Index::HALAMAN_UKURAN (20) dan
 * dibungkus <div class="halaman-data" data-halaman="N">, dengan Sebelumnya/
 * Berikutnya di cari_rumah.php sekarang murni tukar tampil/sembunyi DI
 * BROWSER - nol request susulan. Skenario 1-3 & 4 di bawah (yang memanggil
 * `minta(..., 'cari_wil', ...)` dengan `page`/`limit` custom) MENGASUMSIKAN
 * kontrak lama dan akan salah baca hasilnya: `kartu()` menghitung SEMUA
 * `detail_perum/` di HTML termasuk yang tersembunyi CSS (`display:none`
 * bukan absen dari markup), jadi angkanya sekarang = TOTAL semua halaman,
 * bukan satu halaman. Skenario yang memanggil `load_more` (bukan cari_wil)
 * TETAP valid - Index::load_more() dan lokasi_tersaring() SENGAJA tidak
 * diubah (masih dipakai data_spasial/sikumbang.php apa adanya). Belum
 * ditulis ulang karena sesi ini sedang menambal produksi langsung; siapa
 * pun yang menyentuh cari_wil() berikutnya, tulis ulang skenario 1-4 dulu
 * sebelum percaya suite ini hijau.
 *
 * KENAPA BERKAS INI ADA. Dinas melaporkan "kayaknya belum ke-load semua,
 * muncul cuma 3 atau 6 gambar saja". Jawaban kami yang pertama KELIRU: kami
 * menulis "angka 3 dan 6 tidak cocok dengan pengaturan mana pun, jadi
 * kemungkinan datanya memang sedikit". Ternyata cocok persis.
 *
 * Penyaring subsidi/non-subsidi berjalan di sisi kita, sementara API diminta
 * `limit=9` - jadi sembilan baris itulah yang disaring, dan yang tersisa 1-8
 * buah. Terukur 10 Agt 2026 di Kota Semarang (wilayah bawaan halaman): API
 * mengirim 9, yang lolos saringan subsidi hanya SATU. Halaman 3 malah nol,
 * dan `load_more()` membaca balasan kosong sebagai "Semua Data Telah Dimuat"
 * sehingga daftarnya mati padahal halaman 4 masih berisi.
 *
 * TIDAK MENYENTUH JARINGAN. `Index::bongkah_sikumbang()` membaca cache berkas
 * lebih dulu, jadi cache-nya kita isi sendiri dengan data uji. Itu sekaligus
 * membuat penjaga ini menguji KODE KITA, bukan ketersediaan API orang lain -
 * uji yang merah karena SIKUMBANG sedang mati adalah uji yang tidak berguna.
 *
 * Kode wilayah uji sengaja 99xx (tidak ada di Jateng) supaya tidak mungkin
 * tertukar dengan cache wilayah sungguhan milik pengguna.
 */

define('BASE_URL', rtrim(getenv('UJI_BASE_URL') ?: 'http://localhost/klinik_new', '/'));
define('APP_ROOT', dirname(__DIR__, 2));
define('CACHE_DIR', APP_ROOT . '/application/cache/');
define('BONGKAH', 100);   // harus sama dengan Index::SIK_BONGKAH

$GLOBALS['uji_total'] = 0;
$GLOBALS['uji_gagal'] = 0;
$GLOBALS['bersih']    = [];

function cek($k, $l) {
    $GLOBALS['uji_total']++;
    echo ($k ? '  OK    ' : '  GAGAL ') . $l . "\n";
    if ( ! $k) { $GLOBALS['uji_gagal']++; }
    return (bool) $k;
}
function wajib($k, $l) {
    if ( ! cek($k, $l)) { bersihkan(); fwrite(STDERR, "Berhenti: prasyarat gagal.\n"); exit(1); }
}
function bersihkan() {
    foreach ($GLOBALS['bersih'] as $f) { @unlink($f); }
}
register_shutdown_function('bersihkan');

/** Satu baris lokasi tiruan, berisi persis medan yang dibaca kartu rumah. */
function baris($id, $subsidi) {
    return [
        'idLokasi'      => $id,
        'namaPerumahan' => 'Perumahan Uji ' . $id,
        'foto'          => ['upload/uji.jpg'],
        'wilayah'       => ['kabupaten' => 'Kab Uji', 'provinsi' => 'Jawa Tengah'],
        'pengembang'    => ['nama' => 'PT Uji Sejahtera'],
        'tipeRumah'     => [[
            'status'        => $subsidi ? 'Subsidi' : 'Komersil',
            'luasBangunan'  => 36, 'luasTanah' => 72,
            'kamarTidur'    => 2,  'kamarMandi' => 1,
            'harga'         => 168000000,
        ]],
    ];
}

/**
 * Kunci cache HARUS dihitung dengan urutan parameter yang sama persis seperti
 * `Index::bongkah_sikumbang()`. Kalau urutannya berbeda, md5-nya berbeda, dan
 * penjaga ini akan diam-diam menembak jaringan sungguhan - hijau yang salah.
 * Kode wilayah fiktif berbentuk Jawa Tengah (3391-3393, tidak ada kab/kota itu): sejak 3 Okt 2026
 * sikumbang_param() hanya menerima 33/33xx; kode 99xx yang dulu dipakai kini jatuh ke bawaan 3374.
 */
function seed($wilayah, $halaman_api, array $baris) {
    $url = 'https://sikumbang.tapera.go.id/ajax/lokasi/search?' . http_build_query([
        'kodeWilayah' => $wilayah,
        'keyword'     => '',
        'searchBy'    => 'nama-perumahan',
        'sort'        => 'terbaru',
        'limit'       => BONGKAH,
        'page'        => $halaman_api,
    ]);
    $f = CACHE_DIR . 'ajax_perumahan_' . md5($url) . '.json';
    file_put_contents($f, json_encode(['count' => ['totalLokasi' => 999], 'data' => $baris]));
    $GLOBALS['bersih'][] = $f;
    return $f;
}

/** Bongkahan berisi $n baris, $s di antaranya subsidi. */
function bongkah($n, $s, $mulai) {
    $out = [];
    for ($i = 0; $i < $n; $i++) { $out[] = baris($mulai + $i, $i < $s); }
    return $out;
}

function http($path) {
    $ch = curl_init(BASE_URL . '/' . ltrim($path, '/'));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => TRUE, CURLOPT_TIMEOUT => 40]);
    $b = (string) curl_exec($ch);
    curl_close($ch);
    return $b;
}
/** Jumlah kartu = jumlah tautan detail, tepat satu per hasil. */
function kartu($html) {
    return substr_count($html, 'detail_perum/');
}
/** Jumlah wrapper halaman yang dirender server. */
function halaman($html) {
    return substr_count($html, 'class="halaman-data"');
}
function minta($wilayah, $status, $halaman, $aksi = 'cari_wil', $limit = 9) {
    return http($aksi . '?' . http_build_query([
        'kodeWilayah'  => $wilayah, 'keyword' => '', 'searchBy' => 'nama-perumahan',
        'sort'         => 'terbaru', 'status_rumah' => $status,
        'page'         => $halaman, 'limit' => $limit,
    ]));
}

echo "=== UJI PENCARIAN RUMAH SIKUMBANG (butir A3) ===\n\n";
wajib(is_dir(CACHE_DIR) && is_writable(CACHE_DIR), 'Folder cache bisa ditulis');

// ---------------------------------------------------------------------------
// Skenario 1 - "Semarang": bongkahan gemuk, yang cocok sedikit.
// 100 baris hanya 1 subsidi, lalu 100 baris 20 subsidi, lalu habis.
// Total subsidi = 21. Sebelum perbaikan, halaman 1 memberi SATU kartu.
// ---------------------------------------------------------------------------
echo "== 1. Yang cocok sedikit di antara yang banyak ==
";
/* KONTRAK BARU sejak 13 Agt 2026, dan skenario 1-4 ditulis ULANG karenanya.
   `cari_wil()` tidak lagi menerima page/limit dan tidak lagi mengiris satu
   halaman. Ia mengembalikan SELURUH hasil sekaligus, dipotong per
   Index::HALAMAN_UKURAN ke dalam <div class="halaman-data">, dan tombol
   Sebelumnya/Berikutnya cuma menukar tampil/sembunyi di browser.

   Versi lama memakai `kartu()` sebagai "jumlah di satu halaman". Itu SALAH
   BACA sekarang: halaman 2+ disembunyikan lewat CSS, jadi markup-nya tetap ada
   dan `kartu()` menghitung TOTAL. Angkanya yang membongkar: asersi "harus 9"
   mendapat 21, yaitu 1+20 dari kedua bongkahan. */
seed('3391', 1, bongkah(BONGKAH, 1, 1000));
seed('3391', 2, bongkah(BONGKAH, 20, 2000));
seed('3391', 3, []);

$h1 = minta('3391', 'subsidi', 1);
/* KONTRAK SEJAK 14 Agt 2026 (lihat komentar "Balik ke SATU HALAMAN per permintaan"
   di Index.php): cari_wil mengembalikan SATU halaman berukuran `limit` (default
   minta() = 9), dan marker `<!-- jumlah:N -->` menyebut isinya. Bongkahan dari
   SIKUMBANG tetap 100 dan dikumpulkan sampai cukup untuk halaman yang diminta.
   Asersi lama ("semua dikirim sekaligus, dipotong per 20 di server") adalah
   kontrak 10-13 Agt yang sudah dicabut, dan berkas ini baru menyusul 22 Sep 2026. */
function jumlah($html) {
    return preg_match('/<!-- jumlah:(\d+) -->/', $html, $m) ? (int) $m[1] : -1;
}
cek(kartu($h1) === 9 && jumlah($h1) === 9,
    'Halaman 1 berisi 9 subsidi: 1 dari bongkahan pertama + 8 dari bongkahan kedua (dapat: ' . kartu($h1) . ')');
$h2 = minta('3391', 'subsidi', 2);
$h3 = minta('3391', 'subsidi', 3);
$h4 = minta('3391', 'subsidi', 4);
cek(kartu($h2) === 9, 'Halaman 2 berisi 9 (dapat: ' . kartu($h2) . ')');
cek(kartu($h3) === 3, 'Halaman 3 berisi sisa 3 dari total 21 (dapat: ' . kartu($h3) . ')');
cek(kartu($h4) === 0 && jumlah($h4) === 0, 'Halaman 4 kosong dan marker jumlah:0 (dapat: ' . kartu($h4) . ')');
preg_match_all('#detail_perum/(\d+)#', $h1 . $h2 . $h3, $m_semua_sub);
cek(count($m_semua_sub[1]) === 21 && count(array_unique($m_semua_sub[1])) === 21,
    'Gabungan halaman 1-3 = 21 subsidi unik, tidak ada yang hilang atau dobel');

// ------------------------------------------------------------------ Skenario 2
echo "
== 2. Bongkahan pertama nol cocok tidak menghentikan pengumpulan ==
";
seed('3392', 1, bongkah(BONGKAH, 0, 3000));
seed('3392', 2, bongkah(BONGKAH, 15, 4000));
seed('3392', 3, []);

$n1 = minta('3392', 'subsidi', 1);
$n2 = minta('3392', 'subsidi', 2);
cek(kartu($n1) === 9, 'Halaman 1 tetap penuh (9) walau bongkahan pertama nol cocok (dapat: ' . kartu($n1) . ')');
cek(kartu($n2) === 6, 'Halaman 2 berisi sisa 6 dari 15 subsidi bongkahan kedua (dapat: ' . kartu($n2) . ')');

// ------------------------------------------------------------------ Skenario 3
echo "
== 3. Saringan memilah, dan 'semua' tidak memilah ==
";
$k1 = minta('3391', 'komersil', 1, 'cari_wil', 50);
cek(kartu($k1) === 50, 'Non-subsidi: halaman 1 @50 penuh dari 179 (dapat: ' . kartu($k1) . ')');
$k4 = minta('3391', 'komersil', 4, 'cari_wil', 50);
cek(kartu($k4) === 29, 'Non-subsidi: halaman 4 @50 berisi sisa 29, jadi totalnya 179 (dapat: ' . kartu($k4) . ')');

$s1 = minta('3391', 'semua', 1, 'cari_wil', 50);
$s4 = minta('3391', 'semua', 4, 'cari_wil', 50);
cek(kartu($s1) === 50 && kartu($s4) === 50,
    '"semua" tidak memilah: halaman 1 dan 4 @50 sama-sama penuh dari 200 (dapat: ' . kartu($s1) . ', ' . kartu($s4) . ')');

preg_match_all('#detail_perum/(\d+)#', $h1 . $h2 . $h3, $m_sub);
preg_match_all('#detail_perum/(\d+)#', $k1, $m_kom);
cek($m_sub[1] && $m_kom[1] && ! array_intersect($m_sub[1], $m_kom[1]),
    'Daftar subsidi dan non-subsidi tidak beririsan sama sekali');

// ------------------------------------------------------------------ Skenario 4
/* HTML dari SIKUMBANG harus DI-ESCAPE. Ini bug SUNGGUHAN yang sempat tayang
   13 Agt 2026: kartu dari halaman tersembunyi "bocor" ke halaman yang tampil.
   Sebabnya teks dari API dicetak mentah, sehingga tag di dalamnya menutup
   pembungkus <div class="halaman-data"> lebih awal dan sisa kartunya lepas
   dari penyembunyian CSS.

   Halaman disembunyikan dengan CSS, bukan dibuang dari markup - jadi satu tag
   liar cukup membongkar seluruh paginasi. Nol escape = nol paginasi. */
echo "
== 4. Teks dari SIKUMBANG di-escape ==
";
$jahat = bongkah(3, 3, 5000);
$jahat[0]['namaPerumahan'] = 'Perum </div><b>BOCOR</b><div>';
seed('3393', 1, $jahat);
seed('3393', 2, []);

$x = minta('3393', 'subsidi', 1);
cek(strpos($x, '<b>BOCOR</b>') === FALSE, 'Tag dari nama perumahan TIDAK hidup sebagai HTML');
cek(strpos($x, 'BOCOR') !== FALSE, 'Teksnya tetap tampil, bukan lenyap diam-diam');
cek(jumlah($x) === 3 && kartu($x) === 3, 'Ketiga kartu tetap terhitung utuh, tidak ada yang lepas karena tag liar');

// Skenario 5 - gagal jaringan tidak boleh menyamar jadi "data habis".
//
// Pemeriksaan STRUKTURAL, bukan simulasi, dan disebut apa adanya supaya tidak
// dibaca sebagai bukti perilaku: `bongkah_sikumbang()` hanya mengembalikan NULL
// saat curl gagal, dan memalsukan kegagalan curl dari dalam uji lebih rapuh
// daripada hal yang dijaganya.
//
// 🔻 VERSI PERTAMA PENJAGA INI LOLOS DARI MUTASI, dan itu dicatat di sini
// supaya penggantinya tidak mengulang. Dulu ia cuma mencari pola
// `if ($baris === NULL)`. Mutasi yang membuang `$gagal = TRUE` dari dalam
// cabang itu TETAP HIJAU - polanya masih ada, perilakunya sudah rusak.
// Sekarang yang diperiksa adalah IKATANNYA: cabang NULL wajib menyalakan
// penanda gagal, dan kedua metode wajib membacanya.
// ---------------------------------------------------------------------------
echo "\n== 5. Penanda gagal jaringan (pemeriksaan struktural) ==\n";
$ctrl = (string) @file_get_contents(APP_ROOT . '/application/controllers/Index.php');
$view = (string) @file_get_contents(APP_ROOT . '/application/views/pages/perumahan/cari_rumah.php');
cek(strpos($ctrl, '<!-- gagal-jaringan -->') !== FALSE,
    'Controller mengirim penanda gagal jaringan');
cek(strpos($view, '<!-- gagal-jaringan -->') !== FALSE,
    'JS mengenali penanda itu dan tidak mematikan tombol');
cek(preg_match('/\$baris\s*===\s*NULL\s*\)\s*\{\s*\$gagal\s*=\s*TRUE\s*;/', $ctrl) === 1,
    'Cabang NULL MENYALAKAN penanda gagal, bukan sekadar berhenti');
cek(substr_count($ctrl, 'if ($gagal && ! $list_final)') === 2,
    'cari_wil() dan load_more() dua-duanya membaca penanda itu');
/* Cadangan browser (1 Des 2026): WAF SIKUMBANG menolak IP server production, jadi
   penanda gagal harus memicu pengambilan langsung dari browser, bukan berhenti. */
cek(preg_match("/gagal-jaringan -->'\\) !== -1\\) \\{\\s*muatLangsung\\(/", $view) === 1,
    'Penanda gagal memicu cadangan langsung dari browser');
cek(preg_match('/esc\(row\.namaPerumahan\)/', $view) === 1 && strpos($view, 'innerHTML') === FALSE,
    'Kartu cadangan meng-escape teks dari SIKUMBANG');
cek(strpos($view, "'https://sikumbang.tapera.go.id'") !== FALSE
    && preg_match('/\^https:\\\\\/\\\\\/sikumbang\\\\\.tapera\\\\\.go\\\\\.id\\\\\/public/', $view) === 1,
    'Foto cadangan hanya dari /public/ milik SIKUMBANG');

// ---------------------------------------------------------------------------
// Skenario 6 - keterangan A2 ada di layar dan punya kedua rumusan.
// ---------------------------------------------------------------------------
echo "\n== 6. Keterangan subsidi & non subsidi (butir A2) ==\n";
cek(strpos($view, 'id="ket-status"') !== FALSE, 'Ada tempat keterangan di layar');
cek(preg_match('/keteranganStatus\s*=\s*\{[^}]*subsidi[^}]*komersil/s', $view) === 1,
    'Kedua rumusan tersedia dan berdampingan di satu tempat');
cek(strpos($view, 'aria-live') !== FALSE,
    'Perubahan keterangan terbaca pembaca layar');

/* ============================================================================
   7. KOTAK KEYWORD HARUS LEWAT PEREDAM, TIDAK MEMANGGIL cari_wil() LANGSUNG

   Menjaga PEMADAMAN PRODUCTION yang sudah pernah terjadi, bukan soal kerapian.
   `onkeyup="cari_wil()"` menembakkan satu request penuh per KETUKAN TOMBOL.
   Dihitung di browser sungguhan dengan membungkus jQuery.ajax, bukan dibaca
   dari kode: mengetik "semarang" mengirim DELAPAN request ('s', 'se', 'sem',
   ... 'semarang'); sesudah peredam SATU, dengan kata utuh.

   Tiap request memakan satu koneksi MySQL (diukur: satu permintaan PHP = tepat
   satu koneksi, nol untuk aset statis DAN nol untuk 404) plus sampai lima
   panggilan API SIKUMBANG. Basis data production dibatasi hosting pada
   max_connections_per_hour = 500, dan begitu jatah habis SETIAP halaman
   membalas "Unable to connect to the database" sampai jam berikutnya berganti.
   Log server: nol galat koneksi 10 dan 11 Agt, lalu 7.623 galat 12 Agt dan
   4.277 galat 13 Agt, berpola delapan percobaan koneksi dalam DETIK YANG SAMA.

   Pindah ke pagination page-based (commit a25e745) TIDAK menghapus ini. Yang
   berubah cuma berapa kartu dikirim balik; jumlah request tetap satu per
   ketukan dan pengambilan SIKUMBANG tetap sampai lima bongkahan.

   Blok ini SENGAJA hanya membaca berkas view: nol jaringan, nol ketergantungan
   pada kontrak cari_wil(). Skenario 1 sampai 4 di atas sudah usang terhadap
   a25e745 dan merah; penjaga di sini tetap sahih apa pun yang terjadi pada
   kontrak itu, jadi jangan ikut ditulis ulang bersamanya.
   ============================================================================ */
echo "\n== 7. Peredam ketikan pada kotak pencarian ==\n";

cek(preg_match('/id="keyword"[^>]*onkeyup="cari_wil_ketik\(\)"/', $view) === 1,
    'Kotak keyword memanggil peredam cari_wil_ketik(), bukan cari_wil() langsung');

cek(preg_match('/id="keyword"[^>]*onkeyup="cari_wil\(\)"/', $view) !== 1,
    'Kotak keyword TIDAK menembak satu request per ketukan tombol');

/* Peredamnya harus benar-benar meredam, bukan sekadar ada namanya. Versi
   pertama penjaga ini cuma mencari nama fungsinya, dan itu masih akan hijau
   seandainya isinya memanggil cari_wil() seketika tanpa clearTimeout. */
if (preg_match('/function\s+cari_wil_ketik\s*\([^)]*\)\s*\{(.*?)\n\}/s', $view, $m_peredam)) {
    cek(strpos($m_peredam[1], 'clearTimeout') !== FALSE
        && strpos($m_peredam[1], 'setTimeout') !== FALSE,
        'Peredam membatalkan timer sebelumnya lalu menjadwal ulang');
} else {
    cek(FALSE, 'PRASYARAT: fungsi cari_wil_ketik() ditemukan di view');
}

/* Dropdown memang HARUS langsung: satu perubahan pilihan adalah satu niat
   mencari, bukan rentetan ketukan. Meredamnya cuma terasa lambat tanpa guna. */
cek(substr_count($view, 'onchange="cari_wil()"') === 3,
    'Tiga dropdown (wilayah, searchBy, urutan) tetap mencari seketika');

/* ============================================================================
   8. Detail Perumahan (UAT Nggoleki Omah #2 dan #3, 26 Sep 2026)
   ============================================================================ */
echo "\n== 8. Detail perumahan: hulu gagal dan tombol WhatsApp ==\n";

function http_kode($path) {
    $ch = curl_init(BASE_URL . '/' . ltrim($path, '/'));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => TRUE, CURLOPT_TIMEOUT => 40]);
    $b = (string) curl_exec($ch);
    $k = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    return [$k, $b];
}

/* Hulu gagal tanpa cache = 503 "coba lagi", bukan 404. Kegagalan ditiru dengan
   bendera per lokasi yang masih menyala, jadi tidak ada tembakan ke SIKUMBANG. */
$id_mati = 'UJI9901' . getmypid() . 'T001';
$GLOBALS['bersih'][] = $bendera_mati = CACHE_DIR . 'sikumbang_detail_' . $id_mati . '_gagal.flag';
touch($bendera_mati);
[$k, $b] = http_kode('detail_perum/' . $id_mati);
cek($k === 503 && strpos($b, 'data-detail-tidak-tersedia') !== FALSE && strpos($b, 'Coba lagi') !== FALSE,
    "Hulu gagal tanpa cache: 503 dengan ajakan coba lagi, bukan 404 (dapat $k)");

/* Cache berisi amplop galat SIKUMBANG (tanpa blok detail): 404 bersih, bukan
   PHP Error dengan HTTP 200 (UAT warga#2.0). */
$id_galat = 'UJI9903' . getmypid() . 'T001';
$GLOBALS['bersih'][] = $f_galat = CACHE_DIR . 'sikumbang_detail_' . $id_galat . '.json';
file_put_contents($f_galat, '{"error":true,"code":"ERR_UNEXPECTED","message":"Terjadi Kesalahan"}');
[$k, $b] = http_kode('detail_perum/' . $id_galat);
cek($k === 404 && strpos($b, 'A PHP Error') === FALSE,
    "Detail tanpa blok detail: 404 tanpa PHP Error (dapat $k)");

$src_index = file_get_contents(APP_ROOT . '/application/controllers/Index.php');
cek(strpos($src_index, "'sikumbang_detail_' . \$idLokasi)") !== FALSE,
    'Detail memakai bendera penahan per lokasi, satu id yang menggantung tidak membungkam kartu lain');

/* Nomor WhatsApp: hanya nomor HP pertama; telepon kantor/tanpa kode area tidak jadi tautan. */
define('BASEPATH', TRUE);
require_once APP_ROOT . '/application/helpers/ternak_helper.php';
foreach ([
    '0271-593507 081393090297' => '6281393090297',
    '+62 812-2728-8838'        => '6281227288838',
    '0813-2829-760'            => '628132829760',
    '0821 - 3553 - 9740'       => '6282135539740', // pemisah spasi-strip-spasi (UAT warga #3)
    '0852123456789'            => '62852123456789',
    '08521234567890'           => '',
    '0248312151'               => '',
    '0370-7509777'             => '',
    '3563054'                  => '',
    ''                         => '',
] as $masuk => $harap) {
    cek(nomor_whatsapp($masuk) === $harap, "nomor_whatsapp('$masuk') = '$harap'");
}

$contoh = glob(CACHE_DIR . 'sikumbang_detail_*.json');
/* Berkas pertama bisa saja amplop galat lama (sebelum sikumbang_ambil menolaknya),
   jadi cari yang benar-benar punya kantorPemasaran; dulu cek ini diam-diam LEWAT. */
$templat = NULL;
foreach ($contoh as $f) {
    $templat = json_decode(file_get_contents($f), TRUE);
    if (isset($templat['detail']['kantorPemasaran'][0])) { break; }
}
if ( ! isset($templat['detail']['kantorPemasaran'][0])) {
    echo "  LEWAT Tidak ada cache detail SIKUMBANG sebagai templat; cek halaman WhatsApp dilewati.\n";
} else {
    foreach (['0271-593507 081393090297' => 'https://wa.me/6281393090297', '0248312151' => NULL] as $telp => $href) {
        $id = 'UJI9902' . getmypid() . 'T00' . ($href ? 1 : 2);
        $templat['detail']['kantorPemasaran'][0]['noTelp'] = $telp;
        $GLOBALS['bersih'][] = $f = CACHE_DIR . 'sikumbang_detail_' . $id . '.json';
        file_put_contents($f, json_encode($templat));
        [$k, $b] = http_kode('detail_perum/' . $id);
        cek($k === 200 && ($href
                ? strpos($b, 'href="' . $href . '"') !== FALSE
                : strpos($b, 'WhatsApp Tidak Tersedia') !== FALSE && strpos($b, 'wa.me/') === FALSE),
            $href ? "Detail dengan dua nomor: tombol ke $href" : 'Detail dengan telepon kantor: tombol WhatsApp nonaktif');
    }
}

echo "\n=== Ringkasan ===\n";
printf("  %d pemeriksaan, %d merah\n", $GLOBALS['uji_total'], $GLOBALS['uji_gagal']);
exit($GLOBALS['uji_gagal'] > 0 ? 1 : 0);
