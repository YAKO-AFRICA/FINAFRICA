@php($couleur = [0 => 'secondary', 1 => 'info', 2 => 'primary', 3 => 'success', 4 => 'danger'][(int) $etape] ?? 'secondary')
<span class="badge rounded-pill text-{{ $couleur }} bg-light-{{ $couleur }} p-2 px-3">{{ \App\Support\FiltreContrats::STATUTS[(int) $etape] ?? $etape }}</span>
