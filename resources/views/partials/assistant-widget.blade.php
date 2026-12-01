{{--
    Tombol + panel "Tanya Inko". Variabel opsional: $material, $attemptId, $questionId
--}}
@if (auth()->user()?->isStudent())
<button type="button" class="btn btn-sun inko-fab" data-bs-toggle="offcanvas" data-bs-target="#inkoPanel" aria-controls="inkoPanel">
    <i class="bi bi-chat-heart me-1" aria-hidden="true"></i><span class="inko-fab-text">Tanya Inko</span><span class="visually-hidden d-sm-none">Tanya Inko</span>
</button>
<div class="offcanvas offcanvas-end inko-panel" tabindex="-1" id="inkoPanel" aria-labelledby="inkoPanelTitle"
     data-assistant data-url="{{ route('student.assistant.message') }}"
     data-material="{{ $material?->slug }}" data-attempt="{{ $attemptId ?? '' }}" data-question="{{ $questionId ?? '' }}">
    <div class="offcanvas-header border-bottom">
        <h2 class="offcanvas-title h5" id="inkoPanelTitle"><i class="bi bi-chat-heart me-1" aria-hidden="true"></i>Tanya Inko</h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup Tanya Inko"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <p class="small text-muted">Inko menjawab berdasarkan materi{{ isset($material) && $material ? ' "'.$material->title.'"' : '' }}. Inko tidak memberi kunci jawaban, tapi siap memberi petunjuk.</p>
        <div class="inko-log flex-grow-1 mb-2" data-assistant-log tabindex="0" role="log" aria-live="polite" aria-label="Percakapan dengan Inko"></div>
        <div class="d-flex flex-wrap gap-1 mb-2">
            @foreach (['Jelaskan lebih sederhana', 'Beri contoh', 'Aku butuh petunjuk'] + (isset($questionId) && $questionId ? [3 => 'Apa maksud soal ini?'] : [3 => 'Apa yang sebaiknya kupelajari berikutnya?']) as $chip)
                <button type="button" class="btn btn-sm btn-light" data-assistant-chip>{{ $chip }}</button>
            @endforeach
        </div>
        <form data-assistant-form data-ajax class="d-flex gap-2 align-items-end">
            <div class="flex-grow-1">
                <label for="inko-input" class="visually-hidden">Pertanyaan untuk Inko</label>
                <textarea id="inko-input" class="form-control" rows="2" maxlength="1000" placeholder="Tulis pertanyaanmu…" required></textarea>
            </div>
            <div class="d-flex flex-column gap-1">
                <x-dictate-button target="#inko-input" />
                <button type="submit" class="btn btn-primary" data-no-spinner="1"><i class="bi bi-send" aria-hidden="true"></i><span class="visually-hidden">Kirim</span></button>
            </div>
        </form>
    </div>
</div>
@endif
