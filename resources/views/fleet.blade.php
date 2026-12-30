<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Operación de equipos · ConstrucKIT</title>
<style>
*{box-sizing:border-box}body{margin:0;background:white;color:#172b39;font:16px/1.5 system-ui,sans-serif}
header{background:#102939;color:white;border-top:4px}nav,main{max-width:1080px;margin:auto;padding:20px 5%}
nav{display:flex;align-items:center;justify-content:space-between}strong{font-size:22px;letter-spacing:-1px}strong span{color:#FFAA13}
h1{letter-spacing:-.04em;font-size:clamp(26px,4vw,38px);margin:10px 0 22px}h2{font-size:18px;margin:0 0 16px}
.logo {height: 45px;width: auto;object-fit: contain;}
form,.metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));align-items:end;gap:16px}
form,article,section{padding:22px;border:1px solid #dae1e5;border-radius:12px;background:white}
label,small{font-size:14px;color:#425c6d}input,select,button{display:block;width:100%;border:1px solid #bdcad3;border-radius:6px;font:inherit;padding:9px;margin-top:6px;background:white;color:inherit;height:46px}
button{cursor:pointer;background:#FFAA13;color:#122a39;font-weight:650;border:0}
nav button{color:white;background:none;font-size:14px;width:auto;margin:0}
#login{max-width:410px;margin:8vh auto;grid-template-columns:1fr}article{align-self:stretch}b{display:block;font-size:clamp(18px,2vw,24px);margin-top:8px;overflow-wrap:anywhere}
section{margin-top:28px;overflow:auto}table{width:100%;text-align:left;border-collapse:collapse}th,td{padding:10px 6px;border-top:1px solid #e2e8ec;white-space:nowrap}th{font-size:13px;color:#456073}
[hidden]{display:none!important}#message{color:#8b3915}#more{width:auto;background:#e8eef1}
.metrics{grid-template-columns:repeat(3,minmax(0,1fr))}
@media(max-width:740px){.metrics{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:440px){.metrics{grid-template-columns:1fr}}
</style>
</head>
<body>
<header><nav><img src="{{ asset('images/logo.png') }}"
     class="logo" alt="ConstrucKIT"><button id="exit" hidden>Cerrar sesión</button></nav></header>
<main>
<form id="login">
<h2>Acceso a la flota</h2>
<label>Correo<input name="email" type="email" value="{{ app()->isLocal() ? 'demo@example.test' : '' }}" autocomplete="username" required></label>
<label>Contraseña<input name="password" type="password" value="{{ app()->isLocal() ? 'DemoLocal2026!' : '' }}" autocomplete="current-password" required></label>
<button>Ingresar</button>
</form>
<p id="message" role="status"></p>
<div id="panel" hidden>
<h1>CONSUMOS Y GASTOS</h1>
<form id="filters">
<label>Equipo<select id="equipment" required></select></label>
<label>Desde<input id="from" type="date" value="2026-01-01" required></label>
<label>Hasta<input id="to" type="date" value="{{ today('America/Santiago')->toDateString() }}" required></label>
<button>Consultar</button>
</form>
<p id="summary" aria-live="polite"></p>
<div class="metrics">
<article><small>Litros cargados</small><b id="liters">—</b></article>
<article><small>Combustible · CLP</small><b id="fuel">—</b></article>
<article><small>Mantenciones · CLP</small><b id="cost">—</b></article>
<article><small>Consumo estimado</small><b id="rate">—</b></article>
{{-- <article><small>Costo total · CLP</small><b id="totalCost">—</b></article> --}}
<article><small>Costo de máquina · CLP/H</small><b id="hourlyCost">—</b></article>
</div>
<section>
<h2>Preventivas pendientes en la flota actual</h2>
<table><thead><tr><th>Equipo</th><th>Horómetro</th><th>Última preventiva</th><th>Horas transcurridas</th></tr></thead>
<tbody id="due"></tbody></table>
<p id="empty" hidden>Sin mantenciones pendientes.</p>
<button id="more" hidden>Ver más</button>
</section>
</div>
</main>
<script>
const el = id => document.getElementById(id);
const fmt = n => Number(n).toLocaleString('es-CL', {maximumFractionDigits: 3});
const money = n => '$' + fmt(n);
let token, nextPage;

function reset() {
    token = null;
    el('panel').hidden = el('exit').hidden = true;
    el('login').hidden = false;
    el('equipment').replaceChildren();
    el('due').replaceChildren();
    el('more').hidden = el('empty').hidden = true;
    clearReport();
}

async function api(path, method = 'GET', body) {
    const headers = {Accept: 'application/json', 'Content-Type': 'application/json'};
    if (token) headers.Authorization = 'Bearer ' + token;
    const response = await fetch('/api/v1/' + path, {method, headers, body: JSON.stringify(body)});
    if (response.status === 204) return;
    const data = await response.json();
    if (response.status === 401 && token) {
        reset();
        throw Error('Tu sesión expiró. Vuelve a ingresar.');
    }
    if (!response.ok) throw Error(response.status >= 500 ? 'No se pudo consultar el servidor.' : data.message);
    return data;
}

async function run(button, action) {
    button.disabled = true;
    el('message').textContent = 'Consultando…';
    try {
        await action();
        el('message').textContent = '';
    } catch (e) {
        el('message').textContent = e.message;
    } finally {
        button.disabled = false;
    }
}

function clearReport() {
    for (const id of ['liters','fuel','cost','rate',/*'totalCost',*/'hourlyCost']) el(id).textContent = '—';
    el('summary').textContent = '';
}

async function report() {
    clearReport();
    const id = el('equipment').value;
    if (!id) {
        el('summary').textContent = 'No hay equipos registrados.';
        return;
    }
    const params = new URLSearchParams({from: el('from').value, to: el('to').value});
    const {data} = await api('equipment/' + id + '/report?' + params);
    el('liters').textContent = fmt(data.total_liters) + ' L';
    el('fuel').textContent = money(data.total_fuel_cost_clp);
    el('cost').textContent = money(data.total_maintenance_cost_clp);
    // el('totalCost').textContent = money(data.total_cost_clp);
    el('hourlyCost').textContent = data.cost_per_hour_clp == null
        ? 'Sin referencia' : money(data.cost_per_hour_clp) + '/h';
    const rate = data.average_liters_per_hour;
    el('rate').textContent = rate === null ? 'Sin referencia' : fmt(rate) + ' L/h';
    el('summary').textContent = [data.internal_code, data.period.from + ' al ' + data.period.to,
        rate === null ? 'Faltan lecturas o no hay horas de uso.' : fmt(data.operating_hours) + ' h de uso'].join(' · ');
}

async function alerts() {
    const page = await api('equipment/preventive-due?page=' + nextPage);
    for (const item of page.data) {
        const row = el('due').insertRow();
        const previous = item.last_preventive_hour_meter;
        for (const value of [item.internal_code, fmt(item.current_hour_meter),
            previous === null ? 'Nunca' : fmt(previous), fmt(item.hours_since_preventive)]) {
            row.insertCell().textContent = value;
        }
    }
    el('empty').hidden = page.total > 0;
    el('more').hidden = !page.next_page_url;
    nextPage++;
}

el('login').onsubmit = event => {
    event.preventDefault();
    run(event.submitter, async () => {
        token = (await api('login', 'POST', Object.fromEntries(new FormData(el('login'))))).token;
        el('login').reset();
        el('login').hidden = true;
        el('panel').hidden = el('exit').hidden = false;
        let page = 1, result;
        do {
            result = await api('equipment?page=' + page++);
            for (const item of result.data) el('equipment').add(new Option(item.internal_code, item.id));
        } while (result.next_page_url);
        nextPage = 1;
        await report();
        await alerts();
    });
};
el('filters').onsubmit = event => {
    event.preventDefault();
    run(event.submitter, report);
};
el('more').onclick = () => run(el('more'), alerts);
el('exit').onclick = () => run(el('exit'), async () => {
    try { await api('logout', 'DELETE'); } finally { reset(); }
});
</script>
</body>
</html>
