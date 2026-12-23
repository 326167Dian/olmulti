{{-- Modal konfirmasi obat resep -> WhatsApp (dipakai halaman Semua Produk & Kategori) --}}
@once
        <div class="modal fade" id="whatsappConfirmModal" tabindex="-1" role="dialog"
            aria-labelledby="whatsappConfirmModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                        <h4 class="modal-title" id="whatsappConfirmModalLabel" style="color: #333; font-weight: bold;">
                            <i class="fa fa-info-circle" style="margin-right: 8px;"></i> Informasi Penting: Obat Resep
                        </h4>
                    </div>
                    <div class="modal-body" style="font-size: 16px; line-height: 1.6;">
                        <p>Anda akan memesan obat<strong id="modalItemName"
                                style="color: #d9534f;"></strong>, yang
                            tergolong Obat Keras</p>
                        <p>Obat ini memerlukan resep dokter untuk pembelian.</p>
                        <p
                            style="background-color: #fcf8e3; border-left: 5px solid #8a6d3b; padding: 10px; margin-top: 15px;">
                            <i class="fa fa-exclamation-triangle" style="margin-right: 5px; color: #8a6d3b;"></i>
                            Kami akan mengarahkan Anda ke WhatsApp kami untuk konsultasi lebih lanjut dan proses
                            **pengiriman resep**.
                        </p>
                        <p style="margin-top: 20px; font-weight: bold;">Apakah Anda bersedia melanjutkan ke WhatsApp
                            sekarang?
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">
                            <i class="fa fa-times-circle" style="margin-right: 5px;"></i> Batal
                        </button>
                        <button type="button" class="btn btn-primary" id="confirmToWhatsappBtn"
                            style="background-color: #25D366; border-color: #25D366;">
                            <i class="fa fa-whatsapp" style="margin-right: 5px;"></i> Lanjutkan ke WhatsApp
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- JavaScript harus ditempatkan di sini, SETELAH SEMUA ELEMEN HTML DAN SETELAH JQUERY & BOOTSTRAP JS TERLOAD --}}
        <script>
            $(document).ready(function() {
                const whatsappConfirmModal = $('#whatsappConfirmModal');
                const confirmToWhatsappBtn = $('#confirmToWhatsappBtn');
                const modalItemNameSpan = $('#modalItemName');

                let currentItemId = null;

                whatsappConfirmModal.on('show.bs.modal', function(event) {
                    const button = $(event.relatedTarget);
                    const itemName = button.data('item-name');
                    currentItemId = button.data('item-id');

                    modalItemNameSpan.text(itemName);
                });

                confirmToWhatsappBtn.on('click', function() {
                    if (currentItemId) {
                        const itemName = modalItemNameSpan.text();

                        // PERBAIKI BARIS INI: Hapus titik koma di tengah string
                        const phoneNumber = '+6281298780765'; // GANTI DENGAN NOMOR WA ANDA YANG BENAR

                        const message =
                            `Halo, saya ingin bertanya tentang obat ${itemName} (ID: ${currentItemId}). Apakah obat ini tersedia dan bagaimana cara memesannya dengan resep?`;
                        const whatsappUrl =
                            `https://api.whatsapp.com/send?phone=${phoneNumber}&text=${encodeURIComponent(message)}`;

                        window.open(whatsappUrl, '_blank');

                        whatsappConfirmModal.modal('hide');
                    }
                });
            });
        </script>
@endonce
