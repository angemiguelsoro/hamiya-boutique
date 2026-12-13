@php $s = $credit->status(); @endphp
<span class="chip {{ ['Soldé' => 'chip-green', 'En retard' => 'chip-red', 'Partiel' => 'chip-blue', 'En cours' => 'chip-orange'][$s] }}">{{ $s }}</span>
