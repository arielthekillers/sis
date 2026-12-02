<?php

namespace Modules\WaliMurid\Controllers;

use App\Controllers\BaseController;
use Modules\CivitasAkademika\Models\OrangTuaSiswaModel;
use Modules\CivitasAkademika\Models\SiswaModel;
use Modules\CivitasAkademika\Models\PerkembanganSiswaModel;
use Modules\CivitasAkademika\Models\GuruStafModel;
use Modules\Akademik\Models\RombelModel;
use Modules\Akademik\Models\RombelSiswaModel;
use Modules\MasterData\Models\TahunAjaranModel;
use Modules\Keuangan\Models\TagihanModel;
use Modules\Keuangan\Models\PembayaranModel;
use Modules\Keuangan\Models\KonfirmasiPembayaranModel;

class WaliMurid extends BaseController
{
    protected $orangTuaModel;
    protected $siswaModel;
    protected $perkembanganModel;
    protected $guruStafModel;
    protected $rombelModel;
    protected $rombelSiswaModel;
    protected $tahunAjaranModel;
    protected $tagihanModel;
    protected $pembayaranModel;

    public function __construct()
    {
        $this->orangTuaModel     = new OrangTuaSiswaModel();
        $this->siswaModel        = new SiswaModel();
        $this->perkembanganModel = new PerkembanganSiswaModel();
        $this->guruStafModel     = new GuruStafModel();
        $this->rombelModel       = new RombelModel();
        $this->rombelSiswaModel  = new RombelSiswaModel();
        $this->tahunAjaranModel  = new TahunAjaranModel();
        $this->tagihanModel      = new TagihanModel();
        $this->pembayaranModel   = new PembayaranModel();
    }

    private function getActiveTahun()
    {
        $ta = $this->tahunAjaranModel->where('is_active', 1)->first();
        return $ta ? $ta['tahun'] : (date('Y') . '/' . (date('Y') + 1));
    }

    /**
     * Dapatkan daftar anak & data pendukung orang tua yang sedang login
     */
    private function getPreparedData()
    {
        $currentUser = auth()->user();
        if (!$currentUser) {
            return null;
        }

        $userId = $currentUser->id;
        $isSuperAdmin = $currentUser->inGroup('superadmin', 'direksi');

        if ($isSuperAdmin) {
            // Superadmin bisa mengintip dengan mengambil anak pertama jika belum ditautkan
            $anakList = $this->orangTuaModel->getAnakByUserId($userId);
            if (empty($anakList)) {
                $firstSiswa = $this->siswaModel->first();
                if ($firstSiswa) {
                    $anakList = [[
                        'user_id'        => $userId,
                        'siswa_id'       => $firstSiswa['id'],
                        'hubungan'       => 'Wali',
                        'nis'            => $firstSiswa['nis'],
                        'nisn'           => $firstSiswa['nisn'],
                        'nama_lengkap'   => $firstSiswa['nama_lengkap'],
                        'nama_panggilan' => $firstSiswa['nama_panggilan'],
                        'jenis_kelamin'  => $firstSiswa['jenis_kelamin'],
                        'foto'           => $firstSiswa['foto'],
                        'status_siswa'   => $firstSiswa['status_siswa'],
                        'program'        => $firstSiswa['program'] ?? 'Fullday',
                        'saldo_deposit'  => $firstSiswa['saldo_deposit'] ?? 0,
                    ]];
                }
            }
        } else {
            $anakList = $this->orangTuaModel->getAnakByUserId($userId);
        }

        if (empty($anakList)) {
            return null;
        }

        $tahunAktif = $this->getActiveTahun();

        // Cari informasi kelas saat ini & tagihan untuk setiap anak
        foreach ($anakList as &$anak) {
            $rombel = $this->rombelSiswaModel
                ->select('kelas.*')
                ->join('kelas', 'kelas.id = rombel_siswa.rombel_id')
                ->where('rombel_siswa.siswa_id', $anak['siswa_id'])
                ->where('kelas.tahun_ajaran', $tahunAktif)
                ->first();
            $anak['kelas'] = $rombel;

            // Hitung tunggakan anak ini
            $tunggakan = $this->tagihanModel
                ->selectSum('nominal_tagihan')
                ->selectSum('nominal_dibayar')
                ->where('siswa_id', $anak['siswa_id'])
                ->whereIn('status', ['Belum Bayar', 'Mencicil'])
                ->first();
            $anak['sisa_tagihan'] = ($tunggakan['nominal_tagihan'] ?? 0) - ($tunggakan['nominal_dibayar'] ?? 0);
        }

        // Tentukan anak yang sedang aktif dipilih (Child Switcher)
        $reqAnakId     = $this->request->getGet('anak_id');
        $sessionAnakId = session()->get('active_wali_anak_id');
        $activeAnakId  = $reqAnakId ? (int)$reqAnakId : ($sessionAnakId ? (int)$sessionAnakId : (int)$anakList[0]['siswa_id']);

        $activeAnak = null;
        foreach ($anakList as $a) {
            if ((int)$a['siswa_id'] === $activeAnakId) {
                $activeAnak = $a;
                break;
            }
        }
        if (!$activeAnak) {
            $activeAnak = $anakList[0];
            $activeAnakId = (int)$activeAnak['siswa_id'];
        }

        session()->set('active_wali_anak_id', $activeAnakId);

        // Ambil wali kelas dari anak yang aktif
        $waliKelasList = [];
        if (!empty($activeAnak['kelas']['wali_kelas'])) {
            $waliArr = json_decode($activeAnak['kelas']['wali_kelas'], true) ?: [];
            if (!empty($waliArr)) {
                $waliKelasList = $this->guruStafModel->whereIn('id', $waliArr)->findAll();
            }
        }

        // Cek apakah keluarga memiliki anak dengan Program Fullday
        $hasFulldayChild = false;
        foreach ($anakList as $a) {
            if (($a['program'] ?? 'Reguler') === 'Fullday') {
                $hasFulldayChild = true;
                break;
            }
        }
        if ($isSuperAdmin) {
            $hasFulldayChild = true;
        }

        // Total tagihan gabungan keluarga
        $totalTagihanKeluarga = 0;
        foreach ($anakList as $a) {
            $totalTagihanKeluarga += ($a['sisa_tagihan'] ?? 0);
        }

        $xenditService = new \App\Libraries\XenditService();
        $isXenditEnabled = $xenditService->isEnabled();

        return [
            'anakList'             => $anakList,
            'activeAnak'           => $activeAnak,
            'activeAnakId'         => $activeAnakId,
            'waliKelasList'        => $waliKelasList,
            'tahunAktif'           => $tahunAktif,
            'hasFulldayChild'      => $hasFulldayChild,
            'totalTagihanKeluarga' => $totalTagihanKeluarga,
            'currentUser'          => $currentUser,
            'isXenditEnabled'      => $isXenditEnabled,
        ];
    }

    /**
     * Dashboard Portal Wali Murid
     */
    public function index()
    {
        return $this->dashboard();
    }

    public function dashboard()
    {
        $prep = $this->getPreparedData();
        if (!$prep) {
            return view('Modules\WaliMurid\Views\unlinked', [
                'title'    => 'Portal Orang Tua',
                'unlinked' => true
            ]);
        }

        // Ambil 5 catatan perkembangan terbaru anak aktif
        $perkembangan = $this->perkembanganModel
            ->select('perkembangan_siswa.*, guru_staf.sapaan, guru_staf.nama_panggilan as guru_panggilan, guru_staf.nama_lengkap as guru_nama')
            ->join('guru_staf', 'guru_staf.id = perkembangan_siswa.guru_id', 'left')
            ->where('perkembangan_siswa.siswa_id', $prep['activeAnakId'])
            ->where('perkembangan_siswa.status', 'published')
            ->orderBy('perkembangan_siswa.tanggal', 'DESC')
            ->orderBy('perkembangan_siswa.id', 'DESC')
            ->limit(5)
            ->findAll();

        $totalCatatan = $this->perkembanganModel
            ->where('siswa_id', $prep['activeAnakId'])
            ->where('status', 'published')
            ->countAllResults();

        // Ambil tagihan berjalan anak aktif
        $tagihanAktif = $this->tagihanModel
            ->select('keu_tagihan.*, COALESCE(keu_tagihan.judul_tagihan, keu_jenis_pembayaran.nama_pembayaran) as nama_pos, keu_jenis_pembayaran.nama_pembayaran, keu_jenis_pembayaran.tipe_siklus as tipe')
            ->join('keu_jenis_pembayaran', 'keu_jenis_pembayaran.id = keu_tagihan.jenis_pembayaran_id', 'left')
            ->where('keu_tagihan.siswa_id', $prep['activeAnakId'])
            ->whereIn('keu_tagihan.status', ['Belum Bayar', 'Mencicil'])
            ->orderBy('keu_tagihan.id', 'DESC')
            ->limit(5)
            ->findAll();

        $data = array_merge($prep, [
            'title'        => 'Beranda Ananda - ' . $prep['activeAnak']['nama_lengkap'],
            'perkembangan' => $perkembangan,
            'totalCatatan' => $totalCatatan,
            'tagihanAktif' => $tagihanAktif,
            'unlinked'     => false
        ]);

        return view('Modules\WaliMurid\Views\dashboard', $data);
    }

    /**
     * Halaman Jurnal Perkembangan Ananda
     */
    public function perkembangan()
    {
        $prep = $this->getPreparedData();
        if (!$prep) {
            return view('Modules\WaliMurid\Views\unlinked', [
                'title'    => 'Perkembangan Ananda',
                'unlinked' => true
            ]);
        }

        $kategoriFilter = $this->request->getGet('kategori');

        $query = $this->perkembanganModel
            ->select('perkembangan_siswa.*, guru_staf.sapaan, guru_staf.nama_panggilan as guru_panggilan, guru_staf.nama_lengkap as guru_nama, kelas.nama_kelas')
            ->join('guru_staf', 'guru_staf.id = perkembangan_siswa.guru_id', 'left')
            ->join('kelas', 'kelas.id = perkembangan_siswa.kelas_id', 'left')
            ->where('perkembangan_siswa.siswa_id', $prep['activeAnakId'])
            ->where('perkembangan_siswa.status', 'published');

        if (!empty($kategoriFilter)) {
            $query->where('perkembangan_siswa.kategori', $kategoriFilter);
        }

        $jurnalList = $query
            ->orderBy('perkembangan_siswa.tanggal', 'DESC')
            ->orderBy('perkembangan_siswa.id', 'DESC')
            ->findAll();

        // Hitung total per kategori untuk filter pills
        $aspekList = [
            'Nilai Agama & Moral',
            'Fisik & Motorik',
            'Kognitif',
            'Bahasa',
            'Sosial & Emosional',
            'Seni & Kreativitas'
        ];

        $aspekCounts = [];
        foreach ($aspekList as $aspek) {
            $aspekCounts[$aspek] = $this->perkembanganModel
                ->where('siswa_id', $prep['activeAnakId'])
                ->where('status', 'published')
                ->where('kategori', $aspek)
                ->countAllResults();
        }

        $data = array_merge($prep, [
            'title'          => 'Perkembangan Ananda - ' . $prep['activeAnak']['nama_lengkap'],
            'jurnalList'     => $jurnalList,
            'kategoriFilter' => $kategoriFilter,
            'aspekList'      => $aspekList,
            'aspekCounts'    => $aspekCounts,
        ]);

        return view('Modules\WaliMurid\Views\perkembangan', $data);
    }

    /**
     * Halaman Rincian Keuangan & Tagihan Keluarga
     */
    public function keuangan()
    {
        $prep = $this->getPreparedData();
        if (!$prep) {
            return view('Modules\WaliMurid\Views\unlinked', [
                'title'    => 'Tagihan & SPP',
                'unlinked' => true
            ]);
        }

        $konfirmasiModel = new KonfirmasiPembayaranModel();
        $depositHistoryModel = new \Modules\Keuangan\Models\DepositHistoryModel();
        $anakList = $prep['anakList'];
        $totalTagihanKeluarga = 0;
        $totalDepositKeluarga = 0;
        $allUnpaidTagihan = [];

        foreach ($anakList as &$anak) {
            // Tagihan belum lunas
            $anak['tagihan'] = $this->tagihanModel
                ->select('keu_tagihan.*, COALESCE(keu_tagihan.judul_tagihan, keu_jenis_pembayaran.nama_pembayaran) as nama_pos, keu_jenis_pembayaran.nama_pembayaran, keu_jenis_pembayaran.tipe_siklus as tipe')
                ->join('keu_jenis_pembayaran', 'keu_jenis_pembayaran.id = keu_tagihan.jenis_pembayaran_id', 'left')
                ->where('keu_tagihan.siswa_id', $anak['siswa_id'])
                ->whereIn('keu_tagihan.status', ['Belum Bayar', 'Mencicil'])
                ->orderBy('keu_tagihan.id', 'DESC')
                ->findAll();

            // Riwayat bayar lunas (keu_pembayaran)
            $anak['riwayat_bayar'] = $this->pembayaranModel
                ->where('siswa_id', $anak['siswa_id'])
                ->orderBy('tanggal_bayar', 'DESC')
                ->limit(10)
                ->findAll();

            // Riwayat Konfirmasi Transfer yang pernah diajukan
            $anak['konfirmasi_list'] = $konfirmasiModel
                ->select('keu_konfirmasi_pembayaran.*, COALESCE(keu_tagihan.judul_tagihan, keu_jenis_pembayaran.nama_pembayaran) as nama_pos')
                ->join('keu_tagihan', 'keu_tagihan.id = keu_konfirmasi_pembayaran.tagihan_id', 'left')
                ->join('keu_jenis_pembayaran', 'keu_jenis_pembayaran.id = keu_tagihan.jenis_pembayaran_id', 'left')
                ->where('keu_konfirmasi_pembayaran.siswa_id', $anak['siswa_id'])
                ->orderBy('keu_konfirmasi_pembayaran.id', 'DESC')
                ->findAll();

            // Riwayat Mutasi Saldo Deposit
            $anak['deposit_history'] = $depositHistoryModel
                ->where('siswa_id', $anak['siswa_id'])
                ->orderBy('created_at', 'DESC')
                ->orderBy('id', 'DESC')
                ->limit(15)
                ->findAll();

            $anak['saldo_deposit'] = (float)($anak['saldo_deposit'] ?? 0);
            $totalDepositKeluarga += $anak['saldo_deposit'];

            $sisa = 0;
            foreach ($anak['tagihan'] as $t) {
                $sisaTagihan = ($t['nominal_tagihan'] - $t['nominal_dibayar']);
                $sisa += $sisaTagihan;
                $allUnpaidTagihan[] = [
                    'id'         => $t['id'],
                    'siswa_id'   => $anak['siswa_id'],
                    'nama_siswa' => $anak['nama_lengkap'],
                    'nama_pos'   => $t['nama_pos'],
                    'sisa'       => $sisaTagihan,
                    'label'      => $anak['nama_lengkap'] . ' - ' . $t['nama_pos'] . ' (Sisa: ' . rupiah($sisaTagihan) . ')'
                ];
            }
            $anak['sisa_tagihan'] = $sisa;
            $totalTagihanKeluarga += $sisa;
        }

        $bankAccounts = [
            [
                'bank'        => 'BCA',
                'nama_bank'   => 'Bank Central Asia (BCA)',
                'tipe'        => 'Transfer Bank',
                'nomor'       => '1681099081202601',
                'atas_nama'   => 'Rumah Sahabat Keluarga',
                'logo'        => base_url('web/img/Bank_BCA_logo.png'),
                'bg_gradient' => 'from-blue-600 to-indigo-800',
                'badge'       => 'Transfer Bank',
                'badge_class' => 'bg-blue-400/20 text-blue-100 border border-blue-300/30'
            ],
            [
                'bank'        => 'BRI',
                'nama_bank'   => 'Bank Rakyat Indonesia (BRI)',
                'tipe'        => 'BRIVA (Virtual Account)',
                'nomor'       => '9991099081202601',
                'atas_nama'   => 'BRIVA RSK Apps',
                'logo'        => base_url('web/img/Bank_BRI_logo.png'),
                'bg_gradient' => 'from-sky-700 to-blue-900',
                'badge'       => 'Virtual Account (BRIVA)',
                'badge_class' => 'bg-sky-400/20 text-sky-100 border border-sky-300/30'
            ],
            [
                'bank'        => 'Mandiri',
                'nama_bank'   => 'Bank Mandiri',
                'tipe'        => 'Transfer Bank',
                'nomor'       => '8888699081202601',
                'atas_nama'   => 'Rumah Sahabat Keluarga',
                'logo'        => base_url('web/img/Bank_Mandiri_logo.png'),
                'bg_gradient' => 'from-amber-600 to-blue-950',
                'badge'       => 'Transfer Bank',
                'badge_class' => 'bg-amber-400/20 text-amber-100 border border-amber-300/30'
            ]
        ];

        $data = array_merge($prep, [
            'title'                => 'Informasi Keuangan & Tagihan Sekolah',
            'anakList'             => $anakList,
            'totalTagihanKeluarga' => $totalTagihanKeluarga,
            'totalDepositKeluarga' => $totalDepositKeluarga,
            'allUnpaidTagihan'     => $allUnpaidTagihan,
            'bankAccounts'         => $bankAccounts,
        ]);

        return view('Modules\WaliMurid\Views\keuangan', $data);
    }

    /**
     * Submit Konfirmasi Pembayaran oleh Wali Murid
     */
    public function submitKonfirmasi()
    {
        $prep = $this->getPreparedData();
        if (!$prep) {
            return redirect()->to('wali-murid/dashboard');
        }

        $rules = [
            'siswa_id'         => 'required|numeric',
            'bank_tujuan'      => 'required|in_list[BCA,BRI,Mandiri]',
            'nominal'          => 'required',
            'tanggal_transfer' => 'required|valid_date',
            'nama_pengirim'    => 'required|min_length[3]',
            'bukti_transfer'   => 'uploaded[bukti_transfer]|is_image[bukti_transfer]|max_size[bukti_transfer,5120]',
        ];

        if (!$this->validate($rules)) {
            $errorMsg = $this->validator->getErrors();
            $firstError = reset($errorMsg) ?: 'Data konfirmasi pembayaran tidak valid.';
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => $firstError, 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->withInput()->with('error', $firstError);
        }

        $siswaId = (int)$this->request->getPost('siswa_id');
        $allowedSiswaIds = array_column($prep['anakList'], 'siswa_id');
        if (!in_array($siswaId, array_map('intval', $allowedSiswaIds), true)) {
            $msg = 'Anda tidak memiliki hak untuk mengonfirmasi pembayaran siswa ini.';
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => $msg, 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', $msg);
        }

        $bankTujuan = $this->request->getPost('bank_tujuan');
        $tagihanId  = $this->request->getPost('tagihan_id') ? (int)$this->request->getPost('tagihan_id') : null;
        $rawNominal = preg_replace('/[^0-9]/', '', (string)$this->request->getPost('nominal'));
        $nominal    = (float)$rawNominal;

        if ($nominal <= 0) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Nominal transfer harus lebih dari 0.', 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->withInput()->with('error', 'Nominal transfer harus lebih dari 0.');
        }

        // Mapping nomor dan nama rekening tujuan resmi
        $rekMap = [
            'BCA' => [
                'nomor' => '1681099081202601',
                'nama'  => 'Rumah Sahabat Keluarga'
            ],
            'BRI' => [
                'nomor' => '9991099081202601',
                'nama'  => 'BRIVA RSK Apps'
            ],
            'Mandiri' => [
                'nomor' => '8888699081202601',
                'nama'  => 'Rumah Sahabat Keluarga'
            ]
        ];

        $buktiFile = $this->request->getFile('bukti_transfer');
        $buktiName = null;
        if ($buktiFile && $buktiFile->isValid() && !$buktiFile->hasMoved()) {
            $buktiName = $buktiFile->getRandomName();
            $targetDir = FCPATH . 'uploads/bukti_transfer';
            if (!is_dir($targetDir)) {
                mkdir($targetDir, 0755, true);
            }
            $buktiFile->move($targetDir, $buktiName);
        }

        // Kode konfirmasi unik
        $kodeKonfirmasi = 'KNF-' . date('ymd') . '-' . strtoupper(substr(uniqid(), -4));

        $konfirmasiModel = new KonfirmasiPembayaranModel();
        $konfirmasiModel->insert([
            'kode_konfirmasi'       => $kodeKonfirmasi,
            'siswa_id'              => $siswaId,
            'tagihan_id'            => $tagihanId,
            'bank_tujuan'           => $bankTujuan,
            'nomor_rekening_tujuan' => $rekMap[$bankTujuan]['nomor'] ?? '',
            'nama_rekening_tujuan'  => $rekMap[$bankTujuan]['nama'] ?? '',
            'nama_pengirim'         => trim($this->request->getPost('nama_pengirim')),
            'bank_pengirim'         => trim($this->request->getPost('bank_pengirim') ?: ''),
            'nominal'               => $nominal,
            'tanggal_transfer'      => $this->request->getPost('tanggal_transfer'),
            'bukti_transfer'        => $buktiName,
            'catatan'               => trim($this->request->getPost('catatan') ?: ''),
            'status'                => 'pending',
            'submitted_by'          => auth()->id(),
        ]);

        $successMsg = 'Konfirmasi pembayaran (' . $kodeKonfirmasi . ') berhasil dikirim! Tim keuangan sekolah akan segera memeriksa dan memverifikasi dana Anda.';
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'status'    => 'success',
                'message'   => $successMsg,
                'kode'      => $kodeKonfirmasi,
                'csrf_hash' => csrf_hash(),
            ]);
        }

        return redirect()->to('wali-murid/keuangan')->with('success', $successMsg);
    }

    /**
     * Halaman CCTV Monitoring Room (Khusus Program Fullday)
     */
    public function cctv()
    {
        $prep = $this->getPreparedData();
        if (!$prep) {
            return view('Modules\WaliMurid\Views\unlinked', [
                'title'    => 'CCTV Online',
                'unlinked' => true
            ]);
        }

        $isFullday = ($prep['activeAnak']['program'] ?? 'Reguler') === 'Fullday' || $prep['hasFulldayChild'];

        // Ambil daftar kamera aktif dari database (dikelola oleh Admin di Master Data CCTV)
        $cctvModel = new \Modules\MasterData\Models\CctvModel();
        $dbCameras = $cctvModel->where('status', 'aktif')
            ->whereIn('target_program', ['Fullday', 'Semua'])
            ->orderBy('urutan', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll();

        $cameras = [];
        $namaKelas = $prep['activeAnak']['kelas']['nama_kelas'] ?? 'Kinder';

        foreach ($dbCameras as $cam) {
            $cameras[] = [
                'id'          => 'cam-' . $cam['id'],
                'code'        => $cam['kode_kamera'],
                'title'       => str_replace(['Kinder', 'Kelas'], [$namaKelas, 'Kelas ' . $namaKelas], $cam['nama_kamera']),
                'area'        => $cam['lokasi'] ?: 'Area Sekolah',
                'ip_public'   => $cam['ip_public'] ?: '103.148.12.34',
                'port'        => $cam['port'] ?: 554,
                'stream_url'  => $cam['stream_url'] ?: '',
                'tipe_stream' => $cam['tipe_stream'] ?: 'placeholder',
                'description' => $cam['keterangan'] ?: 'Pemantauan aktivitas dan kenyamanan ananda di area sekolah.',
                'status'      => 'Siaran Siap',
                'resolution'  => $cam['resolusi'] ?: '1080p FHD',
                'schedule'    => $cam['jadwal_operasional'] ?: '07.30 - 16.30 WIB',
            ];
        }

        $data = array_merge($prep, [
            'title'     => 'CCTV Live Streaming - Program Fullday',
            'isFullday' => $isFullday,
            'cameras'   => $cameras,
        ]);

        return view('Modules\WaliMurid\Views\cctv', $data);
    }

    /**
     * Halaman Profil & Pengaturan Akun Orang Tua
     */
    public function profil()
    {
        $prep = $this->getPreparedData();
        if (!$prep) {
            return view('Modules\WaliMurid\Views\unlinked', [
                'title'    => 'Profil & Akun',
                'unlinked' => true
            ]);
        }

        // Ambil data lengkap siswa termasuk alamat dan nomor HP ortu
        $detailAnakList = [];
        foreach ($prep['anakList'] as $a) {
            $siswaRow = $this->siswaModel->find($a['siswa_id']);
            if ($siswaRow) {
                $siswaRow['hubungan'] = $a['hubungan'];
                $siswaRow['kelas']    = $a['kelas'];
                $detailAnakList[]     = $siswaRow;
            }
        }

        $data = array_merge($prep, [
            'title'          => 'Profil & Pengaturan Akun Orang Tua',
            'detailAnakList' => $detailAnakList,
        ]);

        return view('Modules\WaliMurid\Views\profil', $data);
    }

    /**
     * Update Password Akun Orang Tua
     */
    public function updatePassword()
    {
        $currentUser = auth()->user();
        if (!$currentUser) {
            return redirect()->to('login');
        }

        $rules = [
            'password_sekarang'  => 'required',
            'password_baru'      => 'required|min_length[6]',
            'konfirmasi_password'=> 'required|matches[password_baru]',
        ];

        if (!$this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Form tidak valid: ' . ($this->validator->getErrors()[0] ?? ''));
        }

        $passwordSekarang = $this->request->getPost('password_sekarang');
        $passwordBaru     = $this->request->getPost('password_baru');

        // Validasi kecocokan password sekarang
        $credentials = [
            'email'    => $currentUser->email,
            'password' => $passwordSekarang,
        ];

        $valid = auth()->check($credentials);
        if (!$valid->isOK()) {
            return redirect()->back()->with('error', 'Password saat ini yang Anda masukkan salah.');
        }

        try {
            $usersProvider = auth()->getProvider();
            $currentUser->fill(['password' => $passwordBaru]);
            $usersProvider->save($currentUser);

            // Perbarui juga initial_password
            \Config\Database::connect()->table('users')->where('id', $currentUser->id)->update(['initial_password' => $passwordBaru]);

            return redirect()->back()->with('success', 'Password akun berhasil diubah! Gunakan password baru untuk login berikutnya.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui password: ' . $e->getMessage());
        }
    }

    /**
     * Proses Pembuatan Invoice & Checkout Pembayaran Online Xendit
     */
    public function bayarXendit()
    {
        $prep = $this->getPreparedData();
        if (!$prep) {
            return redirect()->to('wali-murid/dashboard');
        }

        $tagihanId = (int) $this->request->getPost('tagihan_id');
        if (!$tagihanId) {
            return redirect()->back()->with('error', 'Tagihan tidak ditemukan.');
        }

        // Ambil data tagihan
        $tagihan = $this->tagihanModel
            ->select('keu_tagihan.*, COALESCE(keu_tagihan.judul_tagihan, keu_jenis_pembayaran.nama_pembayaran) as nama_pos')
            ->join('keu_jenis_pembayaran', 'keu_jenis_pembayaran.id = keu_tagihan.jenis_pembayaran_id', 'left')
            ->find($tagihanId);

        if (!$tagihan) {
            return redirect()->back()->with('error', 'Data tagihan tidak ditemukan di sistem.');
        }

        // Verifikasi kepemilikan tagihan terhadap anak-anak dari user yang sedang login
        $allowedSiswaIds = array_column($prep['anakList'], 'siswa_id');
        if (!in_array((int)$tagihan['siswa_id'], array_map('intval', $allowedSiswaIds), true)) {
            return redirect()->back()->with('error', 'Anda tidak memiliki hak untuk membayar tagihan ini.');
        }

        $sisa = (float)$tagihan['nominal_tagihan'] - (float)$tagihan['nominal_dibayar'];
        if ($sisa <= 0) {
            return redirect()->back()->with('info', 'Tagihan ini sudah lunas.');
        }

        $xenditService = new \App\Libraries\XenditService();
        if (!$xenditService->isEnabled()) {
            return redirect()->back()->with('error', 'Pembayaran online melalui Xendit saat ini sedang tidak aktif. Silakan hubungi tata usaha atau bayar via transfer rekening sekolah.');
        }

        $siswa = $this->siswaModel->find($tagihan['siswa_id']);
        $currentUser = auth()->user();
        $parentEmail = $currentUser->email ?: ('wali.' . ($siswa['nis'] ?: $siswa['id']) . '@sekolah.id');

        $xenditTrxModel = new \Modules\Keuangan\Models\XenditTransaksiModel();

        // Cek apakah sudah ada transaksi PENDING yang belum expired untuk tagihan ini
        $existingTrx = $xenditTrxModel
            ->where('tagihan_id', $tagihanId)
            ->where('status', 'PENDING')
            ->orderBy('id', 'DESC')
            ->first();

        if ($existingTrx && !empty($existingTrx['checkout_url'])) {
            // Periksa langsung ke Xendit apakah invoice masih aktif
            $xenditInvoice = $xenditService->getInvoice($existingTrx['invoice_id']);
            if ($xenditInvoice && $xenditInvoice['status'] === 'PENDING') {
                return redirect()->to($existingTrx['checkout_url']);
            }
        }

        $externalId = 'INV-SIS-' . $tagihanId . '-' . time();
        $posName    = $tagihan['nama_pos'] ?: 'Tagihan Sekolah';

        $invoiceParams = [
            'external_id'          => $externalId,
            'amount'               => $sisa,
            'description'          => 'Pembayaran ' . $posName . ' - Ananda ' . $siswa['nama_lengkap'],
            'payer_email'          => $parentEmail,
            'customer'             => [
                'given_names'   => $siswa['nama_ayah'] ?: ($siswa['nama_ibu'] ?: $currentUser->username),
                'email'         => $parentEmail,
                'mobile_number' => $siswa['no_hp_ortu'] ?: null,
            ],
            'items'                => [
                [
                    'name'     => $posName,
                    'quantity' => 1,
                    'price'    => (float) $sisa,
                    'category' => 'Biaya Pendidikan',
                ]
            ],
            'success_redirect_url' => base_url('wali-murid/pembayaran-sukses?external_id=' . $externalId),
            'failure_redirect_url' => base_url('wali-murid/pembayaran-batal?external_id=' . $externalId),
        ];

        $res = $xenditService->createInvoice($invoiceParams);

        if ($res['status'] === 'success') {
            $xenditTrxModel->insert([
                'invoice_id'      => $res['invoice_id'],
                'external_id'     => $externalId,
                'siswa_id'        => $siswa['id'],
                'tagihan_id'      => $tagihan['id'],
                'user_id'         => $currentUser->id,
                'amount'          => $sisa,
                'status'          => 'PENDING',
                'checkout_url'    => $res['invoice_url'],
            ]);

            return redirect()->to($res['invoice_url']);
        }

        return redirect()->back()->with('error', 'Gagal memproses pembayaran Xendit: ' . $res['message']);
    }

    /**
     * Halaman Konfirmasi Pembayaran Sukses (Return URL Xendit)
     */
    public function pembayaranSukses()
    {
        $prep = $this->getPreparedData();
        if (!$prep) {
            return redirect()->to('wali-murid/dashboard');
        }

        $externalId = $this->request->getGet('external_id');
        $xenditTrxModel = new \Modules\Keuangan\Models\XenditTransaksiModel();
        $trx = $externalId ? $xenditTrxModel->getByExternalId($externalId) : null;

        $tagihan = null;
        $siswa   = null;
        if ($trx) {
            $tagihan = $this->tagihanModel
                ->select('keu_tagihan.*, COALESCE(keu_tagihan.judul_tagihan, keu_jenis_pembayaran.nama_pembayaran) as nama_pos')
                ->join('keu_jenis_pembayaran', 'keu_jenis_pembayaran.id = keu_tagihan.jenis_pembayaran_id', 'left')
                ->find($trx['tagihan_id']);
            $siswa   = $this->siswaModel->find($trx['siswa_id']);
        }

        $data = array_merge($prep, [
            'title'   => 'Konfirmasi Pembayaran Online',
            'trx'     => $trx,
            'tagihan' => $tagihan,
            'siswa'   => $siswa,
        ]);

        return view('Modules\WaliMurid\Views\pembayaran_sukses', $data);
    }

    /**
     * Halaman Pembayaran Batal
     */
    public function pembayaranBatal()
    {
        return redirect()->to(base_url('wali-murid/keuangan'))->with('info', 'Pembayaran online dibatalkan atau belum diselesaikan.');
    }
}
