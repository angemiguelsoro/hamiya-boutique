@php $m = $mode ?? 'especes'; @endphp
<span class="chip {{ ['especes' => 'chip-green', 'mobile_money' => 'chip-blue', 'credit' => 'chip-orange'][$m] ?? 'chip-gray' }}">{{ \App\Models\Purchase::MODES[$m] ?? $m }}</span>
