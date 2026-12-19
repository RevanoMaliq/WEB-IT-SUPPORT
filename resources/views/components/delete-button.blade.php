@props(['action', 'confirm' => 'Yakin ingin menghapus data ini? Data akan dipindahkan ke Sampah.', 'label' => 'Hapus', 'small' => false])
<form method="POST" action="{{ $action }}" data-confirm="{{ $confirm }}" class="inline">
    @csrf @method('DELETE')
    <button type="submit" class="btn btn-danger {{ $small ? 'btn-sm' : '' }}"><x-icon name="trash" class="h-4 w-4" /> {{ $label }}</button>
</form>
