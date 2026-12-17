{{-- Foto chica del veterinario. Si no tiene foto, muestra 🩺. Uso: @include('partials.vet-avatar', ['id' => $vetId, 'size' => 32]) --}}
@php $px = $size ?? 32; @endphp
<img src="{{ route('vet.foto', $id) }}" alt="" width="{{ $px }}" height="{{ $px }}"
     class="rounded-circle align-middle" style="object-fit: cover;"
     onerror="this.replaceWith(Object.assign(document.createElement('span'),{textContent:'🩺'}))">
