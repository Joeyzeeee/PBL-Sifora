<div class="flex flex-wrap gap-2 text-xs font-semibold">
    @if($facility->status === 'available')<a href="{{ route('fasilitas.show', $facility) }}" class="text-secondary hover:underline">Detail publik</a>@endif
    <a href="{{ route('admin.maintenance.calendar', ['facility' => $facility->id]) }}" class="text-secondary hover:underline">Kalender</a>
    <a href="{{ route('admin.fasilitas', ['edit' => $facility->code]) }}#facility-form" class="text-secondary hover:underline">Edit / Blokir</a>
    <form action="{{ route('admin.fasilitas.destroy', $facility) }}" method="POST" data-confirm="Hapus fasilitas {{ $facility->name }}? Jika ada riwayat penggunaan, sistem akan menolak penghapusan." data-confirm-title="Hapus Fasilitas" data-confirm-variant="danger" data-confirm-ok="Ya, Hapus">@csrf @method('DELETE')<button type="submit" class="text-red-700 hover:underline">Hapus</button></form>
</div>
