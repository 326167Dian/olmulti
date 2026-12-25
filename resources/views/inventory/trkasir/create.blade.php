@extends('inventory.layouts.app')

@section('header', 'Tambah Penjualan')

@section('content')
    <div class="card card-primary">
        <div class="card-header">
            <h3 class="card-title">Tambah Penjualan -- {{ $kdTransaksi }}</h3>
        </div>
        <div class="card-body">
            <input type="hidden" id="kd_trkasir" value="{{ $kdTransaksi }}">
            <input type="hidden" id="id_admin" value="{{ $admin->id_admin }}">
            <input type="hidden" id="id_pelanggan" value="{{ $idPelangganAwal ?? 0 }}">
            <input type="hidden" id="tlp_pelanggan" value="">
            <input type="hidden" id="alamat_pelanggan" value="">
            <input type="hidden" id="max_poin" value="0">

            <div class="row">
                <div class="col-lg-6">
                    <div class="form-group">
                        <label>Tanggal</label>
                        <input type="date" class="form-control" id="tgl_trkasir" value="{{ now()->format('Y-m-d') }}">
                    </div>
                    <div class="form-group">
                        <label>Kasir</label>
                        <input type="text" class="form-control" value="{{ $admin->nama_lengkap }}" disabled>
                    </div>
                    <div class="form-group">
                        <label>Petugas Pelayanan</label>
                        <select class="form-control" id="id_user">
                            <option value="">-- Pilih --</option>
                            @foreach ($petugasList as $p)
                                <option value="{{ $p->id_admin }}">{{ $p->nama_lengkap }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Kode Order (opsional)</label>
                        <input type="text" class="form-control" id="kodetx">
                    </div>
                    <div class="form-group">
                        <label>Jenis Transaksi</label>
                        <select class="form-control" id="jenistx">
                            <option value="1">Reguler</option>
                            <option value="2">Resep</option>
                            <option value="3">Marketplace</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Pelanggan</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="nm_pelanggan" value="{{ $nmPelangganAwal ?? '' }}" readonly>
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalPelanggan"><i class="fa fa-search"></i></button>
                            <button type="button" class="btn btn-outline-danger" id="btnHapusPelanggan"><i class="fa fa-times"></i></button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Keterangan / Dokter</label>
                        <input type="text" class="form-control" id="ket_trkasir">
                    </div>

                    <div class="form-group" id="groupPoin" style="display:none">
                        <label>
                            <input type="checkbox" id="use_poin"> Gunakan Poin (tersedia: <span id="total_poin_member">0</span>)
                        </label>
                        <input type="number" class="form-control" id="redeem_poin" value="0" min="0" readonly>
                    </div>
                </div>

                <div class="col-lg-6">
                    <input type="hidden" id="id_barang">
                    <input type="hidden" id="stok_barang">
                    <input type="hidden" id="is_bundle" value="0">

                    <div class="form-group">
                        <label>Kode Barang / Bundle</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="kd_barang" autocomplete="off">
                            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalItem"><i class="fa fa-search"></i></button>
                        </div>
                    </div>
                    <div class="form-group position-relative">
                        <label>Nama Barang</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="nmbrg_dtrkasir" autocomplete="off">
                            <button type="button" class="btn btn-primary" id="btnEnterNama">Enter</button>
                        </div>
                        <div id="panelNamaBarang" class="list-group position-absolute w-100 shadow" style="z-index:1000; max-height:220px; overflow-y:auto; display:none;"></div>
                    </div>
                    <div class="form-group">
                        <label>Stok Tersedia</label>
                        <input type="text" class="form-control" id="stok_barang_display" disabled>
                    </div>
                    <div class="form-group">
                        <label>Qty</label>
                        <input type="number" step="any" min="0.01" class="form-control" id="qty_dtrkasir">
                    </div>
                    <div class="form-group">
                        <label>Satuan</label>
                        <input type="text" class="form-control" id="sat_dtrkasir">
                    </div>
                    <div class="form-group">
                        <label>No. Batch (kosongkan untuk otomatis FEFO)</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="no_batch" autocomplete="off" maxlength="10">
                            <button type="button" class="btn btn-outline-secondary" id="btnCariBatch"><i class="fa fa-search"></i></button>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Tgl. Kadaluarsa</label>
                        <input type="text" class="form-control" id="exp_date_display" disabled placeholder="otomatis mengikuti batch">
                    </div>
                    <div class="form-group">
                        <label>Harga Jual</label>
                        <input type="text" class="form-control" id="hrgjual_dtrkasir">
                    </div>
                    <div class="form-group">
                        <label>Diskon Item Ini (%)</label>
                        <input type="number" class="form-control" id="disc" value="0" min="0" max="100">
                    </div>
                    <div class="form-group">
                        <label>Diskon Item Ini (Rp)</label>
                        <input type="number" class="form-control" id="disc_nominal" value="0" min="0">
                        <small class="form-text text-muted">Keduanya hanya berlaku untuk barang ini (boleh diisi sekaligus). Belum didukung untuk bundle. Untuk diskon seluruh transaksi, isi "Diskon Faktur" di keranjang.</small>
                    </div>
                    <div class="form-group">
                        <label>Resep</label>
                        <select class="form-control" id="resep">
                            <option value="TIDAK">TIDAK</option>
                            <option value="YA">YA</option>
                        </select>
                    </div>
                    <button type="button" class="btn btn-success mt-2" id="btnTambahKeranjang">(F1) Tambah ke Keranjang</button>
                </div>
            </div>

            <hr>
            <div id="tabeldata"></div>

            <div class="mt-3">
                <button type="button" class="btn btn-primary" id="btnSimpanTransaksi">(F3) Simpan Transaksi</button>
                <a href="{{ route('inventory.trkasir.index') }}" class="btn btn-secondary">Batal</a>
            </div>
        </div>
    </div>

    <!-- Modal Item (barang + bundle) -- dilebarkan (mengikuti legacy 'width:90%') supaya
         kolom Indikasi cukup luas dibaca saat karyawan mencari obat berdasarkan indikasi. -->
    <div class="modal fade" id="modalItem" tabindex="-1">
        <div class="modal-dialog modal-xl" style="max-width:90%">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pilih Barang / Bundle</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <ul class="nav nav-tabs" role="tablist">
                        <li class="nav-item"><a class="nav-link active" data-bs-toggle="tab" href="#tabBarang">Barang</a></li>
                        <li class="nav-item"><a class="nav-link" data-bs-toggle="tab" href="#tabBundle" id="tabBundleLink">Bundle</a></li>
                    </ul>
                    <div class="tab-content mt-2">
                        <div class="tab-pane fade show active table-responsive" id="tabBarang">
                            <table id="tabel-item-picker" class="table table-sm table-bordered table-striped w-100">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Kode Obat</th>
                                        <th>Nama Obat</th>
                                        <th>Qty</th>
                                        <th>Satuan</th>
                                        <th>Komisi</th>
                                        <th>Indikasi</th>
                                        <th>Hrg Jual</th>
                                        <th>Pilih</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                        <div class="tab-pane fade table-responsive" id="tabBundle">
                            <table id="tabel-bundle-picker" class="table table-sm table-bordered table-striped w-100">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Kode</th>
                                        <th>Nama Bundle</th>
                                        <th>Stok</th>
                                        <th>Satuan</th>
                                        <th>Harga Jual</th>
                                        <th>Pilih</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Batch -->
    <div class="modal fade" id="modalBatch" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pilih No. Batch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body table-responsive">
                    <table id="tabel-batch-picker" class="table table-sm table-bordered table-striped w-100">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>No. Batch</th>
                                <th>Tgl. Kadaluarsa</th>
                                <th>Sisa Stok</th>
                                <th>Pilih</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Pelanggan -->
    <div class="modal fade" id="modalPelanggan" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Pilih Pelanggan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body table-responsive">
                    <table id="tabel-pelanggan-picker" class="table table-sm table-bordered table-striped w-100">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>Telepon</th>
                                <th>Alamat</th>
                                <th>Poin</th>
                                <th>Pilih</th>
                            </tr>
                        </thead>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal QRIS Otomatis (GDC Pay) -->
    <div class="modal fade" id="modalQrisGdc" tabindex="-1" data-bs-backdrop="static" data-bs-keyboard="false">
        <div class="modal-dialog modal-sm">
            <div class="modal-content text-center">
                <div class="modal-header">
                    <h5 class="modal-title">Bayar dengan QRIS</h5>
                </div>
                <div class="modal-body">
                    <div id="qrisGdcStatus" class="alert alert-warning">Membuat QR...</div>
                    <img id="qrisGdcImage" src="" alt="QR Code QRIS" class="img-fluid" style="display:none; max-width:240px;">
                    <p id="qrisGdcAmount" class="fw-bold mt-2"></p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" id="qrisGdcBatal" data-bs-dismiss="modal">Batalkan</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    var itemPickerTable = null;
    var bundlePickerTable = null;
    var pelangganPickerTable = null;

    function idAdmin() { return document.getElementById('id_admin').value; }
    function kdTrkasir() { return document.getElementById('kd_trkasir').value; }
    function parseAngka(v) { return parseFloat(String(v || '0').replace(/\./g, '').replace(/,/g, '.')) || 0; }
    function formatRupiah(v) { return Math.round(v).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }

    function loadTabelDetail() {
        fetch("{{ route('inventory.trkasir.detail.index') }}?kd_trkasir=" + encodeURIComponent(kdTrkasir()), { cache: 'no-store' })
            .then(function(res) { return res.text(); })
            .then(function(html) {
                document.getElementById('tabeldata').innerHTML = html;
                recalcTotal();
            });
    }
    document.addEventListener('DOMContentLoaded', loadTabelDetail);

    // --- Kalkulasi total (server tetap otoritatif saat submit, ini hanya pratinjau) ---
    function recalcTotal() {
        var subtotalEl = document.getElementById('subtotalDetail');
        if (!subtotalEl) return;
        var subtotal = parseAngka(subtotalEl.value);
        var diskon1El = document.getElementById('diskon1');
        var diskon2El = document.getElementById('diskon2');
        var dpBayarEl = document.getElementById('dp_bayar');
        if (!diskon1El || !diskon2El || !dpBayarEl) return;

        var diskon1 = parseAngka(diskon1El.value);
        var diskon2 = parseAngka(diskon2El.value);
        var redeemPoin = parseAngka(document.getElementById('redeem_poin').value);

        var total = subtotal * (1 - (diskon1 / 100)) - diskon2;
        total = Math.max(0, Math.round(total - redeemPoin));

        document.getElementById('totalAkhirDisplay').value = formatRupiah(total);

        var dpBayar = parseAngka(dpBayarEl.value);
        document.getElementById('kembalianDisplay').value = formatRupiah(dpBayar - total);
    }

    document.getElementById('tabeldata').addEventListener('input', function(e) {
        if (['diskon1', 'diskon2', 'dp_bayar'].includes(e.target.id)) recalcTotal();
    });
    // Delegated (bukan addEventListener langsung ke tombolnya) karena #tabeldata diganti
    // isinya lewat AJAX setiap loadTabelDetail() -- tombol statis akan kehilangan listener-nya.
    document.getElementById('tabeldata').addEventListener('click', function(e) {
        if (e.target.id === 'btnJumlahBayarEnter') { recalcTotal(); e.target.blur(); }
    });
    document.getElementById('redeem_poin').addEventListener('input', recalcTotal);

    // --- Item picker: tab Barang ---
    document.getElementById('modalItem').addEventListener('show.bs.modal', function() {
        if (itemPickerTable) { itemPickerTable.destroy(); $('#tabel-item-picker').empty(); }
        itemPickerTable = $('#tabel-item-picker').DataTable({
            processing: true, serverSide: true, ajax: "{{ route('inventory.trkasir.item-picker') }}",
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'kd_barang' }, { data: 'nm_barang' },
                { data: 'stok_barang', className: 'text-center' }, { data: 'sat_barang', className: 'text-center' },
                { data: 'komisi', className: 'text-end' },
                { data: 'indikasi' },
                { data: 'hrgjual_barang', className: 'text-end' },
                { data: 'pilih', orderable: false, searchable: false, className: 'text-center' },
            ]
        });
    });
    document.getElementById('tabBundleLink').addEventListener('shown.bs.tab', function() {
        if (bundlePickerTable) { bundlePickerTable.destroy(); $('#tabel-bundle-picker').empty(); }
        bundlePickerTable = $('#tabel-bundle-picker').DataTable({
            processing: true, serverSide: true, ajax: "{{ route('inventory.trkasir.bundle-picker') }}",
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'kd_bundle' }, { data: 'nm_bundle' },
                { data: 'qty_bundle', className: 'text-center' }, { data: 'sat_bundle', className: 'text-center' },
                { data: 'hrgjual_bundle', className: 'text-end' },
                { data: 'pilih', orderable: false, searchable: false, className: 'text-center' },
            ]
        });
    });

    $(document).on('click', '.btn-pilih-barang', function() {
        document.getElementById('is_bundle').value = '0';
        resolveItemById($(this).data('id_barang'));
        bootstrap.Modal.getInstance(document.getElementById('modalItem')).hide();
    });
    $(document).on('click', '.btn-pilih-bundle', function() {
        document.getElementById('is_bundle').value = '1';
        resolveBundle($(this).data('kd_bundle'));
        bootstrap.Modal.getInstance(document.getElementById('modalItem')).hide();
    });

    function fillItemForm(d) {
        document.getElementById('id_barang').value = d.id_barang || 0;
        document.getElementById('kd_barang').value = d.kd_barang;
        document.getElementById('nmbrg_dtrkasir').value = d.nm_barang;
        document.getElementById('stok_barang').value = d.stok_barang;
        document.getElementById('stok_barang_display').value = d.stok_barang + ' ' + d.sat_barang;
        document.getElementById('sat_dtrkasir').value = d.sat_barang;
        document.getElementById('hrgjual_dtrkasir').value = formatRupiah(d.hrgjual_barang);
        // Barang berganti -> batch yang sebelumnya dipilih (kalau ada) tidak relevan lagi.
        document.getElementById('no_batch').value = '';
        document.getElementById('exp_date_display').value = '';
    }

    // --- Modal Batch (#ModalBatch, mengikuti batch_serverside.php) ---
    var batchPickerTable = null;
    document.getElementById('btnCariBatch').addEventListener('click', function() {
        if (document.getElementById('is_bundle').value === '1') { alert('Bundle tidak memakai No. Batch manual.'); return; }
        var kdBarang = document.getElementById('kd_barang').value;
        if (!kdBarang) { alert('Pilih barang terlebih dahulu.'); return; }

        if (batchPickerTable) { batchPickerTable.destroy(); $('#tabel-batch-picker').empty(); }
        batchPickerTable = $('#tabel-batch-picker').DataTable({
            processing: true, serverSide: true,
            ajax: "{{ route('inventory.trkasir.batch-picker') }}?kd_barang=" + encodeURIComponent(kdBarang),
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'no_batch' }, { data: 'exp_date', className: 'text-center' },
                { data: 'sisa', className: 'text-center' },
                { data: 'pilih', orderable: false, searchable: false, className: 'text-center' },
            ]
        });
        new bootstrap.Modal(document.getElementById('modalBatch')).show();
    });
    $(document).on('click', '.btn-pilih-batch', function() {
        var d = $(this).data();
        document.getElementById('no_batch').value = d.no_batch || '';
        document.getElementById('exp_date_display').value = d.exp_date || '';
        bootstrap.Modal.getInstance(document.getElementById('modalBatch')).hide();
    });

    function resolveItemByName(nama) {
        var form = new FormData();
        form.append('nm_barang', nama);
        form.append('jenistx', document.getElementById('jenistx').value);
        fetch("{{ route('inventory.trkasir.item-resolve') }}", { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: form })
            .then(function(res) { return res.json(); })
            .then(function(d) { if (d.id_barang) fillItemForm(d); else alert(d.message || 'Barang tidak ditemukan'); });
    }
    function resolveItemById(id) {
        var form = new FormData();
        form.append('id_barang', id);
        form.append('jenistx', document.getElementById('jenistx').value);
        fetch("{{ route('inventory.trkasir.item-resolve') }}", { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: form })
            .then(function(res) { return res.json(); })
            .then(function(d) { if (d.id_barang) fillItemForm(d); else alert(d.message || 'Barang tidak ditemukan'); });
    }
    // Ganti Jenis Transaksi (Reguler/Resep/Marketplace) HARUS mengikuti harga jual
    // tingkatan yang sesuai (barang.hrgjual_barang/_barang1/_barang2, lihat
    // InventoryTrkasirController::itemResolve()) -- cukup Harga Jual yang disegarkan,
    // bukan fillItemForm() penuh, supaya No. Batch/Tgl. Kadaluarsa yang sudah dipilih
    // tidak ikut ter-reset.
    function refreshHargaJualTier() {
        if (document.getElementById('is_bundle').value === '1') return;
        var idBarang = document.getElementById('id_barang').value;
        if (!idBarang || idBarang === '0') return;

        var form = new FormData();
        form.append('id_barang', idBarang);
        form.append('jenistx', document.getElementById('jenistx').value);
        fetch("{{ route('inventory.trkasir.item-resolve') }}", { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: form })
            .then(function(res) { return res.json(); })
            .then(function(d) { if (d.id_barang) document.getElementById('hrgjual_dtrkasir').value = formatRupiah(d.hrgjual_barang); });
    }
    document.getElementById('jenistx').addEventListener('change', refreshHargaJualTier);

    function resolveItemByCode(kode) {
        var form = new FormData();
        form.append('kd_barang', kode);
        form.append('jenistx', document.getElementById('jenistx').value);
        fetch("{{ route('inventory.trkasir.item-resolve') }}", { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: form })
            .then(function(res) { return res.json(); })
            .then(function(d) { if (d.id_barang) { document.getElementById('is_bundle').value = '0'; fillItemForm(d); } else alert(d.message || 'Barang tidak ditemukan'); });
    }
    function resolveBundle(kode) {
        var form = new FormData();
        form.append('kd_bundle', kode);
        fetch("{{ route('inventory.trkasir.bundle-resolve') }}", { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: form })
            .then(function(res) { return res.json(); })
            .then(function(d) { if (d.kd_barang) fillItemForm(d); else alert(d.message || 'Bundle tidak ditemukan'); });
    }

    document.getElementById('kd_barang').addEventListener('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); document.getElementById('is_bundle').value = this.value.indexOf('BUND') === 0 ? '1' : '0'; resolveItemByCode(this.value); }
    });
    document.getElementById('btnEnterNama').addEventListener('click', function() { resolveItemByName(document.getElementById('nmbrg_dtrkasir').value); });

    // --- Navigasi keyboard (atas/bawah/Enter/Esc) di panel saran Nama Barang ---
    var panelSelectedIndex = -1;
    function panelItems() { return document.getElementById('panelNamaBarang').querySelectorAll('.list-group-item'); }
    function panelVisible() {
        var panel = document.getElementById('panelNamaBarang');
        return panel.style.display !== 'none' && panelItems().length > 0;
    }
    function panelSetActive(index) {
        var items = panelItems();
        panelSelectedIndex = index;
        items.forEach(function(it, idx) { it.classList.toggle('active', idx === panelSelectedIndex); });
        if (items[panelSelectedIndex]) items[panelSelectedIndex].scrollIntoView({ block: 'nearest' });
    }

    document.getElementById('nmbrg_dtrkasir').addEventListener('keydown', function(e) {
        if (panelVisible() && (e.key === 'ArrowDown' || e.key === 'ArrowUp')) {
            e.preventDefault();
            var items = panelItems();
            var next = e.key === 'ArrowDown' ? panelSelectedIndex + 1 : panelSelectedIndex - 1;
            panelSetActive(Math.max(0, Math.min(next, items.length - 1)));
            return;
        }
        if (e.key === 'Enter') {
            e.preventDefault();
            var items = panelItems();
            if (panelVisible() && panelSelectedIndex >= 0 && items[panelSelectedIndex]) {
                items[panelSelectedIndex].click();
            } else {
                resolveItemByName(this.value);
            }
            return;
        }
        if (e.key === 'Escape' && panelVisible()) {
            document.getElementById('panelNamaBarang').style.display = 'none';
            panelSelectedIndex = -1;
        }
    });

    var searchDelay = null;
    document.getElementById('nmbrg_dtrkasir').addEventListener('input', function() {
        var input = this, panel = document.getElementById('panelNamaBarang'), keyword = input.value.trim();
        clearTimeout(searchDelay);
        panelSelectedIndex = -1;
        if (keyword.length < 2) { panel.style.display = 'none'; return; }
        searchDelay = setTimeout(function() {
            var form = new FormData();
            form.append('query', keyword);
            fetch("{{ route('inventory.trkasir.item-search') }}", { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: form })
                .then(function(res) { return res.json(); })
                .then(function(data) {
                    panel.innerHTML = '';
                    panelSelectedIndex = -1;
                    if (!data || data.length === 0) { panel.style.display = 'none'; return; }
                    data.forEach(function(item, idx) {
                        var div = document.createElement('div');
                        div.className = 'list-group-item list-group-item-action';
                        div.style.cursor = 'pointer';
                        div.textContent = item.nm_barang + ' (Stok: ' + item.stok_barang + ' ' + item.sat_barang + ')';
                        div.addEventListener('mouseenter', function() { panelSetActive(idx); });
                        div.addEventListener('click', function() {
                            document.getElementById('nmbrg_dtrkasir').value = item.nm_barang;
                            document.getElementById('is_bundle').value = '0';
                            panel.style.display = 'none';
                            panelSelectedIndex = -1;
                            resolveItemById(item.id_barang);
                        });
                        panel.appendChild(div);
                    });
                    panel.style.display = 'block';
                });
        }, 300);
    });
    document.addEventListener('click', function(e) {
        if (!e.target.closest('#nmbrg_dtrkasir') && !e.target.closest('#panelNamaBarang')) { document.getElementById('panelNamaBarang').style.display = 'none'; panelSelectedIndex = -1; }
    });

    // --- Tambah ke Keranjang ---
    function tambahKeranjang() {
        var nmbrg = document.getElementById('nmbrg_dtrkasir').value;
        var qty = document.getElementById('qty_dtrkasir').value;
        if (nmbrg === '') { alert('Belum ada Item/Bundle terpilih'); return; }
        if (!qty || parseFloat(qty) <= 0) { alert('Qty harus lebih dari 0'); return; }

        var form = new FormData();
        form.append('kd_trkasir', kdTrkasir());
        form.append('id_barang', document.getElementById('id_barang').value || 0);
        form.append('kd_barang', document.getElementById('kd_barang').value);
        form.append('nmbrg_dtrkasir', nmbrg);
        form.append('qty_dtrkasir', qty);
        form.append('sat_dtrkasir', document.getElementById('sat_dtrkasir').value);
        form.append('hrgjual_dtrkasir', parseAngka(document.getElementById('hrgjual_dtrkasir').value));
        form.append('disc', document.getElementById('disc').value || 0);
        form.append('disc_nominal', parseAngka(document.getElementById('disc_nominal').value));
        form.append('resep', document.getElementById('resep').value);
        form.append('tipe', document.getElementById('jenistx').value);
        form.append('no_batch', document.getElementById('no_batch').value || '');
        // Petugas Pelayanan yang berlaku SAAT baris ini ditambahkan -- kalau belum
        // dipilih, server otomatis menjadikan kasir (id_admin) sebagai default.
        form.append('id_user', document.getElementById('id_user').value || '');
        form.append('id_admin', idAdmin());

        fetch("{{ route('inventory.trkasir.detail.store') }}", { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: form })
            .then(function(res) { return res.json().then(function(d) { return { ok: res.ok, d: d }; }); })
            .then(function(r) {
                if (!r.ok) { alert(r.d.message || 'Gagal menambah item.'); return; }
                ['id_barang', 'kd_barang', 'nmbrg_dtrkasir', 'qty_dtrkasir', 'sat_dtrkasir', 'hrgjual_dtrkasir', 'stok_barang', 'stok_barang_display', 'no_batch', 'exp_date_display']
                    .forEach(function(id) { document.getElementById(id).value = ''; });
                document.getElementById('disc').value = 0;
                document.getElementById('disc_nominal').value = 0;
                document.getElementById('resep').value = 'TIDAK';
                loadTabelDetail();
            });
    }
    document.getElementById('btnTambahKeranjang').addEventListener('click', tambahKeranjang);

    // --- Inline edit qty/resep & hapus baris (delegasi, sintas reload #tabeldata) ---
    var inlineSaveTimer = null;
    document.getElementById('tabeldata').addEventListener('change', function(e) {
        if (e.target.classList.contains('inline-resep')) scheduleInlineSave(e.target.closest('tr'));
    });
    document.getElementById('tabeldata').addEventListener('keydown', function(e) {
        if (e.target.classList.contains('inline-qty') && e.key === 'Enter') { e.preventDefault(); saveInline(e.target.closest('tr')); }
    });
    document.getElementById('tabeldata').addEventListener('focusout', function(e) {
        if (e.target.classList.contains('inline-qty')) scheduleInlineSave(e.target.closest('tr'));
    });
    function scheduleInlineSave(tr) { clearTimeout(inlineSaveTimer); inlineSaveTimer = setTimeout(function() { saveInline(tr); }, 350); }

    function saveInline(tr) {
        var id = tr.getAttribute('data-id');
        var qty = tr.querySelector('.inline-qty').value;
        var resep = tr.querySelector('.inline-resep').value;
        if (!qty || parseFloat(qty) <= 0) return;

        fetch("{{ url('inventory/trkasir/detail') }}/" + id + "/qty", {
                method: 'PUT',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ qty_dtrkasir: qty, resep: resep, id_admin: idAdmin() }),
            })
            .then(function(res) { return res.json().then(function(d) { return { ok: res.ok, d: d }; }); })
            .then(function(r) { if (!r.ok) alert(r.d.message || 'Gagal menyimpan perubahan.'); loadTabelDetail(); });
    }

    document.getElementById('tabeldata').addEventListener('click', function(e) {
        if (!e.target.classList.contains('btn-hapus-detail')) return;
        if (!confirm('Hapus item ini dari keranjang?')) return;
        var id = e.target.closest('tr').getAttribute('data-id');
        fetch("{{ url('inventory/trkasir/detail') }}/" + id + "?id_admin=" + encodeURIComponent(idAdmin()), {
                method: 'DELETE',
                headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' },
            })
            .then(function(res) { return res.json().then(function(d) { return { ok: res.ok, d: d }; }); })
            .then(function(r) { if (!r.ok) alert(r.d.message || 'Gagal menghapus item.'); loadTabelDetail(); });
    });

    // --- Modal Pelanggan ---
    document.getElementById('modalPelanggan').addEventListener('show.bs.modal', function() {
        if (pelangganPickerTable) { pelangganPickerTable.destroy(); $('#tabel-pelanggan-picker').empty(); }
        pelangganPickerTable = $('#tabel-pelanggan-picker').DataTable({
            processing: true, serverSide: true, ajax: "{{ route('inventory.trkasir.pelanggan-picker') }}",
            columns: [
                { data: 'DT_RowIndex', orderable: false, searchable: false, className: 'text-center' },
                { data: 'nm_pelanggan' }, { data: 'tlp_pelanggan' }, { data: 'alamat_pelanggan' },
                { data: 'total_poin', className: 'text-center' },
                { data: 'pilih', orderable: false, searchable: false, className: 'text-center' },
            ]
        });
    });
    $(document).on('click', '.btn-pilih-pelanggan', function() {
        var d = $(this).data();
        document.getElementById('id_pelanggan').value = d.id_pelanggan;
        document.getElementById('nm_pelanggan').value = d.nm_pelanggan;
        document.getElementById('tlp_pelanggan').value = d.tlp_pelanggan || '';
        document.getElementById('alamat_pelanggan').value = d.alamat_pelanggan || '';
        document.getElementById('max_poin').value = d.total_poin || 0;
        document.getElementById('total_poin_member').textContent = d.total_poin || 0;
        document.getElementById('groupPoin').style.display = '';
        document.getElementById('use_poin').checked = false;
        document.getElementById('redeem_poin').value = 0;
        document.getElementById('redeem_poin').readOnly = true;
        recalcTotal();
        bootstrap.Modal.getInstance(document.getElementById('modalPelanggan')).hide();
    });
    document.getElementById('btnHapusPelanggan').addEventListener('click', function() {
        document.getElementById('id_pelanggan').value = 0;
        document.getElementById('nm_pelanggan').value = '';
        document.getElementById('tlp_pelanggan').value = '';
        document.getElementById('alamat_pelanggan').value = '';
        document.getElementById('groupPoin').style.display = 'none';
        document.getElementById('redeem_poin').value = 0;
        recalcTotal();
    });
    document.getElementById('use_poin').addEventListener('change', function() {
        var redeemEl = document.getElementById('redeem_poin');
        redeemEl.readOnly = !this.checked;
        if (!this.checked) redeemEl.value = 0;
        recalcTotal();
    });
    document.getElementById('redeem_poin').addEventListener('input', function() {
        var max = parseAngka(document.getElementById('max_poin').value);
        if (parseAngka(this.value) > max) { alert('Poin melebihi yang dimiliki pelanggan.'); this.value = max; }
    });

    // --- Simpan Transaksi (finalisasi) ---
    function simpanTransaksi() {
        var carabayarEl = document.getElementById('id_carabayar');
        if (!carabayarEl) { alert('Tabel item belum selesai dimuat, coba lagi sebentar.'); return; }
        if (!document.querySelector('#tabelKeranjang tbody tr[data-id]')) { alert('Belum ada item dalam transaksi.'); return; }

        var namaCarabayar = carabayarEl.options[carabayarEl.selectedIndex].text.trim().toUpperCase();
        if (namaCarabayar === 'QRIS') {
            mulaiQrisGdc();
            return;
        }

        finalisasiTransaksi();
    }
    document.getElementById('btnSimpanTransaksi').addEventListener('click', simpanTransaksi);

    // Panggilan store() sesungguhnya -- TIDAK berubah dari sebelumnya, cuma dipindah
    // jadi fungsi sendiri supaya bisa dipanggil langsung (carabayar selain QRIS) ATAU
    // setelah modalQrisGdc mengonfirmasi 'paid' (lihat pollQrisGdc()).
    function finalisasiTransaksi() {
        // Petugas Pelayanan boleh dikosongkan -- server otomatis menjadikan kasir
        // (operator yang sedang login) sebagai default kalau tidak dipilih.
        var idUser = document.getElementById('id_user').value;
        var carabayarEl = document.getElementById('id_carabayar');

        var form = new FormData();
        form.append('kd_trkasir', kdTrkasir());
        form.append('id_admin', idAdmin());
        form.append('id_user', idUser);
        form.append('tgl_trkasir', document.getElementById('tgl_trkasir').value);
        form.append('id_pelanggan', document.getElementById('id_pelanggan').value || 0);
        form.append('nm_pelanggan', document.getElementById('nm_pelanggan').value);
        form.append('tlp_pelanggan', document.getElementById('tlp_pelanggan').value);
        form.append('alamat_pelanggan', document.getElementById('alamat_pelanggan').value);
        form.append('kodetx', document.getElementById('kodetx').value);
        form.append('ket_trkasir', document.getElementById('ket_trkasir').value);
        form.append('jenistx', document.getElementById('jenistx').value);
        form.append('id_carabayar', carabayarEl.value);
        form.append('diskon1', document.getElementById('diskon1').value || 0);
        form.append('diskon2', parseAngka(document.getElementById('diskon2').value));
        form.append('dp_bayar', parseAngka(document.getElementById('dp_bayar').value));
        form.append('redeem_poin', parseAngka(document.getElementById('redeem_poin').value));

        fetch("{{ route('inventory.trkasir.store') }}", { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: form })
            .then(function(res) { return res.json().then(function(d) { return { ok: res.ok, d: d }; }); })
            .then(function(r) {
                if (!r.ok) { alert(r.d.message || 'Proses gagal, periksa kembali data yang diisi.'); return; }
                window.open("{{ url('inventory/trkasir') }}/" + r.d.id_trkasir + "/struk", '_blank');
                window.location = "{{ route('inventory.trkasir.index') }}";
            });
    }

    // --- QRIS Otomatis (GDC Pay lewat hub mysifacenter.my.id) ---
    var qrisGdcModal = null;
    var qrisGdcPollTimer = null;

    function mulaiQrisGdc() {
        qrisGdcModal = qrisGdcModal || new bootstrap.Modal(document.getElementById('modalQrisGdc'));
        document.getElementById('qrisGdcImage').style.display = 'none';
        document.getElementById('qrisGdcAmount').textContent = '';
        setQrisGdcStatus('alert-warning', 'Membuat QR...');
        qrisGdcModal.show();

        var form = new FormData();
        form.append('kd_trkasir', kdTrkasir());
        form.append('diskon1', document.getElementById('diskon1').value || 0);
        form.append('diskon2', parseAngka(document.getElementById('diskon2').value));
        form.append('redeem_poin', parseAngka(document.getElementById('redeem_poin').value));

        fetch("{{ route('inventory.trkasir.qris-gdc.create') }}", { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Accept': 'application/json' }, body: form })
            .then(function(res) { return res.json().then(function(d) { return { ok: res.ok, d: d }; }); })
            .then(function(r) {
                if (!r.ok) {
                    setQrisGdcStatus('alert-danger', r.d.message || 'Gagal membuat QR.');
                    return;
                }

                if (r.d.qr_image) {
                    var img = document.getElementById('qrisGdcImage');
                    img.src = r.d.qr_image;
                    img.style.display = 'inline-block';
                }
                document.getElementById('qrisGdcAmount').textContent = 'Total: Rp ' + Number(r.d.amount).toLocaleString('id-ID');
                setQrisGdcStatus('alert-warning', 'Menunggu pembayaran...');

                pollQrisGdc(r.d.reference_no);
            })
            .catch(function() { setQrisGdcStatus('alert-danger', 'Gagal membuat QR.'); });
    }

    function pollQrisGdc(referenceNo) {
        clearTimeout(qrisGdcPollTimer);

        var statusUrl = "{{ url('inventory/trkasir/qris-gdc') }}/" + referenceNo + "/status";

        qrisGdcPollTimer = setTimeout(function() {
            fetch(statusUrl, { headers: { 'Accept': 'application/json' } })
                .then(function(res) { return res.json(); })
                .then(function(d) {
                    if (d.status === 'paid') {
                        setQrisGdcStatus('alert-success', 'Pembayaran diterima!');
                        setTimeout(function() {
                            qrisGdcModal.hide();
                            finalisasiTransaksi();
                        }, 800);
                        return;
                    }

                    if (d.status === 'expired' || d.status === 'failed') {
                        setQrisGdcStatus('alert-danger', 'QR kedaluwarsa atau pembayaran gagal. Batalkan lalu coba lagi.');
                        return;
                    }

                    pollQrisGdc(referenceNo);
                })
                .catch(function() { pollQrisGdc(referenceNo); });
        }, 3000);
    }

    function setQrisGdcStatus(className, text) {
        var badge = document.getElementById('qrisGdcStatus');
        badge.className = 'alert ' + className;
        badge.textContent = text;
    }

    document.getElementById('modalQrisGdc').addEventListener('hidden.bs.modal', function() {
        clearTimeout(qrisGdcPollTimer);
    });

    document.addEventListener('keydown', function(event) {
        if (event.key === 'F1') { event.preventDefault(); tambahKeranjang(); }
        if (event.key === 'F2') {
            event.preventDefault();
            var dpBayarEl = document.getElementById('dp_bayar');
            if (dpBayarEl) { dpBayarEl.focus(); dpBayarEl.select(); }
        }
        if (event.key === 'F3') { event.preventDefault(); simpanTransaksi(); }
    });
</script>
@endpush
