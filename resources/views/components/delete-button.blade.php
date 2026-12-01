@props(['action', 'label' => 'Hapus', 'confirm' => 'Yakin ingin menghapus data ini? Tindakan tidak dapat dibatalkan.', 'size' => 'sm'])

<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" class="d-inline">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->merge(['class' => "btn btn-{$size} btn-outline-danger"]) }}>
        <i class="bi bi-trash me-1" aria-hidden="true"></i>{{ $label }}
    </button>
</form>
