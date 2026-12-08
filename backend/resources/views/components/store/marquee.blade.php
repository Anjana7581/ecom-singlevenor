@props(['items' => [], 'variant' => 'top'])

@php
    $list = collect($items)->filter()->values()->all();
    if (empty($list)) $list = ['FREE SHIPPING ON ALL ORDERS'];
    $loop = array_merge($list, $list);

    $styles = [
        'top' => [
            'wrap'  => 'background:#fff;color:#000;padding:8px 0;font-size:12px;letter-spacing:1.5px;font-weight:600;text-transform:uppercase;',
            'sep'   => 'color:#fbbf24;',
            'speed' => '18s',
            'dir'   => 'normal',
        ],
        'mid' => [
            'wrap'  => 'background:#fff;color:#111;border-top:1px solid #e5e7eb;border-bottom:1px solid #e5e7eb;padding:16px 0;font-size:20px;letter-spacing:0.5px;font-weight:700;text-transform:uppercase;',
            'sep'   => 'color:#ee2a7b;',
            'speed' => '28s',
            'dir'   => 'reverse',
        ],
        'bottom' => [
            'wrap'  => 'background:linear-gradient(90deg,#111827,#7c3aed,#db2777);color:#fff;padding:14px 0;font-size:15px;letter-spacing:1px;font-weight:700;text-transform:uppercase;',
            'sep'   => 'color:#fde68a;',
            'speed' => '22s',
            'dir'   => 'normal',
        ],
    ];
    $st = $styles[$variant] ?? $styles['top'];
@endphp

<div style="overflow:hidden;white-space:nowrap;{{ $st['wrap'] }}">
  <div style="display:inline-flex;animation:marquee-{{ $variant }} {{ $st['speed'] }} linear infinite;animation-direction:{{ $st['dir'] }};will-change:transform;">
    @foreach ($loop as $item)
      <span style="padding:0 28px;white-space:nowrap;">{{ $item }} </span>
    @endforeach
  </div>
</div>

<style>
  @keyframes marquee-top { from { transform:translateX(0); } to { transform:translateX(-50%); } }
  @keyframes marquee-mid { from { transform:translateX(0); } to { transform:translateX(-50%); } }
  @keyframes marquee-bottom { from { transform:translateX(0); } to { transform:translateX(-50%); } }
</style>