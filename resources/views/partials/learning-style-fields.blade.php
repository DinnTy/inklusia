{{-- Variabel: $formats, $ranks (format_id => rank), $profile (StudentProfile), $you (bool: teks untuk siswa) --}}
@php $you = $you ?? false; @endphp
<fieldset class="mb-4">
    <legend class="fs-6 fw-semibold">{{ $you ? 'Format belajar yang kamu sukai' : 'Urutan format belajar yang disukai' }}</legend>
    <p class="form-text mt-0">Beri nomor 1 untuk yang paling disukai, 2 berikutnya, dan seterusnya. Kosongkan yang tidak dipilih.</p>
    <div class="row g-2">
        @foreach ($formats as $f)
            @php $current = old('format_rank.'.$f->id, $ranks[$f->id] ?? ''); @endphp
            <div class="col-sm-6 col-lg-4">
                <div class="d-flex align-items-center gap-2 border rounded-3 p-2">
                    <i class="bi {{ $f->icon }} fs-5" aria-hidden="true"></i>
                    <label for="rank-{{ $f->id }}" class="flex-grow-1 mb-0">{{ $f->name }}</label>
                    <select id="rank-{{ $f->id }}" name="format_rank[{{ $f->id }}]" class="form-select form-select-sm w-auto">
                        <option value="">—</option>
                        @foreach (range(1, count($formats)) as $r)<option value="{{ $r }}" @selected((string) $current === (string) $r)>{{ $r }}</option>@endforeach
                    </select>
                </div>
            </div>
        @endforeach
    </div>
    @error('format_rank')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
</fieldset>

<fieldset class="mb-3">
    <legend class="fs-6 fw-semibold">{{ $you ? 'Bantuan yang kamu sukai' : 'Dukungan penyajian materi' }}</legend>
    <x-form.checkbox name="prefers_simplified_text" :label="$you ? 'Aku lebih paham dengan bahasa yang sederhana' : 'Utamakan versi bahasa sederhana'" :checked="$profile->prefers_simplified_text" />
    <x-form.checkbox name="prefers_step_by_step" :label="$you ? 'Aku suka belajar langkah demi langkah' : 'Utamakan materi yang dipecah langkah demi langkah'" :checked="$profile->prefers_step_by_step" />
</fieldset>

<x-form.select name="learning_pace" :label="$you ? 'Kecepatan belajarku' : 'Kecepatan belajar'" :options="\App\Models\StudentProfile::PACES" :value="$profile->learning_pace ?? 'normal'"
    help="Kecepatan santai memberi lebih banyak pengulangan (mis. flashcard)." />
