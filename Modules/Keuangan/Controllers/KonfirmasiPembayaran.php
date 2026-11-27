<?php

namespace Modules\Keuangan\Controllers;

use App\Controllers\BaseController;
use Modules\Keuangan\Models\KonfirmasiPembayaranModel;
use Modules\Keuangan\Models\TagihanModel;
use Modules\Keuangan\Models\PembayaranModel;
use Modules\Keuangan\Models\PembayaranDetailModel;
use Modules\CivitasAkademika\Models\SiswaModel;

class KonfirmasiPembayaran extends BaseController
{
    protected KonfirmasiPembayaranModel $konfirmasiModel;
    protected TagihanModel $tagihanModel;
    protected PembayaranModel $pembayaranModel;
    protected PembayaranDetailModel $pembayaranDetailModel;
    protected SiswaModel $siswaModel;

    public function __construct()
    {
        $this->konfirmasiModel       = new KonfirmasiPembayaranModel();
        $this->tagihanModel          = new TagihanModel();
        $this->pembayaranModel       = new PembayaranModel();
        $this->pembayaranDetailModel = new PembayaranDetailModel();
        $this->siswaModel            = new SiswaModel();
    }

    /**
     * Halaman Utama Verifikasi & Monitoring Pembayaran Masuk per Bank
     */
    public function index()
    {
        $filterBank   = $this->request->getGet('bank') ?: 'all';
        $filterStatus = $this->request->getGet('status') ?: 'all';
        $keyword      = trim((string)$this->request->getGet('q'));

        $konfirmasiList = $this->konfirmasiModel->getWithRelations($filterBank, $filterStatus, $keyword);

        // Rekening Resmi Sekolah yang Ditetapkan
        $bankList = [
            'BCA' => [
                'nama_bank' => 'Bank BCA',
                'metode'    => 'Transfer Antar Bank / Sesama BCA',
                'no_rek'    => '1681099081202601',
                'atas_nama' => 'Rumah Sahabat Keluarga',
                'logo'      => base_url('img/bank/bca.svg'),
                'badge'     => 'bg-blue-600 text-white',
            ],
            'BRI' => [
                'nama_bank' => 'Bank BRI',
                'metode'    => 'Virtual Account (BRIVA)',
                'no_rek'    => '9991099081202601',
                'atas_nama' => 'BRIVA RSK Apps',
                'logo'      => base_url('img/bank/bri.svg'),
                'badge'     => 'bg-sky-600 text-white',
            ],
            'Mandiri' => [
                'nama_bank' => 'Bank Mandiri',
                'metode'    => 'Transfer Mandiri / Livin',
                'no_rek'    => '8888699081202601',
                'atas_nama' => 'Rumah Sahabat Keluarga',
                'logo'      => base_url('img/bank/mandiri.svg'),
                'badge'     => 'bg-amber-600 text-white',
            ],
        ];

        // Hitung Metrik & Statistik
        $allData = $this->konfirmasiModel->findAll();
        $countPending   = 0;
        $nominalPending = 0;
        $countBca       = 0;
        $nominalBca     = 0;
        $countBri       = 0;
        $nominalBri     = 0;
        $countMandiri   = 0;
        $nominalMandiri = 0;
        $totalVerified  = 0;

        foreach ($allData as $item) {
            $nom = (float)$item['nominal'];
            if ($item['status'] === 'pending') {
                $countPending++;
                $nominalPending += $nom;
            } elseif ($item['status'] === 'verified') {
                $totalVerified += $nom;
                if ($item['bank_tujuan'] === 'BCA') {
                    $countBca++;
                    $nominalBca += $nom;
                } elseif ($item['bank_tujuan'] === 'BRI') {
                    $countBri++;
                    $nominalBri += $nom;
                } elseif ($item['bank_tujuan'] === 'Mandiri') {
                    $countMandiri++;
                    $nominalMandiri += $nom;
                }
            }
        }

        // Data Siswa Aktif untuk Modal Input Admin
        $siswaList = $this->siswaModel->select('siswa.id, siswa.nama_lengkap, siswa.nis, kelas.nama_kelas')
            ->join('rombel_siswa', 'rombel_siswa.siswa_id = siswa.id', 'left')
            ->join('rombel', 'rombel.id = rombel_siswa.rombel_id', 'left')
            ->join('kelas', 'kelas.id = rombel.kelas_id', 'left')
            ->where('siswa.status_siswa', 'Aktif')
            ->orderBy('siswa.nama_lengkap', 'ASC')
            ->findAll();

        $data = [
            'title'          => 'Verifikasi Pembayaran Transfer Bank',
            'konfirmasiList' => $konfirmasiList,
            'filterBank'     => $filterBank,
            'filterStatus'   => $filterStatus,
            'keyword'        => $keyword,
            'bankList'       => $bankList,
            'countPending'   => $countPending,
            'nominalPending' => $nominalPending,
            'countBca'       => $countBca,
            'nominalBca'     => $nominalBca,
            'countBri'       => $countBri,
            'nominalBri'     => $nominalBri,
            'countMandiri'   => $countMandiri,
            'nominalMandiri' => $nominalMandiri,
            'totalVerified'  => $totalVerified,
            'siswaList'      => $siswaList,
        ];

        return view('Modules\Keuangan\Views\konfirmasi_pembayaran\index', $data);
    }

    /**
     * Verifikasi & Otomatis Lunaskan Tagihan Siswa
     */
    public function verifikasi($id = null)
    {
        $konfirmasi = $this->konfirmasiModel->find($id);
        if (!$konfirmasi) {
            return redirect()->back()->with('error', 'Data konfirmasi pembayaran tidak ditemukan.');
        }

        if ($konfirmasi['status'] === 'verified') {
            return redirect()->back()->with('info', 'Pembayaran ini sudah diverifikasi sebelumnya.');
        }

        $nominalTransfer = (float)$konfirmasi['nominal'];
        if ($nominalTransfer <= 0) {
            return redirect()->back()->with('error', 'Nominal transfer tidak valid.');
        }

        $siswaId = (int)$konfirmasi['siswa_id'];
        $siswa   = $this->siswaModel->find($siswaId);
        if (!$siswa) {
            return redirect()->back()->with('error', 'Data siswa tidak ditemukan.');
        }

        // Tentukan tagihan mana yang akan dibayar
        $validBayar = [];
        $totalAlokasi = 0;

        if (!empty($konfirmasi['tagihan_id'])) {
            $tagihan = $this->tagihanModel->find($konfirmasi['tagihan_id']);
            if ($tagihan && $tagihan['siswa_id'] == $siswaId) {
                $sisa = (float)($tagihan['nominal_tagihan'] - $tagihan['nominal_dibayar']);
                $alokasi = min($nominalTransfer, $sisa);
                if ($alokasi > 0) {
                    $validBayar[] = [
                        'tagihan'         => $tagihan,
                        'nominal_alokasi' => $alokasi
                    ];
                    $totalAlokasi += $alokasi;
                }
            }
        }

        // Jika tidak ada tagihan spesifik atau masih ada sisa dana transfer, alokasikan ke tagihan tertunggak siswa secara kronologis
        if ($totalAlokasi < $nominalTransfer) {
            $sisaDana = $nominalTransfer - $totalAlokasi;
            $tagihanTertunggak = $this->tagihanModel
                ->where('siswa_id', $siswaId)
                ->whereIn('status', ['Belum Bayar', 'Mencicil'])
                ->orderBy('jatuh_tempo', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll();

            foreach ($tagihanTertunggak as $t) {
                if ($sisaDana <= 0) break;

                // Cek jika tagihan ini sudah dialokasikan di atas
                $already = false;
                foreach ($validBayar as $vb) {
                    if ($vb['tagihan']['id'] == $t['id']) {
                        $already = true;
                        break;
                    }
                }
                if ($already) continue;

                $sisaTagihan = (float)($t['nominal_tagihan'] - $t['nominal_dibayar']);
                if ($sisaTagihan > 0) {
                    $alokasi = min($sisaDana, $sisaTagihan);
                    $validBayar[] = [
                        'tagihan'         => $t,
                        'nominal_alokasi' => $alokasi
                    ];
                    $totalAlokasi += $alokasi;
                    $sisaDana     -= $alokasi;
                }
            }
        }

        // 1. Generate Nomor Kuitansi Resmi
        $prefix = app_setting('receipt_prefix', 'KW');
        $noKwitansi = $prefix . '-' . date('Ymd-His') . '-' . rand(100, 999);

        // 2. Simpan Transaksi Pembayaran Resmi
        $this->pembayaranModel->insert([
            'no_kwitansi'       => $noKwitansi,
            'siswa_id'          => $siswaId,
            'tanggal_bayar'     => $konfirmasi['tanggal_transfer'] . ' ' . date('H:i:s'),
            'total_bayar'       => $nominalTransfer,
            'metode_pembayaran' => 'Transfer ' . $konfirmasi['bank_tujuan'],
            'kasir_id'          => auth()->id() ?? 1,
            'keterangan'        => 'Verifikasi transfer ' . $konfirmasi['bank_tujuan'] . ' (Kode: ' . $konfirmasi['kode_konfirmasi'] . ')',
        ]);
        $pembayaranId = $this->pembayaranModel->insertID();

        // 3. Catat Alokasi Tagihan & Update Status Tagihan
        foreach ($validBayar as $vb) {
            $this->pembayaranDetailModel->insert([
                'pembayaran_id'   => $pembayaranId,
                'tagihan_id'      => $vb['tagihan']['id'],
                'nominal_alokasi' => $vb['nominal_alokasi']
            ]);

            $dibayarSekarang = (float)$vb['tagihan']['nominal_dibayar'] + $vb['nominal_alokasi'];
            $statusBaru = ($dibayarSekarang >= (float)$vb['tagihan']['nominal_tagihan']) ? 'Lunas' : 'Mencicil';

            $this->tagihanModel->update($vb['tagihan']['id'], [
                'nominal_dibayar' => $dibayarSekarang,
                'status'          => $statusBaru
            ]);
        }

        // 4. Update Status Konfirmasi Pembayaran
        $this->konfirmasiModel->update($id, [
            'status'        => 'verified',
            'verified_by'   => auth()->id() ?? 1,
            'verified_at'   => date('Y-m-d H:i:s'),
            'pembayaran_id' => $pembayaranId,
        ]);

        return redirect()->to(base_url('keuangan/konfirmasi-pembayaran'))->with('success', "Pembayaran transfer {$konfirmasi['kode_konfirmasi']} berhasil diverifikasi dan Kuitansi {$noKwitansi} telah terbit!");
    }

    /**
     * Tolak Konfirmasi Pembayaran dengan Alasan
     */
    public function tolak($id = null)
    {
        $konfirmasi = $this->konfirmasiModel->find($id);
        if (!$konfirmasi) {
            return redirect()->back()->with('error', 'Data konfirmasi pembayaran tidak ditemukan.');
        }

        $alasan = trim((string)$this->request->getPost('alasan_penolakan'));
        if (empty($alasan)) {
            $alasan = 'Bukti pembayaran tidak sesuai atau dana belum masuk mutasi rekening.';
        }

        $this->konfirmasiModel->update($id, [
            'status'           => 'rejected',
            'alasan_penolakan' => $alasan,
            'verified_by'      => auth()->id() ?? 1,
            'verified_at'      => date('Y-m-d H:i:s'),
        ]);

        return redirect()->to(base_url('keuangan/konfirmasi-pembayaran'))->with('success', "Konfirmasi pembayaran {$konfirmasi['kode_konfirmasi']} berhasil ditandai ditolak.");
    }

    /**
     * Input Manual Konfirmasi Pembayaran oleh Admin
     */
    public function storeAdmin()
    {
        $rules = [
            'siswa_id'         => 'required|numeric',
            'bank_tujuan'      => 'required|in_list[BCA,BRI,Mandiri]',
            'nama_pengirim'    => 'required|min_length[2]',
            'nominal'          => 'required',
            'tanggal_transfer' => 'required|valid_date[Y-m-d]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', $this->validator->getErrors()[0] ?? 'Data tidak valid.');
        }

        $bankTujuan = $this->request->getPost('bank_tujuan');
        $rekMap = [
            'BCA'     => ['rek' => '1681099081202601', 'an' => 'Rumah Sahabat Keluarga'],
            'BRI'     => ['rek' => '9991099081202601', 'an' => 'BRIVA RSK Apps'],
            'Mandiri' => ['rek' => '8888699081202601', 'an' => 'Rumah Sahabat Keluarga'],
        ];

        $nominal = (float)str_replace(['Rp', '.', ',', ' '], '', (string)$this->request->getPost('nominal'));
        if ($nominal <= 0) {
            return redirect()->back()->withInput()->with('error', 'Nominal transfer harus lebih besar dari 0.');
        }

        // Upload bukti jika ada
        $buktiFile = $this->request->getFile('bukti_transfer');
        $namaBukti = null;

        if ($buktiFile && $buktiFile->isValid() && !$buktiFile->hasMoved()) {
            $ext = strtolower($buktiFile->getClientExtension());
            if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'pdf'])) {
                $targetDir = FCPATH . 'uploads/bukti_transfer';
                if (!is_dir($targetDir)) {
                    mkdir($targetDir, 0755, true);
                }
                $namaBukti = $buktiFile->getRandomName();
                $buktiFile->move($targetDir, $namaBukti);
            }
        }

        $kodeKonfirmasi = 'CONF-' . date('Ymd') . '-' . rand(1000, 9999);

        $insertData = [
            'kode_konfirmasi'       => $kodeKonfirmasi,
            'siswa_id'              => (int)$this->request->getPost('siswa_id'),
            'tagihan_id'            => $this->request->getPost('tagihan_id') ? (int)$this->request->getPost('tagihan_id') : null,
            'bank_tujuan'           => $bankTujuan,
            'nomor_rekening_tujuan' => $rekMap[$bankTujuan]['rek'] ?? '1681099081202601',
            'nama_rekening_tujuan'  => $rekMap[$bankTujuan]['an'] ?? 'Rumah Sahabat Keluarga',
            'nama_pengirim'         => trim((string)$this->request->getPost('nama_pengirim')),
            'bank_pengirim'         => trim((string)$this->request->getPost('bank_pengirim')),
            'nominal'               => $nominal,
            'tanggal_transfer'      => $this->request->getPost('tanggal_transfer'),
            'bukti_transfer'        => $namaBukti,
            'catatan'               => trim((string)$this->request->getPost('catatan')),
            'status'                => 'pending',
            'submitted_by'          => 'admin',
        ];

        $this->konfirmasiModel->insert($insertData);
        $newId = $this->konfirmasiModel->insertID();

        // Jika admin memilih opsi "Langsung Verifikasi & Lunaskan"
        if ($this->request->getPost('langsung_verifikasi') == '1') {
            return $this->verifikasi($newId);
        }

        return redirect()->to(base_url('keuangan/konfirmasi-pembayaran'))->with('success', "Konfirmasi pembayaran {$kodeKonfirmasi} berhasil dicatat.");
    }

    /**
     * Hapus Data Konfirmasi
     */
    public function delete($id = null)
    {
        $konfirmasi = $this->konfirmasiModel->find($id);
        if (!$konfirmasi) {
            return redirect()->back()->with('error', 'Data konfirmasi pembayaran tidak ditemukan.');
        }

        if ($konfirmasi['status'] === 'verified') {
            return redirect()->back()->with('error', 'Pembayaran yang sudah diverifikasi tidak dapat dihapus. Silakan batalkan transaksi melalui Kasir/Riwayat Transaksi jika diperlukan.');
        }

        // Hapus file bukti transfer jika ada
        if ($konfirmasi['bukti_transfer'] && file_exists(FCPATH . 'uploads/bukti_transfer/' . $konfirmasi['bukti_transfer'])) {
            @unlink(FCPATH . 'uploads/bukti_transfer/' . $konfirmasi['bukti_transfer']);
        }

        $this->konfirmasiModel->delete($id);

        return redirect()->to(base_url('keuangan/konfirmasi-pembayaran'))->with('success', 'Data konfirmasi pembayaran berhasil dihapus.');
    }
}
