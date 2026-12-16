<div class="modal fade" id="fotoPreviewModal" tabindex="-1" aria-labelledby="fotoPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="fotoPreviewModalLabel">Preview Foto</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <img id="fotoPreviewModalImg" src="" alt="Preview Foto" class="img-fluid rounded" style="max-height: 70vh; object-fit: contain;">
            </div>
        </div>
    </div>
</div>

<script>
    (function() {
        var modalEl = document.getElementById('fotoPreviewModal');
        var modalTitleEl = document.getElementById('fotoPreviewModalLabel');
        var modalImgEl = document.getElementById('fotoPreviewModalImg');

        document.addEventListener('click', function(event) {
            var trigger = event.target.closest('.btn-preview-foto');
            if (!trigger || !modalImgEl) {
                return;
            }
            var fotoUrl = trigger.getAttribute('data-foto-url') || trigger.getAttribute('src') || '';
            var fotoNama = trigger.getAttribute('data-foto-nama') || trigger.getAttribute('alt') || 'Preview Foto';
            if (modalTitleEl) {
                modalTitleEl.textContent = fotoNama;
            }
            modalImgEl.setAttribute('src', fotoUrl);
            modalImgEl.setAttribute('alt', fotoNama);
        });

        if (modalEl && modalImgEl) {
            modalEl.addEventListener('hidden.bs.modal', function() {
                modalImgEl.setAttribute('src', '');
            });
        }
    })();
</script>
