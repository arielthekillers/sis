<?php

namespace Modules\Keuangan\Models;

use CodeIgniter\Model;

class KonfirmasiPembayaranModel extends Model
{
    protected $table            = 'keu_konfirmasi_pembayaran';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'kode_konfirmasi',
        'siswa_id',
        'tagihan_id',
        'bank_tujuan',
        'nomor_rekening_tujuan',
        'nama_rekening_tujuan',
        'nama_pengirim',
        'bank_pengirim',
        'nominal',
        'tanggal_transfer',
        'bukti_transfer',
        'catatan',
        'status',
        'alasan_penolakan',
        'submitted_by',
        'verified_by',
        'verified_at',
        'pembayaran_id',
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules = [
        'kode_konfirmasi'       => 'required',
        'siswa_id'              => 'required|numeric',
        'bank_tujuan'           => 'required',
        'nomor_rekening_tujuan' => 'required',
        'nama_pengirim'         => 'required',
        'nominal'               => 'required|numeric',
        'tanggal_transfer'      => 'required',
    ];

    /**
     * Bangun query konfirmasi lengkap dengan detail siswa, kelas, dan tagihan
     */
    public function buildFilteredQuery($filterBank = null, $filterStatus = null, $keyword = null, $filterBulan = null, $filterTahun = null)
    {
        $builder = $this->select('
            keu_konfirmasi_pembayaran.*,
            siswa.nama_lengkap as nama_siswa,
            siswa.nisn,
            siswa.nis,
            kelas.nama_kelas,
            keu_tagihan.judul_tagihan,
            keu_pembayaran.no_kwitansi,
            users.username as nama_verifikator
        ')
        ->join('siswa', 'siswa.id = keu_konfirmasi_pembayaran.siswa_id', 'left')
        ->join('rombel_siswa', 'rombel_siswa.siswa_id = siswa.id', 'left')
        ->join('kelas', 'kelas.id = rombel_siswa.rombel_id', 'left')
        ->join('keu_tagihan', 'keu_tagihan.id = keu_konfirmasi_pembayaran.tagihan_id', 'left')
        ->join('keu_pembayaran', 'keu_pembayaran.id = keu_konfirmasi_pembayaran.pembayaran_id', 'left')
        ->join('users', 'users.id = keu_konfirmasi_pembayaran.verified_by', 'left');

        if (!empty($filterBank) && $filterBank !== 'all') {
            $builder->where('keu_konfirmasi_pembayaran.bank_tujuan', $filterBank);
        }

        if (!empty($filterStatus) && $filterStatus !== 'all') {
            $builder->where('keu_konfirmasi_pembayaran.status', $filterStatus);
        }

        if (!empty($filterBulan) && $filterBulan !== 'all' && !empty($filterTahun) && $filterTahun !== 'all') {
            $startDate = sprintf('%04d-%02d-01', (int)$filterTahun, (int)$filterBulan);
            $endDate   = date('Y-m-t', strtotime($startDate));
            $builder->where('keu_konfirmasi_pembayaran.tanggal_transfer >=', $startDate)
                    ->where('keu_konfirmasi_pembayaran.tanggal_transfer <=', $endDate);
        } elseif (!empty($filterTahun) && $filterTahun !== 'all') {
            $builder->where('keu_konfirmasi_pembayaran.tanggal_transfer >=', sprintf('%04d-01-01', (int)$filterTahun))
                    ->where('keu_konfirmasi_pembayaran.tanggal_transfer <=', sprintf('%04d-12-31', (int)$filterTahun));
        } elseif (!empty($filterBulan) && $filterBulan !== 'all') {
            $builder->where('MONTH(keu_konfirmasi_pembayaran.tanggal_transfer)', (int)$filterBulan);
        }

        if (!empty($keyword)) {
            $builder->groupStart()
                ->like('keu_konfirmasi_pembayaran.kode_konfirmasi', $keyword)
                ->orLike('siswa.nama_lengkap', $keyword)
                ->orLike('keu_konfirmasi_pembayaran.nama_pengirim', $keyword)
                ->orLike('keu_konfirmasi_pembayaran.nomor_rekening_tujuan', $keyword)
                ->groupEnd();
        }

        return $builder->groupBy('keu_konfirmasi_pembayaran.id')
            ->orderBy('keu_konfirmasi_pembayaran.tanggal_transfer', 'DESC')
            ->orderBy('keu_konfirmasi_pembayaran.id', 'DESC');
    }

    /**
     * Dapatkan data konfirmasi lengkap (tanpa paginasi, misal untuk export)
     */
    public function getWithRelations($filterBank = null, $filterStatus = null, $keyword = null, $filterBulan = null, $filterTahun = null)
    {
        return $this->buildFilteredQuery($filterBank, $filterStatus, $keyword, $filterBulan, $filterTahun)->findAll();
    }
}
