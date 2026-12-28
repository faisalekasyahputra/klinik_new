<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kode OTP email untuk langkah kedua login (MFA), temuan pentest 28 Des 2026 (Tim Persandian dan
 * Keamanan Siber Pemprov Jateng): CAPTCHA saja tidak menggantikan verifikasi multifaktor. Pola PERSIS
 * sama dengan Otp_pendaftaran.php (sesi server, tanpa tabel), tapi tertunda diikat ke user_id akun yang
 * SANDINYA SUDAH benar (Auth::do_login dipanggil sesudah password_verify), bukan ke email calon akun baru.
 *
 * Wajib dipanggil untuk peran admin/admin_kabkota/admin_bidang (Auth::PERAN_WAJIB_MFA); peran lain hanya
 * kalau usr_akun.mfa_aktif = 1 (aktivasi mandiri lewat Profil Saya).
 *
 * Jalur uji: sama dengan Otp_pendaftaran - di luar production tanpa SMTP_HOST, kode ditulis ke
 * application/cache/otp_uji/mfa_<id akun>.txt (bukan dikirim). Batas yang mengikat: config/rate_limits.php
 * (mfa_kirim, mfa_salah per akun; mfa_kirim_ip, mfa_salah_ip per IP; mfa_kirim_global).
 */
class Otp_login {
    const KUNCI      = 'mfa_tertunda';
    const MASA       = 600; // detik kode berlaku
    const MAKS_SALAH = 5;
    const JEDA_AWAL  = 60;  // detik sebelum boleh kirim ulang; berlipat dua tiap pengiriman (60, 120, 240, 480)
    const MAKS_KIRIM = 5;   // per login tertunda

    private $CI;

    public function __construct() {
        $this->CI =& get_instance();
    }

    /** Mulai (atau lanjutkan) login tertunda untuk akun ini. Akun BEDA mereset jeda dan hitungannya. */
    public function mulai($user_id, $email) {
        $lama = $this->tertunda();
        $awal = ['hash_kode' => NULL, 'kedaluwarsa' => 0, 'salah' => 0, 'kirim_terakhir' => 0, 'kirim_jumlah' => 0];
        $sama = $lama && (int) $lama['user_id'] === (int) $user_id;
        $data = ['user_id' => (int) $user_id, 'email' => (string) $email];
        $this->CI->session->set_userdata(self::KUNCI, $data + ($sama ? array_intersect_key($lama, $awal) : []) + $awal);
    }

    public function tertunda() {
        $t = $this->CI->session->userdata(self::KUNCI);
        return is_array($t) && ! empty($t['user_id']) ? $t : NULL;
    }

    public function selesai() {
        $this->CI->session->unset_userdata(self::KUNCI);
    }

    /** Detik tersisa sebelum kode baru boleh diminta. Jeda berlipat dua tiap pengiriman, untuk meredam spam. */
    public function sisa_jeda() {
        $t = $this->tertunda();
        $jumlah = $t ? (int) $t['kirim_jumlah'] : 0;
        if ($jumlah < 1) { return 0; }
        return max(0, (int) $t['kirim_terakhir'] + self::JEDA_AWAL * (2 ** ($jumlah - 1)) - time());
    }

    public function batas_tercapai() {
        $t = $this->tertunda();
        return $t && (int) $t['kirim_jumlah'] >= self::MAKS_KIRIM;
    }

    /** Buat kode baru dan kirim. Kembalian TRUE | 'tidak_ada' | 'jeda' | 'batas' | 'gagal'. */
    public function kirim() {
        $t = $this->tertunda();
        if ( ! $t) { return 'tidak_ada'; }
        if ($this->sisa_jeda() > 0) {
            return ! empty($t['hash_kode']) && $t['kedaluwarsa'] > time() ? TRUE : 'jeda';
        }
        if ((int) $t['kirim_jumlah'] >= self::MAKS_KIRIM) { return 'batas'; }
        $konteks = $this->konteks_laju($t['user_id']);
        foreach ([['mfa_kirim_ip', $konteks], ['mfa_kirim_global', ['key' => 'mfa_global']], ['mfa_kirim', $konteks]] as [$policy, $k]) {
            $laju = $this->CI->rate_limiter->hit($policy, $k);
            if (empty($laju['success']) || empty($laju['allowed'])) { return 'batas'; }
        }

        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        if ( ! $this->antar($t['email'], $kode)) { return 'gagal'; }

        $this->CI->session->set_userdata(self::KUNCI, [
            'hash_kode' => password_hash($kode, PASSWORD_BCRYPT), 'kedaluwarsa' => time() + self::MASA, 'salah' => 0,
            'kirim_terakhir' => time(), 'kirim_jumlah' => (int) $t['kirim_jumlah'] + 1,
        ] + $t);
        return TRUE;
    }

    /** Kembalian 'benar' | 'salah' | 'kedaluwarsa' | 'habis' | 'terkunci' | 'tidak_ada'. Kode benar hanya berlaku sekali. */
    public function periksa($kode) {
        $t = $this->tertunda();
        if ( ! $t || empty($t['hash_kode'])) { return 'tidak_ada'; }
        if ((int) $t['salah'] >= self::MAKS_SALAH) { return 'habis'; }
        if ($t['kedaluwarsa'] <= time()) { return 'kedaluwarsa'; }
        $konteks = $this->konteks_laju($t['user_id']);
        foreach (['mfa_salah', 'mfa_salah_ip'] as $policy) {
            $laju = $this->CI->rate_limiter->inspect($policy, $konteks);
            if (empty($laju['success']) || empty($laju['allowed'])) { return 'terkunci'; }
        }
        if ( ! password_verify((string) $kode, $t['hash_kode'])) {
            foreach (['mfa_salah', 'mfa_salah_ip'] as $policy) { $this->CI->rate_limiter->hit($policy, $konteks); }
            $t['salah'] = (int) $t['salah'] + 1;
            $this->CI->session->set_userdata(self::KUNCI, $t);
            return $t['salah'] >= self::MAKS_SALAH ? 'habis' : 'salah';
        }
        $t['hash_kode'] = NULL;
        $this->CI->session->set_userdata(self::KUNCI, $t);
        return 'benar';
    }

    /** Memuat Rate_limiter (panggil sebelum memakainya); konteksnya kunci sha256(id akun). Policy berdimensi ip mengabaikan kuncinya. */
    private function konteks_laju($user_id) {
        $this->CI->load->library('Rate_limiter');
        return ['key' => hash('sha256', 'mfa:' . (string) $user_id)];
    }

    private function antar($email, $kode) {
        $smtp = (string) (getenv('SMTP_HOST') ?: '');
        if (ENVIRONMENT !== 'production' && ($smtp === '' || preg_match('/\.test$/i', $email))) {
            $dir = APPPATH . 'cache/otp_uji/';
            if ( ! is_dir($dir)) { @mkdir($dir, 0700, TRUE); }
            return @file_put_contents($dir . 'mfa_' . sha1(strtolower($email)) . '.txt', $kode) !== FALSE;
        }
        if ($smtp === '') {
            log_message('error', 'OTP login (MFA): SMTP_HOST kosong, email tidak dapat dikirim.');
            return FALSE;
        }
        $this->CI->load->library('email');
        $dari = (string) (getenv('SMTP_FROM') ?: getenv('SMTP_USER'));
        $this->CI->email->clear(TRUE);
        $gambar = [];
        foreach (['logo' => 'email/logo-jateng.png', 'gembok' => 'email/gembok.png', 'jam' => 'email/jam.png'] as $nama => $berkas) {
            $jalur = FCPATH . 'assets/img/' . $berkas;
            if (is_file($jalur) && $this->CI->email->attach($jalur, 'inline')) {
                $gambar[$nama] = 'cid:' . $this->CI->email->attachment_cid($jalur);
            }
        }
        $this->CI->email->from($dari, 'Klinik PKP Jawa Tengah');
        $this->CI->email->to($email);
        $this->CI->email->subject('Kode verifikasi login Klinik PKP');
        $this->CI->email->set_mailtype('html');
        $this->CI->email->message($this->CI->load->view('email/otp_login',
            ['kode' => $kode, 'menit' => self::MASA / 60, 'gambar' => $gambar], TRUE));
        $this->CI->email->set_alt_message(
            "Kode verifikasi login Anda di Klinik PKP Jawa Tengah:\r\n\r\n    " . $kode . "\r\n\r\n"
            . 'Kode berlaku ' . (self::MASA / 60) . " menit dan hanya untuk satu kali login.\r\n"
            . "Jangan berikan kode ini kepada siapa pun, termasuk petugas.\r\n\r\n"
            . "Kalau Anda tidak sedang mencoba masuk, segera ganti kata sandi akun Anda.\r\n"
        );
        if ($this->CI->email->send()) { return TRUE; }
        log_message('error', 'OTP login (MFA): pengiriman email gagal lewat ' . $smtp . '.');
        return FALSE;
    }
}
