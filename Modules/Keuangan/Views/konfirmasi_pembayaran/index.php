<?= $this->extend('layout/main') ?>

<!-- 1. Breadcrumb -->
<?= $this->section('breadcrumb') ?>
<li><i class="ph ph-caret-right text-xs text-gray-400"></i></li>
<li><span class="text-gray-500 dark:text-slate-400">Keuangan</span></li>
<li><i class="ph ph-caret-right text-xs text-gray-400"></i></li>
<li><span class="text-gray-900 dark:text-slate-200 font-medium">Verifikasi Pembayaran</span></li>
<?= $this->endSection() ?>

<!-- 2. Judul Utama -->
<?= $this->section('page_title') ?>
Verifikasi Pembayaran Transfer Bank
<?= $this->endSection() ?>

<!-- 3. Sub Judul -->
<?= $this->section('page_subtitle') ?>
Pencocokan mutasi dan verifikasi bukti transfer/Virtual Account dari orang tua siswa untuk penerbitan kuitansi resmi.
<?= $this->endSection() ?>

<!-- 4. Tombol Aksi Kanan Atas -->
<?= $this->section('page_actions') ?>
<button 
    @click="$dispatch('open-modal-input-admin')" 
    class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition-all shadow-md shadow-blue-500/25 active:scale-95"
>
    <i class="ph ph-plus-circle text-base"></i>
    <span>Catat Pembayaran Manual</span>
</button>
<?= $this->endSection() ?>

<!-- 5. Konten Utama -->
<?= $this->section('content') ?>
<div x-data="konfirmasiAdminData()" class="space-y-6">

    <!-- KPI Metric Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Menunggu Verifikasi -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-amber-200 dark:border-amber-900/50 shadow-xs flex items-center gap-4 relative overflow-hidden">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 dark:bg-amber-950/40 dark:text-amber-400 flex items-center justify-center text-2xl shrink-0">
                <i class="ph ph-clock-countdown"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-slate-400 font-medium">Menunggu Verifikasi</p>
                <div class="flex items-baseline gap-2">
                    <h4 class="text-xl font-black text-amber-600 dark:text-amber-400"><?= number_format($countPending) ?></h4>
                    <span class="text-xs text-gray-500 dark:text-slate-400 font-semibold">(<?= rupiah($nominalPending) ?>)</span>
                </div>
            </div>
            <?php if($countPending > 0): ?>
                <span class="absolute top-2 right-2 flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-amber-500"></span>
                </span>
            <?php endif; ?>
        </div>

        <!-- Terverifikasi Masuk BCA -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400 flex items-center justify-center text-2xl shrink-0">
                <i class="ph ph-bank"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-slate-400 font-medium">Total Masuk BCA</p>
                <h4 class="text-lg font-bold text-gray-900 dark:text-white"><?= rupiah($nominalBca) ?></h4>
                <span class="text-[10px] text-gray-400"><?= number_format($countBca) ?> transaksi sukses</span>
            </div>
        </div>

        <!-- Terverifikasi Masuk BRI (BRIVA) -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-sky-50 text-sky-600 dark:bg-sky-900/30 dark:text-sky-400 flex items-center justify-center text-2xl shrink-0">
                <i class="ph ph-credit-card"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-slate-400 font-medium">Total Masuk BRI (BRIVA)</p>
                <h4 class="text-lg font-bold text-gray-900 dark:text-white"><?= rupiah($nominalBri) ?></h4>
                <span class="text-[10px] text-gray-400"><?= number_format($countBri) ?> transaksi sukses</span>
            </div>
        </div>

        <!-- Terverifikasi Masuk Mandiri -->
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-xs flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400 flex items-center justify-center text-2xl shrink-0">
                <i class="ph ph-wallet"></i>
            </div>
            <div>
                <p class="text-xs text-gray-500 dark:text-slate-400 font-medium">Total Masuk Mandiri</p>
                <h4 class="text-lg font-bold text-gray-900 dark:text-white"><?= rupiah($nominalMandiri) ?></h4>
                <span class="text-[10px] text-gray-400"><?= number_format($countMandiri) ?> transaksi sukses</span>
            </div>
        </div>
    </div>

    <!-- Pilihan Bank Masuk (Tab Rekening Resmi Sekolah) -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-gray-100 dark:border-slate-800 shadow-sm space-y-4">
        <div class="flex items-center justify-between flex-wrap gap-2">
            <div>
                <h4 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <i class="ph ph-buildings text-blue-600 text-base"></i>
                    Pilih Rekening Tujuan / Bank Penerima untuk Pencocokan Mutasi:
                </h4>
                <p class="text-xs text-gray-500 dark:text-slate-400">Klik salah satu bank untuk memfilter daftar transfer khusus rekening tersebut.</p>
            </div>
            <a 
                href="<?= base_url('keuangan/konfirmasi-pembayaran?bank=all&status=' . $filterStatus) ?>"
                class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all <?= ($filterBank === 'all') ? 'bg-gray-900 text-white dark:bg-white dark:text-gray-900 shadow-sm' : 'bg-gray-100 dark:bg-slate-700 text-gray-600 dark:text-slate-300 hover:bg-gray-200' ?>"
            >
                Tampilkan Semua Bank (<?= count($konfirmasiList) ?>)
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <!-- Kartu 1: Bank BCA -->
            <a 
                href="<?= base_url('keuangan/konfirmasi-pembayaran?bank=BCA&status=' . $filterStatus) ?>" 
                class="relative rounded-2xl p-4 transition-all border block group hover:shadow-md <?= ($filterBank === 'BCA') ? 'bg-blue-50/80 dark:bg-blue-950/30 border-blue-500 ring-2 ring-blue-500/20' : 'bg-gray-50/60 dark:bg-slate-700/30 border-gray-200 dark:border-slate-700 hover:border-blue-400' ?>"
            >
                <div class="flex items-center justify-between mb-3">
                    <img src="<?= base_url('img/bank/bca.svg') ?>" alt="BCA" class="h-7 w-auto object-contain">
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-700 dark:text-blue-300">
                        Transfer Bank
                    </span>
                </div>
                <div class="space-y-0.5">
                    <div class="text-[11px] text-gray-500 dark:text-slate-400">No. Rekening BCA:</div>
                    <div class="text-base font-black font-mono tracking-wider text-gray-900 dark:text-white flex items-center justify-between">
                        <span>1681099081202601</span>
                    </div>
                    <div class="text-[11px] text-gray-600 dark:text-slate-300 font-medium">a.n. Rumah Sahabat Keluarga</div>
                </div>
            </a>

            <!-- Kartu 2: Bank BRI (BRIVA) -->
            <a 
                href="<?= base_url('keuangan/konfirmasi-pembayaran?bank=BRI&status=' . $filterStatus) ?>" 
                class="relative rounded-2xl p-4 transition-all border block group hover:shadow-md <?= ($filterBank === 'BRI') ? 'bg-sky-50/80 dark:bg-sky-950/30 border-sky-500 ring-2 ring-sky-500/20' : 'bg-gray-50/60 dark:bg-slate-700/30 border-gray-200 dark:border-slate-700 hover:border-sky-400' ?>"
            >
                <div class="flex items-center justify-between mb-3">
                    <img src="<?= base_url('img/bank/bri.svg') ?>" alt="BRI" class="h-7 w-auto object-contain">
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-100 dark:bg-sky-900/50 text-sky-700 dark:text-sky-300">
                        Virtual Account
                    </span>
                </div>
                <div class="space-y-0.5">
                    <div class="text-[11px] text-gray-500 dark:text-slate-400">No. Virtual Account (BRIVA):</div>
                    <div class="text-base font-black font-mono tracking-wider text-gray-900 dark:text-white flex items-center justify-between">
                        <span>9991099081202601</span>
                    </div>
                    <div class="text-[11px] text-gray-600 dark:text-slate-300 font-medium">a.n. BRIVA RSK Apps</div>
                </div>
            </a>

            <!-- Kartu 3: Bank Mandiri -->
            <a 
                href="<?= base_url('keuangan/konfirmasi-pembayaran?bank=Mandiri&status=' . $filterStatus) ?>" 
                class="relative rounded-2xl p-4 transition-all border block group hover:shadow-md <?= ($filterBank === 'Mandiri') ? 'bg-amber-50/80 dark:bg-amber-950/30 border-amber-500 ring-2 ring-amber-500/20' : 'bg-gray-50/60 dark:bg-slate-700/30 border-gray-200 dark:border-slate-700 hover:border-amber-400' ?>"
            >
                <div class="flex items-center justify-between mb-3">
                    <img src="<?= base_url('img/bank/mandiri.svg') ?>" alt="Mandiri" class="h-7 w-auto object-contain">
                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-700 dark:text-amber-300">
                        Transfer Mandiri
                    </span>
                </div>
                <div class="space-y-0.5">
                    <div class="text-[11px] text-gray-500 dark:text-slate-400">No. Rekening Mandiri:</div>
                    <div class="text-base font-black font-mono tracking-wider text-gray-900 dark:text-white flex items-center justify-between">
                        <span>8888699081202601</span>
                    </div>
                    <div class="text-[11px] text-gray-600 dark:text-slate-300 font-medium">a.n. Rumah Sahabat Keluarga</div>
                </div>
            </a>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl p-4 border border-gray-100 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3">
        <form method="GET" action="<?= base_url('keuangan/konfirmasi-pembayaran') ?>" class="w-full sm:w-auto flex-1 flex flex-col sm:flex-row items-center gap-2">
            <input type="hidden" name="bank" value="<?= esc($filterBank) ?>">

            <!-- Search Input -->
            <div class="relative w-full sm:w-80">
                <i class="ph ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 text-base"></i>
                <input 
                    type="text" 
                    name="q" 
                    value="<?= esc($keyword) ?>" 
                    placeholder="Cari nama siswa, pengirim, kode..." 
                    class="w-full pl-10 pr-4 py-2 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white text-xs font-medium focus:bg-white dark:focus:bg-slate-800 focus:ring-2 focus:ring-blue-500 transition-all"
                >
            </div>

            <!-- Filter Status Tab Pills -->
            <select 
                name="status" 
                onchange="this.form.submit()" 
                class="w-full sm:w-auto px-3.5 py-2 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-800 dark:text-slate-200 text-xs font-semibold focus:ring-2 focus:ring-blue-500"
            >
                <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Semua Status</option>
                <option value="pending" <?= $filterStatus === 'pending' ? 'selected' : '' ?>>Menunggu Verifikasi</option>
                <option value="verified" <?= $filterStatus === 'verified' ? 'selected' : '' ?>>Diterima & Lunas</option>
                <option value="rejected" <?= $filterStatus === 'rejected' ? 'selected' : '' ?>>Ditolak</option>
            </select>

            <button type="submit" class="w-full sm:w-auto px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 text-xs font-semibold transition-all">
                Filter
            </button>

            <?php if($keyword || $filterStatus !== 'all' || $filterBank !== 'all'): ?>
                <a href="<?= base_url('keuangan/konfirmasi-pembayaran') ?>" class="text-xs text-rose-500 hover:underline px-2">Reset Filter</a>
            <?php endif; ?>
        </form>

        <span class="text-xs text-gray-400 self-end sm:self-auto font-medium">
            Total: <?= count($konfirmasiList) ?> transaksi
        </span>
    </div>

    <!-- Tabel Data Konfirmasi Pembayaran -->
    <div class="bg-white dark:bg-slate-800 rounded-2xl shadow-sm border border-gray-100 dark:border-slate-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-gray-50/75 dark:bg-slate-900/50 border-b border-gray-100 dark:border-slate-800 text-gray-500 dark:text-slate-400 font-bold uppercase tracking-wider text-[10px]">
                    <tr>
                        <th class="py-3.5 px-4">Kode & Tanggal</th>
                        <th class="py-3.5 px-4">Siswa & Kelas</th>
                        <th class="py-3.5 px-4">Rekening Tujuan</th>
                        <th class="py-3.5 px-4">Pengirim & Bank</th>
                        <th class="py-3.5 px-4 text-right">Nominal Transfer</th>
                        <th class="py-3.5 px-4 text-center">Bukti Bayar</th>
                        <th class="py-3.5 px-4 text-center">Status</th>
                        <th class="py-3.5 px-4 text-center w-36">Aksi Verifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-slate-800 font-medium">
                    <?php if (empty($konfirmasiList)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-12 text-gray-400 dark:text-slate-500">
                                <div class="w-14 h-14 rounded-2xl bg-gray-100 dark:bg-slate-700 flex items-center justify-center text-3xl mx-auto mb-2.5 text-gray-400">
                                    <i class="ph ph-receipt"></i>
                                </div>
                                <p class="text-sm font-semibold text-gray-700 dark:text-slate-300">Tidak Ada Data Konfirmasi Pembayaran</p>
                                <p class="text-xs text-gray-400 mt-0.5">Belum ada laporan transfer yang masuk pada filter bank/status ini.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($konfirmasiList as $item): ?>
                            <tr class="hover:bg-gray-50/60 dark:hover:bg-slate-700/25 transition-colors">
                                <!-- Kode & Tanggal -->
                                <td class="py-3.5 px-4">
                                    <div class="font-mono font-bold text-gray-900 dark:text-white text-xs">
                                        <?= esc($item['kode_konfirmasi']) ?>
                                    </div>
                                    <div class="text-[11px] text-gray-500 dark:text-slate-400 mt-0.5 flex items-center gap-1">
                                        <i class="ph ph-calendar-blank"></i>
                                        <span><?= tanggal_indo($item['tanggal_transfer']) ?></span>
                                    </div>
                                    <span class="inline-block text-[9px] uppercase tracking-wider font-semibold px-1.5 py-0.2 rounded mt-1 <?= ($item['submitted_by'] === 'admin') ? 'bg-purple-100 text-purple-700 dark:bg-purple-900/40 dark:text-purple-300' : 'bg-gray-100 text-gray-600 dark:bg-slate-700 dark:text-slate-300' ?>">
                                        Input: <?= esc($item['submitted_by']) ?>
                                    </span>
                                </td>

                                <!-- Siswa & Kelas -->
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-gray-900 dark:text-white text-xs">
                                        <?= esc($item['nama_siswa']) ?>
                                    </div>
                                    <div class="text-[11px] text-gray-500 dark:text-slate-400">
                                        <?= esc($item['nama_kelas'] ?? 'Belum ada kelas') ?>
                                        <?php if($item['nis']): ?>
                                            &bull; NIS: <?= esc($item['nis']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if(!empty($item['judul_tagihan'])): ?>
                                        <div class="text-[10px] text-blue-600 dark:text-blue-400 mt-0.5 font-semibold">
                                            Pos: <?= esc($item['judul_tagihan']) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>

                                <!-- Rekening Tujuan -->
                                <td class="py-3.5 px-4">
                                    <div class="flex items-center gap-2">
                                        <?php if($item['bank_tujuan'] === 'BCA'): ?>
                                            <span class="px-2 py-0.5 rounded font-black text-[10px] bg-blue-600 text-white">BCA</span>
                                        <?php elseif($item['bank_tujuan'] === 'BRI'): ?>
                                            <span class="px-2 py-0.5 rounded font-black text-[10px] bg-sky-600 text-white">BRIVA</span>
                                        <?php else: ?>
                                            <span class="px-2 py-0.5 rounded font-black text-[10px] bg-amber-600 text-white">Mandiri</span>
                                        <?php endif; ?>
                                        <span class="font-mono font-bold text-gray-800 dark:text-slate-200">
                                            <?= esc($item['nomor_rekening_tujuan']) ?>
                                        </span>
                                    </div>
                                    <p class="text-[10px] text-gray-400 mt-0.5">a.n. <?= esc($item['nama_rekening_tujuan']) ?></p>
                                </td>

                                <!-- Pengirim & Bank -->
                                <td class="py-3.5 px-4">
                                    <div class="font-bold text-gray-800 dark:text-slate-200">
                                        <?= esc($item['nama_pengirim']) ?>
                                    </div>
                                    <div class="text-[11px] text-gray-500 dark:text-slate-400">
                                        Bank Asal: <strong><?= esc($item['bank_pengirim'] ?: 'Tidak Disebutkan') ?></strong>
                                    </div>
                                    <?php if($item['catatan']): ?>
                                        <p class="text-[10px] text-gray-400 italic truncate max-w-xs mt-0.5" title="<?= esc($item['catatan']) ?>">
                                            "<?= esc($item['catatan']) ?>"
                                        </p>
                                    <?php endif; ?>
                                </td>

                                <!-- Nominal Transfer -->
                                <td class="py-3.5 px-4 text-right">
                                    <div class="font-black text-sm text-emerald-600 dark:text-emerald-400 font-mono">
                                        <?= rupiah($item['nominal']) ?>
                                    </div>
                                </td>

                                <!-- Bukti Transfer -->
                                <td class="py-3.5 px-4 text-center">
                                    <?php if($item['bukti_transfer']): ?>
                                        <?php $ext = pathinfo($item['bukti_transfer'], PATHINFO_EXTENSION); ?>
                                        <?php if(in_array(strtolower($ext), ['jpg', 'jpeg', 'png', 'webp'])): ?>
                                            <button 
                                                type="button" 
                                                @click="zoomBukti('<?= base_url('uploads/bukti_transfer/' . $item['bukti_transfer']) ?>', '<?= esc(addslashes($item['nama_siswa'])) ?>', '<?= esc(addslashes($item['kode_konfirmasi'])) ?>')" 
                                                class="group relative inline-block rounded-xl overflow-hidden border border-gray-200 dark:border-slate-700 hover:ring-2 hover:ring-blue-500 transition-all shadow-xs"
                                                title="Klik untuk memperbesar bukti transfer"
                                            >
                                                <img src="<?= base_url('uploads/bukti_transfer/' . $item['bukti_transfer']) ?>" alt="Bukti" class="w-10 h-10 object-cover">
                                                <span class="absolute inset-0 bg-black/40 group-hover:bg-black/20 flex items-center justify-center text-white text-xs opacity-0 group-hover:opacity-100 transition-opacity">
                                                    <i class="ph ph-magnifying-glass-plus"></i>
                                                </span>
                                            </button>
                                        <?php else: ?>
                                            <a href="<?= base_url('uploads/bukti_transfer/' . $item['bukti_transfer']) ?>" target="_blank" class="inline-flex items-center gap-1 text-blue-600 hover:underline text-[11px] font-bold">
                                                <i class="ph ph-file-pdf text-base"></i>
                                                <span>Dokumen</span>
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="text-[11px] text-gray-400 italic">Tanpa Bukti</span>
                                    <?php endif; ?>
                                </td>

                                <!-- Status -->
                                <td class="py-3.5 px-4 text-center">
                                    <?php if($item['status'] === 'pending'): ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-400 border border-amber-200 dark:border-amber-800">
                                            <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                            Menunggu Verifikasi
                                        </span>
                                    <?php elseif($item['status'] === 'verified'): ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800">
                                            <i class="ph ph-check-circle"></i>
                                            Diterima (Lunas)
                                        </span>
                                        <?php if($item['no_kwitansi']): ?>
                                            <div class="text-[10px] font-mono text-gray-400 mt-1">
                                                <?= esc($item['no_kwitansi']) ?>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200 dark:border-rose-800" title="<?= esc($item['alasan_penolakan']) ?>">
                                            <i class="ph ph-x-circle"></i>
                                            Ditolak
                                        </span>
                                        <?php if($item['alasan_penolakan']): ?>
                                            <p class="text-[9px] text-rose-500 max-w-[120px] truncate mx-auto mt-0.5">
                                                <?= esc($item['alasan_penolakan']) ?>
                                            </p>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </td>

                                <!-- Aksi -->
                                <td class="py-3.5 px-4 text-center">
                                    <div class="flex items-center justify-center gap-1.5">
                                        <?php if($item['status'] === 'pending'): ?>
                                            <!-- Tombol Verifikasi 1-Klik -->
                                            <button 
                                                type="button" 
                                                onclick="confirmAction('Verifikasi Pembayaran?', 'Dana sebesar <?= addslashes(rupiah($item['nominal'])) ?> akan dicatat lunas ke sistem keuangan dan menerbitkan kuitansi untuk ananda <?= addslashes($item['nama_siswa']) ?>.', 'Ya, Verifikasi & Lunaskan', () => { window.location.href = '<?= base_url('keuangan/konfirmasi-pembayaran/verifikasi/' . $item['id']) ?>'; })"
                                                class="px-2.5 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-xs transition-all flex items-center gap-1 active:scale-95"
                                                title="Verifikasi Pembayaran & Terbitkan Kuitansi"
                                            >
                                                <i class="ph ph-check font-bold"></i>
                                                <span>Verifikasi</span>
                                            </button>

                                            <!-- Tombol Tolak -->
                                            <button 
                                                type="button" 
                                                @click="bukaModalTolak(<?= $item['id'] ?>, '<?= esc(addslashes($item['kode_konfirmasi'])) ?>', '<?= esc(addslashes($item['nama_siswa'])) ?>')"
                                                class="p-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 dark:bg-rose-950/30 dark:hover:bg-rose-900/40 dark:text-rose-400 text-xs font-bold transition-all"
                                                title="Tolak Pembayaran Ini"
                                            >
                                                <i class="ph ph-x text-base"></i>
                                            </button>
                                        <?php elseif($item['status'] === 'verified' && !empty($item['pembayaran_id'])): ?>
                                            <a 
                                                href="<?= base_url('keuangan/kasir/cetak/' . $item['pembayaran_id']) ?>" 
                                                target="_blank" 
                                                class="px-2.5 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 font-bold text-xs transition-all flex items-center gap-1"
                                                title="Cetak Kuitansi Pembayaran"
                                            >
                                                <i class="ph ph-printer"></i>
                                                <span>Kuitansi</span>
                                            </a>
                                        <?php endif; ?>

                                        <?php if($item['status'] !== 'verified'): ?>
                                            <!-- Tombol Hapus -->
                                            <button 
                                                type="button" 
                                                onclick="confirmAction('Hapus Data Konfirmasi?', 'Data konfirmasi <?= addslashes($item['kode_konfirmasi']) ?> akan dihapus permanen!', 'Ya, Hapus', () => { window.location.href = '<?= base_url('keuangan/konfirmasi-pembayaran/delete/' . $item['id']) ?>'; })"
                                                class="p-1.5 text-gray-400 hover:text-rose-600 dark:hover:text-rose-400 transition-colors"
                                                title="Hapus"
                                            >
                                                <i class="ph ph-trash text-base"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL 1: INPUT MANUAL PEMBAYARAN OLEH ADMIN -->
    <div 
        x-show="modalInputAdmin" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs overflow-y-auto"
        @open-modal-input-admin.window="modalInputAdmin = true"
        @keydown.escape.window="modalInputAdmin = false"
    >
        <div 
            class="relative w-full max-w-2xl bg-white dark:bg-slate-800 rounded-3xl shadow-2xl border border-gray-100 dark:border-slate-800 my-8 overflow-hidden"
            @click.away="modalInputAdmin = false"
        >
            <div class="px-6 sm:px-8 pt-6 pb-4 bg-white dark:bg-slate-800 flex items-center justify-between">
                <div>
                    <h3 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white">Catat Konfirmasi Pembayaran Transfer</h3>
                    <p class="text-xs text-gray-500 dark:text-slate-400 mt-1">Input bukti transfer yang dikirim orang tua melalui WhatsApp atau langsung ke kasir.</p>
                </div>
                <button type="button" @click="modalInputAdmin = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-white p-2 rounded-xl hover:bg-gray-100 dark:hover:bg-slate-700 transition-colors">
                    <i class="ph ph-x text-xl"></i>
                </button>
            </div>

            <form action="<?= base_url('keuangan/konfirmasi-pembayaran/store') ?>" method="POST" enctype="multipart/form-data" @submit="isSubmitting = true" class="px-6 sm:px-8 pb-6 sm:pb-8 space-y-4 text-xs">
                <?= csrf_field() ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Pilih Siswa -->
                    <div>
                        <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                            Pilih Siswa <span class="text-rose-500">*</span>
                        </label>
                        <select name="siswa_id" required class="w-full px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white text-xs font-semibold focus:ring-2 focus:ring-blue-500">
                            <option value="">-- Pilih Nama Siswa --</option>
                            <?php foreach($siswaList as $s): ?>
                                <option value="<?= $s['id'] ?>">
                                    <?= esc($s['nama_lengkap']) ?> (<?= esc($s['nama_kelas'] ?? 'Tanpa Kelas') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Bank Tujuan -->
                    <div>
                        <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                            Rekening Bank Tujuan <span class="text-rose-500">*</span>
                        </label>
                        <select name="bank_tujuan" required class="w-full px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white text-xs font-semibold focus:ring-2 focus:ring-blue-500">
                            <option value="BCA">Bank BCA - 1681099081202601 (Transfer)</option>
                            <option value="BRI">Bank BRI - 9991099081202601 (BRIVA)</option>
                            <option value="Mandiri">Bank Mandiri - 8888699081202601 (Transfer)</option>
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Nama Pengirim -->
                    <div>
                        <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                            Nama Pemilik Rekening Pengirim <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nama_pengirim" required placeholder="Contoh: Budi Santoso (Ayah)" class="w-full px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white text-xs font-medium focus:ring-2 focus:ring-blue-500">
                    </div>

                    <!-- Bank Asal -->
                    <div>
                        <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                            Bank Asal Pengirim
                        </label>
                        <input type="text" name="bank_pengirim" placeholder="Contoh: BCA / Mandiri / BSI" class="w-full px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white text-xs font-medium focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Nominal Transfer -->
                    <div>
                        <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                            Nominal Transfer (Rp) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-gray-400 font-bold">Rp</span>
                            <input type="number" name="nominal" required min="1000" placeholder="500000" class="w-full pl-10 pr-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white text-xs font-mono font-bold focus:ring-2 focus:ring-blue-500">
                        </div>
                    </div>

                    <!-- Tanggal Transfer -->
                    <div>
                        <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                            Tanggal Transfer <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" name="tanggal_transfer" value="<?= date('Y-m-d') ?>" required class="w-full px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white text-xs font-medium focus:ring-2 focus:ring-blue-500">
                    </div>
                </div>

                <!-- Bukti Transfer File -->
                <div>
                    <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                        Foto Bukti Transfer / Struk ATM (JPG/PNG/PDF)
                    </label>
                    <input type="file" name="bukti_transfer" accept="image/*,application/pdf" class="w-full px-3.5 py-2 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-700 dark:text-slate-300 text-xs">
                </div>

                <!-- Catatan -->
                <div>
                    <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                        Catatan Tambahan (Opsional)
                    </label>
                    <textarea name="catatan" rows="2" placeholder="Catatan pembayaran, nomor referensi mutasi bank, dll." class="w-full px-3.5 py-2 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white text-xs"></textarea>
                </div>

                <!-- Opsi Langsung Verifikasi -->
                <div class="p-3.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 flex items-center gap-3">
                    <input type="checkbox" id="langsung_verifikasi" name="langsung_verifikasi" value="1" checked class="w-4 h-4 text-emerald-600 rounded focus:ring-emerald-500">
                    <label for="langsung_verifikasi" class="text-xs text-emerald-900 dark:text-emerald-300 font-semibold cursor-pointer">
                        Langsung verifikasi & lunaskan tagihan siswa (Terbitkan Kuitansi Otomatis)
                    </label>
                </div>

                <!-- Footer Modal -->
                <div class="pt-4 flex items-center justify-end gap-3 border-t border-gray-100 dark:border-slate-700/60">
                    <button type="button" @click="modalInputAdmin = false" class="px-5 py-2.5 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 font-semibold transition-all">
                        Batal
                    </button>
                    <button 
                        type="submit" 
                        :disabled="isSubmitting"
                        class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold shadow-lg shadow-blue-500/25 transition-all flex items-center gap-2"
                        style="background-color: #2563eb; color: #ffffff;"
                    >
                        <i x-show="!isSubmitting" class="ph ph-floppy-disk text-base text-white"></i>
                        <i x-show="isSubmitting" class="ph ph-spinner animate-spin text-base text-white" style="display: none;"></i>
                        <span x-text="isSubmitting ? 'Menyimpan...' : 'Simpan Pembayaran'">Simpan Pembayaran</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 2: TOLAK PEMBAYARAN DENGAN ALASAN -->
    <div 
        x-show="modalTolak" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
        @keydown.escape.window="modalTolak = false"
    >
        <div class="relative w-full max-w-md bg-white dark:bg-slate-800 rounded-3xl shadow-2xl border border-gray-100 dark:border-slate-800 p-6" @click.away="modalTolak = false">
            <div class="flex items-center gap-3 mb-4">
                <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400 flex items-center justify-center text-xl shrink-0">
                    <i class="ph ph-warning-circle"></i>
                </div>
                <div>
                    <h4 class="font-bold text-gray-900 dark:text-white text-base">Tolak Konfirmasi Pembayaran</h4>
                    <p class="text-xs text-gray-500 dark:text-slate-400" x-text="tolakTargetName"></p>
                </div>
            </div>

            <form :action="tolakActionUrl" method="POST" class="space-y-4 text-xs">
                <?= csrf_field() ?>

                <div>
                    <label class="block font-semibold text-gray-700 dark:text-slate-300 mb-1.5">
                        Alasan Penolakan <span class="text-rose-500">*</span>
                    </label>
                    <textarea 
                        name="alasan_penolakan" 
                        required 
                        rows="3" 
                        placeholder="Contoh: Dana belum masuk pada mutasi Bank BCA, nominal tidak sesuai, atau bukti transfer buram." 
                        class="w-full px-3.5 py-2.5 rounded-xl bg-gray-50 dark:bg-slate-700/50 border-gray-200 dark:border-slate-700 text-gray-900 dark:text-white text-xs focus:ring-2 focus:ring-rose-500"
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-slate-700">
                    <button type="button" @click="modalTolak = false" class="px-4 py-2 rounded-xl bg-gray-100 hover:bg-gray-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-gray-700 dark:text-slate-200 font-semibold">
                        Batal
                    </button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold shadow-md shadow-rose-600/20">
                        Tolak Pembayaran
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: ZOOM BUKTI TRANSFER -->
    <div 
        x-show="modalZoom" 
        x-cloak 
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/85 backdrop-blur-md"
        @keydown.escape.window="modalZoom = false"
    >
        <div class="relative max-w-2xl w-full bg-slate-900 rounded-3xl overflow-hidden shadow-2xl border border-slate-800" @click.away="modalZoom = false">
            <div class="p-4 bg-slate-950 border-b border-slate-800 flex items-center justify-between text-white text-xs">
                <div class="flex items-center gap-2">
                    <span class="font-mono font-bold px-2 py-0.5 rounded bg-blue-600 text-white text-[11px]" x-text="zoomCode"></span>
                    <span class="font-bold truncate" x-text="zoomName"></span>
                </div>
                <div class="flex items-center gap-2">
                    <a :href="zoomUrl" target="_blank" class="p-1 text-slate-400 hover:text-white" title="Buka gambar di tab baru">
                        <i class="ph ph-arrow-square-out text-lg"></i>
                    </a>
                    <button @click="modalZoom = false" class="p-1 text-slate-400 hover:text-white">
                        <i class="ph ph-x text-xl"></i>
                    </button>
                </div>
            </div>

            <div class="p-4 flex items-center justify-center bg-black/50 max-h-[75vh] overflow-auto">
                <img :src="zoomUrl" alt="Bukti Transfer" class="max-h-[70vh] w-auto rounded-xl shadow-lg object-contain">
            </div>

            <div class="p-3 bg-slate-950 border-t border-slate-800 text-center text-xs text-slate-400">
                Pencocokan Struk Pembayaran & Mutasi Bank
            </div>
        </div>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function konfirmasiAdminData() {
    return {
        modalInputAdmin: false,
        isSubmitting: false,
        modalTolak: false,
        tolakTargetName: '',
        tolakActionUrl: '',
        modalZoom: false,
        zoomUrl: '',
        zoomName: '',
        zoomCode: '',
        bukaModalTolak(id, code, name) {
            this.tolakTargetName = code + ' - ' + name;
            this.tolakActionUrl = '<?= base_url('keuangan/konfirmasi-pembayaran/tolak') ?>/' + id;
            this.modalTolak = true;
        },
        zoomBukti(url, name, code) {
            this.zoomUrl = url;
            this.zoomName = name;
            this.zoomCode = code;
            this.modalZoom = true;
        }
    };
}
</script>
<?= $this->endSection() ?>
