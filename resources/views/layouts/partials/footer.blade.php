<footer class="ik-footer mt-5 position-relative" aria-labelledby="footer-heading">
    <x-wave fill="#2246a8" class="position-absolute start-0 end-0" style="top:-55px" />
    <h2 id="footer-heading" class="visually-hidden">Informasi situs</h2>
    <div class="container py-5">
        <div class="row g-4 align-items-start">
            <div class="col-md-5">
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="brand-mark" style="background:#ffcd3c;color:#1d2b53" aria-hidden="true">IN</span>
                    <span class="brand-name">INKLUSIA</span>
                </div>
                <p class="mb-3">Inclusive Education Ecosystem — <em>Education Without Barriers.</em> Menghubungkan anak, orang tua, guru, dan sekolah agar setiap anak dapat belajar dengan caranya sendiri.</p>
                <div class="d-flex align-items-end gap-2">
                    <x-illus name="mascot" style="width:64px;height:auto" class="ik-float" />
                    <span class="tape">Belajar tanpa batas!</span>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <h3 class="h6">Jelajahi</h3>
                <ul class="list-unstyled mb-0 d-grid gap-1">
                    <li><a href="{{ route('register') }}">Daftar orang tua / guru</a></li>
                    <li><a href="{{ route('login') }}">Masuk</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4">
                <h3 class="h6">Komitmen kami</h3>
                <ul class="list-unstyled mb-0 d-grid gap-1">
                    <li><a href="{{ route('accessibility') }}">Pernyataan aksesibilitas</a></li>
                    <li><a href="{{ route('privacy') }}">Privasi & penggunaan data</a></li>
                    <li><i class="bi bi-shield-heart me-1" aria-hidden="true"></i>Tanpa diagnosis, tanpa label</li>
                </ul>
            </div>
        </div>
        <hr class="border-light opacity-25">
        <p class="small mb-0">&copy; {{ now()->year }} INKLUSIA. Ilustrasi orisinal INKLUSIA.</p>
    </div>
</footer>
