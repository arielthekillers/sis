<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateKeuKonfirmasiPembayaranTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'kode_konfirmasi' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'unique'     => true,
            ],
            'siswa_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'tagihan_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'bank_tujuan' => [
                'type'       => 'VARCHAR',
                'constraint' => 50, // BCA, BRI, Mandiri
            ],
            'nomor_rekening_tujuan' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'nama_rekening_tujuan' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'Rumah Sahabat Keluarga',
            ],
            'nama_pengirim' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'bank_pengirim' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'nominal' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => 0.00,
            ],
            'tanggal_transfer' => [
                'type' => 'DATE',
            ],
            'bukti_transfer' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'catatan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'verified', 'rejected'],
                'default'    => 'pending',
            ],
            'alasan_penolakan' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'submitted_by' => [
                'type'       => 'ENUM',
                'constraint' => ['wali_murid', 'admin'],
                'default'    => 'wali_murid',
            ],
            'verified_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'verified_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'pembayaran_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('siswa_id');
        $this->forge->addKey('bank_tujuan');
        $this->forge->addKey('status');
        $this->forge->createTable('keu_konfirmasi_pembayaran', true);
    }

    public function down()
    {
        $this->forge->dropTable('keu_konfirmasi_pembayaran', true);
    }
}
