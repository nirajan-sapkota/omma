<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>Label printer · {{ config('app.name') }}</title>
<style>
  :root{--bg:#f4f5f9;--card:#fff;--tx:#1b1d29;--mut:#667;--pri:#3949ab;--bd:#d5d8e3;--ok:#2e7d32;--err:#c62828;--warn:#8a6d00;--warnbg:#fff8e1}
  @media (prefers-color-scheme:dark){:root{--bg:#14151c;--card:#1e2029;--tx:#eceef6;--mut:#99a;--pri:#7986cb;--bd:#33364a;--ok:#66bb6a;--err:#ef5350;--warn:#ffe082;--warnbg:#332a00}}
  *{box-sizing:border-box}
  body{margin:0;font-family:system-ui,Segoe UI,Roboto,sans-serif;background:var(--bg);color:var(--tx)}
  header{background:var(--pri);color:#fff;padding:14px 16px;display:flex;align-items:center;gap:12px;flex-wrap:wrap}
  header h1{margin:0;font-size:1.15rem;font-weight:600}
  header a{color:#fff;opacity:.85;font-size:.8rem;text-decoration:none;border:1px solid rgba(255,255,255,.5);padding:5px 9px;border-radius:6px;margin-left:auto}
  header a:hover{opacity:1}
  main{max-width:960px;margin:0 auto;padding:12px;display:grid;gap:12px;grid-template-columns:1fr}
  @media(min-width:860px){main{grid-template-columns:1fr 1fr}.wide{grid-column:1/-1}}
  section{background:var(--card);border:1px solid var(--bd);border-radius:12px;padding:14px}
  h2{margin:0 0 10px;font-size:.95rem;text-transform:uppercase;letter-spacing:.04em;color:var(--mut)}
  label{display:block;font-size:.8rem;color:var(--mut);margin:8px 0 3px}
  input,select,textarea{width:100%;padding:10px;border:1px solid var(--bd);border-radius:8px;background:var(--bg);color:var(--tx);font:inherit}
  textarea{font-family:Consolas,monospace;font-size:.8rem;min-height:150px}
  .row{display:flex;gap:8px}.row>*{flex:1}
  button{padding:12px 14px;border:0;border-radius:8px;background:var(--pri);color:#fff;font:inherit;font-weight:600;cursor:pointer}
  button.sec{background:transparent;color:var(--pri);border:1px solid var(--pri)}
  button:disabled{opacity:.55;cursor:not-allowed}
  .btns{display:flex;gap:8px;flex-wrap:wrap;margin-top:12px}.btns button{flex:1;min-width:130px}
  #status{margin-top:10px;font-size:.85rem;min-height:1.2em;word-break:break-word}
  .ok{color:var(--ok)}.err{color:var(--err)}
  canvas{max-width:100%;border:1px dashed var(--mut);background:#fff;border-radius:4px}
  small,.hint{color:var(--mut);font-size:.78rem;line-height:1.45;display:block;margin-top:6px}
  .note{background:var(--warnbg);color:var(--warn);border:1px solid currentColor;border-radius:8px;padding:10px;font-size:.8rem;line-height:1.5;margin-top:10px}
  .note b{display:block;margin-bottom:4px}
  .note ol{margin:6px 0 0;padding-left:18px}
  .note code{font-family:Consolas,monospace}
  .panel[hidden]{display:none}
  details{margin-top:10px}
  summary{cursor:pointer;font-size:.82rem;color:var(--mut)}
  dl{display:grid;grid-template-columns:auto 1fr;gap:4px 10px;font-size:.78rem;margin:8px 0 0}
  dt{color:var(--mut)}dd{margin:0;word-break:break-word}
  .pill{display:inline-block;font-size:.7rem;font-weight:700;padding:2px 7px;border-radius:999px;background:var(--pri);color:#fff;vertical-align:middle}
</style>
</head>
<body>
<header>
  <h1>🏷️ Label printer</h1>
  <span class="pill">TSPL · ZPL · CPCL</span>
  <a href="{{ route('dashboard') }}">← Back to app</a>
</header>

<main>

<section>
  <h2>1. Connection</h2>
  <label>How should the label be sent?</label>
  <select id="conn">
    <option value="windows" selected>Windows printer queue — USB / installed printer (recommended)</option>
    <option value="network">Network printer over TCP (server → IP:9100)</option>
    <option value="ble">Bluetooth LE (Web Bluetooth)</option>
    <option value="usb">USB (WebUSB)</option>
    <option value="serial">Serial / paired Bluetooth COM (Web Serial)</option>
    <option value="bridge">Local PrintBridge helper (127.0.0.1:9101)</option>
  </select>

  <div class="panel" id="panel-windows">
    <label>Printer queue on this machine</label>
    <div class="row">
      <input id="printer" list="printerNames" value="{{ $defaultPrinter }}" placeholder="LABEL">
      <button class="sec" id="btnPrinters" type="button" title="Refresh printer list" style="flex:0 0 56px">↻</button>
    </div>
    <datalist id="printerNames"></datalist>
    <small id="printerState"></small>
    <small>Raw TSPL/ZPL/CPCL is written straight to the Windows spooler by the Laravel server. No browser API, no extra software.</small>
  </div>

  <div class="panel" id="panel-network" hidden>
    <div class="row">
      <div><label>Printer IP</label><input id="ip" placeholder="192.168.1.50" inputmode="decimal"></div>
      <div><label>Port</label><input id="port" type="number" value="9100" min="1" max="65535"></div>
    </div>
    <small>The server opens a raw socket to the printer. Only private LAN addresses are allowed.</small>
  </div>

  <div class="panel" id="panel-ble" hidden>
    <div class="btns"><button id="btnConnect" type="button">Connect Bluetooth printer</button></div>
    <div class="note" id="bleHelp" hidden>
      <b>“Web Bluetooth API globally disabled”</b>
      Chrome has the Web Bluetooth feature switched off. This is a browser policy, not a problem with this page:
      <ol>
        <li>Open <code>chrome://policy</code> and search for <code>WebBluetoothEnabled</code>. If it is <code>false</code>, an administrator must remove it.</li>
        <li>Open <code>chrome://flags</code>, search “Bluetooth”, enable <b>Web Bluetooth</b> (and <b>Experimental Web Platform features</b>), then relaunch.</li>
        <li>Brave / Vivaldi / Opera ship it disabled — use Chrome or Edge.</li>
        <li>The page must be on <code>https://</code> or <code>http://localhost</code>, never <code>file://</code>.</li>
      </ol>
      The Windows printer option above avoids all of this.
    </div>
  </div>

  <div class="panel" id="panel-usb" hidden>
    <div class="btns"><button id="btnConnectUsb" type="button">Connect USB printer</button></div>
    <small>WebUSB needs the printer to use the WinUSB driver (Zadig) and requires Chrome/Edge. If the printer already prints through Windows, use the Windows printer option instead.</small>
  </div>

  <div class="panel" id="panel-serial" hidden>
    <label>Baud rate</label>
    <input id="baud" type="number" value="9600" min="1200" step="1">
    <div class="btns"><button id="btnConnectSerial" type="button">Connect serial port</button></div>
    <small>For Bluetooth Classic printers, pair them in Windows first (they appear as a COM port). Chrome must be on <code>https://</code> or <code>http://localhost</code>.</small>
  </div>

  <div class="panel" id="panel-bridge" hidden>
    <label>Bridge URL</label>
    <input id="bridgeUrl" value="http://127.0.0.1:9101">
    <label>Bridge target</label>
    <select id="bridgeTarget">
      <option value="windows">Windows printer queue</option>
      <option value="network">Network printer</option>
      <option value="serial">Serial / COM port</option>
    </select>
    <div id="bridge-windows">
      <label>Windows printer name</label>
      <input id="bridgePrinter" value="{{ $defaultPrinter }}">
    </div>
    <div id="bridge-network" hidden>
      <div class="row">
        <div><label>IP</label><input id="bridgeIp" placeholder="192.168.1.50"></div>
        <div><label>Port</label><input id="bridgePort" type="number" value="9100"></div>
      </div>
    </div>
    <div id="bridge-serial" hidden>
      <div class="row">
        <div><label>COM port</label><input id="bridgeCom" placeholder="COM3"></div>
        <div><label>Baud</label><input id="bridgeBaud" type="number" value="9600"></div>
      </div>
    </div>
    <div class="btns"><button class="sec" id="btnBridge" type="button">Check bridge</button></div>
  </div>

  <div id="status"></div>
</section>

<section>
  <h2>2. Label &amp; printer</h2>
  <div class="row">
    <div><label>Printer language</label>
      <select id="lang">
        <option value="tspl">TSPL (TSC / Xprinter / Gprinter / Zijiang)</option>
        <option value="zpl">ZPL (Zebra)</option>
        <option value="cpcl">CPCL</option>
      </select>
    </div>
    <div><label>Resolution</label><select id="dpi"><option>203</option><option>300</option></select></div>
  </div>
  <label>Label size (mm)</label>
  <select id="preset">
    <option>34x20</option><option>40x30</option><option selected>50x25</option><option>50x30</option>
    <option>60x40</option><option>75x50</option><option>100x50</option><option>100x150</option><option value="custom">Custom</option>
  </select>
  <div class="row">
    <div><label>Width</label><input id="w" type="number" step="0.1" value="50"></div>
    <div><label>Height</label><input id="h" type="number" step="0.1" value="25"></div>
    <div><label>Gap</label><input id="gap" type="number" step="0.1" value="2"></div>
  </div>
  <label>Media</label>
  <select id="media"><option value="gap">Gap labels</option><option value="cont">Continuous (no gap)</option><option value="bm">Black mark</option></select>
  <div class="row">
    <div><label>Darkness (1–15)</label><input id="dens" type="number" min="1" max="15" value="8"></div>
    <div><label>Speed (1–6)</label><input id="spd" type="number" min="1" max="6" value="4"></div>
    <div><label>Copies</label><input id="copies" type="number" min="1" value="1"></div>
  </div>
  <label><input id="rev" type="checkbox" style="width:auto"> Reverse print direction</label>
</section>

<section>
  <h2>3. Content</h2>
  <label>Text</label><input id="text" value="SAMPLE 123">
  <label>Barcode (Code128) — empty to skip</label><input id="bc" value="123456789">
  <label>QR content — empty to skip</label><input id="qr" value="https://example.com">
  <div class="btns">
    <button id="btnPrint" type="button">🖨️ Print</button>
    <button class="sec" id="btnCal" type="button">Calibrate / detect gap</button>
  </div>
</section>

<section>
  <h2>Preview</h2>
  <canvas id="prev"></canvas>
  <details>
    <summary>Diagnostics</summary>
    <dl id="diag"></dl>
  </details>
</section>

<section class="wide">
  <h2>Generated commands (editable)</h2>
  <textarea id="raw" spellcheck="false"></textarea>
  <div class="btns">
    <button class="sec" id="btnRaw" type="button">Send these commands</button>
    <button class="sec" id="btnDl" type="button">Download .txt</button>
  </div>
  <small>Editing this box does not change the form. “Print” sends exactly what is in this box, so you can tweak commands before sending.</small>
</section>

</main>

<script>
const $ = (id) => document.getElementById(id);
const PRINT_URL = @json(route('printing.label'));
const PRINTERS_URL = @json(route('printing.printers'));
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

let browserTarget = null;
let printerNames = [];
let printerOffline = {};

/* ---------- command builder ---------- */
function job() {
  return {
    w: +$('w').value || 50,
    h: +$('h').value || 25,
    gap: +$('gap').value || 0,
    dpi: +$('dpi').value,
    lang: $('lang').value,
    media: $('media').value,
    dens: Math.min(15, Math.max(1, +$('dens').value || 8)),
    spd: Math.min(6, Math.max(1, +$('spd').value || 4)),
    copies: Math.max(1, +$('copies').value || 1),
    text: $('text').value,
    bc: $('bc').value,
    qr: $('qr').value,
    rev: $('rev').checked,
  };
}

function layout(j) {
  const dpm = j.dpi / 25.4;
  const W = Math.round(j.w * dpm);
  const H = Math.round(j.h * dpm);
  const m = Math.round(2 * dpm);
  const textH = j.text ? Math.max(16, Math.round(H * 0.28)) : 0;
  const yB = m + textH + (j.text ? Math.round(1.5 * dpm) : 0);
  const room = Math.max(0, H - yB - m);
  const bH = j.bc ? Math.max(20, Math.min(Math.round(400 * j.dpi / 203), Math.round(room * 0.8))) : 0;
  const cell = Math.min(10, Math.max(2, Math.floor((H - 2 * m) / 29)));
  const qrX = Math.max(m, W - m - cell * 29);
  const textScale = Math.max(1, Math.min(6, Math.round(textH / 24)));

  return { W, H, m, textH, yB, bH, cell, qrX, textScale, dpm };
}

function build(j) {
  const L = layout(j);
  const clean = (value) => String(value).replace(/"/g, "'").replace(/[\r\n]+/g, ' ');
  const zpl = (value) => String(value).replace(/[\^~]/g, '');
  let out = '';

  if (j.lang === 'tspl') {
    out += `SIZE ${j.w} mm,${j.h} mm\r\n`;
    out += j.media === 'gap'
      ? `GAP ${j.gap} mm,0 mm\r\n`
      : j.media === 'bm'
        ? `BLINE ${j.gap} mm,0 mm\r\n`
        : `GAP 0,0\r\n`;
    out += `DIRECTION ${j.rev ? 0 : 1},0\r\nREFERENCE 0,0\r\nDENSITY ${j.dens}\r\nSPEED ${j.spd}\r\nCLS\r\n`;

    if (j.text) {
      out += `TEXT ${L.m},${L.m},"3",0,${L.textScale},${L.textScale},"${clean(j.text)}"\r\n`;
    }
    if (j.bc) {
      out += `BARCODE ${L.m},${L.yB},"128",${L.bH},1,0,2,2,"${clean(j.bc)}"\r\n`;
    }
    if (j.qr) {
      out += `QRCODE ${L.qrX},${L.yB},L,${L.cell},A,0,"${clean(j.qr)}"\r\n`;
    }
    out += `PRINT 1,${j.copies}\r\n`;
  } else if (j.lang === 'zpl') {
    const mn = j.media === 'gap' ? 'Y' : j.media === 'bm' ? 'M' : 'N';
    const fs = Math.max(10, Math.round(L.textH * 0.9));

    out += `^XA^PW${L.W}^LL${L.H}^LH0,0^MN${mn}^PR${j.spd}^MD${Math.round(j.dens * 2)}${j.rev ? '^POI' : '^PON'}\r\n`;
    if (j.text) {
      out += `^FO${L.m},${L.m}^A0N,${fs},${fs}^FD${zpl(j.text)}^FS\r\n`;
    }
    if (j.bc) {
      out += `^FO${L.m},${L.yB}^BCN,${L.bH},Y,N,N^FD${zpl(j.bc)}^FS\r\n`;
    }
    if (j.qr) {
      out += `^FO${L.qrX},${L.yB}^BQN,2,${L.cell}^FDQA,${zpl(j.qr)}^FS\r\n`;
    }
    out += `^PQ${j.copies}^XZ\r\n`;
  } else {
    const font = L.textScale >= 3 ? 7 : L.textScale === 2 ? 5 : 4;

    out += `! 0 ${j.dpi} ${j.dpi} ${L.H} ${j.copies}\r\nPAGE-WIDTH ${L.W}\r\n`;
    if (j.media === 'gap') {
      out += 'GAP-SENSE\r\n';
    }
    if (j.media === 'bm') {
      out += 'BAR-SENSE\r\n';
    }
    if (j.text) {
      out += `TEXT ${font} 0 ${L.m} ${L.m} ${j.text.replace(/[\r\n]+/g, ' ')}\r\n`;
    }
    if (j.bc) {
      out += `BARCODE 128 1 1 ${L.bH} ${L.m} ${L.yB} ${j.bc}\r\n`;
    }
    if (j.qr) {
      out += `B QR ${L.qrX} ${L.yB} M 2 U ${L.cell}\r\nMA,${j.qr}\r\nENDQR\r\n`;
    }
    out += 'FORM\r\nPRINT\r\n';
  }

  return out;
}

function calib(j) {
  if (j.lang === 'tspl') {
    return `SIZE ${j.w} mm,${j.h} mm\r\n` + (j.media === 'bm' ? 'BLINEDETECT\r\n' : `GAP ${j.gap} mm,0 mm\r\nGAPDETECT\r\n`);
  }
  if (j.lang === 'zpl') {
    return '~JC\r\n';
  }

  return `! 0 ${j.dpi} ${j.dpi} 200 1\r\nFORM\r\nPRINT\r\n`;
}

/* ---------- preview ---------- */
function preview() {
  const j = job();
  const L = layout(j);
  const canvas = $('prev');
  const scale = Math.min(2, 420 / Math.max(1, L.W));

  canvas.width = Math.max(1, Math.round(L.W * scale));
  canvas.height = Math.max(1, Math.round(L.H * scale));

  const ctx = canvas.getContext('2d');
  ctx.fillStyle = '#fff';
  ctx.fillRect(0, 0, canvas.width, canvas.height);
  ctx.fillStyle = '#000';

  if (j.text) {
    ctx.font = `600 ${Math.max(8, L.textH * scale * 0.9)}px system-ui, sans-serif`;
    ctx.textBaseline = 'top';
    ctx.fillText(j.text, L.m * scale, L.m * scale, (L.W - 2 * L.m) * scale);
  }

  if (j.bc) {
    const limit = (j.qr ? L.qrX - L.m : L.W - L.m) * scale;
    let x = L.m * scale;
    let seed = 7;
    while (x < limit) {
      seed = (seed * 37 + 11) % 13;
      const bar = (1 + (seed % 3)) * Math.max(1, Math.round(scale));
      ctx.fillRect(x, L.yB * scale, bar, L.bH * scale);
      x += bar * 2;
    }
  }

  if (j.qr) {
    const size = L.cell * 29 * scale;
    const x = L.qrX * scale;
    const y = L.yB * scale;
    const unit = size / 29;

    ctx.strokeStyle = '#000';
    ctx.lineWidth = Math.max(1, unit * 0.6);
    ctx.strokeRect(x, y, size, size);

    const finder = (fx, fy) => {
      ctx.fillStyle = '#000';
      ctx.fillRect(fx, fy, unit * 7, unit * 7);
      ctx.fillStyle = '#fff';
      ctx.fillRect(fx + unit, fy + unit, unit * 5, unit * 5);
      ctx.fillStyle = '#000';
      ctx.fillRect(fx + unit * 2, fy + unit * 2, unit * 3, unit * 3);
    };

    finder(x, y);
    finder(x + size - unit * 7, y);
    finder(x, y + size - unit * 7);
  }

  $('raw').value = build(j);
  refreshDiagnostics();
}

/* ---------- transports ---------- */
function setStatus(text, ok) {
  const el = $('status');
  el.textContent = text;
  el.className = ok === true ? 'ok' : ok === false ? 'err' : '';
}

function describeError(error) {
  const message = error && error.message ? error.message : String(error);

  if (/globally disabled/i.test(message)) {
    return 'Web Bluetooth is turned off in this browser (policy or flag). Use “Windows printer queue” instead, or see the Bluetooth help below.';
  }

  return message;
}

async function sendToServer(text, mode) {
  const payload = { commands: text, mode };

  if (mode === 'network') {
    payload.ip = $('ip').value.trim();
    payload.port = Number($('port').value) || 9100;
  } else {
    payload.printer = $('printer').value.trim();
  }

  const response = await fetch(PRINT_URL, {
    method: 'POST',
    credentials: 'same-origin',
    headers: {
      'Content-Type': 'application/json',
      Accept: 'application/json',
      'X-CSRF-TOKEN': CSRF,
    },
    body: JSON.stringify(payload),
  });

  const json = await response.json().catch(() => ({}));

  if (response.status === 419) {
    throw new Error('Session expired. Reload the page and sign in again.');
  }

  if (!response.ok) {
    const firstError = json.errors ? Object.values(json.errors)[0]?.[0] : null;
    throw new Error(firstError || json.message || ('Server returned HTTP ' + response.status));
  }

  if (!json.ok) {
    throw new Error(json.message || 'The printer rejected the job.');
  }

  return json.message || 'Label sent.';
}

async function sendToBridge(text) {
  const base = $('bridgeUrl').value.trim().replace(/\/+$/, '');
  const target = $('bridgeTarget').value;
  const headers = { 'Content-Type': 'application/octet-stream', 'X-Job': 'Label', 'X-Connection': target };

  if (target === 'windows') {
    headers['X-Printer'] = $('bridgePrinter').value.trim();
  } else if (target === 'network') {
    headers['X-Ip'] = $('bridgeIp').value.trim();
    headers['X-Port'] = $('bridgePort').value || '9100';
  } else {
    headers['X-Serial'] = $('bridgeCom').value.trim();
    headers['X-Baud'] = $('bridgeBaud').value || '9600';
  }

  const response = await fetch(base + '/print', {
    method: 'POST',
    headers,
    body: new TextEncoder().encode(text),
  });

  const json = await response.json().catch(() => ({}));

  if (!response.ok || !json.ok) {
    throw new Error(json.error || ('Bridge returned HTTP ' + response.status));
  }

  return json.message || 'Sent to printer.';
}

async function send(text) {
  const mode = $('conn').value;

  if (!text) {
    setStatus('Nothing to send.', false);
    return;
  }

  setStatus('Sending…');

  try {
    let message;

    if (mode === 'windows' || mode === 'network') {
      message = await sendToServer(text, mode);

      if (mode === 'windows' && printerOffline[$('printer').value.trim()]) {
        message += ' The printer is offline, so the job stays queued until it is switched on.';
      }
    } else if (mode === 'bridge') {
      message = await sendToBridge(text);
    } else {
      if (!browserTarget) {
        throw new Error('Connect the printer first.');
      }
      await browserTarget.send(new TextEncoder().encode(text));
      message = 'Sent to ' + browserTarget.name + '.';
    }

    setStatus(message, true);
  } catch (error) {
    setStatus('Send failed: ' + describeError(error), false);
  }
}

/* ---------- direct browser connections ---------- */
const BLE_SERVICES = [
  '000018f0-0000-1000-8000-00805f9b34fb',
  '0000ff00-0000-1000-8000-00805f9b34fb',
  '0000ffe0-0000-1000-8000-00805f9b34fb',
  '0000fee7-0000-1000-8000-00805f9b34fb',
  '49535343-fe7d-4ae5-8fa9-9fafd205e455',
  'e7810a71-73ae-499d-8c15-faa9aef0c3f2',
  '0000ae30-0000-1000-8000-00805f9b34fb',
  '00001101-0000-1000-8000-00805f9b34fb',
];

async function bleWrite(device, characteristic, bytes) {
  let chunk = 100;

  for (let offset = 0; offset < bytes.length;) {
    const part = bytes.slice(offset, offset + chunk);

    try {
      if (!device.gatt.connected) {
        await device.gatt.connect();
      }
      if (characteristic.properties.writeWithoutResponse) {
        await characteristic.writeValueWithoutResponse(part);
      } else {
        await characteristic.writeValue(part);
      }
      offset += part.length;
      await sleep(20);
    } catch (error) {
      if (chunk <= 20) {
        throw error;
      }
      chunk = Math.max(20, Math.floor(chunk / 2));
    }
  }
}

async function connectBle() {
  if (!navigator.bluetooth) {
    throw new Error('This browser does not expose Web Bluetooth.');
  }

  const device = await navigator.bluetooth.requestDevice({ acceptAllDevices: true, optionalServices: BLE_SERVICES });
  const server = await device.gatt.connect();
  let characteristic = null;

  for (const service of await server.getPrimaryServices()) {
    for (const candidate of await service.getCharacteristics()) {
      if (candidate.properties.write || candidate.properties.writeWithoutResponse) {
        characteristic = candidate;
        break;
      }
    }
    if (characteristic) {
      break;
    }
  }

  if (!characteristic) {
    throw new Error('No writable characteristic found. This may be a Bluetooth Classic printer — pair it in Windows and use the Windows printer option.');
  }

  $('bleHelp').hidden = false;

  browserTarget = {
    name: device.name || 'Bluetooth printer',
    async send(bytes) {
      await bleWrite(device, characteristic, bytes);
    },
  };
}

async function connectUsb() {
  if (!navigator.usb) {
    throw new Error('This browser does not expose WebUSB.');
  }

  const device = await navigator.usb.requestDevice({ filters: [] });
  await device.open();

  if (!device.configuration) {
    await device.selectConfiguration(1);
  }

  let iface = null;
  let endpoint = null;

  for (const candidate of device.configuration.interfaces) {
    for (const alternate of candidate.alternates) {
      const out = alternate.endpoints.find((ep) => ep.direction === 'out' && ep.type === 'bulk');
      if (out && !endpoint) {
        iface = candidate;
        endpoint = out;
      }
    }
  }

  if (!endpoint) {
    throw new Error('No USB output endpoint found. The printer may need the WinUSB driver (Zadig).');
  }

  await device.claimInterface(iface.interfaceNumber);

  browserTarget = {
    name: device.productName || 'USB printer',
    async send(bytes) {
      for (let offset = 0; offset < bytes.length; offset += 16384) {
        await device.transferOut(endpoint.endpointNumber, bytes.slice(offset, offset + 16384));
      }
    },
  };
}

async function connectSerial() {
  if (!navigator.serial) {
    throw new Error('This browser does not expose Web Serial.');
  }

  const port = await navigator.serial.requestPort();
  await port.open({ baudRate: Number($('baud').value) || 9600 });

  browserTarget = {
    name: 'Serial port',
    async send(bytes) {
      const writer = port.writable.getWriter();
      try {
        await writer.write(bytes);
      } finally {
        writer.releaseLock();
      }
    },
  };
}

async function connectBrowser(kind) {
  try {
    if (kind === 'ble') {
      await connectBle();
    } else if (kind === 'usb') {
      await connectUsb();
    } else {
      await connectSerial();
    }

    setStatus('Connected: ' + browserTarget.name, true);
  } catch (error) {
    browserTarget = null;
    setStatus('Connect failed: ' + describeError(error), false);
  }

  refreshDiagnostics();
}

/* ---------- helpers ---------- */
function escapeHtml(value) {
  return String(value).replace(/[&<>"']/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[char]));
}

function refreshDiagnostics() {
  const rows = [
    ['Page', location.href],
    ['Secure context', window.isSecureContext ? 'yes' : 'NO — open https:// or http://localhost'],
    ['Web Bluetooth', 'bluetooth' in navigator ? 'available' : 'not exposed by this browser'],
    ['WebUSB', 'usb' in navigator ? 'available' : 'not exposed by this browser'],
    ['Web Serial', 'serial' in navigator ? 'available' : 'not exposed by this browser'],
    ['Windows printers', printerNames.length
      ? printerNames.map((name) => printerOffline[name] ? name + ' (offline)' : name).join(', ')
      : 'not loaded'],
    ['Browser target', browserTarget ? browserTarget.name : 'not connected'],
  ];

  $('diag').innerHTML = rows
    .map(([key, value]) => `<dt>${escapeHtml(key)}</dt><dd>${escapeHtml(value)}</dd>`)
    .join('');
}

async function loadPrinters() {
  try {
    const response = await fetch(PRINTERS_URL, {
      credentials: 'same-origin',
      headers: { Accept: 'application/json' },
    });
    const json = await response.json();
    const list = Array.isArray(json.printers) ? json.printers : [];

    printerNames = [];
    printerOffline = {};

    for (const item of list) {
      if (typeof item === 'string') {
        printerNames.push(item);
      } else if (item && typeof item.name === 'string') {
        printerNames.push(item.name);
        printerOffline[item.name] = Boolean(item.offline);
      }
    }
  } catch (error) {
    printerNames = [];
    printerOffline = {};
  }

  const list = $('printerNames');
  list.innerHTML = '';

  for (const name of printerNames) {
    const option = document.createElement('option');
    option.value = name;
    list.appendChild(option);
  }

  if (!$('printer').value.trim() && printerNames.length) {
    $('printer').value = printerNames.includes('LABEL') ? 'LABEL' : printerNames[0];
  }

  updatePrinterState();
  refreshDiagnostics();
}

function updatePrinterState() {
  const name = $('printer').value.trim();
  const state = $('printerState');

  if (!name) {
    state.textContent = '';
    state.className = 'hint';
    return;
  }

  if (printerOffline[name]) {
    state.textContent = name + ' is offline. Switch the printer on — queued jobs will print automatically.';
    state.className = 'hint err';
    return;
  }

  state.textContent = name + ' is installed and ready.';
  state.className = 'hint ok';
}

async function checkBridge() {
  const base = $('bridgeUrl').value.trim().replace(/\/+$/, '');

  try {
    const response = await fetch(base + '/health', { headers: { Accept: 'application/json' } });
    const json = await response.json();

    if (!response.ok || !json.ok) {
      throw new Error('Bridge responded with HTTP ' + response.status);
    }

    setStatus('Bridge online: ' + (json.service || 'PrintBridge') + ' — printers: ' + ((json.printers || []).join(', ') || 'none'), true);
  } catch (error) {
    setStatus('Bridge offline: ' + describeError(error) + ' (a blocked .exe is the usual cause)', false);
  }
}

/* ---------- events ---------- */
function syncPanels() {
  const mode = $('conn').value;

  for (const id of ['windows', 'network', 'ble', 'usb', 'serial', 'bridge']) {
    $('panel-' + id).hidden = id !== mode;
  }

  if (mode === 'ble') {
    $('bleHelp').hidden = false;
  }
}

$('conn').addEventListener('change', () => {
  browserTarget = null;
  syncPanels();
  refreshDiagnostics();
});

$('bridgeTarget').addEventListener('change', () => {
  const target = $('bridgeTarget').value;
  $('bridge-windows').hidden = target !== 'windows';
  $('bridge-network').hidden = target !== 'network';
  $('bridge-serial').hidden = target !== 'serial';
});

$('preset').addEventListener('change', () => {
  const value = $('preset').value;

  if (value !== 'custom') {
    const [width, height] = value.split('x');
    $('w').value = width;
    $('h').value = height;
  }

  preview();
});

for (const id of ['w', 'h', 'gap', 'dpi', 'lang', 'media', 'dens', 'spd', 'copies', 'rev', 'text', 'bc', 'qr']) {
  $(id).addEventListener('input', preview);
  $(id).addEventListener('change', preview);
}

$('btnPrinters').addEventListener('click', loadPrinters);
$('printer').addEventListener('input', updatePrinterState);
$('printer').addEventListener('change', updatePrinterState);
$('btnBridge').addEventListener('click', checkBridge);
$('btnConnect').addEventListener('click', () => connectBrowser('ble'));
$('btnConnectUsb').addEventListener('click', () => connectBrowser('usb'));
$('btnConnectSerial').addEventListener('click', () => connectBrowser('serial'));
$('btnPrint').addEventListener('click', () => send($('raw').value));
$('btnCal').addEventListener('click', () => send(calib(job())));
$('btnRaw').addEventListener('click', () => send($('raw').value));
$('btnDl').addEventListener('click', () => {
  const blob = new Blob([$('raw').value], { type: 'text/plain' });
  const link = document.createElement('a');
  link.href = URL.createObjectURL(blob);
  link.download = 'label.txt';
  link.click();
  setTimeout(() => URL.revokeObjectURL(link.href), 1000);
});

syncPanels();
preview();
loadPrinters();
</script>
</body>
</html>
