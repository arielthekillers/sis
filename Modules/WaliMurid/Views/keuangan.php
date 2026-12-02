<?= $this->extend('layout/main') ?>

<?= $this->section('breadcrumb') ?>
<li><i class="ph ph-caret-right text-xs text-gray-400"></i></li>
<li><a href="<?= base_url('wali-murid/dashboard') ?>" class="hover:text-blue-600 dark:hover:text-blue-400 transition-colors">Portal Orang Tua</a></li>
<li><i class="ph ph-caret-right text-xs text-gray-400"></i></li>
<li><span class="text-gray-900 dark:text-slate-200 font-medium">Informasi Keuangan</span></li>
<?= $this->endSection() ?>

<?= $this->section('page_title') ?>
Informasi Keuangan & Pembayaran
<?= $this->endSection() ?>

<?= $this->section('page_subtitle') ?>
Nomor Virtual Account resmi, konfirmasi pembayaran mandiri, dan riwayat kuitansi sekolah.
<?= $this->endSection() ?>

<?= $this->section('page_actions') ?>
<div class="flex items-center gap-2">
    <button @click="$dispatch('open-modal-konfirmasi', { siswaId: '<?= $anakList[0]['siswa_id'] ?? '' ?>', tagihanId: '', nominal: '' })" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-sm font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-500/25 transition-all hover:scale-[1.02] active:scale-[0.98]">
        <i class="ph ph-receipt text-base"></i>
        <span>Konfirmasi Pembayaran</span>
    </button>
</div>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div x-data="{ 
    activeTab: '<?= count($anakList) > 1 ? 'keluarga' : 'anak_' . ($anakList[0]['siswa_id'] ?? '') ?>',
    copiedBank: null,
    copyToClipboard(text, bank) {
        navigator.clipboard.writeText(text).then(() => {
            this.copiedBank = bank;
            setTimeout(() => { this.copiedBank = null; }, 2500);
        });
    },
    // Modal Konfirmasi Transfer State
    modalKonfirmasi: false,
    formSiswaId: '<?= $anakList[0]['siswa_id'] ?? '' ?>',
    formTagihanId: '',
    formBankTujuan: 'BCA',
    formNominal: '',
    formTanggal: '<?= date('Y-m-d') ?>',
    formNamaPengirim: '',
    formBankPengirim: '',
    formCatatan: '',
    previewBukti: null,
    isSubmitting: false,
    uploadProgress: 0,
    submitOrtuForm(e) {
        e.preventDefault();
        const form = e.target;
        const formData = new FormData(form);
        this.isSubmitting = true;
        this.uploadProgress = 0;

        const xhr = new XMLHttpRequest();
        xhr.open('POST', form.action, true);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

        xhr.upload.onprogress = (evt) => {
            if (evt.lengthComputable) {
                this.uploadProgress = Math.round((evt.loaded / evt.total) * 100);
            }
        };

        xhr.onload = () => {
            this.isSubmitting = false;
            let res = null;
            try { res = JSON.parse(xhr.responseText); } catch (err) { res = null; }

            if (res && res.csrf_hash) {
                const csrfInput = form.querySelector('input[name=<?= csrf_token() ?>]');
                if (csrfInput) csrfInput.value = res.csrf_hash;
            }

            if (xhr.status >= 200 && xhr.status < 300 && res && res.status === 'success') {
                this.modalKonfirmasi = false;
                this.uploadProgress = 0;
                this.previewBukti = null;
                form.reset();

                Swal.fire({
                    icon: 'success',
                    title: 'Konfirmasi Terkirim!',
                    text: res.message,
                    timer: 2000,
                    showConfirmButton: false
                }).then(() => {
                    window.location.reload();
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Gagal Mengirim',
                    text: (res && res.message) ? res.message : 'Terjadi kesalahan saat mengirim konfirmasi.'
                });
            }
        };

        xhr.onerror = () => {
            this.isSubmitting = false;
            Swal.fire({
                icon: 'error',
                title: 'Koneksi Gagal',
                text: 'Gagal terhubung ke server. Silakan coba lagi.'
            });
        };

        xhr.send(formData);
    },
    // Preview Bukti Modal
    previewModalOpen: false,
    previewImageUrl: '',
    previewImageTitle: '',
    openPreview(url, title) {
        this.previewImageUrl = url;
        this.previewImageTitle = title;
        this.previewModalOpen = true;
    },
    init() {
        window.addEventListener('open-modal-konfirmasi', (e) => {
            if (e.detail) {
                if (e.detail.siswaId) this.formSiswaId = e.detail.siswaId;
                if (e.detail.tagihanId !== undefined) this.formTagihanId = e.detail.tagihanId;
                if (e.detail.nominal !== undefined) this.formNominal = e.detail.nominal;
            }
            this.modalKonfirmasi = true;
        });
    }
}" class="space-y-6">

    <!-- REKENING & VIRTUAL ACCOUNT RESMI SEKOLAH -->
    <div>
        <div class="flex items-center justify-between mb-3">
            <div>
                <h3 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="ph ph-bank text-blue-600 dark:text-blue-400 text-lg"></i>
                    Rekening & Virtual Account Pembayaran Resmi
                </h3>
                <p class="text-xs text-gray-500 dark:text-slate-400">Silakan lakukan transfer ke salah satu rekening atau nomor Virtual Account (VA) di bawah ini:</p>
            </div>
            <?php 
                $noWaKonfirmasi = app_setting('wa_payment_confirmation', app_setting('wa_center_number', '08123456789'));
                $pesanWa = urlencode("Halo Admin Keuangan Sekolah, saya ingin konfirmasi pembayaran tagihan ananda. Terima kasih.");
            ?>
            <a href="https://wa.me/<?= preg_replace('/[^0-9]/', '', $noWaKonfirmasi) ?>?text=<?= $pesanWa ?>" target="_blank" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold text-emerald-700 bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/40 dark:text-emerald-300 dark:hover:bg-emerald-900/50 transition-colors border border-emerald-200 dark:border-emerald-800">
                <i class="ph ph-whatsapp-logo text-base text-emerald-600 dark:text-emerald-400"></i>
                <span>Bantuan Admin WA</span>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <?php foreach($bankAccounts as $bank): ?>
                <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br <?= $bank['bg_gradient'] ?> p-5 text-white shadow-md flex flex-col justify-between group transition-all duration-300 hover:shadow-xl hover:-translate-y-0.5">
                    <!-- Subtle background decoration -->
                    <div class="absolute -right-8 -bottom-8 w-32 h-32 rounded-full bg-white/5 pointer-events-none blur-xl group-hover:scale-125 transition-transform"></div>

                    <!-- Header Kartu -->
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="bg-white rounded-xl p-2.5 shadow-md flex items-center justify-center w-28 h-12">
                            <img src="<?= $bank['logo'] ?>" alt="Logo <?= esc($bank['bank']) ?>" class="max-h-8 max-w-full object-contain">
                        </div>
                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[10px] font-bold <?= $bank['badge_class'] ?>">
                            <?= esc($bank['tipe']) ?>
                        </span>
                    </div>

                    <!-- Info Nomor & Atas Nama -->
                    <div class="space-y-1 mb-4">
                        <span class="text-[11px] text-white/70 font-medium block">
                            <?= ($bank['bank'] === 'BRI') ? 'Nomor BRIVA' : 'Nomor Rekening' ?>
                        </span>
                        <div class="flex items-center justify-between gap-2 bg-black/20 backdrop-blur-sm rounded-xl px-3 py-2 border border-white/10">
                            <span class="font-mono text-lg font-black tracking-wider text-white select-all">
                                <?= esc($bank['nomor']) ?>
                            </span>
                            <button 
                                type="button"
                                @click="copyToClipboard('<?= $bank['nomor'] ?>', '<?= $bank['bank'] ?>')" 
                                class="p-1.5 rounded-lg bg-white/15 hover:bg-white/25 active:scale-95 transition-all text-white flex items-center gap-1 text-xs font-semibold"
                                title="Salin nomor"
                            >
                                <template x-if="copiedBank === '<?= $bank['bank'] ?>'">
                                    <span class="text-[10px] font-bold text-emerald-300 flex items-center gap-1">
                                        <i class="ph ph-check-bold"></i> Tersalin!
                                    </span>
                                </template>
                                <template x-if="copiedBank !== '<?= $bank['bank'] ?>'">
                                    <i class="ph ph-copy text-sm"></i>
                                </template>
                            </button>
                        </div>
                        <div class="text-[11px] text-white/80 pt-1 flex items-center gap-1.5">
                            <i class="ph ph-user text-xs opacity-75"></i>
                            <span class="truncate">a.n. <strong><?= esc($bank['atas_nama']) ?></strong></span>
                        </div>
                    </div>

                    <!-- Footer Tombol Aksi -->
                    <div class="pt-2 border-t border-white/10 flex items-center justify-between">
                        <span class="text-[10px] text-white/60">Bank <?= esc($bank['bank']) ?></span>
                        <button 
                            type="button"
                            @click="$dispatch('open-modal-konfirmasi', { formBankTujuan: '<?= $bank['bank'] ?>' }); formBankTujuan = '<?= $bank['bank'] ?>'"
                            class="inline-flex items-center gap-1 text-[11px] font-bold bg-white text-gray-900 hover:bg-gray-100 px-3 py-1.5 rounded-lg shadow transition-all active:scale-95"
                        >
                            <span>Konfirmasi Bayar</span>
                            <i class="ph ph-arrow-right"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- TAB PILIHAN (KELUARGA vs PER ANAK) -->
    <div class="flex space-x-2 border-b border-gray-200 dark:border-slate-700 pb-2 overflow-x-auto">
        <?php if(count($anakList) > 1): ?>
            <button 
                @click="activeTab = 'keluarga'" 
                :class="activeTab === 'keluarga' ? 'bg-blue-600 text-white shadow-md shadow-blue-500/20' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700'"
                class="px-4 py-2 rounded-xl text-xs md:text-sm font-bold transition-all flex items-center gap-2 whitespace-nowrap"
            >
                <i class="ph ph-users-three"></i> Ringkasan Total Tagihan (<?= count($anakList) ?> Anak)
            </button>
        <?php endif; ?>

        <?php foreach($anakList as $a): ?>
            <button 
                @click="activeTab = 'anak_<?= $a['siswa_id'] ?>'" 
                :class="activeTab === 'anak_<?= $a['siswa_id'] ?>' ? 'bg-blue-600 text-white shadow-md shadow-blue-500/20' : 'bg-gray-100 dark:bg-slate-800 text-gray-600 dark:text-slate-300 hover:bg-gray-200 dark:hover:bg-slate-700'"
                class="px-4 py-2 rounded-xl text-xs md:text-sm font-bold transition-all flex items-center gap-2 whitespace-nowrap"
            >
                <i class="ph ph-student"></i> <?= esc($a['nama_panggilan'] ?: $a['nama_lengkap']) ?> (<?= esc($a['kelas']['nama_kelas'] ?? '-') ?>)
            </button>
        <?php endforeach; ?>
    </div>

    <!-- KONTEN TAB: RINGKASAN KELUARGA (GABUNGAN) -->
    <?php if(count($anakList) > 1): ?>
        <div x-show="activeTab === 'keluarga'" x-cloak class="space-y-6">
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 p-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-6 border-b border-gray-100 dark:border-slate-700/60">
                    <div>
                        <h4 class="text-lg font-bold text-gray-900 dark:text-white">Total Kewajiban Tagihan Seluruh Ananda</h4>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Akumulasi seluruh pos tagihan yang belum lunas untuk putra-putri Anda.</p>
                    </div>
                    <div class="flex items-center gap-6 text-right">
                        <?php if(($totalDepositKeluarga ?? 0) > 0): ?>
                            <div>
                                <span class="text-xs text-gray-400 block mb-0.5">Total Saldo Deposit:</span>
                                <span class="text-xl font-black text-teal-600 dark:text-teal-400"><?= rupiah($totalDepositKeluarga) ?></span>
                            </div>
                        <?php endif; ?>
                        <div>
                            <span class="text-xs text-gray-400 block mb-0.5">Total Tagihan:</span>
                            <span class="text-2xl font-black text-blue-600 dark:text-blue-400"><?= rupiah($totalTagihanKeluarga) ?></span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-6">
                    <?php foreach($anakList as $a): ?>
                        <div class="bg-gray-50 dark:bg-slate-700/50 rounded-xl p-5 border border-gray-100 dark:border-slate-700 flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <h5 class="font-bold text-gray-900 dark:text-white text-base">
                                        <?= esc($a['nama_lengkap']) ?>
                                    </h5>
                                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full <?= ($a['sisa_tagihan'] <= 0) ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/30 dark:text-emerald-400' : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400' ?>">
                                        <?= ($a['sisa_tagihan'] <= 0) ? 'Lunas' : rupiah($a['sisa_tagihan']) ?>
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-slate-400 mb-3">
                                    Kelas: <strong><?= esc($a['kelas']['nama_kelas'] ?? '-') ?></strong> &bull; Sisa <?= count($a['tagihan']) ?> tagihan berjalan
                                    <?php if(($a['saldo_deposit'] ?? 0) > 0): ?>
                                        &bull; Deposit: <strong class="text-teal-600 dark:text-teal-400"><?= rupiah($a['saldo_deposit']) ?></strong>
                                    <?php endif; ?>
                                </p>
                            </div>
                            <div class="flex items-center gap-3 pt-3 border-t border-gray-200 dark:border-slate-600/60">
                                <button @click="activeTab = 'anak_<?= $a['siswa_id'] ?>'" class="text-xs font-bold text-blue-600 dark:text-blue-400 hover:underline flex items-center gap-1">
                                    <span>Lihat Rincian & Riwayat</span>
                                    <i class="ph ph-arrow-right"></i>
                                </button>
                                <?php if($a['sisa_tagihan'] > 0): ?>
                                    <button 
                                        @click="$dispatch('open-modal-konfirmasi', { siswaId: '<?= $a['siswa_id'] ?>' })"
                                        class="ml-auto inline-flex items-center gap-1 px-3 py-1 rounded-lg text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white transition-all shadow-sm"
                                    >
                                        <i class="ph ph-paper-plane-tilt"></i>
                                        <span>Konfirmasi</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- KONTEN TAB: PER ANAK -->
    <?php foreach($anakList as $a): ?>
        <div x-show="activeTab === 'anak_<?= $a['siswa_id'] ?>'" x-cloak class="space-y-6">

            <!-- 1. DAFTAR TAGIHAN BELUM LUNAS -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 p-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-4">
                    <div>
                        <h4 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="ph ph-receipt text-amber-500 text-lg"></i>
                            Tagihan Berjalan: <?= esc($a['nama_lengkap']) ?>
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Daftar kewajiban SPP atau administrasi yang belum dibayar atau masih dicicil.</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-xs font-bold px-3 py-1 rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400 border border-teal-200 dark:border-teal-800 inline-flex items-center gap-1.5">
                            <i class="ph ph-piggy-bank"></i> Saldo Deposit: <?= rupiah($a['saldo_deposit'] ?? 0) ?>
                        </span>
                        <span class="text-xs font-bold px-3 py-1 rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                            Sisa Tagihan: <?= rupiah($a['sisa_tagihan']) ?>
                        </span>
                    </div>
                </div>

                <?php if(empty($a['tagihan'])): ?>
                    <div class="py-8 text-center bg-gray-50 dark:bg-slate-700/30 rounded-xl p-4">
                        <i class="ph ph-check-circle text-3xl text-emerald-500 mx-auto mb-1"></i>
                        <p class="text-xs font-bold text-gray-700 dark:text-slate-300">Alhamdulillah! Tidak ada tagihan tertunggak untuk ananda.</p>
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="text-gray-400 dark:text-slate-500 border-b border-gray-100 dark:border-slate-700">
                                <tr>
                                    <th class="pb-3 font-semibold">Nama Pos Tagihan</th>
                                    <th class="pb-3 font-semibold">Jatuh Tempo</th>
                                    <th class="pb-3 font-semibold text-right">Nominal</th>
                                    <th class="pb-3 font-semibold text-right">Dibayar</th>
                                    <th class="pb-3 font-semibold text-right">Sisa Tagihan</th>
                                    <th class="pb-3 font-semibold text-center">Status</th>
                                    <th class="pb-3 font-semibold text-center">Aksi Bayar</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 font-medium">
                                <?php foreach($a['tagihan'] as $t): ?>
                                    <?php $sisaRow = $t['nominal_tagihan'] - $t['nominal_dibayar']; ?>
                                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/30 transition-colors">
                                        <td class="py-3 font-bold text-gray-900 dark:text-white"><?= esc($t['nama_pos']) ?></td>
                                        <td class="py-3 text-gray-500 dark:text-slate-400"><?= tanggal_indo($t['jatuh_tempo']) ?></td>
                                        <td class="py-3 text-right text-gray-700 dark:text-slate-300"><?= rupiah($t['nominal_tagihan']) ?></td>
                                        <td class="py-3 text-right text-emerald-600 dark:text-emerald-400"><?= rupiah($t['nominal_dibayar']) ?></td>
                                        <td class="py-3 text-right font-bold text-rose-600 dark:text-rose-400"><?= rupiah($sisaRow) ?></td>
                                        <td class="py-3 text-center">
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold <?= $t['status'] === 'Mencicil' ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' : 'bg-rose-100 text-rose-700 dark:bg-rose-900/40 dark:text-rose-300' ?>">
                                                <?= esc($t['status']) ?>
                                            </span>
                                        </td>
                                        <td class="py-3 text-center">
                                            <button 
                                                type="button"
                                                @click="$dispatch('open-modal-konfirmasi', { siswaId: '<?= $a['siswa_id'] ?>', tagihanId: '<?= $t['id'] ?>', nominal: '<?= $sisaRow ?>' })"
                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-xs shadow-md shadow-blue-500/20 transition-all hover:scale-105 whitespace-nowrap active:scale-95"
                                            >
                                                <i class="ph ph-receipt"></i>
                                                <span>Konfirmasi Bayar</span>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 2. RIWAYAT KONFIRMASI TRANSFER DIAJUKAN -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h4 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="ph ph-clock-counter-clockwise text-blue-600 dark:text-blue-400 text-lg"></i>
                            Riwayat Konfirmasi Transfer Anda
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Status verifikasi mutasi transfer bank oleh tim keuangan sekolah.</p>
                    </div>
                </div>

                <?php if(empty($a['konfirmasi_list'])): ?>
                    <div class="py-6 text-center text-xs text-gray-400 dark:text-slate-500">
                        Belum ada konfirmasi transfer yang diajukan untuk ananda.
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="text-gray-400 dark:text-slate-500 border-b border-gray-100 dark:border-slate-700">
                                <tr>
                                    <th class="pb-3 font-semibold">Kode & Tanggal</th>
                                    <th class="pb-3 font-semibold">Pos Tagihan</th>
                                    <th class="pb-3 font-semibold">Bank Tujuan</th>
                                    <th class="pb-3 font-semibold">Pengirim</th>
                                    <th class="pb-3 font-semibold text-right">Nominal</th>
                                    <th class="pb-3 font-semibold text-center">Bukti</th>
                                    <th class="pb-3 font-semibold text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 font-medium">
                                <?php foreach($a['konfirmasi_list'] as $knf): ?>
                                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/30 transition-colors">
                                        <td class="py-3">
                                            <span class="font-mono font-bold text-gray-900 dark:text-white block"><?= esc($knf['kode_konfirmasi']) ?></span>
                                            <span class="text-[11px] text-gray-400"><?= tanggal_indo($knf['tanggal_transfer']) ?></span>
                                        </td>
                                        <td class="py-3 text-gray-700 dark:text-slate-300">
                                            <?= esc($knf['nama_pos'] ?: 'Semua Tagihan Berjalan') ?>
                                        </td>
                                        <td class="py-3">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold text-gray-900 dark:text-white"><?= esc($knf['bank_tujuan']) ?></span>
                                                <span class="text-[10px] text-gray-400">(<?= esc($knf['nomor_rekening_tujuan']) ?>)</span>
                                            </div>
                                        </td>
                                        <td class="py-3 text-gray-600 dark:text-slate-300">
                                            <span class="font-semibold block"><?= esc($knf['nama_pengirim']) ?></span>
                                            <?php if($knf['bank_pengirim']): ?>
                                                <span class="text-[10px] text-gray-400">Bank <?= esc($knf['bank_pengirim']) ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-right font-bold text-blue-600 dark:text-blue-400">
                                            <?= rupiah($knf['nominal']) ?>
                                        </td>
                                        <td class="py-3 text-center">
                                            <?php if($knf['bukti_transfer']): ?>
                                                <button 
                                                    type="button" 
                                                    @click="openPreview('<?= base_url('uploads/bukti_transfer/' . $knf['bukti_transfer']) ?>', 'Bukti Transfer <?= esc($knf['kode_konfirmasi']) ?>')"
                                                    class="inline-flex items-center gap-1 text-[11px] text-blue-600 dark:text-blue-400 hover:underline font-semibold"
                                                >
                                                    <i class="ph ph-image text-sm"></i>
                                                    <span>Lihat</span>
                                                </button>
                                            <?php else: ?>
                                                <span class="text-gray-400">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-center">
                                            <?php if($knf['status'] === 'verified'): ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">
                                                    <i class="ph ph-check-circle-bold"></i> Diverifikasi
                                                </span>
                                            <?php elseif($knf['status'] === 'rejected'): ?>
                                                <div>
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 dark:bg-rose-950/40 dark:text-rose-300">
                                                        <i class="ph ph-x-circle-bold"></i> Ditolak
                                                    </span>
                                                    <?php if($knf['alasan_penolakan']): ?>
                                                        <span class="block text-[10px] text-rose-500 mt-0.5" title="<?= esc($knf['alasan_penolakan']) ?>">
                                                            <?= character_limiter(esc($knf['alasan_penolakan']), 25) ?>
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 dark:bg-amber-950/40 dark:text-amber-300 animate-pulse">
                                                    <i class="ph ph-clock-bold"></i> Menunggu Verifikasi
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 3. RIWAYAT PEMBAYARAN RESMI BERHASIL (KUITANSI RESMI) -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h4 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="ph ph-check-circle text-emerald-600 text-lg"></i>
                            Kuitansi Resmi Sekolah (Sudah Masuk Pembukuan)
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Transaksi sah dan tercatat resmi di buku kas keuangan sekolah.</p>
                    </div>
                </div>

                <?php if(empty($a['riwayat_bayar'])): ?>
                    <div class="py-6 text-center text-xs text-gray-400 dark:text-slate-500">
                        Belum ada kuitansi pembayaran resmi yang tercatat.
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="text-gray-400 dark:text-slate-500 border-b border-gray-100 dark:border-slate-700">
                                <tr>
                                    <th class="pb-3 font-semibold">No. Kuitansi</th>
                                    <th class="pb-3 font-semibold">Tanggal Bayar</th>
                                    <th class="pb-3 font-semibold">Metode</th>
                                    <th class="pb-3 font-semibold text-right">Total Bayar</th>
                                    <th class="pb-3 font-semibold text-center">Slip / Kuitansi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 font-medium">
                                <?php foreach($a['riwayat_bayar'] as $rb): ?>
                                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/30 transition-colors">
                                        <td class="py-3 font-mono font-bold text-gray-900 dark:text-white"><?= esc($rb['no_kwitansi'] ?? $rb['nomor_transaksi'] ?? ('KW-' . $rb['id'])) ?></td>
                                        <td class="py-3 text-gray-500 dark:text-slate-400"><?= tanggal_indo($rb['tanggal_bayar'], true) ?></td>
                                        <td class="py-3 text-gray-700 dark:text-slate-300">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300">
                                                <?= esc($rb['metode_pembayaran'] ?? 'Transfer') ?>
                                            </span>
                                        </td>
                                        <td class="py-3 text-right font-bold text-emerald-600 dark:text-emerald-400"><?= rupiah($rb['total_bayar']) ?></td>
                                        <td class="py-3 text-center">
                                            <a href="<?= base_url('keuangan/kasir/cetak/' . $rb['id']) ?>" target="_blank" class="inline-flex items-center gap-1 text-blue-600 dark:text-blue-400 hover:underline font-bold text-[11px]">
                                                <i class="ph ph-printer"></i> Unduh Slip
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- 4. RIWAYAT MUTASI SALDO DEPOSIT -->
            <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 p-6">
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2 mb-4">
                    <div>
                        <h4 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            <i class="ph ph-piggy-bank text-teal-600 dark:text-teal-400 text-lg"></i>
                            Riwayat Saldo Deposit Ananda
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-slate-400">Catatan kelebihan bayar yang tersimpan sebagai deposit dan pemakaiannya untuk tagihan berikutnya.</p>
                    </div>
                    <span class="text-xs font-bold px-3 py-1 rounded-xl bg-teal-50 text-teal-700 dark:bg-teal-900/30 dark:text-teal-400 border border-teal-200 dark:border-teal-800">
                        Saldo Saat Ini: <?= rupiah($a['saldo_deposit'] ?? 0) ?>
                    </span>
                </div>

                <?php if(empty($a['deposit_history'])): ?>
                    <div class="py-6 text-center text-xs text-gray-400 dark:text-slate-500">
                        Belum ada mutasi saldo deposit untuk ananda.
                    </div>
                <?php else: ?>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="text-gray-400 dark:text-slate-500 border-b border-gray-100 dark:border-slate-700">
                                <tr>
                                    <th class="pb-3 font-semibold">Tanggal</th>
                                    <th class="pb-3 font-semibold">Jenis</th>
                                    <th class="pb-3 font-semibold">Keterangan</th>
                                    <th class="pb-3 font-semibold text-right">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-slate-700/60 font-medium">
                                <?php foreach($a['deposit_history'] as $dh): ?>
                                    <tr class="hover:bg-gray-50 dark:hover:bg-slate-700/30 transition-colors">
                                        <td class="py-3 text-gray-500 dark:text-slate-400 whitespace-nowrap"><?= tanggal_indo($dh['created_at'], true) ?></td>
                                        <td class="py-3">
                                            <?php if($dh['jenis_transaksi'] === 'Masuk'): ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300">
                                                    <i class="ph ph-arrow-down-left"></i> Masuk
                                                </span>
                                            <?php else: ?>
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">
                                                    <i class="ph ph-arrow-up-right"></i> Terpakai
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="py-3 text-gray-700 dark:text-slate-300"><?= esc($dh['keterangan']) ?></td>
                                        <td class="py-3 text-right font-bold <?= $dh['jenis_transaksi'] === 'Masuk' ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-400' ?>">
                                            <?= $dh['jenis_transaksi'] === 'Masuk' ? '+' : '-' ?> <?= rupiah($dh['nominal']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

        </div>
    <?php endforeach; ?>

    <!-- MODAL FORM KONFIRMASI PEMBAYARAN (ALPINE.JS) -->
    <div 
        x-show="modalKonfirmasi" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog" 
        aria-modal="true"
    >
        <!-- Backdrop -->
        <div 
            x-show="modalKonfirmasi"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm"
            @click="modalKonfirmasi = false"
        ></div>

        <!-- Modal Dialog Panel -->
        <div class="flex min-h-screen items-center justify-center p-4">
            <div 
                x-show="modalKonfirmasi"
                x-transition:enter="ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-200"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative w-full max-w-xl rounded-2xl bg-white dark:bg-slate-800 shadow-2xl border border-gray-100 dark:border-slate-700 overflow-hidden"
                @click.stop
            >
                <!-- Form Submission -->
                <form action="<?= base_url('wali-murid/konfirmasi-bayar') ?>" method="POST" enctype="multipart/form-data" @submit="submitOrtuForm($event)">
                    <?= csrf_field() ?>

                    <!-- Header Seamless (Sesuai GEMINI.md) -->
                    <div class="p-6 pb-2">
                        <div class="flex items-start justify-between gap-4">
                            <div>
                                <h3 class="text-2xl font-bold text-gray-900 dark:text-white">Konfirmasi Pembayaran</h3>
                                <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">
                                    Kirimkan bukti transfer untuk mempercepat verifikasi oleh bendahara sekolah.
                                </p>
                            </div>
                            <button 
                                type="button" 
                                @click="modalKonfirmasi = false" 
                                class="text-gray-400 hover:text-gray-600 dark:hover:text-slate-200 p-1 rounded-lg hover:bg-gray-100 dark:hover:bg-slate-700 transition-colors"
                            >
                                <i class="ph ph-x text-lg"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Body Form -->
                    <div class="p-6 space-y-4">
                        <!-- Pilih Siswa (jika lebih dari 1 anak) -->
                        <?php if(count($anakList) > 1): ?>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                                    Pilih Ananda <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="ph ph-student absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                    <select 
                                        name="siswa_id" 
                                        x-model="formSiswaId" 
                                        required 
                                        class="w-full pl-11 pr-4 py-2.5 rounded-xl text-sm bg-gray-50 dark:bg-slate-700/50 border border-transparent focus:bg-white dark:focus:bg-slate-700 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 text-gray-900 dark:text-white transition-all outline-none"
                                    >
                                        <?php foreach($anakList as $a): ?>
                                            <option value="<?= $a['siswa_id'] ?>"><?= esc($a['nama_lengkap']) ?> (<?= esc($a['kelas']['nama_kelas'] ?? '-') ?>)</option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        <?php else: ?>
                            <input type="hidden" name="siswa_id" value="<?= $anakList[0]['siswa_id'] ?? '' ?>">
                        <?php endif; ?>

                        <!-- Pilih Tagihan Tertentu (Opsional) -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                                Alokasi Pos Tagihan
                            </label>
                            <div class="relative">
                                <i class="ph ph-tag absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                <select 
                                    name="tagihan_id" 
                                    x-model="formTagihanId" 
                                    class="w-full pl-11 pr-4 py-2.5 rounded-xl text-sm bg-gray-50 dark:bg-slate-700/50 border border-transparent focus:bg-white dark:focus:bg-slate-700 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 text-gray-900 dark:text-white transition-all outline-none"
                                >
                                    <option value="">-- Pembayaran Gabungan / Otomatis --</option>
                                    <?php foreach($allUnpaidTagihan as $ut): ?>
                                        <option value="<?= $ut['id'] ?>"><?= esc($ut['label']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <span class="text-[10px] text-gray-400 mt-1 block">Biarkan default bila Anda mentransfer sekaligus untuk beberapa pos tagihan.</span>
                        </div>

                        <!-- Bank Tujuan Transfer (Interactive Cards) -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                                Bank Tujuan Transfer <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-3 gap-2.5">
                                <?php foreach($bankAccounts as $bank): ?>
                                    <label 
                                        class="cursor-pointer relative flex flex-col items-center p-3 rounded-xl border text-center transition-all select-none"
                                        :class="formBankTujuan === '<?= $bank['bank'] ?>' ? 'border-blue-600 bg-blue-50/50 dark:bg-blue-900/20 ring-2 ring-blue-500/30' : 'border-gray-200 dark:border-slate-700 hover:border-gray-300 dark:hover:border-slate-600'"
                                    >
                                        <input 
                                            type="radio" 
                                            name="bank_tujuan" 
                                            value="<?= $bank['bank'] ?>" 
                                            x-model="formBankTujuan" 
                                            class="sr-only"
                                        >
                                        <div class="h-6 flex items-center justify-center mb-1.5">
                                            <img src="<?= $bank['logo'] ?>" alt="<?= esc($bank['bank']) ?>" class="max-h-6 max-w-[80px] object-contain">
                                        </div>
                                        <span class="text-xs font-bold text-gray-800 dark:text-slate-200"><?= esc($bank['bank']) ?></span>
                                        <span class="text-[9px] text-gray-500 dark:text-slate-400 font-mono"><?= esc($bank['nomor']) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Nominal & Tanggal Transfer (Grid 2 Kolom) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                                    Nominal Transfer (Rp) <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-xs font-bold text-gray-400">Rp</span>
                                    <input 
                                        type="number" 
                                        name="nominal" 
                                        x-model="formNominal" 
                                        required 
                                        min="1" 
                                        placeholder="Contoh: 500000" 
                                        class="w-full pl-11 pr-4 py-2.5 rounded-xl text-sm bg-gray-50 dark:bg-slate-700/50 border border-transparent focus:bg-white dark:focus:bg-slate-700 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 text-gray-900 dark:text-white transition-all outline-none font-semibold"
                                    >
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                                    Tanggal Transfer <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="ph ph-calendar absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                    <input 
                                        type="date" 
                                        name="tanggal_transfer" 
                                        x-model="formTanggal" 
                                        required 
                                        class="w-full pl-11 pr-4 py-2.5 rounded-xl text-sm bg-gray-50 dark:bg-slate-700/50 border border-transparent focus:bg-white dark:focus:bg-slate-700 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 text-gray-900 dark:text-white transition-all outline-none"
                                    >
                                </div>
                            </div>
                        </div>

                        <!-- Nama Pengirim & Bank Pengirim (Grid 2 Kolom) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                                    Nama Pemilik Rekening Pengirim <span class="text-rose-500">*</span>
                                </label>
                                <div class="relative">
                                    <i class="ph ph-user absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                    <input 
                                        type="text" 
                                        name="nama_pengirim" 
                                        x-model="formNamaPengirim" 
                                        required 
                                        placeholder="Sesuai mutasi rekening pengirim" 
                                        class="w-full pl-11 pr-4 py-2.5 rounded-xl text-sm bg-gray-50 dark:bg-slate-700/50 border border-transparent focus:bg-white dark:focus:bg-slate-700 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 text-gray-900 dark:text-white transition-all outline-none"
                                    >
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                                    Bank Pengirim (Opsional)
                                </label>
                                <div class="relative">
                                    <i class="ph ph-bank absolute left-4 top-1/2 -translate-y-1/2 text-gray-400"></i>
                                    <input 
                                        type="text" 
                                        name="bank_pengirim" 
                                        x-model="formBankPengirim" 
                                        placeholder="Contoh: BCA, BSI, Mandiri, BRI" 
                                        class="w-full pl-11 pr-4 py-2.5 rounded-xl text-sm bg-gray-50 dark:bg-slate-700/50 border border-transparent focus:bg-white dark:focus:bg-slate-700 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 text-gray-900 dark:text-white transition-all outline-none"
                                    >
                                </div>
                            </div>
                        </div>

                        <!-- Upload Bukti Struk Transfer -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                                Unggah Foto Bukti Transfer / Struk <span class="text-rose-500">*</span>
                            </label>
                            <div class="relative border-2 border-dashed border-gray-200 dark:border-slate-700 rounded-xl p-4 text-center hover:bg-gray-50 dark:hover:bg-slate-700/40 transition-colors cursor-pointer">
                                <input 
                                    type="file" 
                                    name="bukti_transfer" 
                                    required 
                                    accept="image/png,image/jpeg,image/webp,image/jpg" 
                                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10"
                                    @change="
                                        const file = $event.target.files[0];
                                        if (file) {
                                            const reader = new FileReader();
                                            reader.onload = (e) => { previewBukti = e.target.result; };
                                            reader.readAsDataURL(file);
                                        }
                                    "
                                >
                                <template x-if="!previewBukti">
                                    <div class="space-y-1">
                                        <i class="ph ph-cloud-arrow-up text-3xl text-blue-500 dark:text-blue-400 mx-auto"></i>
                                        <p class="text-xs font-semibold text-gray-700 dark:text-slate-300">Klik atau geser foto bukti struk ke sini</p>
                                        <p class="text-[10px] text-gray-400">Format JPG, PNG, atau WebP (Maksimal 5MB)</p>
                                    </div>
                                </template>
                                <template x-if="previewBukti">
                                    <div class="flex items-center justify-center gap-3">
                                        <img :src="previewBukti" alt="Preview Bukti" class="max-h-24 rounded-lg shadow-sm border border-gray-200 dark:border-slate-700">
                                        <div class="text-left text-xs">
                                            <span class="text-emerald-600 dark:text-emerald-400 font-bold block flex items-center gap-1">
                                                <i class="ph ph-check-circle-bold"></i> Foto Bukti Siap Dikirim
                                            </span>
                                            <span class="text-[10px] text-gray-400">Klik area untuk mengganti foto</span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Catatan Opsional -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                                Catatan / Keterangan (Opsional)
                            </label>
                            <input 
                                type="text" 
                                name="catatan" 
                                x-model="formCatatan" 
                                placeholder="Contoh: Titipan SPP bulan November & seragam" 
                                class="w-full px-4 py-2 rounded-xl text-xs bg-gray-50 dark:bg-slate-700/50 border border-transparent focus:bg-white dark:focus:bg-slate-700 focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 text-gray-900 dark:text-white transition-all outline-none"
                            >
                        </div>
                    </div>

                    <!-- Progress Bar Upload -->
                    <div x-show="isSubmitting" x-cloak class="px-6 pb-2 space-y-1">
                        <div class="flex items-center justify-between text-[11px] font-semibold text-blue-600 dark:text-blue-400">
                            <span>Mengunggah bukti transfer...</span>
                            <span x-text="uploadProgress + '%'"></span>
                        </div>
                        <div class="w-full h-2 bg-gray-200 dark:bg-slate-700 rounded-full overflow-hidden">
                            <div class="h-full bg-blue-600 transition-all duration-150 rounded-full" :style="'width: ' + uploadProgress + '%'"></div>
                        </div>
                    </div>

                    <!-- Footer Seamless & Tombol -->
                    <div class="p-6 pt-2 flex items-center justify-end gap-3">
                        <button 
                            type="button" 
                            @click="modalKonfirmasi = false" 
                            class="px-4 py-2.5 rounded-xl text-xs font-semibold text-gray-600 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-700 transition-colors"
                        >
                            Batal
                        </button>
                        <button 
                            type="submit" 
                            :disabled="isSubmitting" 
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-bold bg-blue-600 hover:bg-blue-700 text-white shadow-lg shadow-blue-500/30 transition-all disabled:opacity-50"
                        >
                            <template x-if="isSubmitting">
                                <span class="flex items-center gap-1.5">
                                    <i class="ph ph-spinner animate-spin"></i>
                                    <span x-text="uploadProgress < 100 ? 'Mengunggah ' + uploadProgress + '%...' : 'Menyimpan...'">Mengirimkan Bukti...</span>
                                </span>
                            </template>
                            <template x-if="!isSubmitting">
                                <span class="flex items-center gap-1.5">
                                    <i class="ph ph-paper-plane-tilt-bold"></i>
                                    <span>Kirim Konfirmasi</span>
                                </span>
                            </template>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL PREVIEW IMAGE BUKTI TRANSFER -->
    <div 
        x-show="previewModalOpen" 
        x-cloak 
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
    >
        <div 
            class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm"
            @click="previewModalOpen = false"
        ></div>
        <div class="flex min-h-screen items-center justify-center p-4">
            <div 
                class="relative max-w-2xl w-full bg-white dark:bg-slate-800 rounded-2xl shadow-2xl p-4 overflow-hidden border border-gray-100 dark:border-slate-700"
                @click.stop
            >
                <div class="flex items-center justify-between pb-3 mb-3 border-b border-gray-100 dark:border-slate-700">
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white" x-text="previewImageTitle"></h4>
                    <button @click="previewModalOpen = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-slate-200">
                        <i class="ph ph-x text-lg"></i>
                    </button>
                </div>
                <div class="flex items-center justify-center max-h-[75vh] overflow-auto bg-gray-50 dark:bg-slate-900/50 rounded-xl p-2">
                    <img :src="previewImageUrl" alt="Preview Bukti" class="max-h-[70vh] max-w-full rounded-lg object-contain shadow-sm">
                </div>
                <div class="mt-3 text-right">
                    <a :href="previewImageUrl" target="_blank" download class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-gray-100 dark:bg-slate-700 text-gray-700 dark:text-slate-200 hover:bg-gray-200 dark:hover:bg-slate-600 transition-colors">
                        <i class="ph ph-download-simple"></i>
                        <span>Buka Ukuran Penuh</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>
