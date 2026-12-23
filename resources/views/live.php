<!doctype html>
<html lang="en-US">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mautic · Laravel Dashboard</title>
    <style>
        :root { color-scheme: light; --bg:#f5f6fa; --panel:#fff; --text:#17263c; --muted:#65748a; --border:#e0e4ed; --accent:#c54119; }
        :root.dark { color-scheme: dark; --bg:#111827; --panel:#1a2435; --text:#e9edf5; --muted:#a7b4c9; --border:#344155; --accent:#ff865c; }
        * { box-sizing:border-box; }
        body { margin:0; display:grid; grid-template-columns:240px 1fr; min-height:100vh; font:14px/1.5 system-ui,sans-serif; background:var(--bg); color:var(--text); }
        aside,header,.card { background:var(--panel); border:1px solid var(--border); }
        aside { padding:24px 16px; }
        .brand { font-size:20px; font-weight:700; margin:0 8px 28px; }
        small,p { color:var(--muted); }
        .brand small { display:block; font-size:12px; font-weight:400; }
        nav { display:grid; gap:6px; }
        nav a { padding:11px 14px; border-radius:8px; color:var(--muted); text-decoration:none; }
        nav a[aria-current=page] { color:var(--accent); background:color-mix(in srgb,var(--accent) 10%,transparent); font-weight:700; }
        header { display:flex; align-items:center; justify-content:space-between; padding:16px 3%; }
        button { border:1px solid var(--border); background:var(--panel); color:var(--text); border-radius:8px; padding:8px 12px; cursor:pointer; }
        .content { padding:28px 3%; }
        h1 { margin:0; font-size:27px; }
        .card { padding:48px 20px; border-radius:14px; text-align:center; margin-top:24px; }
        .card h2 { font-size:18px; }
        .status { margin:30px 8px 0; color:var(--muted); }
        @media(max-width:720px) { body { grid-template-columns:1fr; } aside { padding:12px; } .brand { margin:0 8px 12px; } nav { grid-template-columns:repeat(2,1fr); } }
    </style>
</head>
<body>
<aside>
    <div class="brand">Mautic <small>Laravel Dashboard</small></div>
    <nav aria-label="Dashboard">
        <a href="#overview" aria-current="page">Overview</a>
        <a href="#connections">Connections</a>
        <a href="#requests">Requests</a>
        <a href="#authentication">Authentication</a>
        <a href="#errors">Errors</a>
        <a href="#diagnostics">Diagnostics</a>
    </nav>
    <div class="status"><strong>Live mode</strong><br><?= $canManage ? 'Management permission granted' : 'Read-only access' ?></div>
</aside>
<main>
    <header><strong>Dashboard</strong><button type="button" id="theme">Toggle theme</button></header>
    <div class="content">
        <h1 id="heading">Overview</h1>
        <section class="card" aria-live="polite">
            <h2 id="empty">No telemetry available</h2>
            <p>Live data is not connected yet. No requests have been sent to Mautic.</p>
        </section>
    </div>
</main>
<script>
const links = [...document.querySelectorAll('nav a')];
const states = ['No telemetry available','No connections available','No request records available','No authentication events available','No error records available','No diagnostics available'];
function render() {
    const index = Math.max(0, links.findIndex(link => link.hash === location.hash));
    links.forEach((link, i) => i === index ? link.setAttribute('aria-current', 'page') : link.removeAttribute('aria-current'));
    document.getElementById('heading').textContent = links[index].textContent;
    document.getElementById('empty').textContent = states[index];
    document.title = links[index].textContent + ' · Mautic Dashboard';
}
try { document.documentElement.classList.toggle('dark', localStorage.getItem('lmd-theme') === 'dark'); } catch {}
document.getElementById('theme').addEventListener('click', () => {
    const dark = document.documentElement.classList.toggle('dark');
    try { localStorage.setItem('lmd-theme', dark ? 'dark' : 'light'); } catch {}
});
window.addEventListener('hashchange', render);
render();
</script>
</body>
</html>
