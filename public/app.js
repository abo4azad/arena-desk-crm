const $ = id => document.getElementById(id);
const money = fils => 'AED ' + (Number(fils) / 100).toFixed(2);
const date = seconds => new Date(Number(seconds) * 1000).toLocaleString();
const duration = seconds => Math.max(0, Math.ceil(seconds / 60)) + ' min';
let data = null;
let refreshVersion = 0;
let pendingWrites = 0;

async function api(path, method = 'GET', payload = null) {
    const options = { method };
    if (payload !== null) {
        options.headers = { 'Content-Type': 'application/json' };
        options.body = JSON.stringify(payload);
    }
    const response = await fetch('/api' + path, options);
    // PHP errors can return HTML instead of JSON.
    const result = await response.json().catch(() => {
        throw new Error('Invalid server response. Check the PHP terminal.');
    });
    if (!response.ok) throw new Error(result.error || 'Request failed.');
    return result;
}

function node(tag, value, className) {
    const element = document.createElement(tag);
    if (value !== undefined) element.textContent = String(value);
    if (className) element.className = className;
    return element;
}

function feedback(message, error = false) {
    $('feedback').textContent = message;
    $('feedback').className = error ? 'error' : '';
}

function fillSelect(select, items, label, placeholder) {
    const old = select.value;
    select.replaceChildren(new Option(placeholder, ''));
    for (const item of items) select.add(new Option(label(item), item.id));
    if (items.some(item => String(item.id) === old)) select.value = old;
}

function row(values) {
    const tr = document.createElement('tr');
    for (const value of values) tr.append(node('td', value));
    return tr;
}

function emptyTable(table, colspan, text) {
    const tr = node('tr');
    const td = node('td', text);
    td.colSpan = colspan;
    tr.append(td);
    table.append(tr);
}

function render() {
    const { stations, members, sessions, stats } = data;
    const free = stations.filter(station => station.session_id === null);
    const availableMembers = members.filter(member => Number(member.active) === 0);
    $('available').textContent = free.length + ' / ' + stations.length;
    $('active').textContent = stats.active_sessions;
    $('members-count').textContent = members.length;
    $('revenue').textContent = money(stats.revenue_fils);

    $('stations').replaceChildren();
    for (const station of stations) {
        const busy = station.session_id !== null;
        const card = node('article', undefined, busy ? 'station busy' : 'station');
        card.append(node('strong', station.label));
        card.append(node('p', money(station.hourly_rate_fils) + ' / hour'));
        card.append(node('span', busy ? 'Occupied' : 'Available', busy ? 'pill busy' : 'pill'));
        if (busy) card.append(node('p', station.member_name));
        $('stations').append(card);
    }
    fillSelect($('member-select'), availableMembers, member => member.name, 'Choose a member');
    fillSelect($('station-select'), free, station => station.label, 'Choose a station');
    $('session-form').querySelector('button').disabled = !free.length || !availableMembers.length;

    $('sessions').replaceChildren();
    if (!sessions.length) emptyTable($('sessions'), 6, 'No sessions yet. Register a member to begin.');
    for (const session of sessions) {
        const active = session.ended_at === null;
        const end = active ? Math.floor(Date.now() / 1000) : Number(session.ended_at);
        const tr = row([
            session.member_name, session.station_label, date(session.started_at),
            duration(end - Number(session.started_at)),
            active ? '-' : money(session.total_fils)
        ]);
        const action = node('td');
        if (active) {
            const button = node('button', 'End session', 'small');
            button.addEventListener('click', async () => {
                if (pendingWrites || !confirm('End session for ' + session.member_name + '?')) return;
                button.disabled = true;
                beginWrite();
                try {
                    const ended = await api('/sessions/' + session.id + '/end', 'POST', {});
                    await refresh();
                    feedback('Session closed. Total: ' + money(ended.total_fils));
                } catch (error) {
                    feedback(error.message, true);
                    button.disabled = false;
                } finally {
                    pendingWrites--;
                }
            });
            action.append(button);
        } else {
            action.append(node('span', 'Complete', 'pill'));
        }
        tr.append(action);
        $('sessions').append(tr);
    }

    $('members').replaceChildren();
    if (!members.length) emptyTable($('members'), 3, 'No members registered.');
    for (const member of members) {
        $('members').append(row([member.name, member.email, Number(member.active) ? 'In session' : 'Available']));
    }
}

function beginWrite() {
    pendingWrites++;
    refreshVersion++; // Ignore refresh responses that started before this write.
}

async function refresh() {
    const version = ++refreshVersion;
    const next = await api('/dashboard');
    if (version !== refreshVersion) return;
    data = next;
    render();
}

async function submit(form, action) {
    if (pendingWrites) return;
    const button = form.querySelector('button');
    button.disabled = true;
    beginWrite();
    try {
        await action(Object.fromEntries(new FormData(form)));
        form.reset();
        await refresh();
        feedback('Saved successfully.');
    } catch (error) {
        feedback(error.message, true);
    } finally {
        pendingWrites--;
        if (form.id === 'session-form' && data) {
            button.disabled = !data.members.some(m => Number(m.active) === 0)
                || !data.stations.some(s => s.session_id === null);
        } else button.disabled = false;
    }
}

$('member-form').addEventListener('submit', event => {
    event.preventDefault();
    submit(event.target, fields => api('/members', 'POST', fields));
});
$('session-form').addEventListener('submit', event => {
    event.preventDefault();
    submit(event.target, fields => api('/sessions', 'POST', {
        member_id: Number(fields.member_id), station_id: Number(fields.station_id)
    }));
});
$('refresh').addEventListener('click', () => {
    if (!pendingWrites) refresh().catch(error => feedback(error.message, true));
});
refresh().catch(error => feedback(error.message, true));

// Keep session durations current without interrupting a write or a dropdown.
setInterval(() => {
    if (document.hidden || pendingWrites || document.activeElement?.tagName === 'SELECT') return;
    refresh().catch(err => feedback(err.message, true));
}, 30000);
