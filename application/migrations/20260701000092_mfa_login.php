<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Kolom aktivasi MFA (Two-Factor Authentication) mandiri, untuk peran yang TIDAK wajib MFA
 * (temuan pentest 28 Des 2026 - Tim Persandian dan Keamanan Siber Pemprov Jateng).
 *
 * Peran staf (admin/admin_kabkota/admin_bidang) WAJIB MFA tanpa perlu kolom ini - ditegakkan
 * langsung dari nilai `peran` di Auth::do_login() (lihat Auth::PERAN_WAJIB_MFA). Kolom ini hanya
 * untuk warga/mahasiswa/pengembang/universitas yang memilih mengaktifkan MFA sendiri di Profil Saya.
 */
class Migration_Mfa_login extends CI_Migration {

    const TABEL = 'usr_akun';
    const KOLOM = 'mfa_aktif';

    public function up()
    {
        if ( ! $this->db->table_exists(self::TABEL)) {
            log_message('error', 'Migrasi 092: tabel ' . self::TABEL . ' tidak ada.');
            return;
        }
        if ($this->db->field_exists(self::KOLOM, self::TABEL)) { return; }
        $ok = $this->db->query(
            'ALTER TABLE `' . self::TABEL . '` ADD COLUMN `' . self::KOLOM . '`
             TINYINT(1) NOT NULL DEFAULT 0 COMMENT \'MFA email diaktifkan sendiri (peran wajib MFA tidak memakai kolom ini).\''
        );
        if ($ok === FALSE) {
            log_message('error', 'Migrasi 092: ADD COLUMN ' . self::KOLOM . ' GAGAL.');
        }
    }

    public function down()
    {
        if ($this->db->table_exists(self::TABEL) && $this->db->field_exists(self::KOLOM, self::TABEL)) {
            $this->db->query('ALTER TABLE `' . self::TABEL . '` DROP COLUMN `' . self::KOLOM . '`');
        }
    }
}
