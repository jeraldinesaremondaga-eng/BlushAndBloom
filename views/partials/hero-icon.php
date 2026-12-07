<?php /* The drawn product icon used in the home page hero. Colored by --tone. */ ?>
<svg class="shade__icon" viewBox="0 0 120 160" fill="none" aria-hidden="true">
<?php switch ($category) {
    case 'foundation': ?>
    <rect x="52" y="6" width="16" height="12" rx="3" fill="var(--ink)"/>
    <rect x="56" y="16" width="8" height="14" fill="var(--ink)"/>
    <rect x="40" y="28" width="40" height="11" rx="3" fill="var(--ink)"/>
    <rect x="34" y="39" width="52" height="110" rx="14" fill="var(--tone)"/>
    <rect x="42" y="68" width="36" height="46" rx="4" fill="#fff" opacity=".88"/>
    <rect x="47" y="78" width="26" height="3" rx="1.5" fill="var(--ink)"/>
    <rect x="47" y="85" width="18" height="3" rx="1.5" fill="var(--ink)" opacity=".5"/>
    <rect x="40" y="47" width="5" height="92" rx="2.5" fill="#fff" opacity=".35"/>
<?php break;
    case 'lipstick': ?>
    <path d="M45 78V46c0-6 4-12 10-16l19-12v60H45Z" fill="var(--tone)"/>
    <path d="M45 46c0-6 4-12 10-16l8-5v53h-18V46Z" fill="#fff" opacity=".18"/>
    <rect x="40" y="76" width="40" height="12" rx="2" fill="#e9b7a1"/>
    <rect x="40" y="88" width="40" height="64" rx="5" fill="var(--ink)"/>
    <rect x="46" y="96" width="4" height="48" rx="2" fill="#fff" opacity=".22"/>
<?php break;
    case 'lipliner': ?>
    <g transform="rotate(32 60 82)">
        <rect x="49" y="18" width="22" height="104" fill="var(--tone)"/>
        <rect x="49" y="18" width="22" height="13" fill="var(--ink)"/>
        <rect x="54" y="36" width="3.5" height="80" rx="1.75" fill="#fff" opacity=".3"/>
        <path d="M49 122h22l-11 28-11-28Z" fill="#f1d9c4"/>
        <path d="M55 138h10l-5 12-5-12Z" fill="var(--ink)"/>
    </g>
<?php break;
    case 'blush': ?>
    <circle cx="60" cy="86" r="52" fill="var(--ink)"/>
    <circle cx="60" cy="86" r="42" fill="var(--tone)"/>
    <circle cx="60" cy="86" r="30" fill="#fff" opacity=".16"/>
    <circle cx="60" cy="86" r="16" fill="#fff" opacity=".14"/>
    <path d="M30 70c8-18 26-26 44-22" stroke="#fff" stroke-width="3" stroke-linecap="round" opacity=".4"/>
    <rect x="50" y="26" width="20" height="9" rx="3" fill="var(--ink)"/>
<?php break;
    default: ?>
    <rect x="28" y="42" width="64" height="102" rx="14" fill="var(--ink)"/>
    <rect x="37" y="51" width="46" height="84" rx="8" fill="var(--tone)"/>
    <path transform="translate(54 84)" d="M0-9 2.4-2.4 9 0 2.4 2.4 0 9-2.4 2.4-9 0-2.4-2.4Z" fill="#fff" opacity=".85"/>
    <path transform="translate(69 110) scale(.65)" d="M0-9 2.4-2.4 9 0 2.4 2.4 0 9-2.4 2.4-9 0-2.4-2.4Z" fill="#fff" opacity=".7"/>
    <path transform="translate(46 118) scale(.45)" d="M0-9 2.4-2.4 9 0 2.4 2.4 0 9-2.4 2.4-9 0-2.4-2.4Z" fill="#fff" opacity=".6"/>
<?php } ?>
</svg>
