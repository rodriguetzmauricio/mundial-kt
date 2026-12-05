<?php
declare(strict_types=1);

/**
 * Actualiza los datos del Mundial de Kill Team 2026 (Best Coast Pairings)
 * desde la API pública de BCP y regenera datos.json + index.html.
 *
 * Uso:  php actualizar.php
 * Abre: http://localhost/ReconciliacionesAutomatizadas/mundial-killteam/index.html
 */

const API_BASE = 'https://newprod-api.bestcoastpairings.com/v1';
const CLIENT_ID = 'web-app';

// ------------------------------------------------------------------
// CONFIGURACION
// ------------------------------------------------------------------

const EVENT_ID = 'OCYmsVJfUvMj';

/**
 * Jugadores a seguir (userId de BCP o "Nombre Apellido" tal como aparece).
 * Si la lista esta vacia se usa el GRUPO de abajo como filtro.
 */
const JUGADORES_SEGUIDOS = [
    'Juampi Rodriguez',           // LUF Argentina - Exaction Squad
    'Sebastián del Castillo',     // LUF Argentina - Wrecka Krew
    'Marcos Bandeo',              // BKT - Buenos Kill Teams - Sanctifiers
    'Valentino Santoro',          // BKT - Buenos Kill Teams - Wolf Scouts
    'Luciano Ruben',              // Kill Team Cordoba - Spectre Squad
    'Lucas Hrubisiuk',            // Errantes del Oeste - Chaos Cult
    'Diego Linares Font',         // LudusGS Team - Fellgor Ravagers
    'Alejandro Sparano',          // EL ALTILLO - Imperial Navy Breachers
    'Agustin Begorre',            // Oktoberol - Tempestus Aquilons
    'Franco Emiliozzi Regueira',  // Oktoberol - Deathwatch
];

/** Grupo de respaldo cuando JUGADORES_SEGUIDOS esta vacio, y para sudamerica.html. */
const GRUPO_FALLBACK = 'South America';

/** Nombre que aparece bajo la foto del DT (dt.jpg). */
const DT_NOMBRE = 'DT Carlos Irala';

/** Figus por jugador (ruta relativa). Los que no tienen figu muestran placeholder. */
const FIGUS = [
    'Juampi Rodriguez'          => 'figus/juampi-rodriguez.jpeg',
    'Sebastián del Castillo'    => 'figus/sebastian-del-castillo.jpeg',
    'Luciano Ruben'             => 'figus/luciano-ruben.jpeg',
    'Lucas Hrubisiuk'           => 'figus/lucas-hrubisiuk.jpeg',
    'Diego Linares Font'        => 'figus/diego-linares-font.jpeg',
    'Alejandro Sparano'         => 'figus/alejandro-sparano.jpeg',
    'Agustin Begorre'           => 'figus/agustin-begorre.jpeg',
    'Valentino Santoro'         => 'figus/valentino-santoro.jpeg',
    'Marcos Bandeo'             => 'figus/marcos-bandeo.jpeg',
    'Franco Emiliozzi Regueira' => 'figus/franco-emiliozzi-regueira.jpeg',
];

/** Figu del manager (se muestra como tarjeta especial). */
const FIGU_MANAGER = 'figus/manager-tapia.jpeg';
const MANAGER_NOMBRE = 'El Pibe Tapia';

/** Estadistica pelada: cuantos pelados hay en el evento (contados a mano). */
const PELEADOS = 29;

/**
 * Noticias de ultimo momento (estilo portal). Frases que se deslizan en
 * la barra roja de arriba. Vacio = no se muestra la barra.
 */
const NOTICIAS = [
    'DIA 2 AL ROJO VIVO: la seleccion entra a la ronda 5 con Franco Emiliozzi 3-0-1 como bandera y el 2do puesto del grupo 6 en la mesa 🇦🇷🔥',
    'SE CUMPLIO EL PRESAGIO: Paul Brumby, el ponja de las etiquetas ajenas, derrota a Franco 9-7 en la ronda 4 — el grupo 6 queda en vilo 😤',
    'PARTIDAZO EN LA MESA 120: Diego Linares (6 TP, el mejor OW% del grupo 13) contra Kieran Leeks (9 TP) — el boleto al Championship se juega AHÍ 💥',
    'DE FIESTA A FIESTA: Valentino Santoro sigue divirtiendose y sumando experiencia para la seleccion — lo que queda del mundial es puro amor por el hobby 🎉🇦🇷',
    'REPASO DEL MISTERIO: se confirmo que el rival de la mesa 141 jugo TODA la jornada 1 con etiquetas de papel — la UEFA antitrampas sigue sumando evidencia 😱',
    'ORDEN Y PROGRESO: Irala y Tapia llegaron por fin a un acuerdo — la inclusion problematica se canjea por una caja de Quilmes y dos milongas 🤝🍺',
    'LA MAQUINA DE LUF: Sebastian del Castillo responde al 0-1 inicial con 32 puntos en dos rondas y pelea hasta el final en el grupo 16 💪',
    'CONTEO OFICIAL DE PELADOS: se mantiene en 29 pese a dos avistamientos no confirmados cerca del stand de pinturas 🥚🕵️',
    'JUAMPI Y LA VENGANZA: tras el marroqui no confirmado de las afueras, Juampi promete "cerrar el mundial con dignidad" — el grupo 1 mira 👀',
    'RECUERDO DORADO: el 20-9 de Lucas Hrubisiuk a Aaron Fleming sigue siendo el arrastre de la seleccion en lo que va del torneo 💥🇦🇷',
];

/** Imagenes grupales para la pagina de figus. */
const FIGUS_GRUPALES = [
    'figus/grupal-1.jpeg',
    'figus/grupal-2.jpeg',
    'figus/grupal-percepcion.jpeg',
];

/** Cada cuantos segundos expiran los datos cacheados en datos.json (por si se abre via web). */
const CACHE_SEGUNDOS = 120;

/**
 * Cronograma oficial (player pack WCW 2026 - Kill Team).
 * [ronda, dia, hora Barcelona (CET), ronda => marcada como actual]
 * Hora Argentina = Barcelona - 4h (diciembre, CET sin DST).
 */
const HORARIOS = [
    // dia => [etiqueta, ronda, hora inicio BCN]
    ['Jueves 3/12',  1, '10:00'],
    ['Jueves 3/12',  2, '14:00'],
    ['Jueves 3/12',  3, '17:30'],
    ['Viernes 4/12', 4, '09:00'],
    ['Viernes 4/12', 5, '13:00'],
    ['Viernes 4/12', 6, '16:30'],
    ['Sábado 5/12',  7, '09:00'],
    ['Sábado 5/12',  8, '13:00'],
    ['Sábado 5/12',  9, '16:30'],
    ['Domingo 6/12', 10, '10:00'],
    ['Domingo 6/12', 11, '14:30'],
];

// ------------------------------------------------------------------

function apiGet(string $path, array $query = []): array
{
    $url = API_BASE . $path;
    if ($query) {
        $url .= '?' . http_build_query($query);
    }

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => [
            'client-id: ' . CLIENT_ID,
            'Accept: application/json',
        ],
    ]);
    $body = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($body === false) {
        throw new RuntimeException("cURL error en $url: $err");
    }
    $json = json_decode($body, true);
    if (!is_array($json)) {
        throw new RuntimeException("Respuesta no-JSON (HTTP $code) en $url");
    }
    return $json;
}

function nombreCompleto(array $p): string
{
    return trim(($p['firstName'] ?? '') . ' ' . ($p['lastName'] ?? ''));
}

/** Descarga el roster y los pairings de todas las rondas disponibles. */
function fetchEvento(): array
{
    $evento = apiGet('/events/' . EVENT_ID);
    $roster = apiGet('/events/' . EVENT_ID . '/players');

    $pairings = [];
    $round = 1;
    while ($round <= 30) {
        $res = apiGet('/pairings', [
            'eventId'     => EVENT_ID,
            'pairingType' => 'Pairing',
            'round'       => $round,
            'limit'       => 500,
        ]);
        $data = $res['data'] ?? [];
        if (!$data) {
            break;
        }
        $pairings = array_merge($pairings, $data);
        $round++;
    }

    return [$evento, $roster, $pairings];
}

/**
 * Arma la estructura de datos final.
 * $seguidos es mapa userId => true (jugadores que mostramos).
 */
function construirDatos(array $evento, array $roster, array $pairings, array $seguidos): array
{
    $jugadores = [];
    $paisMap = [];
    foreach ($roster['active'] ?? [] as $p) {
        $paisMap[$p['id'] ?? ''] = $p['groupName'] ?? '';
        $uid = $p['id'] ?? null;
        if ($uid === null) {
            continue;
        }
        if ($seguidos && !isset($seguidos[$uid])) {
            continue;
        }
        $jugadores[$uid] = [
            'userId'   => $p['userId'] ?? ($p['user']['id'] ?? ''),
            'nombre'   => nombreCompleto($p['user'] ?? []),
            'grupo'    => $p['extendedGroupName'] ?? ($p['groupName'] ?? ''),
            'pais'     => $p['groupName'] ?? '',
            'equipo'   => $p['team']['name'] ?? '',
            'faction'  => $p['faction']['name'] ?? '',
            'dropped'  => (bool)($p['dropped'] ?? false),
            'rondas'   => [],
        ];
    }

    foreach ($pairings as $pr) {
        $round = $pr['round'] ?? null;
        if ($round === null) {
            continue;
        }
        foreach ([1, 2] as $slot) {
            $pid = $pr['player' . $slot . 'Id'] ?? null;
            if ($pid === null || !isset($jugadores[$pid])) {
                continue;
            }
            $oppSlot = $slot === 1 ? 2 : 1;
            $opp     = $pr['player' . $oppSlot] ?? null;
            $meta    = $pr['metaData'] ?? [];

            $gp  = $meta['p' . $slot . '-gamePoints'] ?? null;
            $gpr = $meta['p' . $slot . '-gameResult'] ?? null;
            if ($opp === null) {
                $resultado = 'BYE';
            } elseif ($gpr !== null) {
                $resultado = ['L', 'T', 'W'][(int)$gpr] ?? '?';
            } else {
                $resultado = 'PENDING';
            }

            $jugadores[$pid]['rondas'][$round] = [
                'ronda'     => $round,
                'mesa'      => $pr['table'] ?? null,
                'oponente'  => $opp !== null ? nombreCompleto($opp) : null,
                'opPais'    => $opp !== null ? ($paisMap[$opp['id']] ?? '') : '',
                'opArmy'    => $opp['army']['name'] ?? null,
                'army'      => $pr['player' . $slot]['army']['name'] ?? ($jugadores[$pid]['faction'] ?? null),
                'pts'       => $gp !== null ? (int)$gp : null,
                'oppPts'    => isset($meta['p' . $oppSlot . '-gamePoints']) ? (int)$meta['p' . $oppSlot . '-gamePoints'] : null,
                'resultado' => $resultado,
            ];
        }
    }

    foreach ($jugadores as &$j) {
        ksort($j['rondas']);
        $w = $l = $t = $pts = $jugados = 0;
        foreach ($j['rondas'] as $r) {
            if ($r['resultado'] === 'W') { $w++; $jugados++; }
            elseif ($r['resultado'] === 'L') { $l++; $jugados++; }
            elseif ($r['resultado'] === 'T') { $t++; $jugados++; }
            if ($r['pts'] !== null) { $pts += $r['pts']; }
        }
        $j['record']   = ['W' => $w, 'T' => $t, 'L' => $l];
        $j['tp']       = $w * 3 + $t;
        $j['gamePts']  = $pts;
        $j['jugados']  = $jugados;
    }
    unset($j);

    usort($jugadores, static function ($a, $b) {
        return [$b['tp'], $b['gamePts']] <=> [$a['tp'], $a['gamePts']];
    });

    return [
        'evento' => [
            'id'           => $evento['id'] ?? EVENT_ID,
            'nombre'       => $evento['name'] ?? '',
            'rondaActual'  => $evento['currentRound'] ?? null,
            'rondasTotal'  => $evento['numberOfRounds'] ?? null,
            'ubicacion'    => trim(($evento['city'] ?? '') . ', ' . ($evento['country'] ?? ''), ', '),
        ],
        'actualizado'  => date('c'),
        'jugadores'    => array_values($jugadores),
    ];
}

// ------------------------------------------------------------------
// Generador de index.html
// ------------------------------------------------------------------

/**
 * El HTML es estatico y se actualiza SOLO: el navegador consulta la API
 * de BCP en vivo (tiene CORS abierto). La lista de jugadores queda
 * embebida (los ids de jugador son estables).
 */
function generarHtml(bool $sudamerica = false): string
{
    $jugadores = json_encode(SEGUIDOS_HTML($sudamerica ? 'grupo' : 'lista'), JSON_UNESCAPED_UNICODE);
    $dtFoto = '';
    if (is_file(__DIR__ . '/dt.jpg')) {
        $dtFoto = 'data:image/jpeg;base64,' . base64_encode((string)file_get_contents(__DIR__ . '/dt.jpg'));
    }
    $dtNOMBRE = htmlspecialchars(DT_NOMBRE, ENT_QUOTES);
    $titulo = $sudamerica
        ? 'Mundial Kill Team 2026 &mdash; Sudam&eacute;rica &#127758;'
        : 'Mundial Kill Team 2026 &mdash; Selecci&oacute;n Argentina <span class="sol">&#127765;</span>';
    $totalLbl = $sudamerica ? 'Total Sudam&eacute;rica' : 'Total selecci&oacute;n';
    $vota = $sudamerica ? 'false' : 'true';
    $pelados = PELEADOS;
    if (NOTICIAS) {
        $notasJson = json_encode(array_values(NOTICIAS), JSON_UNESCAPED_UNICODE);
        $tickerHtml = '<div class="ticker" data-notas=\'' . $notasJson . '\'><span class="tlbl">&#128680; &Uacute;LTIMO MOMENTO</span>'
            . '<span class="tnota" id="tnota"></span>'
            . '<span class="tnav"><b class="tbtn" onclick="nextNota(-1)">&#9664;</b><b class="tcont" id="tcont"></b><b class="tbtn" onclick="nextNota(1)">&#9654;</b></span></div>';
    } else {
        $tickerHtml = '';
    }
    $horariosHtml = horariosHtml();
    return <<<HTML
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>$titulo</title>
<style>
:root{--bg:#0f1117;--panel:#161925;--line:#262a3c;--txt:#e8eaf2;--mut:#98a0b8;--win:#5dd39e;--loss:#e06c75;--tie:#e5c07b;--pend:#565d75;--celeste:#74acdf;--sol:#f6b40e}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--txt);font:14px/1.45 system-ui,'Segoe UI',Arial}
.flag{display:flex;height:8px}
.flag span{flex:1}
.flag .f1{background:var(--celeste)}
.flag .f2{background:#fff}
.flag .f3{background:var(--celeste)}
.wrap{max-width:1150px;margin:0 auto;padding:20px 14px}
h1{font-size:20px;margin:6px 0 2px}
h1 .sol{color:var(--sol)}
.head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
.dtbox{text-align:center;flex-shrink:0}
.dtbox img{width:112px;height:112px;border-radius:50%;object-fit:cover;border:4px solid var(--celeste);box-shadow:0 0 0 3px var(--sol)}
.dtbox .dtlbl{display:inline-block;margin-top:7px;background:var(--celeste);color:#0f1117;font-weight:800;font-size:13px;letter-spacing:.08em;border-radius:7px;padding:3px 13px}
.dtbox .dtnombre{display:block;font-size:12px;color:var(--mut);margin-top:4px}
.meta{color:var(--mut);font-size:12.5px;margin-bottom:14px}
.status{display:flex;gap:8px;flex-wrap:wrap;margin:-6px 0 14px;font-size:12.5px}
.stchip{background:var(--panel);border:1px solid var(--line);border-radius:8px;padding:4px 11px;color:var(--txt)}
.stchip .ronda{color:var(--celeste);font-weight:700}
.stchip .pend{color:var(--sol);font-weight:700}
.stchip.espera{color:var(--mut);border-style:dashed}
details.horario{margin:-4px 0 14px;font-size:12.5px}
details.horario summary{cursor:pointer;color:var(--mut);margin-bottom:6px}
details.horario table{font-size:12.5px;background:var(--panel);border:1px solid var(--line);border-radius:8px;max-width:520px}
details.horario td,details.horario th{padding:4px 12px;text-align:left}
details.horario tbody tr.ahora{background:rgba(116,172,223,.15)}
details.horario tbody tr.ahora td b{color:var(--celeste)}
.hnota{color:var(--mut);font-size:11px;margin-top:6px}
.resumen{display:flex;gap:10px;flex-wrap:wrap;margin:0 0 14px}
.ticker{display:flex;align-items:stretch;background:#7a1d1d;border:1px solid #a33;border-radius:9px;overflow:hidden;margin:-4px 0 14px}
.ticker .tlbl{background:#4d0f0f;color:#ffd9d9;padding:7px 12px;font-weight:800;font-size:11px;white-space:nowrap;letter-spacing:.06em;display:flex;align-items:center}
.ticker .tnota{flex:1;display:flex;align-items:center;padding:7px 12px;color:#fff;font-size:12.5px;font-weight:600;overflow:hidden;white-space:nowrap;text-overflow:ellipsis}
.ticker .tnav{display:flex;align-items:center;gap:4px;padding:0 10px;background:#4d0f0f}
.ticker .tbtn{cursor:pointer;color:#fff;font-size:12px;padding:2px 7px;border-radius:6px;background:rgba(255,255,255,.12);user-select:none}
.ticker .tbtn:hover{background:rgba(255,255,255,.28)}
.ticker .tcont{color:#ffd9d9;font-size:10.5px;font-weight:700;min-width:34px;text-align:center;font-variant-numeric:tabular-nums}
.chip{background:var(--panel);border:1px solid var(--line);border-top:3px solid var(--celeste);border-radius:9px;padding:8px 16px;text-align:center;min-width:86px}
.chip b{display:block;font-size:20px;font-variant-numeric:tabular-nums}
.chip span{font-size:10.5px;color:var(--mut);text-transform:uppercase;letter-spacing:.06em}
.chip.w b{color:var(--win)}
.chip.t b{color:var(--tie)}
.chip.l b{color:var(--loss)}
.chip.tp{border-top-color:var(--sol)}
.chip.tp b{color:var(--sol)}
table{border-collapse:separate;border-spacing:0;width:100%;background:var(--panel);border:1px solid var(--line);border-radius:10px;overflow:hidden;font-size:13px}
th,td{padding:7px 9px;text-align:center;border-bottom:1px solid var(--line);white-space:nowrap}
th{background:#12141f;color:var(--mut);font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.05em}
th.left,td.left{text-align:left}
tbody tr:last-child td{border-bottom:none}
tbody tr:hover td{background:#1b1f30}
tr.ni td{opacity:.55}
.pname{font-weight:700}
.team{display:block;font-size:11px;color:var(--mut);font-weight:400}
.pill{display:inline-block;min-width:46px;text-align:center;border-radius:7px;padding:2px 7px;font-weight:700;font-size:12px;font-variant-numeric:tabular-nums}
.pill.W{background:rgba(93,211,158,.16);color:var(--win)}
.pill.L{background:rgba(224,108,117,.16);color:var(--loss)}
.pill.T{background:rgba(229,192,123,.18);color:var(--tie)}
.pill.BYE{background:rgba(86,93,117,.25);color:var(--pend)}
.pill.P{background:rgba(116,172,223,.14);color:var(--celeste)}
td.tp{font-weight:800;font-size:14px;font-variant-numeric:tabular-nums}
td.rec{color:var(--mut);font-size:12.5px;font-variant-numeric:tabular-nums}
.btnfac{background:var(--panel);color:var(--celeste);border:1px solid var(--line);border-radius:9px;padding:9px 18px;font-size:14px;font-weight:700;cursor:pointer}
.btnfac:hover{border-color:var(--celeste)}
#facsec table td:first-child{min-width:170px}
.r1 td{border-top:2px solid var(--line)}
footer{color:var(--mut);font-size:11.5px;margin-top:12px}
td.vota{min-width:118px}
.vbtn{display:inline-block;min-width:30px;text-align:center;border-radius:6px;padding:2px 6px;margin:1px;font-size:11.5px;background:rgba(116,172,223,.12);color:var(--celeste);cursor:pointer;user-select:none}
.vbtn:hover{background:rgba(116,172,223,.25)}
.vbtn b{font-variant-numeric:tabular-nums}
.vbtn.sel{background:var(--celeste);color:#0f1117}
.vbtn.fin{background:rgba(86,93,117,.25);color:var(--mut);cursor:default}
.vres{font-size:11px;font-weight:700;display:inline-block;margin-bottom:2px}
.vres.W{color:var(--win)}
.vres.T{color:var(--tie)}
.vres.L{color:var(--loss)}
#err{color:var(--loss);padding:10px;display:none}
</style>
</head>
<body>
<div class="flag"><span class="f1"></span><span class="f2"></span><span class="f3"></span></div>
<div class="wrap">
<div class="head">
  <div>
    <h1><span class="sol">&#127942;</span> $titulo</h1>
  </div>
  <div class="dtbox">
    <img src="$dtFoto" alt="DT">
    <span class="dtlbl">DT</span>
    <span class="dtnombre">$dtNOMBRE</span>
  </div>
</div>
<div class="resumen" id="resumen"></div>
$tickerHtml
<div class="meta" id="meta">Cargando datos de Best Coast Pairings&hellip;</div>
<div class="status" id="status"></div>
$horariosHtml
<div id="err"></div>
<table id="tbl" style="display:none">
<thead><tr id="trh"></tr></thead>
<tbody id="tb"></tbody>
</table>
<div style="margin:22px 0 10px;display:flex;gap:10px;flex-wrap:wrap">
<button id="btnfac" class="btnfac" onclick="var f=document.getElementById('facsec');f.style.display=f.style.display==='none'?'':'none';this.textContent=f.style.display==='none'?'&#9876; Facciones del mundial':'&#128070; Ocultar facciones'">&#9876; Facciones del mundial</button>
<button class="btnfac" onclick="var f=document.getElementById('ranksec');f.style.display=f.style.display==='none'?'':'none';this.textContent=f.style.display==='none'?'&#127758; Ranking de zonas':'&#128070; Ocultar ranking'">&#127758; Ranking de zonas</button>
<button class="btnfac" onclick="var f=document.getElementById('tiersec');f.style.display=f.style.display==='none'?'':'none';this.textContent=f.style.display==='none'?'&#129351; Tiers jornada 1':'&#128070; Ocultar tiers'">&#129351; Tiers jornada 1</button>
<a class="btnfac" href="figus.html" style="display:inline-block;text-decoration:none">&#129513; Figus de la Selecci&oacute;n</a>
<a class="btnfac" href="tiers.html" style="display:inline-block;text-decoration:none">&#128248; Poster de tiers (para IG)</a>
<a class="btnfac" href="topcut.html" style="display:inline-block;text-decoration:none">&#127942; Top Cut</a>
</div>
<div id="facsec" style="display:none">
<table>
<thead id="facth"></thead>
<tbody id="factb"></tbody>
</table>
</div>
<div id="ranksec" style="display:none">
<div id="ranknota" style="color:var(--mut);font-size:11.5px;margin-bottom:8px"></div>
<table>
<thead id="rankth"></thead>
<tbody id="ranktb"></tbody>
</table>
</div>
<div id="tiersec" style="display:none">
<div id="tiernota" style="color:var(--mut);font-size:11.5px;margin-bottom:8px"></div>
<table>
<thead><tr><th style="width:46px">Tier</th><th class="left">Facciones (W-E-P · win%)</th></tr></thead>
<tbody id="tiertb"></tbody>
</table>
</div>
<footer>Datos en vivo: Best Coast Pairings (bcp.gg) &middot; se actualiza solo cada minuto</footer>
</div>
<script>
const EVENTO='OCYmsVJfUvMj';
const VOTA=$vota;
const ESARG=$vota;
const PELEADOS=$pelados;
const JUGADORES=$jugadores;

async function api(path,params){
  const qs=new URLSearchParams();
  for(const [k,v] of Object.entries(params||{})){
    if(Array.isArray(v)) v.forEach(x=>qs.append(k,x));
    else if(v!==undefined&&v!==null) qs.append(k,v);
  }
  const r=await fetch('https://newprod-api.bestcoastpairings.com/v1'+path+(String(qs)?'?'+qs:''),{headers:{'client-id':'web-app'}});
  if(!r.ok) throw new Error('HTTP '+r.status+' en '+path);
  return r.json();
}
const nom=u=>((u&&u.firstName)||'')+' '+((u&&u.lastName)||'');

async function cargar(){
  try{
    const ev=await api('/events/'+EVENTO);
    const rondasTotal=ev.numberOfRounds||11, hasta=ev.currentRound||1;
    let par=[];
    for(let rd=1;rd<=hasta;rd++){
      const res=await api('/pairings',{eventId:EVENTO,pairingType:'Pairing',round:rd,limit:500});
      par=par.concat(res.data||[]);
    }
    const ros=await api('/events/'+EVENTO+'/players');
window.TOTALJUG=(ros.active||[]).length;
    window.__ROSTER=ros.active||[];
    const pais={};
    for(const p of (ros.active||[])) pais[p.id]=p.groupName||'';
    pintar(ev,par,rondasTotal,hasta,pais);
  }catch(e){
    const err=document.getElementById('err');
    err.style.display='block';
    err.textContent='Error al cargar: '+e.message;
  }
}

function pintar(ev,par,rondasTotal,hasta,pais){
  const jug={};
  for(const j of JUGADORES) jug[j.id]={...j,rondas:{}};
  for(const pr of par){
    const rd=pr.round; if(!rd) continue;
    [1,2].forEach(sl=>{
      const pid=pr['player'+sl+'Id'];
      if(!jug[pid]) return;
      const os=sl===1?2:1, m=pr.metaData||{}, op=pr['player'+os];
      const res=op?(['L','T','W'][(m['p'+sl+'-gameResult'])]||'P'):'BYE';
      jug[pid].rondas[rd]={
        res, mesa:pr.table,
        yo:m['p'+sl+'-gamePoints'], riv:m['p'+os+'-gamePoints'],
        oponente:nom(op), opArmy:op&&((op.army&&op.army.name)||op.armyName)||'', opPais:op&&(pais[op.id]||'')||''
      };
    });
  }
  let W=T=L=0;
  for(const j of Object.values(jug)){
    j.W=j.T=j.L=j.tp=j.gp=0;
    for(const r of Object.values(j.rondas)){
      if(r.res==='W'){j.W++;j.tp+=3}
      else if(r.res==='T'){j.T++;j.tp++}
      else if(r.res==='L')j.L++;
      j.gp+=r.yo||0;
    }
  }
  const filas=Object.values(jug).sort((a,b)=>b.tp-a.tp||b.gp-a.gp||a.nombre.localeCompare(b.nombre));

  const tot={W:0,T:0,L:0,tp:0,gp:0,riv:0};
  filas.forEach(j=>{tot.W+=j.W;tot.T+=j.T;tot.L+=j.L;tot.tp+=j.tp;tot.gp+=j.gp});

  document.getElementById('resumen').innerHTML=
    '<div class="chip w"><b>'+tot.W+'</b><span>Victorias</span></div>'+
    '<div class="chip t"><b>'+tot.T+'</b><span>Empates</span></div>'+
    '<div class="chip l"><b>'+tot.L+'</b><span>Derrotas</span></div>'+
    '<div class="chip"><b>'+(tot.W+tot.T+tot.L)+'</b><span>Partidos</span></div>'+
    '<div class="chip tp"><b>'+tot.tp+'</b><span>TP seleccion</span></div>'+
    '<div class="chip tp"><b>'+tot.gp+'</b><span>Pts juego</span></div>'+
    '<div class="chip"><b>'+PELEADOS+' / '+(window.TOTALJUG||'-')+'</b><span>&#129692; Pelados del evento</span></div>';

  const porRonda={};
  for(const j of filas) for(const [r,g] of Object.entries(j.rondas)){
    if(g.res!=='W'&&g.res!=='T'&&g.res!=='L') continue;
    porRonda[r]=porRonda[r]||{a:0,b:0};
    porRonda[r].a+=g.yo||0; porRonda[r].b+=g.riv||0;
  }

  const th=document.getElementById('trh');
  th.innerHTML='<th class="left">Jugador</th>'+Array.from({length:rondasTotal},(_,i)=>'<th>R'+(i+1)+'</th>').join('')+'<th>G-E-P</th><th>TP</th>'+(VOTA?'<th title="Voto de la hinchada: gana / empata / pierde">&#127914; Vot&aacute; G/E/P</th>':'');
  const tb=document.getElementById('tb');
  tb.innerHTML='';
  for(const j of filas){
    const tr=document.createElement('tr');
    let c='<td class="left"><span class="pname">'+j.nombre+'</span><span class="team">'+[j.equipo,j.army].filter(Boolean).join(' · ')+'</span></td>';
    for(let r=1;r<=rondasTotal;r++){
      const g=j.rondas[r];
      if(g&&(g.res==='W'||g.res==='T'||g.res==='L')){
        c+='<td><span class="pill '+g.res+'" title="Mesa '+(g.mesa??'')+' · vs '+(g.oponente||'')+(g.opArmy?' ('+g.opArmy+')':'')+'">'+g.res+' '+(g.yo??'')+'–'+(g.riv??'')+'</span></td>';
      }else if(g){
        const vs=(g.opArmy||'')+(g.opPais?' ('+g.opPais+')':'');
        c+='<td><span class="pill '+g.res+'" title="Mesa '+(g.mesa??'')+' ? vs '+(g.oponente||'')+'">'+(vs?'vs '+vs:'&middot;')+'</span></td>';
      }else{
        c+='<td></td>';
      }
    }
    c+='<td class="rec">'+j.W+'-'+j.T+'-'+j.L+'</td><td class="tp">'+j.tp+'</td>'+(VOTA?'<td class="vota" id="v-'+j.id+'"><span class="sub">…</span></td>':'');
    tr.innerHTML=c;
    tb.appendChild(tr);
  }

  const tr=document.createElement('tr');
  tr.className='r1';
  let tc='<td class="left"><span class="pname">&#127765; Total</span></td>';
  for(let r=1;r<=rondasTotal;r++){
    const s=porRonda[r];
    if(s){ tc+='<td><span class="pill '+(s.a>s.b?'W':(s.a<s.b?'L':'T'))+'" title="Suma de puntos de la seleccion">'+s.a+'–'+s.b+'</span></td>'; }
    else{ tc+='<td></td>'; }
  }
  tc+='<td class="rec">'+tot.W+'-'+tot.T+'-'+tot.L+'</td><td class="tp">'+tot.tp+'</td>';
  tr.innerHTML=tc;
  tb.appendChild(tr);

  document.getElementById('meta').innerHTML=ev.name+' · <b>Ronda '+hasta+' de '+rondasTotal+'</b> · '+ev.city+', '+ev.country+' · actualizado '+new Date().toLocaleTimeString('es-AR')+' <span style="color:var(--win)">●</span> <span style="font-size:11px">en vivo</span>';

  // Estado por ronda: X/Y terminadas, Z en juego, proxima en espera
  const st={};
  for(const p of par){ st[p.round]=st[p.round]||{t:0,d:0}; st[p.round].t++; if(p.isDone) st[p.round].d++; }
  let status='';
  for(let r=1;r<=hasta;r++){
    const s=st[r]; if(!s) continue;
    status+='<span class="stchip"><span class="ronda">Ronda '+r+'</span> · '+s.d+'/'+s.t+' terminadas'+(s.d<s.t?' · <span class="pend">'+(s.t-s.d)+' en juego</span>':'')+'</span>';
  }
  const proxima=st[hasta]?hasta+1:hasta;
  if(proxima<=rondasTotal&&st[hasta]!==undefined){
    status+='<span class="stchip espera">Ronda '+proxima+' ? en espera de pairings (se publican cuando arranca la ronda)</span>';
  } else if(st[hasta]===undefined){
    status+='<span class="stchip espera">Ronda '+hasta+' ? en espera de pairings (se publican cuando arranca la ronda)</span>';
  }
  document.getElementById('status').innerHTML=status;
  document.getElementById('tbl').style.display='';
  document.querySelectorAll('.horario tbody tr').forEach(tr=>tr.classList.remove('ahora'));
  const hrow=document.querySelector('.horario tbody tr[data-ronda="'+hasta+'"]');
  if(hrow) hrow.classList.add('ahora');

  actualizarTicker(filas);

  if(VOTA){
    window.HASTA=hasta;
    window.FILAS=filas;
    cargarCuentas(filas,hasta);
  }

  // Facciones del mundial: W/E/P por army entre TODOS los jugadores
  const fac={};
  for(const p of par){
    if(!p.isDone) continue;
    const m=p.metaData||{};
    [[1,2],[2,1]].forEach(([a,b])=>{
      const pl=p['player'+a];
      const arm=pl&&((pl.army&&pl.army.name)||pl.armyName);
      if(!arm) return;
      const r=m['p'+a+'-gameResult'];
      if(r===undefined||r===null) return;
      fac[arm]=fac[arm]||{army:arm,W:0,T:0,L:0,jug:{}};
      if(r===2)fac[arm].W++;else if(r===1)fac[arm].T++;else fac[arm].L++;
      fac[arm].jug[p['player'+a+'Id']]=1;
    });
  }
  const fl=Object.values(fac).map(f=>{
    const n=f.W+f.T+f.L;
    return {...f,n, wr:n?Math.round(1000*(f.W+f.T*0.5)/n)/10:0, pj:Object.keys(f.jug).length};
  }).sort((a,b)=>b.wr-a.wr||b.n-a.n);
  let fh='<tr><th class="left">Army</th><th>Jug.</th><th>W</th><th>E</th><th>P</th><th>Win %</th></tr>';
  const ftb=document.getElementById('factb');
  for(const f of fl){
    fh+='<tr><td class="left" style="font-weight:600">'+f.army+'</td><td>'+f.pj+'</td><td style="color:var(--win)">'+f.W+'</td><td style="color:var(--tie)">'+f.T+'</td><td style="color:var(--loss)">'+f.L+'</td><td><b>'+f.wr+'%</b></td></tr>';
  }
  ftb.innerHTML=fh;

  // Ranking de zonas/paises (TP acumulado de sus jugadores)
  const ros2=window.__ROSTER||[];
  const ARGSET={};
  filas.forEach(j=>{ARGSET[j.id]=1});
  const zon={},zon2={};
  for(const p of ros2){
    let z=p.groupName||'?';
    if(ESARG&&ARGSET[p.id]) z='ARGENTINA';
    zon[p.id]=z;
    zon2[z]=zon2[z]||{zona:z,jugs:{},W:0,T:0,L:0,TP:0};
    zon2[z].jugs[p.id]=1;
  }
  for(const pr of par){
    if(!pr.isDone) continue;
    const m=pr.metaData||{};
    [[1,2],[2,1]].forEach(([a,b])=>{
      const pid=pr['player'+a+'Id'];
      const z=zon[pid];
      if(!z) return;
      const r=m['p'+a+'-gameResult'];
      if(r===undefined||r===null) return;
      const zz=zon2[z];
      if(r===2){zz.W++;zz.TP+=3}
      else if(r===1){zz.T++;zz.TP++}
      else zz.L++;
    });
  }
  const zl=Object.values(zon2).map(z=>{
    z.n=Object.keys(z.jugs).length;
    z.g=z.W+z.T+z.L;
    z.prom=z.n?Math.round(10*(z.TP/z.n))/10:0;
    return z;
  }).filter(z=>z.g>0).sort((a,b)=>b.prom-a.prom||b.TP-a.TP);
  const rtb=document.getElementById('ranktb');
  let rh='';
  zl.forEach((z,zi)=>{
    const arg=z.zona==='ARGENTINA';
    rh+='<tr'+(arg?' style="background:rgba(116,172,223,.15)"':'')+'><td>'+(zi+1)+'</td><td class="left" style="font-weight:'+(arg?800:600)+'">'+z.zona+(arg?' &#127765;':'')+'</td><td>'+z.n+'</td><td>'+z.W+'-'+z.T+'-'+z.L+'</td><td><b>'+z.TP+'</b></td><td>'+z.prom+'</td></tr>';
  });
  rtb.innerHTML='<tr><th>#</th><th class="left">Zona / Pa&iacute;s</th><th>Jug.</th><th>W-E-P</th><th>TP</th><th>TP prom.</th></tr>'+rh;
  const rn=document.getElementById('ranknota');
  if(ESARG){
    rn.innerHTML='Suma de TP de todos los jugadores de cada zona sobre partidas terminadas. Los 10 de la selecci&oacute;n van contados como <b>ARGENTINA</b> (BCP los etiqueta "South America"). Ordenado por TP promedio por jugador.';
  } else {
    rn.innerHTML='Suma de TP de todos los jugadores de cada zona sobre partidas terminadas. Ordenado por TP promedio por jugador.';
  }

  // Tiers de facciones: jornada 1 (rondas 1-3)
  const SELARM={};
  JUGADORES.forEach(j=>{SELARM[j.army]=1});
  const tfac={};
  for(const pr of par){
    if(!pr.isDone||(pr.round||0)>3) continue;
    const m=pr.metaData||{};
    [[1,2],[2,1]].forEach(([a,b])=>{
      const pl=pr['player'+a];
      const arm=pl&&((pl.army&&pl.army.name)||pl.armyName);
      if(!arm) return;
      const r=m['p'+a+'-gameResult'];
      if(r===undefined||r===null) return;
      tfac[arm]=tfac[arm]||{army:arm,W:0,T:0,L:0};
      if(r===2)tfac[arm].W++;else if(r===1)tfac[arm].T++;else tfac[arm].L++;
    });
  }
  const tarr=Object.values(tfac).map(f=>{
    const n=f.W+f.T+f.L;
    return {...f,n,wr:(f.W+0.5*f.T)/n};
  }).sort((a,b)=>b.wr-a.wr||b.W-a.W);
  const TIERS=[['S',.75],['A',.625],['B',.5],['C',.375],['D',.25],['E',-1]];
  const tcol={S:'var(--win)',A:'var(--celeste)',B:'var(--tie)',C:'#d19a66',D:'var(--loss)',E:'var(--mut)'};
  let th2='';
  for(const [nom,umbral] of TIERS){
    const lst=tarr.filter(f=>f.wr>=umbral);
    if(!lst.length) continue;
    th2+='<tr><td><span style="font-weight:800;color:'+tcol[nom]+'">'+nom+'</span></td><td class="left">'+
      lst.map(f=>'<span style="display:inline-block;margin:2px 8px 2px 0">'+(SELARM[f.army]?'&#11088; ':'')+'<b>'+f.army+'</b> ('+f.W+'-'+f.T+'-'+f.L+' · '+Math.round(100*f.wr)+'%)</span>').join('')+'</td></tr>';
    for(let k=0;k<lst.length;k++) tarr.shift();
  }
  document.getElementById('tiertb').innerHTML=th2;
  document.getElementById('tiernota').innerHTML='Jornada 1 (rondas 1 a 3, '+tarr.length+' facciones). Win% con empates valiendo medio punto. &#11088; = facci&oacute;n usada por la selecci&oacute;n argentina.';
}

// Notas automaticas: resultados de la ultima ronda terminada van primero
const NOTER=[];
let idxNota=0, timerNota=null;

function mostrarNota(i){
  if(!NOTER.length) return;
  idxNota=(i+NOTER.length)%NOTER.length;
  const el=document.getElementById('tnota');
  if(!el) return;
  el.textContent=NOTER[idxNota];
  el.title=NOTER[idxNota];
  const c=document.getElementById('tcont');
  if(c) c.textContent=(idxNota+1)+'/'+NOTER.length;
  clearTimeout(timerNota);
  timerNota=setTimeout(()=>mostrarNota(idxNota+1),9000);
}
function nextNota(d){ mostrarNota(idxNota+d); }

function actualizarTicker(filas){
  const bar=document.querySelector('.ticker');
  if(!bar) return;
  const FLAVW=['tras una mala tirada de plasma del rival','tras un plasma sobrecalentado del rival','tras la mala tirada del rival en el decisivo','con un final infartante','despachandolo con toda la clase','con el crit op cerrado en el turno 4','y sigue sumando para la celeste y blanca','y sigue sumando para la celeste y blanca','y sigue sumando para la celeste y blanca'];
  const FLAVL=['la hinchada sigue confiando','con la cabeza puesta en la proxima ronda','el rival lo conto con un dadozaso que no se perdona','la caja todavia esta abierta'];
  const FLAVT=['reparto de puntos y suspiros','medio tanque para cada uno'];
  const pick=a=>a[Math.floor(Math.random()*a.length)];
  let rondaMax=0;
  filas.forEach(j=>Object.keys(j.rondas).forEach(r=>{
    const g=j.rondas[r];
    if(g&&(g.res==='W'||g.res==='T'||g.res==='L')) rondaMax=Math.max(rondaMax,+r);
  }));
  const auto=[];
  if(rondaMax){
    const rs=[];
    filas.forEach(j=>{
      const g=j.rondas[rondaMax];
      if(g&&(g.res==='W'||g.res==='T'||g.res==='L')) rs.push({j,g});
    });
    rs.sort((a,b)=>((b.g.res==='W')-(a.g.res==='W'))||((b.g.yo||0)-(a.g.yo||0)));
    for(const {j,g} of rs){
      const marcador=(g.yo??'')+'-'+(g.riv??'');
      if(g.res==='W') auto.push('🚨 BOMBAZO: '+j.nombre+' GANÓ la ronda '+rondaMax+' '+marcador+' '+pick(FLAVW));
      else if(g.res==='T') auto.push('⚖️ REPARTO: '+j.nombre+' empató la ronda '+rondaMax+' '+marcador+' '+pick(FLAVT));
      else auto.push('💔 CAÍDA: '+j.nombre+' perdió la ronda '+rondaMax+' '+marcador+' '+pick(FLAVL));
    }
  }
  let base=[];
  try{ base=JSON.parse(bar.getAttribute('data-notas')||'[]'); }catch(e){}
  const nuevas=[...auto,...base];
  const cambia=JSON.stringify(nuevas)!==JSON.stringify(NOTER);
  NOTER.length=0;
  NOTER.push(...nuevas);
  if(cambia||idxNota>=NOTER.length){ mostrarNota(0); }
  else { mostrarNota(idxNota); }
}

// ---------- Votacion de la hinchada (G/E/P, anonima y acumulada) ----------
const ABACUS='https://abacus.jasoncameron.dev';
const NSV='mundialkt-arg';
const cuentas={};

async function jget(u){
  try{
    const r=await fetch(u);
    if(!r.ok) return null;
    return (await r.json()).value;
  }catch(e){ return null; }
}

async function cargarCuentas(filas,ronda){
  const ps=[];
  for(const j of filas){
    cuentas[j.id]=cuentas[j.id]||{W:0,T:0,L:0};
    for(const res of ['W','T','L']){
      ps.push(jget(ABACUS+'/get/'+NSV+'/r'+ronda+'_'+j.id+'_'+res).then(v=>{
        if(v!==null&&v!==undefined) cuentas[j.id][res]=v;
      }));
    }
  }
  await Promise.all(ps);
  renderVotos(filas,ronda);
}

function renderVotos(filas,ronda){
  for(const j of filas){
    const el=document.getElementById('v-'+j.id);
    if(!el) continue;
    const g=j.rondas[ronda];
    const c=cuentas[j.id]||{W:0,T:0,L:0};
    const lock=localStorage.getItem('voto_r'+ronda+'_'+j.id);
    const fin=g&&(g.res==='W'||g.res==='T'||g.res==='L');
    let html='';
    for(const res of ['W','T','L']){
      const lbl=res==='W'?'G':res==='T'?'E':'P';
      if(fin) html+='<span class="vbtn fin" title="Ronda terminada">'+lbl+' <b>'+c[res]+'</b></span>';
      else html+='<span class="vbtn'+(lock===res?' sel':'')+'" onclick="votar(\''+j.id+'\',\''+res+'\')" title="Votar: '+(res==='W'?'gana':res==='T'?'empata':'pierde')+'">'+lbl+' <b>'+c[res]+'</b></span>';
    }
    if(fin){
      const real=g.res==='W'?'Gan&oacute;':g.res==='T'?'Empat&oacute;':'Perdi&oacute;';
      html='<span class="vres '+g.res+'">Real: '+real+'</span><br>'+html;
    }
    el.innerHTML=html;
  }
}

async function votar(pid,res){
  const ronda=window.HASTA;
  if(!ronda||localStorage.getItem('voto_r'+ronda+'_'+pid)) return;
  try{
    const r=await fetch(ABACUS+'/hit/'+NSV+'/r'+ronda+'_'+pid+'_'+res);
    const v=await r.json();
    cuentas[pid]=cuentas[pid]||{W:0,T:0,L:0};
    cuentas[pid][res]=v.value;
    localStorage.setItem('voto_r'+ronda+'_'+pid,res);
    renderVotos(window.FILAS||[],ronda);
  }catch(e){}
}

cargar();
setInterval(cargar,60000);
</script>
</body>
</html>
HTML;
}

/** Jugadores seguidos con sus datos estables para embeber en el HTML. */
function SEGUIDOS_HTML(string $modo = 'lista'): array
{
    $out = [];
    $roster = apiGet('/events/' . EVENT_ID . '/players');
    foreach ($roster['active'] ?? [] as $p) {
        $nom = nombreCompleto($p['user'] ?? []);
        $uid = $p['userId'] ?? ($p['user']['id'] ?? '');
        $pid = $p['id'] ?? '';
        $match = false;
        if ($modo === 'grupo') {
            $match = stripos((string)($p['groupName'] ?? ''), GRUPO_FALLBACK) !== false
                || stripos((string)($p['extendedGroupName'] ?? ''), GRUPO_FALLBACK) !== false;
        } else {
            foreach (JUGADORES_SEGUIDOS as $m) {
                if ($m === $pid || $m === $uid || strcasecmp($m, $nom) === 0) {
                    $match = true;
                    break;
                }
            }
        }
        if ($match) {
            $out[] = [
                'id'     => $pid,
                'nombre' => $nom,
                'equipo' => $p['team']['name'] ?? '',
                'army'   => $p['faction']['name'] ?? '',
            ];
        }
    }
    return $out;
}

/**
 * Pagina de stickers "Figus de la Seleccion": laminillas con la figu de
 * cada jugador + datos en vivo (record, TP). Las 3 imagenes grupales
 * abajo. Los jugadores sin figu muestran placeholder.
 */
/**
 * Poster vertical de tiers de facciones (jornada 1) para captura en redes.
 */
function generarTiersHtml(): string
{
    $jugadores = json_encode(SEGUIDOS_HTML('lista'), JSON_UNESCAPED_UNICODE);
    return <<<HTML
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tiers Jornada 1 &mdash; Mundial Kill Team 2026</title>
<style>
:root{--bg:#0f1117;--panel:#161925;--line:#262a3c;--txt:#e8eaf2;--mut:#98a0b8;--win:#5dd39e;--loss:#e06c75;--tie:#e5c07b;--celeste:#74acdf;--sol:#f6b40e}
*{box-sizing:border-box}
body{margin:0;background:#08090d;color:var(--txt);font:15px/1.4 system-ui,'Segoe UI',Arial}
.poster{width:760px;max-width:96vw;margin:16px auto;background:var(--bg);border:1px solid var(--line);border-radius:14px;padding:18px 18px 14px}
.flag{display:flex;height:9px;border-radius:8px 8px 0 0;overflow:hidden;margin:-18px -18px 14px}
.flag span{flex:1}
.flag .f1,.flag .f3{background:var(--celeste)}
.flag .f2{background:#fff}
h1{font-size:21px;margin:2px 0 0}
h1 .sol{color:var(--sol)}
.sub{color:var(--mut);font-size:12.5px;margin:2px 0 14px}
.tier{display:flex;gap:10px;margin-bottom:9px;align-items:stretch}
.tier .badge{width:52px;display:flex;align-items:center;justify-content:center;font-size:22px;font-weight:900;border-radius:10px;flex-shrink:0}
.chips{flex:1;display:flex;flex-wrap:wrap;gap:6px;align-content:center}
.chip{background:var(--panel);border:1px solid var(--line);border-radius:8px;padding:5px 9px;font-size:12.5px;white-space:nowrap}
.chip b{font-weight:700}
.chip .pct{color:var(--mut);font-size:11px}
.chip.sel{border-color:var(--celeste)}
.chip.sel::after{content:' ⭐'}
footer{color:var(--mut);font-size:11px;margin-top:14px;border-top:1px solid var(--line);padding-top:8px}
.acciones{text-align:center;margin-top:12px}
.btnimg{background:var(--celeste);color:#0f1117;border:none;border-radius:9px;padding:10px 22px;font-size:14px;font-weight:800;cursor:pointer}
.btnimg:hover{filter:brightness(1.1)}
#dlmsg{color:var(--mut);font-size:11.5px;margin-top:6px;display:none}
</style>
</head>
<body>
<div class="poster">
<div class="flag"><span class="f1"></span><span class="f2"></span><span class="f3"></span></div>
<h1><span class="sol">&#127942;</span> KT WORLDS 2026 &mdash; META (RONDAS 1-9)</h1>
<div class="sub" id="sub">Cargando&hellip;</div>
<div id="tiers"></div>
<footer>Best Coast Pairings (bcp.gg) &middot; rondas 1-9 (grupos + bracket) &middot; empates = &#189; victoria &middot; &#11088; facci&oacute;n de la selecci&oacute;n argentina &#127463;&#127474;</footer>
<div class="acciones">
<button class="btnimg" id="btnimg">&#11015; Descargar imagen PNG</button>
<div id="dlmsg"></div>
</div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
const JUGADORES=$jugadores;
const EVENTO='OCYmsVJfUvMj';
async function api(path,params){
  const qs=new URLSearchParams(params);
  const r=await fetch('https://newprod-api.bestcoastpairings.com/v1'+path+(String(qs)?'?'+qs:''),{headers:{'client-id':'web-app'}});
  if(!r.ok) throw new Error('HTTP '+r.status);
  return r.json();
}
const SELARM={};
JUGADORES.forEach(j=>{SELARM[j.army]=1});
const TCOL={S:'#5dd39e',A:'#74acdf',B:'#e5c07b',C:'#d19a66',D:'#e06c75',E:'#565d75'};
const TBG={S:'rgba(93,211,158,.18)',A:'rgba(116,172,223,.18)',B:'rgba(229,192,123,.18)',C:'rgba(209,154,102,.18)',D:'rgba(224,108,117,.18)',E:'rgba(86,93,117,.25)'};

async function cargar(){
  try{
    let par=[];
    for(let rd=1;rd<=11;rd++){
      const res=await api('/pairings',{eventId:EVENTO,pairingType:'Pairing',round:rd,limit:500});
      if(!res.data||!res.data.length) break;
      par=par.concat(res.data||[]);
    }
    const fac={};
    for(const pr of par){
      if(!pr.isDone) continue;
      const m=pr.metaData||{};
      [[1,2],[2,1]].forEach(([a,b])=>{
        const pl=pr['player'+a];
        const arm=pl&&((pl.army&&pl.army.name)||pl.armyName);
        if(!arm) return;
        const r=m['p'+a+'-gameResult'];
        if(r===undefined||r===null) return;
        fac[arm]=fac[arm]||{army:arm,W:0,T:0,L:0};
        if(r===2)fac[arm].W++;else if(r===1)fac[arm].T++;else fac[arm].L++;
      });
    }
    const arr=Object.values(fac).map(f=>{
      const n=f.W+f.T+f.L;
      return {...f,n,wr:(f.W+0.5*f.T)/n};
    }).sort((a,b)=>b.wr-a.wr||b.W-a.W);
    const TIERS=[['S',.75],['A',.625],['B',.5],['C',.375],['D',.25],['E',-1]];
    let html='';
    for(const [nomt,umbral] of TIERS){
      const lst=arr.filter(f=>f.wr>=umbral);
      if(!lst.length) continue;
      html+='<div class="tier"><div class="badge" style="color:'+TCOL[nomt]+';background:'+TBG[nomt]+'">'+nomt+'</div><div class="chips">'+
        lst.map(f=>'<span class="chip'+(SELARM[f.army]?' sel':'')+'"><b>'+f.army+'</b> <span class="pct">'+f.W+'-'+f.T+'-'+f.L+' · '+Math.round(100*f.wr)+'%</span></span>').join('')+
        '</div></div>';
      for(let k=0;k<lst.length;k++) arr.shift();
    }
    document.getElementById('tiers').innerHTML=html;
    const partidas=par.filter(p=>p.isDone).length;
    document.getElementById('sub').innerHTML='Rondas 1-'+Math.max(...par.map(p=>p.round||0))+' &middot; '+partidas+' partidas &middot; '+Object.keys(fac).length+' facciones &middot; actualizado '+new Date().toLocaleTimeString('es-AR');
  }catch(e){
    document.getElementById('sub').textContent='Error: '+e.message;
  }
}
cargar();
setInterval(cargar,60000);

document.getElementById('btnimg').addEventListener('click',async function(){
  const btn=this,msg=document.getElementById('dlmsg');
  btn.disabled=true; btn.textContent='Generando imagen...'; msg.style.display='block'; msg.textContent='un momento...';
  try{
    const canvas=await html2canvas(document.querySelector('.poster'),{scale:2,backgroundColor:'#08090d',useCORS:true});
    canvas.toBlob(function(blob){
      const a=document.createElement('a');
      a.href=URL.createObjectURL(blob);
      a.download='kt-worlds-meta-jornada1.png';
      a.click();
      URL.revokeObjectURL(a.href);
      msg.textContent='listo, revisa tus descargas';
      btn.disabled=false; btn.textContent='\u2B07 Descargar imagen PNG';
    },'image/png');
  }catch(e){
    msg.textContent='error: '+e.message;
    btn.disabled=false; btn.textContent='\u2B07 Descargar imagen PNG';
  }
});
</script>
</body>
</html>
HTML;
}
/**
 * Poster del Top Cut: los 32 clasificados al Championship Bracket,
 * agrupados por tier de TP. Datos en vivo (rondas 1-6).
 */
function generarTopCutHtml(): string
{
    return <<<HTML
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Top Cut &mdash; Mundial Kill Team 2026</title>
<style>
:root{--bg:#0f1117;--panel:#161925;--line:#262a3c;--txt:#e8eaf2;--mut:#98a0b8;--win:#5dd39e;--loss:#e06c75;--tie:#e5c07b;--celeste:#74acdf;--sol:#f6b40e}
*{box-sizing:border-box}
body{margin:0;background:#08090d;color:var(--txt);font:15px/1.4 system-ui,'Segoe UI',Arial}
.poster{width:780px;max-width:96vw;margin:16px auto;background:var(--bg);border:1px solid var(--line);border-radius:14px;padding:18px 18px 14px}
.flag{display:flex;height:9px;border-radius:8px 8px 0 0;overflow:hidden;margin:-18px -18px 14px}
.flag span{flex:1}
.flag .f1,.flag .f3{background:var(--celeste)}
.flag .f2{background:#fff}
h1{font-size:21px;margin:2px 0 0}
h1 .sol{color:var(--sol)}
.sub{color:var(--mut);font-size:12.5px;margin:2px 0 14px}
table{border-collapse:collapse;width:100%;font-size:12.5px}
th,td{padding:6px 9px;border-bottom:1px solid var(--line);text-align:left}
th{color:var(--mut);font-size:11px;text-transform:uppercase;letter-spacing:.05em}
td.g{font-weight:800;color:var(--celeste);text-align:center;width:34px}
td.nom{font-weight:600}
td .zn{display:block;font-size:10.5px;color:var(--mut);font-weight:400}
td.num{text-align:center;font-variant-numeric:tabular-nums}
td .tp{font-weight:800;color:var(--sol)}
tr.inv td{background:rgba(246,180,14,.07)}
h2{font-size:16px;margin:18px 0 8px;color:var(--celeste)}
.tier{display:flex;gap:10px;margin-bottom:8px;align-items:stretch}
.tier .badge{width:48px;display:flex;align-items:center;justify-content:center;font-size:20px;font-weight:900;border-radius:10px;flex-shrink:0}
.chips{flex:1;display:flex;flex-wrap:wrap;gap:6px;align-content:center}
.chip{background:var(--panel);border:1px solid var(--line);border-radius:8px;padding:5px 9px;font-size:12.5px;white-space:nowrap}
.chip b{font-weight:700}
.chip .pct{color:var(--mut);font-size:11px}
footer{color:var(--mut);font-size:11px;margin-top:14px;border-top:1px solid var(--line);padding-top:8px}
.acciones{text-align:center;margin-top:12px}
.btnimg{background:var(--celeste);color:#0f1117;border:none;border-radius:9px;padding:10px 22px;font-size:14px;font-weight:800;cursor:pointer}
.btnimg:hover{filter:brightness(1.1)}
#dlmsg{color:var(--mut);font-size:11.5px;margin-top:6px;display:none}
</style>
</head>
<body>
<div class="poster">
<div class="flag"><span class="f1"></span><span class="f2"></span><span class="f3"></span></div>
<h1><span class="sol">&#127942;</span> KT WORLDS 2026 &mdash; TOP CUT</h1>
<div class="sub" id="sub">Cargando&hellip;</div>
<table>
<thead><tr><th>Gr</th><th>1&ordm; clasificado</th><th>2&ordm; clasificado</th></tr></thead>
<tbody id="tb"></tbody>
</table>
<h2>&#127942; Championship Bracket (records de las 9 rondas)</h2>
<table>
<thead><tr><th>#</th><th>Jugador</th><th>W-E-P</th><th>TP</th></tr></thead>
<tbody id="brktb"></tbody>
</table>
<h2>&#9876; Facciones de la jornada completa</h2>
<table>
<thead><tr><th>#</th><th>Facci&oacute;n</th><th>Jug.</th><th>W-E-P</th><th>Win%</th></tr></thead>
<tbody id="factb"></tbody>
</table>
</div>
<div id="ztlWrap">
<h2>&#127758; Zonas por tier (jornada completa)</h2>
<div id="ztl"></div>
</div>
<footer>Corte: top 2 de cada grupo tras 6 rondas (Championship Bracket, clasifican al Mundial 2027). Records del bracket calculados con pairings de Best Coast Pairings; en empates de TP el orden oficial puede variar por OW%. Tiers de zonas por win% con empates = &#189; victoria.</footer>
<div class="acciones">
<button class="btnimg" id="btnimg">&#11015; Descargar imagen PNG</button>
<button class="btnimg" id="btnfac" style="background:var(--sol)">&#128247; Poster de facciones (IG)</button>
<div id="dlmsg"></div>
</div>
</div>
<div id="igwrap" style="display:none;position:fixed;inset:0;background:#08090d;overflow:auto;z-index:999"></div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
<script>
const EVENTO='OCYmsVJfUvMj';
async function api(path,params){
  const qs=new URLSearchParams(params);
  const r=await fetch('https://newprod-api.bestcoastpairings.com/v1'+path+(String(qs)?'?'+qs:''),{headers:{'client-id':'web-app'}});
  if(!r.ok) throw new Error('HTTP '+r.status);
  return r.json();
}
const TCOL={S:'#f6b40e',A:'#5dd39e',B:'#74acdf',C:'#98a0b8'};
const TBG={S:'rgba(246,180,14,.16)',A:'rgba(93,211,158,.16)',B:'rgba(116,172,223,.16)',C:'rgba(152,160,184,.14)'};

async function cargar(){
  try{
    const ev=await api('/events/'+EVENTO);
    const hasta=ev.currentRound||9;
    const ros=await api('/events/'+EVENTO+'/players');
    const info={};
    for(const p of (ros.active||[])) info[p.id]={nom:(p.user.firstName||'')+' '+(p.user.lastName||''),g:p.groupID,zn:p.groupName||'',army:(p.faction&&p.faction.name)||'',W:0,T:0,L:0,TP:0,GP:0,opp:[]};
    let par=[];
    for(let rd=1;rd<=hasta;rd++){
      const res=await api('/pairings',{eventId:EVENTO,pairingType:'Pairing',round:rd,limit:500});
      par=par.concat(res.data||[]);
    }
    const par6=par.filter(p=>(p.round||0)<=6);
    const calc=arr=>{
      const st2={};
      for(const k in info) st2[k]={...info[k],W:0,T:0,L:0,TP:0,GP:0,opp:[]};
      for(const pr of arr){
        if(!pr.isDone) continue;
        const m=pr.metaData||{};
        [1,2].forEach(sl=>{
          const k=pr['player'+sl+'Id'];
          if(!k||!st2[k]) return;
          st2[k].opp.push(pr['player'+(3-sl)+'Id']);
          const r=m['p'+sl+'-gameResult'];
          if(r===undefined||r===null) return;
          st2[k].GP+=+(m['p'+sl+'-gamePoints']||0);
          if(r===2){st2[k].W++;st2[k].TP+=3}else if(r===1){st2[k].T++;st2[k].TP++}else st2[k].L++;
        });
      }
      for(const k in st2){
        const st=st2[k]; let ow=0,n=0;
        for(const o of st.opp){
          if(!o||!st2[o]) continue;
          const o2=st2[o], j2=o2.W+o2.T+o2.L;
          if(j2>0){ let p=(o2.W+0.5*o2.T)/j2; if(p<0.33)p=0.33; ow+=p; n++ }
        }
        st.ow=n>0?ow/n:0;
      }
      return st2;
    };
    const st6=calc(par6);
    const grupos={};
    for(const k in st6){ const st=st6[k]; (grupos[st.g]=grupos[st.g]||[]).push({id:k,...st}) }
    let filas='';
    const gids=Object.keys(grupos).map(Number).sort((a,b)=>a-b);
    const cutIds={};
    for(const g of gids){
      const tbl=grupos[g].sort((a,b)=>b.TP-a.TP||b.ow-a.ow||b.GP-a.GP);
      const c1=tbl[0],c2=tbl[1];
      cutIds[c1.id]=1; cutIds[c2.id]=1;
      const celda=f=>'<td class="nom">'+f.nom+'<span class="zn">'+f.zn+' · '+f.army+'</span></td><td class="num">'+f.W+'-'+f.T+'-'+f.L+'</td><td class="num"><span class="tp">'+f.TP+'</span></td>';
      filas+='<tr'+((c1.L===0||c2.L===0)?' class="inv"':'')+'><td class="g">'+g+'</td>'+celda(c1)+celda(c2)+'</tr>';
    }
    document.getElementById('tb').innerHTML=filas;
    // Championship Bracket: records de las 9 rondas de los 32
    const stAll=calc(par);
    const brk=Object.keys(cutIds).map(k=>({id:k,...stAll[k]})).sort((a,b)=>b.TP-a.TP||b.ow-a.ow||b.GP-a.GP);
    let brows='';
    brk.forEach((f,i)=>{
      brows+='<tr><td class="num">'+(i+1)+'</td><td class="nom">'+f.nom+'<span class="zn">G'+f.g+' · '+f.zn+' · '+f.army+'</span></td><td class="num">'+f.W+'-'+f.T+'-'+f.L+'</td><td class="num"><span class="tp">'+f.TP+'</span></td></tr>';
    });
    document.getElementById('brktb').innerHTML=brows;
    document.getElementById('sub').innerHTML='32 clasificados &middot; Championship tras '+hasta+' rondas &middot; actualizado '+new Date().toLocaleTimeString('es-AR')+' <span style="color:var(--win)">&#9679;</span>';

    // Facciones de la jornada completa (todas las partidas terminadas)
    const fac={};
    for(const pr of par){
      if(!pr.isDone) continue;
      const m=pr.metaData||{};
      [1,2].forEach(sl=>{
        const pl=pr['player'+sl];
        const arm=pl&&((pl.army&&pl.army.name)||pl.armyName);
        if(!arm) return;
        const r=m['p'+sl+'-gameResult'];
        if(r===undefined||r===null) return;
        fac[arm]=fac[arm]||{army:arm,W:0,T:0,L:0,jugs:{}};
        if(r===2)fac[arm].W++;else if(r===1)fac[arm].T++;else fac[arm].L++;
        fac[arm].jugs[pr['player'+sl+'Id']]=1;
      });
    }
    const fl=Object.values(fac).map(f=>{
      const n=f.W+f.T+f.L;
      return {...f,n,wr:(f.W+0.5*f.T)/n,pj:Object.keys(f.jugs).length};
    }).sort((a,b)=>b.wr-a.wr||b.n-a.n);
    let frows='';
    fl.forEach((f,fi)=>{
      frows+='<tr><td class="num">'+(fi+1)+'</td><td class="nom" style="font-weight:600">'+f.army+'</td><td class="num">'+f.pj+'</td><td class="num">'+f.W+'-'+f.T+'-'+f.L+'</td><td class="num"><b>'+Math.round(100*f.wr)+'%</b></td></tr>';
    });
    document.getElementById('factb').innerHTML=frows;

    // Tier list de zonas (promedio TP de sus jugadores, 9 rondas)
    const zon={};
    for(const k in info){ const st=info[k]; zon[st.zn]=zon[st.zn]||{zona:st.zn,W:0,T:0,L:0,TP:0,n:0}; zon[st.zn].n++; }
    for(const k in stAll){ const st=stAll[k]; const z=zon[st.zn]; if(!z) continue; z.W+=st.W; z.T+=st.T; z.L+=st.L; z.TP+=st.TP; }
    const zl=Object.values(zon).map(z=>({...z,wr:(z.W+0.5*z.T)/(z.W+z.T+z.L),prom:z.TP/z.n})).sort((a,b)=>b.wr-a.wr||b.TP-a.TP);
    const TIERS=[['S',.75],['A',.625],['B',.5],['C',.375],['D',.25],['E',-1]];
    const TCOL={S:'#5dd39e',A:'#74acdf',B:'#e5c07b',C:'#d19a66',D:'#e06c75',E:'#565d75'};
    const TBG={S:'rgba(93,211,158,.16)',A:'rgba(116,172,223,.16)',B:'rgba(229,192,123,.16)',C:'rgba(209,154,102,.16)',D:'rgba(224,108,117,.16)',E:'rgba(86,93,117,.2)'};
    let zhtml='';
    for(const [nomt,umbral] of TIERS){
      const lst=zl.filter(z=>z.wr>=umbral);
      if(!lst.length) continue;
      zhtml+='<div class="tier"><div class="badge" style="color:'+TCOL[nomt]+';background:'+TBG[nomt]+'">'+nomt+'</div><div class="chips">'+
        lst.map(z=>'<span class="chip"><b>'+z.zona+'</b> <span class="pct">'+z.n+' jug. · '+z.W+'-'+z.T+'-'+z.L+' · prom '+z.prom.toFixed(1)+' TP</span></span>').join('')+
        '</div></div>';
      for(let k=0;k<lst.length;k++) zl.shift();
    }
    document.getElementById('ztl').innerHTML=zhtml;
  }catch(e){
    document.getElementById('sub').textContent='Error: '+e.message;
  }
}
cargar();
setInterval(cargar,60000);

document.getElementById('btnimg').addEventListener('click',async function(){
  const btn=this,msg=document.getElementById('dlmsg');
  btn.disabled=true; btn.textContent='Generando imagen...'; msg.style.display='block'; msg.textContent='un momento...';
  try{
    const canvas=await html2canvas(document.querySelector('.poster'),{scale:2,backgroundColor:'#08090d',useCORS:true});
    canvas.toBlob(function(blob){
      const a=document.createElement('a');
      a.href=URL.createObjectURL(blob);
      a.download='kt-worlds-topcut.png';
      a.click();
      URL.revokeObjectURL(a.href);
      msg.textContent='listo, revisa tus descargas';
      btn.disabled=false; btn.textContent='\u2B07 Descargar imagen PNG';
    },'image/png');
  }catch(e){
    msg.textContent='error: '+e.message;
    btn.disabled=false; btn.textContent='\u2B07 Descargar imagen PNG';
  }
});

document.getElementById('btnfac').addEventListener('click',async function(){
  const btn=this,msg=document.getElementById('dlmsg');
  btn.disabled=true; msg.style.display='block'; msg.textContent='preparando poster...';
  const wrap=document.getElementById('igwrap');
  wrap.innerHTML='<div class="poster" id="igposter" style="margin:12px auto">'+
    '<div class="flag"><span class="f1"></span><span class="f2"></span><span class="f3"></span></div>'+
    '<h1><span class="sol">&#9876;</span> KT WORLDS 2026 &mdash; META FACCIONES</h1>'+
    '<div class="sub">9 rondas &middot; Barcelona &middot; '+new Date().toLocaleDateString('es-AR')+'</div>'+
    document.getElementById('facWrap').innerHTML+
    '<footer>Win% con empates = &#189; victoria &middot; Best Coast Pairings (bcp.gg) &middot; seleccion argentina &#127463;&#127474;</footer>'+
    '</div>';
  wrap.style.display='block';
  window.scrollTo(0,0);
  msg.textContent='generando imagen (puede tardar 30-60 seg)...';
  try{
    const timeout=new Promise((_,rej)=>setTimeout(()=>rej(new Error('timeout: usa captura de pantalla')),90000));
    const canvas=await Promise.race([html2canvas(document.getElementById('igposter'),{scale:1.5,backgroundColor:'#08090d',useCORS:true,logging:false}),timeout]);
    await new Promise((res,rej)=>canvas.toBlob(function(blob){
      if(!blob){rej(new Error('blob vacio'));return}
      const a=document.createElement('a');
      a.href=URL.createObjectURL(blob);
      a.download='kt-worlds-meta-facciones.png';
      a.click();
      URL.revokeObjectURL(a.href);
      res();
    },'image/png'));
    msg.textContent='listo, revisa tus descargas';
  }catch(e){
    msg.textContent='error: '+e.message+' — alternativa: captura de pantalla';
  }
  wrap.style.display='none';
  btn.disabled=false;
});
</script>
</body>
</html>
HTML;
}
function generarFigusHtml(): string
{
    $jugadores = json_encode(SEGUIDOS_HTML('lista'), JSON_UNESCAPED_UNICODE);
    $figus = json_encode(FIGUS, JSON_UNESCAPED_UNICODE);
    $grupales = json_encode(FIGUS_GRUPALES, JSON_UNESCAPED_UNICODE);
    $manager = htmlspecialchars(MANAGER_NOMBRE, ENT_QUOTES);
    $figuManager = FIGU_MANAGER;
    return <<<HTML
<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Figus de la Selecci&oacute;n &mdash; Mundial Kill Team 2026</title>
<style>
:root{--bg:#0f1117;--panel:#161925;--line:#262a3c;--txt:#e8eaf2;--mut:#98a0b8;--win:#5dd39e;--loss:#e06c75;--tie:#e5c07b;--celeste:#74acdf;--sol:#f6b40e}
*{box-sizing:border-box}
body{margin:0;background:var(--bg);color:var(--txt);font:14px/1.45 system-ui,'Segoe UI',Arial}
.flag{display:flex;height:8px}
.flag span{flex:1}
.flag .f1,.flag .f3{background:var(--celeste)}
.flag .f2{background:#fff}
.wrap{max-width:1000px;margin:0 auto;padding:20px 14px}
h1{font-size:20px;margin:6px 0 2px}
h1 .sol{color:var(--sol)}
.meta{color:var(--mut);font-size:12.5px;margin-bottom:16px}
.grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(210px,1fr));gap:14px}
.figu{background:var(--panel);border:1px solid var(--line);border-top:4px solid var(--celeste);border-radius:12px;overflow:hidden;text-align:center}
.figu .head{display:flex;justify-content:space-between;align-items:center;padding:7px 10px;font-size:10px;color:var(--mut);text-transform:uppercase;letter-spacing:.07em}
.figu .head b{color:var(--sol)}
.figu img{width:100%;aspect-ratio:1;object-fit:cover;display:block;background:#0d0f16}
.figu .sin{width:100%;aspect-ratio:1;display:flex;align-items:center;justify-content:center;background:repeating-linear-gradient(45deg,#141724,#141724 12px,#101320 12px,#101320 24px);color:var(--mut);font-weight:700;font-size:13px}
.figu .info{padding:10px 12px 12px}
.figu .nombre{font-weight:800;font-size:15px}
.figu .sub{color:var(--mut);font-size:11.5px;margin:2px 0 8px}
.figu .stats{display:flex;justify-content:space-around;border-top:1px solid var(--line);padding-top:8px}
.figu .stat b{display:block;font-size:15px}
.figu .stat span{font-size:9.5px;color:var(--mut);text-transform:uppercase;letter-spacing:.05em}
h2{font-size:15px;margin:26px 0 10px;color:var(--celeste)}
.galeria{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:14px}
.galeria img{width:100%;border-radius:10px;border:1px solid var(--line);display:block}
footer{color:var(--mut);font-size:11.5px;margin-top:22px}
footer a{color:var(--celeste);text-decoration:none}
</style>
</head>
<body>
<div class="flag"><span class="f1"></span><span class="f2"></span><span class="f3"></span></div>
<div class="wrap">
<h1><span class="sol">&#129513;</span> Figus de la Selecci&oacute;n 🇦🇷</h1>
<div class="meta" id="meta">Cargando&hellip;</div>
<div class="grid" id="grid"></div>
<h2>&#128101; Fotos grupales</h2>
<div class="galeria" id="galeria"></div>
<footer><a href="index.html">&#8592; Volver a la tabla</a> &middot; Datos en vivo: Best Coast Pairings</footer>
</div>
<script>
const JUGADORES=$jugadores;
const FIGUS=$figus;
const GRUPALES=$grupales;
const EVENTO='OCYmsVJfUvMj';

async function api(path,params){
  const qs=new URLSearchParams(params);
  const r=await fetch('https://newprod-api.bestcoastpairings.com/v1'+path+(String(qs)?'?'+qs:''),{headers:{'client-id':'web-app'}});
  if(!r.ok) throw new Error('HTTP '+r.status);
  return r.json();
}

async function cargar(){
  try{
    const ev=await api('/events/'+EVENTO);
    const hasta=ev.currentRound||1;
    let par=[];
    for(let rd=1;rd<=hasta;rd++){
      const res=await api('/pairings',{eventId:EVENTO,pairingType:'Pairing',round:rd,limit:500});
      par=par.concat(res.data||[]);
    }
    const jug={};
    for(const j of JUGADORES) jug[j.id]={...j,rondas:{}};
    for(const pr of par){
      const rd=pr.round; if(!rd) continue;
      [1,2].forEach(sl=>{
        const pid=pr['player'+sl+'Id'];
        if(!jug[pid]) return;
        const os=sl===1?2:1, m=pr.metaData||{}, op=pr['player'+os];
        const res=op?(['L','T','W'][(m['p'+sl+'-gameResult'])]||'P'):'BYE';
        jug[pid].rondas[rd]={res,yo:m['p'+sl+'-gamePoints']};
      });
    }
    for(const j of Object.values(jug)){
      j.W=j.T=j.L=j.tp=j.gp=0;
      for(const r of Object.values(j.rondas)){
        if(r.res==='W'){j.W++;j.tp+=3}
        else if(r.res==='T'){j.T++;j.tp++}
        else if(r.res==='L')j.L++;
        j.gp+=r.yo||0;
      }
    }
    const filas=Object.values(jug).sort((a,b)=>b.tp-a.tp||b.gp-a.gp||a.nombre.localeCompare(b.nombre));
    document.getElementById('meta').innerHTML=ev.name+' · <b>Ronda '+hasta+' de '+(ev.numberOfRounds||'-')+'</b> · actualizado '+new Date().toLocaleTimeString('es-AR')+' <span style="color:var(--win)">●</span>';
    const grid=document.getElementById('grid');
    let n=1;
    for(const j of filas){
      const figu=FIGUS[j.nombre]||null;
      const card=document.createElement('div');
      card.className='figu';
      card.innerHTML=
        '<div class="head"><span>#'+(n++)+'</span><b>KT WORLDS 2026</b></div>'+
        (figu?'<img src="'+figu+'" alt="'+j.nombre+'">':'<div class="sin">&#129298; figu en camino</div>')+
        '<div class="info"><div class="nombre">'+j.nombre+'</div>'+
        '<div class="sub">'+[j.equipo,j.army].filter(Boolean).join(' · ')+'</div>'+
        '<div class="stats">'+
        '<div class="stat"><b>'+j.W+'-'+j.T+'-'+j.L+'</b><span>G-E-P</span></div>'+
        '<div class="stat"><b>'+j.tp+'</b><span>TP</span></div>'+
        '<div class="stat"><b>'+j.gp+'</b><span>Pts</span></div>'+
        '</div></div>';
      grid.appendChild(card);
    }
    const man=document.createElement('div');
    man.className='figu';
    man.style.borderTopColor='var(--sol)';
    man.innerHTML='<div class="head"><span>&#128081;</span><b>MANAGER</b></div>'+
      '<img src="$figuManager" alt="Manager">'+
      '<div class="info"><div class="nombre">$manager</div>'+
      '<div class="sub">DT Carlos Irala · Selecci&oacute;n Argentina</div></div>';
    grid.appendChild(man);

    const gal=document.getElementById('galeria');
    for(const g of GRUPALES){
      const img=document.createElement('img');
      img.src=g; img.loading='lazy';
      gal.appendChild(img);
    }
  }catch(e){
    document.getElementById('meta').textContent='Error al cargar: '+e.message;
  }
}

cargar();
setInterval(cargar,60000);
</script>
</body>
</html>
HTML;
}

/** Tabla de horarios del torneo; la ronda actual se resalta desde el JS. */
function horariosHtml(): string
{
    $rows = '';
    foreach (HORARIOS as [$dia, $ronda, $ini]) {
        [$h, $m] = array_map('intval', explode(':', $ini));
        $t = $h * 60 + $m - 240;
        $arg = sprintf('%02d:%02d', intdiv($t, 60), $t % 60);
        $etapa = $ronda <= 6 ? 'Grupos' : 'Bracket';
        $rows .= "<tr data-ronda=\"$ronda\"><td><b>Ronda $ronda</b> · $etapa</td><td>$dia</td><td>$ini</td><td>$arg</td></tr>";
    }
    return '<details class="horario"><summary>&#128467; Horarios del torneo (Barcelona / Argentina)</summary>'
        . '<table><thead><tr><th>Ronda</th><th>D&iacute;a</th><th>Barcelona</th><th>Argentina</th></tr></thead>'
        . "<tbody>$rows</tbody></table>"
        . '<div class="hnota">Tiempos oficiales del player pack. La ronda en juego se resalta sola.</div></details>';
}

// ------------------------------------------------------------------
// MAIN
// ------------------------------------------------------------------

$cacheFile = __DIR__ . '/datos.json';
$fresh = is_file($cacheFile)
    ? json_decode((string)file_get_contents($cacheFile), true)
    : null;
$freshOk = $fresh
    && (time() - strtotime($fresh['actualizado'] ?? '1970-01-01')) < CACHE_SEGUNDOS
    && PHP_SAPI !== 'cli';

if ($freshOk) {
    $datos = $fresh;
} else {
    [$evento, $roster, $pairings] = fetchEvento();

    // resolver lista de seguidos
    $seguidos = [];
    $todos = $roster['active'] ?? [];
    if (JUGADORES_SEGUIDOS) {
        foreach ($todos as $p) {
            $pid = $p['id'] ?? '';
            $uid = $p['userId'] ?? ($p['user']['id'] ?? '');
            $nom = nombreCompleto($p['user'] ?? []);
            foreach (JUGADORES_SEGUIDOS as $m) {
                if ($m === $pid || $m === $uid || strcasecmp($m, $nom) === 0) {
                    $seguidos[$pid] = true;
                    break;
                }
            }
        }
    } else {
        foreach ($todos as $p) {
            if (stripos((string)($p['groupName'] ?? ''), GRUPO_FALLBACK) !== false
                || stripos((string)($p['extendedGroupName'] ?? ''), GRUPO_FALLBACK) !== false) {
                $seguidos[$p['id']] = true;
            }
        }
    }

    $datos = construirDatos($evento, $roster, $pairings, $seguidos);

    // snapshot historico
    $snapDir = __DIR__ . '/historial';
    if (!is_dir($snapDir)) {
        mkdir($snapDir, 0777, true);
    }
    $ts = date('Ymd_His');
    file_put_contents($snapDir . "/snapshot_{$ts}.json",
        json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    file_put_contents($cacheFile, json_encode($datos, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

// index.html es estatico y se actualiza solo desde el navegador (API BCP con CORS abierto)
file_put_contents(__DIR__ . '/index.html', generarHtml(false));
file_put_contents(__DIR__ . '/sudamerica.html', generarHtml(true));
file_put_contents(__DIR__ . '/figus.html', generarFigusHtml());
file_put_contents(__DIR__ . '/tiers.html', generarTiersHtml());
file_put_contents(__DIR__ . '/topcut.html', generarTopCutHtml());

if (PHP_SAPI !== 'cli') {
    header('Content-Type: application/json; charset=utf-8');
}
echo json_encode($datos, JSON_UNESCAPED_UNICODE);
