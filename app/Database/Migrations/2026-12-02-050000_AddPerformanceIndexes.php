<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPerformanceIndexes extends Migration
{
    private function tableExists(string $table): bool
    {
        $res = $this->db->query('SHOW TABLES LIKE ?', [$table])->getResultArray();
        return !empty($res);
    }

    private function addIndexIfNotExists(string $table, string $indexName, string $columns): void
    {
        if (!$this->tableExists($table)) {
            return;
        }

        $exists = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName])->getResultArray();
        if (empty($exists)) {
            $this->db->query("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` ({$columns})");
        }
    }

    private function dropIndexIfExists(string $table, string $indexName): void
    {
        if (!$this->tableExists($table)) {
            return;
        }

        $exists = $this->db->query("SHOW INDEX FROM `{$table}` WHERE Key_name = ?", [$indexName])->getResultArray();
        if (!empty($exists)) {
            $this->db->query("ALTER TABLE `{$table}` DROP INDEX `{$indexName}`");
        }
    }

    public function up()
    {
        // Siswa
        $this->addIndexIfNotExists('siswa', 'idx_siswa_status', '`status_siswa`');
        $this->addIndexIfNotExists('siswa', 'idx_siswa_program', '`program`');

        // Rombel Siswa
        $this->addIndexIfNotExists('rombel_siswa', 'idx_rombel_siswa_siswa', '`siswa_id`');
        $this->addIndexIfNotExists('rombel_siswa', 'idx_rombel_siswa_rombel', '`rombel_id`');

        // Keuangan: Tarif, Tagihan, Pembayaran, Detail, Deposit, Konfirmasi
        $this->addIndexIfNotExists('keu_tarif_siswa', 'idx_tarif_siswa', '`siswa_id`');
        $this->addIndexIfNotExists('keu_tarif_siswa', 'idx_tarif_jenis', '`jenis_pembayaran_id`');

        $this->addIndexIfNotExists('keu_tagihan', 'idx_tagihan_siswa_status', '`siswa_id`, `status`');
        $this->addIndexIfNotExists('keu_tagihan', 'idx_tagihan_jatuh_tempo', '`jatuh_tempo`');
        $this->addIndexIfNotExists('keu_tagihan', 'idx_tagihan_jenis', '`jenis_pembayaran_id`');

        $this->addIndexIfNotExists('keu_pembayaran', 'idx_pembayaran_siswa', '`siswa_id`');
        $this->addIndexIfNotExists('keu_pembayaran', 'idx_pembayaran_tanggal', '`tanggal_bayar`');

        $this->addIndexIfNotExists('keu_pembayaran_detail', 'idx_pembayaran_detail_pid', '`pembayaran_id`');
        $this->addIndexIfNotExists('keu_pembayaran_detail', 'idx_pembayaran_detail_tid', '`tagihan_id`');

        $this->addIndexIfNotExists('keu_deposit_history', 'idx_deposit_siswa', '`siswa_id`');

        $this->addIndexIfNotExists('keu_konfirmasi_pembayaran', 'idx_konfirmasi_tgl', '`tanggal_transfer`');
    }

    public function down()
    {
        $this->dropIndexIfExists('siswa', 'idx_siswa_status');
        $this->dropIndexIfExists('siswa', 'idx_siswa_program');
        $this->dropIndexIfExists('rombel_siswa', 'idx_rombel_siswa_siswa');
        $this->dropIndexIfExists('rombel_siswa', 'idx_rombel_siswa_rombel');
        $this->dropIndexIfExists('keu_tarif_siswa', 'idx_tarif_siswa');
        $this->dropIndexIfExists('keu_tarif_siswa', 'idx_tarif_jenis');
        $this->dropIndexIfExists('keu_tagihan', 'idx_tagihan_siswa_status');
        $this->dropIndexIfExists('keu_tagihan', 'idx_tagihan_jatuh_tempo');
        $this->dropIndexIfExists('keu_tagihan', 'idx_tagihan_jenis');
        $this->dropIndexIfExists('keu_pembayaran', 'idx_pembayaran_siswa');
        $this->dropIndexIfExists('keu_pembayaran', 'idx_pembayaran_tanggal');
        $this->dropIndexIfExists('keu_pembayaran_detail', 'idx_pembayaran_detail_pid');
        $this->dropIndexIfExists('keu_pembayaran_detail', 'idx_pembayaran_detail_tid');
        $this->dropIndexIfExists('keu_deposit_history', 'idx_deposit_siswa');
        $this->dropIndexIfExists('keu_konfirmasi_pembayaran', 'idx_konfirmasi_tgl');
    }
}
