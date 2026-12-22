{{-- The customer's device: dark while it waits, open while it is repaired, lit when it is ready. Drawn inline, no request. --}}
<svg class="device" viewBox="0 0 120 200" width="96" height="160" aria-hidden="true">
    <rect x="6" y="4" width="108" height="192" rx="17" fill="#8fa0af" />
    <rect x="10" y="8" width="100" height="184" rx="13" fill="#141b22" />
    @if ($look === 'lit')
        <rect x="15" y="13" width="90" height="174" rx="9" fill="#22d3ee" /><rect x="40" y="46" width="40" height="12" rx="3" fill="#fff" /><rect x="48" y="64" width="24" height="4" rx="2" fill="#fff" />
    @elseif ($look === 'open')
        <rect x="15" y="13" width="90" height="174" rx="9" fill="#2a323a" />
        <path d="M20 18h42v26H46v78H20z" fill="#1f6a55" /><path d="M25 24h16v14H25zM25 58h14v18H25zM26 86h11v11H26z" fill="#a9b2b8" /><path d="M46 24h10v10H46zM26 46h9v6h-9zM26 104h12v8H26z" fill="#141b22" />
        <circle cx="80" cy="33" r="13" fill="#141b22" /><circle cx="80" cy="33" r="6" fill="#5c6d7b" />
        <rect x="52" y="56" width="47" height="92" rx="4" fill="#141b22" /><rect x="59" y="78" width="33" height="26" fill="#c3cacf" /><rect x="20" y="158" width="80" height="20" fill="#1f6a55" /><rect x="46" y="166" width="28" height="14" rx="2" fill="#a9b2b8" />
    @elseif ($look === 'back')
        <rect x="6" y="4" width="108" height="192" rx="17" fill="#4b5c6c" /><rect x="16" y="14" width="42" height="58" rx="11" fill="#374553" /><circle cx="37" cy="31" r="10" fill="#141b22" /><circle cx="37" cy="55" r="10" fill="#141b22" />
    @else
        <path d="M15 22a9 9 0 0 1 9-9h40L22 187a7 7 0 0 1-7-7z" fill="#24303b" />
    @endif
</svg>
