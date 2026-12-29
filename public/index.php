<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ArenaDesk CRM</title>
    <link rel="stylesheet" href="/style.css">
    <script src="/app.js" defer></script>
</head>
<body>
<header class="topbar">
    <a class="brand" href="/">ARENA<span>DESK</span></a>
    <span class="tag">Gaming lounge CRM</span>
</header>
<main>
    <section class="intro">
        <div><p class="eyebrow">FRONT DESK</p><h1>Overview</h1></div>
        <button id="refresh" class="secondary" type="button">Refresh</button>
    </section>
    <div id="feedback" role="status" aria-live="polite"></div>
    <section class="stats" aria-label="Overview statistics">
        <article><p>Available stations</p><strong id="available">—</strong></article>
        <article><p>Active sessions</p><strong id="active">—</strong></article>
        <article><p>Registered members</p><strong id="members-count">—</strong></article>
        <article><p>Total revenue</p><strong id="revenue">—</strong></article>
    </section>
    <div class="workspace">
        <section class="panel">
            <h2>Stations</h2>
            <p class="hint">Live availability and rates.</p>
            <div id="stations" class="stations"></div>
        </section>
        <div class="forms">
            <section class="panel">
                <h2>Register member</h2>
                <form id="member-form">
                    <label>Full name<input name="name" required maxlength="100" placeholder="e.g. Demo Player"></label>
                    <label>Email<input name="email" type="email" required maxlength="254" placeholder="player@example.com"></label>
                    <button type="submit">Add member</button>
                </form>
            </section>
            <section class="panel">
                <h2>Start session</h2>
                <form id="session-form">
                    <label>Member<select name="member_id" id="member-select" required></select></label>
                    <label>Station<select name="station_id" id="station-select" required></select></label>
                    <button type="submit">Start session</button>
                </form>
            </section>
        </div>
    </div>
    <section class="panel records">
        <h2>Recent sessions</h2>
        <p class="hint">Close an active session to calculate its final cost.</p>
        <div class="table-scroll">
            <table>
                <thead><tr><th>Member</th><th>Station</th><th>Started</th><th>Duration</th><th>Total</th><th>Status</th></tr></thead>
                <tbody id="sessions"></tbody>
            </table>
        </div>
    </section>
    <section class="panel records">
        <h2>Member directory</h2>
        <div class="table-scroll"><table>
            <thead><tr><th>Member</th><th>Email</th><th>Status</th></tr></thead>
            <tbody id="members"></tbody>
        </table></div>
    </section>
</main>
<footer>ArenaDesk CRM · Local demo · Use fictional customer information only.</footer>
</body>
</html>
