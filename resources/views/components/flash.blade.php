{{-- Notifikasi keberhasilan / kegagalan (diumumkan ke pembaca layar). --}}
<div aria-live="polite">
    @if (session('celebrate'))
        <span data-celebrate hidden></span>
    @endif
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show d-flex gap-2" role="status">
            <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
        </div>
    @endif
    @if (session('status'))
        <div class="alert alert-info alert-dismissible fade show d-flex gap-2" role="status">
            <i class="bi bi-info-circle-fill" aria-hidden="true"></i>
            <div>{{ session('status') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show d-flex gap-2" role="alert">
            <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
            <div>{{ session('error') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pesan"></button>
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert" tabindex="-1" id="error-summary">
            <div class="fw-semibold mb-1"><i class="bi bi-exclamation-octagon-fill me-1" aria-hidden="true"></i> Periksa kembali isian berikut:</div>
            <ul class="mb-0 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
</div>
