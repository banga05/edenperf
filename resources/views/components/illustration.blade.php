@props(['name', 'bg' => true])
{{-- Illustrations vectorielles maison aux couleurs Eden (légères, nettes sur tous les écrans). --}}
@php $uid = 'il'.substr(md5($name.uniqid()), 0, 6); @endphp
@switch($name)

@case('hero')
<svg {{ $attributes }} viewBox="0 0 600 500" fill="none" role="img" aria-label="Tableau de bord, site web et application mobile">
    <defs>
        <filter id="{{ $uid }}s" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="14" stdDeviation="16" flood-color="#0b245f" flood-opacity=".16"/></filter>
        <linearGradient id="{{ $uid }}g" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#eef3ff"/><stop offset="1" stop-color="#dbe5ff"/></linearGradient>
        <linearGradient id="{{ $uid }}a" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#e0652a" stop-opacity=".35"/><stop offset="1" stop-color="#e0652a" stop-opacity="0"/></linearGradient>
    </defs>
    @if ($bg)<circle cx="330" cy="250" r="225" fill="url(#{{ $uid }}g)"/>@endif
    <circle cx="530" cy="70" r="26" fill="#e0652a" opacity=".9"/>
    <circle cx="70" cy="420" r="14" fill="#03329c" opacity=".25"/>

    {{-- Fenêtre navigateur : tableau de bord --}}
    <g filter="url(#{{ $uid }}s)">
        <rect x="40" y="70" width="450" height="310" rx="18" fill="#fff"/>
        <path d="M40 88a18 18 0 0 1 18-18h414a18 18 0 0 1 18 18v20H40z" fill="#f4f7ff"/>
        <circle cx="62" cy="89" r="5" fill="#ff5f57"/><circle cx="78" cy="89" r="5" fill="#febc2e"/><circle cx="94" cy="89" r="5" fill="#28c840"/>
        <rect x="120" y="82" width="150" height="14" rx="7" fill="#fff"/>
        <rect x="56" y="124" width="78" height="240" rx="12" fill="#03329c"/>
        <rect x="70" y="142" width="40" height="8" rx="4" fill="#fff" opacity=".9"/>
        <rect x="70" y="170" width="50" height="6" rx="3" fill="#fff" opacity=".45"/>
        <rect x="70" y="190" width="44" height="6" rx="3" fill="#fff" opacity=".45"/>
        <rect x="70" y="210" width="50" height="6" rx="3" fill="#e0652a"/>
        <rect x="70" y="230" width="38" height="6" rx="3" fill="#fff" opacity=".45"/>

        <rect x="148" y="124" width="100" height="62" rx="12" fill="#f4f7ff"/>
        <rect x="160" y="138" width="44" height="6" rx="3" fill="#94a3b8"/>
        <text x="160" y="170" font-family="Outfit, sans-serif" font-size="20" font-weight="600" fill="#0f172a">2,4 M</text>
        <rect x="258" y="124" width="100" height="62" rx="12" fill="#f4f7ff"/>
        <rect x="270" y="138" width="36" height="6" rx="3" fill="#94a3b8"/>
        <text x="270" y="170" font-family="Outfit, sans-serif" font-size="20" font-weight="600" fill="#0f172a">+18 %</text>
        <rect x="368" y="124" width="106" height="62" rx="12" fill="#fff4ed"/>
        <rect x="380" y="138" width="40" height="6" rx="3" fill="#fca271"/>
        <text x="380" y="170" font-family="Outfit, sans-serif" font-size="20" font-weight="600" fill="#c94f1b">312</text>

        <rect x="148" y="198" width="326" height="166" rx="12" fill="#f8faff"/>
        <path d="M164 330 L208 300 L252 312 L296 262 L340 276 L384 228 L428 240 L458 214 V348 H164Z" fill="url(#{{ $uid }}a)"/>
        <path d="M164 330 L208 300 L252 312 L296 262 L340 276 L384 228 L428 240 L458 214" stroke="#e0652a" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
        <g fill="#03329c">
            <rect x="172" y="318" width="16" height="30" rx="4" opacity=".25"/>
            <rect x="216" y="306" width="16" height="42" rx="4" opacity=".25"/>
            <rect x="260" y="296" width="16" height="52" rx="4" opacity=".25"/>
            <rect x="304" y="282" width="16" height="66" rx="4" opacity=".25"/>
            <rect x="348" y="290" width="16" height="58" rx="4" opacity=".25"/>
            <rect x="392" y="268" width="16" height="80" rx="4" opacity=".25"/>
            <rect x="436" y="258" width="16" height="90" rx="4" opacity=".25"/>
        </g>
        <circle cx="384" cy="228" r="6" fill="#fff" stroke="#e0652a" stroke-width="3"/>
        <rect x="164" y="212" width="90" height="8" rx="4" fill="#0f172a" opacity=".8"/>
    </g>

    {{-- Téléphone : commande en ligne --}}
    <g filter="url(#{{ $uid }}s)">
        <rect x="420" y="190" width="150" height="290" rx="26" fill="#0b245f"/>
        <rect x="429" y="202" width="132" height="266" rx="19" fill="#fff"/>
        <rect x="474" y="208" width="42" height="8" rx="4" fill="#0b245f"/>
        <rect x="441" y="228" width="108" height="56" rx="12" fill="#03329c"/>
        <rect x="453" y="242" width="54" height="7" rx="3.5" fill="#fff"/>
        <rect x="453" y="257" width="36" height="6" rx="3" fill="#fff" opacity=".5"/>
        <circle cx="530" cy="256" r="12" fill="#e0652a"/>
        <g>
            <rect x="441" y="296" width="108" height="40" rx="10" fill="#f4f7ff"/>
            <rect x="449" y="304" width="24" height="24" rx="7" fill="#fca271"/>
            <rect x="481" y="306" width="50" height="6" rx="3" fill="#0f172a" opacity=".7"/>
            <rect x="481" y="318" width="30" height="5" rx="2.5" fill="#94a3b8"/>
        </g>
        <g>
            <rect x="441" y="344" width="108" height="40" rx="10" fill="#f4f7ff"/>
            <rect x="449" y="352" width="24" height="24" rx="7" fill="#8eabfb"/>
            <rect x="481" y="354" width="46" height="6" rx="3" fill="#0f172a" opacity=".7"/>
            <rect x="481" y="366" width="34" height="5" rx="2.5" fill="#94a3b8"/>
        </g>
        <rect x="441" y="420" width="108" height="34" rx="17" fill="#e0652a"/>
        <rect x="468" y="433" width="54" height="8" rx="4" fill="#fff"/>
    </g>

    {{-- Notification --}}
    <g filter="url(#{{ $uid }}s)">
        <rect x="8" y="350" width="214" height="66" rx="16" fill="#fff"/>
        <circle cx="44" cy="383" r="18" fill="#dcfce7"/>
        <path d="m36 383 6 6 10-12" stroke="#16a34a" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"/>
        <text x="72" y="377" font-family="Inter, sans-serif" font-size="13" font-weight="600" fill="#0f172a">Nouvelle demande</text>
        <text x="72" y="396" font-family="Inter, sans-serif" font-size="11.5" fill="#64748b">Devis site web · à l'instant</text>
    </g>
</svg>
@break

@case('web')
<svg {{ $attributes }} viewBox="0 0 560 440" fill="none" role="img" aria-label="Site web et application mobile">
    <defs><filter id="{{ $uid }}s" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="12" stdDeviation="14" flood-color="#0b245f" flood-opacity=".15"/></filter></defs>
    @if ($bg)<circle cx="290" cy="220" r="200" fill="#eef3ff"/>@endif
    <circle cx="96" cy="70" r="18" fill="#e0652a"/>
    <g filter="url(#{{ $uid }}s)">
        <rect x="40" y="60" width="400" height="290" rx="18" fill="#fff"/>
        <path d="M40 78a18 18 0 0 1 18-18h364a18 18 0 0 1 18 18v18H40z" fill="#f4f7ff"/>
        <circle cx="60" cy="78" r="5" fill="#ff5f57"/><circle cx="76" cy="78" r="5" fill="#febc2e"/><circle cx="92" cy="78" r="5" fill="#28c840"/>
        <rect x="58" y="112" width="40" height="10" rx="5" fill="#03329c"/>
        <rect x="250" y="114" width="34" height="6" rx="3" fill="#94a3b8"/><rect x="294" y="114" width="34" height="6" rx="3" fill="#94a3b8"/><rect x="338" y="114" width="34" height="6" rx="3" fill="#94a3b8"/>
        <rect x="382" y="108" width="42" height="18" rx="9" fill="#e0652a"/>
        <rect x="58" y="146" width="190" height="16" rx="8" fill="#0f172a" opacity=".85"/>
        <rect x="58" y="170" width="150" height="16" rx="8" fill="#0f172a" opacity=".85"/>
        <rect x="58" y="200" width="170" height="7" rx="3.5" fill="#94a3b8"/>
        <rect x="58" y="214" width="140" height="7" rx="3.5" fill="#94a3b8"/>
        <rect x="58" y="238" width="86" height="26" rx="13" fill="#03329c"/>
        <rect x="152" y="238" width="76" height="26" rx="13" fill="#fff" stroke="#cbd5e1"/>
        <rect x="262" y="142" width="160" height="124" rx="14" fill="#dbe5ff"/>
        <circle cx="342" cy="196" r="30" fill="#fff"/>
        <path d="M330 196l8 8 16-18" stroke="#03329c" stroke-width="5" stroke-linecap="round" stroke-linejoin="round"/>
        <rect x="58" y="286" width="112" height="48" rx="10" fill="#f8faff"/>
        <rect x="184" y="286" width="112" height="48" rx="10" fill="#f8faff"/>
        <rect x="310" y="286" width="112" height="48" rx="10" fill="#f8faff"/>
        <rect x="70" y="298" width="22" height="22" rx="6" fill="#fca271"/><rect x="196" y="298" width="22" height="22" rx="6" fill="#8eabfb"/><rect x="322" y="298" width="22" height="22" rx="6" fill="#fca271"/>
        <rect x="100" y="302" width="56" height="6" rx="3" fill="#94a3b8"/><rect x="226" y="302" width="56" height="6" rx="3" fill="#94a3b8"/><rect x="352" y="302" width="56" height="6" rx="3" fill="#94a3b8"/>
    </g>
    <g filter="url(#{{ $uid }}s)">
        <rect x="392" y="170" width="134" height="250" rx="24" fill="#0b245f"/>
        <rect x="400" y="181" width="118" height="228" rx="18" fill="#fff"/>
        <rect x="441" y="187" width="36" height="7" rx="3.5" fill="#0b245f"/>
        <rect x="410" y="206" width="98" height="62" rx="12" fill="#dbe5ff"/>
        <rect x="410" y="280" width="70" height="9" rx="4.5" fill="#0f172a" opacity=".85"/>
        <rect x="410" y="296" width="92" height="6" rx="3" fill="#94a3b8"/>
        <rect x="410" y="308" width="80" height="6" rx="3" fill="#94a3b8"/>
        <rect x="410" y="330" width="98" height="30" rx="15" fill="#25D366"/>
        <rect x="436" y="342" width="46" height="6" rx="3" fill="#fff"/>
        <rect x="410" y="368" width="98" height="30" rx="15" fill="#03329c"/>
        <rect x="436" y="380" width="46" height="6" rx="3" fill="#fff"/>
    </g>
</svg>
@break

@case('formations')
<svg {{ $attributes }} viewBox="0 0 560 440" fill="none" role="img" aria-label="Formation informatique sur ordinateur">
    <defs><filter id="{{ $uid }}s" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="12" stdDeviation="14" flood-color="#0b245f" flood-opacity=".15"/></filter></defs>
    @if ($bg)<circle cx="280" cy="220" r="200" fill="#fff4ed"/>@endif
    <circle cx="470" cy="60" r="20" fill="#03329c" opacity=".85"/>
    <g filter="url(#{{ $uid }}s)">
        <rect x="90" y="70" width="380" height="240" rx="16" fill="#0b245f"/>
        <rect x="102" y="82" width="356" height="216" rx="8" fill="#fff"/>
        <path d="M60 318h440l-24 30H84z" fill="#cbd5e1"/>
        <rect x="60" y="310" width="440" height="12" rx="6" fill="#e2e8f0"/>
        {{-- Tableur --}}
        <rect x="114" y="94" width="160" height="192" rx="6" fill="#f8faff"/>
        <rect x="114" y="94" width="160" height="22" rx="6" fill="#16a34a" opacity=".9"/>
        <g stroke="#e2e8f0" stroke-width="1.5">
            <path d="M114 138h160M114 160h160M114 182h160M114 204h160M114 226h160M114 248h160M114 270h160"/>
            <path d="M154 116v170M194 116v170M234 116v170"/>
        </g>
        <rect x="160" y="166" width="68" height="14" rx="2" fill="none" stroke="#16a34a" stroke-width="2.5"/>
        {{-- Code --}}
        <rect x="286" y="94" width="160" height="192" rx="6" fill="#0f172a"/>
        <rect x="298" y="110" width="40" height="7" rx="3.5" fill="#e0652a"/><rect x="344" y="110" width="60" height="7" rx="3.5" fill="#8eabfb"/>
        <rect x="310" y="128" width="70" height="7" rx="3.5" fill="#cbd5e1" opacity=".7"/>
        <rect x="310" y="146" width="50" height="7" rx="3.5" fill="#fca271"/><rect x="366" y="146" width="50" height="7" rx="3.5" fill="#cbd5e1" opacity=".7"/>
        <rect x="322" y="164" width="84" height="7" rx="3.5" fill="#8eabfb"/>
        <rect x="322" y="182" width="60" height="7" rx="3.5" fill="#cbd5e1" opacity=".7"/>
        <rect x="310" y="200" width="30" height="7" rx="3.5" fill="#fca271"/>
        <rect x="298" y="218" width="20" height="7" rx="3.5" fill="#e0652a"/>
        <rect x="298" y="244" width="136" height="28" rx="6" fill="#16a34a" opacity=".25"/>
        <rect x="308" y="254" width="70" height="7" rx="3.5" fill="#4ade80"/>
    </g>
    {{-- Bulle + chapeau --}}
    <g filter="url(#{{ $uid }}s)">
        <rect x="24" y="200" width="150" height="64" rx="16" fill="#fff"/>
        <circle cx="56" cy="232" r="18" fill="#03329c"/>
        <path d="M46 230l10-6 10 6-10 6z" fill="#fff"/><path d="M50 233v6c3 3 9 3 12 0v-6" stroke="#fff" stroke-width="2.5" fill="none"/>
        <rect x="84" y="220" width="70" height="8" rx="4" fill="#0f172a" opacity=".8"/>
        <rect x="84" y="236" width="50" height="6" rx="3" fill="#94a3b8"/>
    </g>
    <g filter="url(#{{ $uid }}s)">
        <rect x="390" y="350" width="150" height="58" rx="16" fill="#fff"/>
        <g fill="#f59e0b"><path d="M412 371l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/><path d="M436 371l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/><path d="M460 371l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/><path d="M484 371l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/><path d="M508 371l3 6 7 1-5 5 1 7-6-3-6 3 1-7-5-5 7-1z"/></g>
    </g>
</svg>
@break

@case('dashboards')
<svg {{ $attributes }} viewBox="0 0 560 440" fill="none" role="img" aria-label="Tableau de bord Excel avec indicateurs et graphiques">
    <defs>
        <filter id="{{ $uid }}s" x="-20%" y="-20%" width="140%" height="150%"><feDropShadow dx="0" dy="12" stdDeviation="14" flood-color="#0b245f" flood-opacity=".15"/></filter>
    </defs>
    @if ($bg)<circle cx="280" cy="220" r="200" fill="#eef3ff"/>@endif
    <circle cx="80" cy="380" r="16" fill="#e0652a"/>
    <g filter="url(#{{ $uid }}s)">
        <rect x="50" y="50" width="420" height="300" rx="18" fill="#fff"/>
        <rect x="50" y="50" width="420" height="40" rx="18" fill="#16a34a"/>
        <rect x="50" y="72" width="420" height="18" fill="#16a34a"/>
        <rect x="70" y="64" width="22" height="16" rx="3" fill="#fff"/>
        <text x="80" y="76.5" font-family="Inter, sans-serif" font-size="11" font-weight="700" fill="#16a34a" text-anchor="middle">X</text>
        <rect x="102" y="67" width="120" height="9" rx="4.5" fill="#fff" opacity=".85"/>
        {{-- KPI --}}
        <g font-family="Outfit, sans-serif">
            <rect x="70" y="106" width="118" height="64" rx="12" fill="#eef3ff"/>
            <text x="84" y="128" font-size="11" fill="#64748b" font-family="Inter, sans-serif">Ventes du mois</text>
            <text x="84" y="156" font-size="21" font-weight="600" fill="#03329c">8,6 M</text>
            <rect x="200" y="106" width="118" height="64" rx="12" fill="#fff4ed"/>
            <text x="214" y="128" font-size="11" fill="#64748b" font-family="Inter, sans-serif">Trésorerie</text>
            <text x="214" y="156" font-size="21" font-weight="600" fill="#c94f1b">3,1 M</text>
            <rect x="330" y="106" width="120" height="64" rx="12" fill="#f0fdf4"/>
            <text x="344" y="128" font-size="11" fill="#64748b" font-family="Inter, sans-serif">Stock à jour</text>
            <text x="344" y="156" font-size="21" font-weight="600" fill="#15803d">96 %</text>
        </g>
        {{-- Barres --}}
        <rect x="70" y="184" width="240" height="150" rx="12" fill="#f8faff"/>
        <g>
            <rect x="92" y="268" width="20" height="48" rx="5" fill="#8eabfb"/>
            <rect x="124" y="244" width="20" height="72" rx="5" fill="#8eabfb"/>
            <rect x="156" y="256" width="20" height="60" rx="5" fill="#8eabfb"/>
            <rect x="188" y="222" width="20" height="94" rx="5" fill="#03329c"/>
            <rect x="220" y="236" width="20" height="80" rx="5" fill="#8eabfb"/>
            <rect x="252" y="210" width="20" height="106" rx="5" fill="#e0652a"/>
        </g>
        <rect x="88" y="198" width="80" height="7" rx="3.5" fill="#0f172a" opacity=".75"/>
        {{-- Anneau --}}
        <rect x="322" y="184" width="128" height="150" rx="12" fill="#f8faff"/>
        <circle cx="386" cy="262" r="40" stroke="#dbe5ff" stroke-width="16"/>
        <circle cx="386" cy="262" r="40" stroke="#03329c" stroke-width="16" stroke-dasharray="150 252" transform="rotate(-90 386 262)"/>
        <circle cx="386" cy="262" r="40" stroke="#e0652a" stroke-width="16" stroke-dasharray="60 252" stroke-dashoffset="-150" transform="rotate(-90 386 262)"/>
        <rect x="338" y="198" width="60" height="7" rx="3.5" fill="#0f172a" opacity=".75"/>
    </g>
    <g filter="url(#{{ $uid }}s)">
        <rect x="370" y="320" width="166" height="70" rx="16" fill="#fff"/>
        <circle cx="402" cy="355" r="18" fill="#fee2e2"/>
        <path d="M402 345v12M402 363v1" stroke="#dc2626" stroke-width="3.5" stroke-linecap="round"/>
        <text x="430" y="350" font-family="Inter, sans-serif" font-size="12.5" font-weight="600" fill="#0f172a">Alerte stock</text>
        <text x="430" y="368" font-family="Inter, sans-serif" font-size="11" fill="#64748b">3 produits à commander</text>
    </g>
</svg>
@break

@case('school')
<svg {{ $attributes }} viewBox="0 0 640 360" fill="none" role="img" aria-label="Logiciel de gestion scolaire">
    <rect width="640" height="360" fill="#f8faff"/>
    <rect x="0" y="0" width="130" height="360" fill="#03329c"/>
    <rect x="22" y="26" width="70" height="12" rx="6" fill="#fff"/>
    <g fill="#fff" opacity=".5"><rect x="22" y="70" width="80" height="8" rx="4"/><rect x="22" y="96" width="64" height="8" rx="4"/><rect x="22" y="122" width="74" height="8" rx="4"/><rect x="22" y="148" width="60" height="8" rx="4"/></g>
    <rect x="22" y="96" width="64" height="8" rx="4" fill="#e0652a"/>
    <rect x="160" y="26" width="180" height="16" rx="8" fill="#0f172a" opacity=".8"/>
    <g font-family="Outfit, sans-serif">
        <rect x="160" y="62" width="140" height="74" rx="12" fill="#fff" stroke="#e2e8f0"/>
        <text x="176" y="88" font-size="12" fill="#64748b" font-family="Inter, sans-serif">Élèves inscrits</text>
        <text x="176" y="118" font-size="24" font-weight="600" fill="#03329c">842</text>
        <rect x="314" y="62" width="140" height="74" rx="12" fill="#fff" stroke="#e2e8f0"/>
        <text x="330" y="88" font-size="12" fill="#64748b" font-family="Inter, sans-serif">Scolarité payée</text>
        <text x="330" y="118" font-size="24" font-weight="600" fill="#15803d">91 %</text>
        <rect x="468" y="62" width="148" height="74" rx="12" fill="#fff" stroke="#e2e8f0"/>
        <text x="484" y="88" font-size="12" fill="#64748b" font-family="Inter, sans-serif">Impayés</text>
        <text x="484" y="118" font-size="24" font-weight="600" fill="#c94f1b">27</text>
    </g>
    <rect x="160" y="152" width="456" height="184" rx="12" fill="#fff" stroke="#e2e8f0"/>
    <rect x="160" y="152" width="456" height="34" rx="12" fill="#eef3ff"/>
    <g fill="#94a3b8">
        <rect x="178" y="166" width="70" height="7" rx="3.5"/><rect x="300" y="166" width="50" height="7" rx="3.5"/><rect x="420" y="166" width="60" height="7" rx="3.5"/><rect x="530" y="166" width="50" height="7" rx="3.5"/>
    </g>
    @foreach ([204, 238, 272, 306] as $i => $y)
        <rect x="178" y="{{ $y }}" width="{{ [96, 80, 104, 88][$i] }}" height="8" rx="4" fill="#0f172a" opacity=".7"/>
        <rect x="300" y="{{ $y }}" width="40" height="8" rx="4" fill="#94a3b8"/>
        <rect x="420" y="{{ $y }}" width="56" height="8" rx="4" fill="#94a3b8"/>
        <rect x="524" y="{{ $y - 5 }}" width="62" height="18" rx="9" fill="{{ $i === 2 ? '#fee2e2' : '#dcfce7' }}"/>
        <rect x="536" y="{{ $y }}" width="38" height="8" rx="4" fill="{{ $i === 2 ? '#dc2626' : '#16a34a' }}" opacity=".7"/>
    @endforeach
</svg>
@break

@endswitch
