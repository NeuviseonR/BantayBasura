@php
  $types = $types ?? collect();
  $barangayName = $barangayName ?? auth()->user()->barangay?->name ?? 'Barangay not assigned';
  $contact = $contact ?? ['office' => 'Barangay Collection Information', 'hotline' => null, 'hours' => 'Contact your Barangay Hall for schedule concerns.'];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>Bantay Basura - Collection Schedule</title>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  @vite(['resources/css/user-dash.css', 'resources/css/user-collection-schedule.css', 'resources/css/custom.css'])
    @vite(['resources/css/design-system.css'])
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
</head>
<body>
    @include('partials.sidebar')

  <div class="main-wrapper">

    {{-- Top Navigation Header --}}
    <header class="top-header">
      <div class="user-greeting">
        <img src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?auto=format&fit=crop&q=80&w=120" alt="Maria Lopez" class="avatar-img" onerror="this.src='https://placehold.co/80x80/1e3a17/fff9a2?text=ML'">
        <div class="greeting-text">
          <h2>Hello, {{ auth()->user()->name }}!</h2>
        </div>
      </div>

      <div class="top-actions">
        <button class="notification-btn" aria-label="Notifications">
          <i class="fa-regular fa-bell"></i>
          <span class="notification-dot"></span>
        </button>

        <div class="profile-pill">
          <div class="avatar-initials">ML</div>
          <div class="profile-info">
            <div class="name">{{ auth()->user()->name }}</div>
            <div class="role">{{ auth()->user()->role }}</div>
          </div>
          <i class="fa-solid fa-chevron-down dropdown-icon"></i>
        </div>
      </div>
    </header>

    <main class="dashboard-content">

    <div class="user-dash-tabs">
            <a href="{{ route('user-dash') }}"><div class="dash-tab">Home</div></a>
            <a href="{{ route('user-collection-schedule') }}"><div class="active-tab">Collection Schedule</div></a>
    </div>

      <div class="page-title sched-title">
        <div>
          <p>See when waste is collected in your area, and get reminded before collection time.</p>
        </div>
        <span class="barangay-pill"><i class="fa-solid fa-location-dot"></i> Barangay: {{ $barangayName }}</span>
      </div>



      @if ($types->isEmpty())
        <div class="sched-card schedule-empty-notice"><i class="fa-regular fa-calendar-xmark"></i><div><strong>No published collection schedules yet</strong><p>Your Barangay Leader has not published a collection schedule for {{ $barangayName }}. Please check again later.</p></div></div>
      @endif

      <section class="sched-layout">

        {{-- ================= Calendar ================= --}}
        <div class="sched-card calendar-card">
          <div class="cal-toolbar">
            <div class="cal-nav">
              <button type="button" class="icon-btn" id="calPrev" aria-label="Previous"><i class="fa-solid fa-chevron-left"></i></button>
              <button type="button" class="icon-btn" id="calNext" aria-label="Next"><i class="fa-solid fa-chevron-right"></i></button>
              <button type="button" class="btn-today" id="calToday">Today</button>
              <h2 class="cal-range" id="calRange" aria-live="polite"></h2>
            </div>

            <div class="segmented" role="group" aria-label="Calendar view">
              <button type="button" id="viewWeek" aria-pressed="true">Week</button>
              <button type="button" id="viewMonth" aria-pressed="false">Month</button>
            </div>
          </div>

          <div class="cal-legend">
            @foreach ($types as $t)
              <span class="legend-item"><span class="legend-dot t-{{ $t['color_key'] }}"></span>{{ $t['label'] }}</span>
            @endforeach
          </div>

          <div id="calBody" class="cal-body"></div>
        </div>

        {{-- ================= Side column ================= --}}
        <div class="sched-side">

          <div class="sched-card" id="detailsCard" aria-live="polite"></div>

          <div class="sched-card">
            <div class="side-title">
              <span class="form-section-icon"><i class="fa-regular fa-bell"></i></span>
              <h3>Reminders</h3>
            </div>
            <p class="side-hint">Turn on a reminder for each collection you don't want to miss.</p>

            <div class="reminder-list" id="reminderList"></div>

            <div class="reminder-lead">
              <label for="leadTime">Remind me</label>
              <div class="select-wrap">
                <select id="leadTime">
                  <option value="30">30 minutes before</option>
                  <option value="60" selected>1 hour before</option>
                  <option value="720">The evening before (6:00 PM)</option>
                </select>
                <i class="fa-solid fa-chevron-down"></i>
              </div>
            </div>
            <p class="reminder-status" id="reminderStatus"></p>
          </div>

        </div>
      </section>

      {{-- ================= Collection route ================= --}}
      <section class="sched-card route-card">
        <div class="section-head">
          <div>
            <h3>Collection route</h3>
            <p id="routeMapSubtitle">Select a collection from the calendar to view its route and collection stops.</p>
          </div>
        </div>
        <div id="collectionRouteMap" class="collection-route-map" role="region" aria-label="Map showing the collection route"></div>
        <div id="collectionRouteStops" class="collection-route-stops" aria-live="polite"></div>
      </section>

      @if (($scheduleChanges ?? collect())->isNotEmpty())
        <section class="sched-card schedule-changes-card">
          <div class="section-head"><div><h3>Schedule changes and advisories</h3><p>Updates for holidays, weather interruptions, and rescheduled collections.</p></div></div>
          <div class="schedule-change-list">
            @foreach($scheduleChanges as $change)
              <article><span class="change-icon"><i class="fa-solid {{ $change['type'] === 'cancelled' ? 'fa-calendar-xmark' : 'fa-calendar-check' }}"></i></span><div><strong>{{ $change['title'] }} · {{ ucfirst($change['type']) }}</strong><p>{{ \Carbon\Carbon::parse($change['date'])->format('M d, Y') }}@if($change['replacement_date']) → {{ \Carbon\Carbon::parse($change['replacement_date'])->format('M d, Y') }}@endif · {{ $change['reason'] }}</p>@if($change['note'])<small>{{ $change['note'] }}</small>@endif</div></article>
            @endforeach
          </div>
        </section>
      @endif

      {{-- ================= Guidelines + contact ================= --}}
      <section class="info-grid">
        <div class="sched-card">
          <div class="section-head">
            <div><h3>What goes where</h3></div>
          </div>
          <div class="guide-list">
            @foreach ($types as $t)
              <div class="guide-item">
                <span class="circle-icon"><i class="{{ $t['icon'] }}"></i></span>
                <div>
                  <div class="item-title">{{ $t['label'] }}</div>
                  <div class="item-subtext">{{ implode(', ', array_slice($t['accepts'], 0, 3)) }}</div>
                </div>
              </div>
            @endforeach
          </div>
        </div>

        <div class="sched-card">
          <div class="section-head">
            <div><h3>Good to know</h3></div>
          </div>
          <ul class="know-list">
            <li><i class="fa-regular fa-clock"></i> Place your waste outside before 6:00 AM on collection day.</li>
            <li><i class="fa-solid fa-ban"></i> Don't leave waste out the night before. It attracts animals and clogs drains.</li>
            <li><i class="fa-solid fa-triangle-exclamation"></i> Schedules may change on holidays or during bad weather. Check your messages.</li>
            <li><i class="fa-solid fa-circle-exclamation"></i> Collection was missed? <a href="{{ route('user-report') }}" class="view-all">Submit a missed-collection report</a>.</li>
          </ul>

          <div class="contact-box">
            <div class="item-title">{{ $contact['office'] }}</div>
            @if(!empty($contact['hotline']))<div class="item-subtext"><i class="fa-solid fa-phone"></i> {{ $contact['hotline'] }}</div>@endif
            <div class="item-subtext"><i class="fa-regular fa-clock"></i> {{ $contact['hours'] }}</div>
          </div>
        </div>
      </section>

    </main>
  </div>

  <script>
    // Mobile menu
    document.getElementById('menuToggle').addEventListener('click', function () {
      const navList = document.getElementById('navList');
      navList.classList.toggle('active');
      this.setAttribute('aria-expanded', navList.classList.contains('active') ? 'true' : 'false');
    });

    // =========================================================================
    // Schedule calendar
    // =========================================================================
    const TYPES = @json($types);
    const BARANGAY_NAME = @json($barangayName);
    const HOUR_H = 56;
    const DOW = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    const MONTHS = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];

    const $ = (id) => document.getElementById(id);
    const sod = (d) => new Date(d.getFullYear(), d.getMonth(), d.getDate());
    const addDays = (d, n) => { const x = new Date(d); x.setDate(x.getDate() + n); return sod(x); };
    const sameDay = (a, b) => a.getFullYear() === b.getFullYear() && a.getMonth() === b.getMonth() && a.getDate() === b.getDate();
    const iso = (d) => d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
    const fromIso = (s) => { const [y, m, d] = s.split('-').map(Number); return new Date(y, m - 1, d); };
    const hrs = (t) => { const [h, m] = t.split(':').map(Number); return h + m / 60; };
    const scheduleHours = Object.values(TYPES).flatMap(t => [hrs(t.start), hrs(t.end)]);
    const HOUR_START = Math.min(5, ...(scheduleHours.length ? scheduleHours.map(Math.floor) : [5]));
    const HOUR_END = Math.max(14, ...(scheduleHours.length ? scheduleHours.map(Math.ceil) : [14]));
    const fmt = (t) => { const [h, m] = t.split(':').map(Number); return (h % 12 || 12) + ':' + String(m).padStart(2, '0') + ' ' + (h < 12 ? 'AM' : 'PM'); };
    const fmtHour = (h) => (h % 12 || 12) + ' ' + (h < 12 ? 'AM' : 'PM');
    const range = (t) => fmt(t.start) + ' - ' + fmt(t.end);
    const longDate = (d) => DOW[d.getDay()] + ', ' + MONTHS[d.getMonth()].slice(0, 3) + ' ' + d.getDate() + ', ' + d.getFullYear();
    const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));
    const daysSummary = (t) => t.days.map((d) => DOW[d]).join(' & ');

    const today = sod(new Date());
    let view = 'week';
    let cursor = new Date(today);
    let selected = null; // { key, date }

    const occurrences = (date) => {
      const dateKey = iso(date);
      return Object.values(TYPES).filter((t) => {
        if (t.effective_from && dateKey < t.effective_from) return false;
        if (t.effective_until && dateKey > t.effective_until) return false;
        const exception = (t.exceptions || []).find((x) => x.date === dateKey);
        if (exception && exception.type === 'cancelled') return false;
        if (exception && exception.type === 'rescheduled') return false;
        const movedHere = (t.exceptions || []).some((x) => x.type === 'rescheduled' && x.replacement_date === dateKey);
        return t.days.includes(date.getDay()) || movedHere;
      }).sort((a, b) => hrs(a.start) - hrs(b.start));
    }

    function nextOccurrence(from) {
      for (let i = 0; i < 366; i++) {
        const d = addDays(from, i);
        const occ = occurrences(d)[0];
        if (occ) return { key: occ.key, date: d };
      }
      return null;
    }

    // ---------- Reminders (saved in this browser for now) ----------
    const STORE = 'bb_collection_reminders_{{ auth()->id() }}';
    let reminders = { types: {}, lead: '60' };
    try { reminders = Object.assign(reminders, JSON.parse(localStorage.getItem(STORE) || '{}')); } catch (e) {}
    const saveReminders = () => { try { localStorage.setItem(STORE, JSON.stringify(reminders)); } catch (e) {} };

    function toggleReminder(key) {
      const turningOn = !reminders.types[key];
      reminders.types[key] = turningOn;
      saveReminders();
      if (turningOn && 'Notification' in window && Notification.permission === 'default') {
        Notification.requestPermission().then(renderAll);
      }
      renderAll();
    }

    // ---------- Calendar ----------
    function renderRange() {
      let label;
      if (view === 'month') {
        label = MONTHS[cursor.getMonth()] + ' ' + cursor.getFullYear();
      } else {
        const s = addDays(cursor, -cursor.getDay()), e = addDays(s, 6);
        const sm = MONTHS[s.getMonth()].slice(0, 3), em = MONTHS[e.getMonth()].slice(0, 3);
        label = s.getMonth() === e.getMonth()
          ? sm + ' ' + s.getDate() + ' - ' + e.getDate() + ', ' + e.getFullYear()
          : sm + ' ' + s.getDate() + ' - ' + em + ' ' + e.getDate() + ', ' + e.getFullYear();
      }
      $('calRange').textContent = label;
    }

    function renderWeek() {
      const start = addDays(cursor, -cursor.getDay());
      const days = Array.from({ length: 7 }, (_, i) => addDays(start, i));
      const hours = Array.from({ length: HOUR_END - HOUR_START }, (_, i) => HOUR_START + i);

      let html = '<div class="wk-scroll"><div class="wk" style="--hh:' + HOUR_H + 'px;--hours:' + (HOUR_END - HOUR_START) + '">';
      html += '<div class="wk-head"><div class="wk-corner"></div>';
      days.forEach((d) => {
        html += '<div class="wk-dayhead' + (sameDay(d, today) ? ' is-today' : '') + '"><span>' + DOW[d.getDay()] + '</span><strong>' + d.getDate() + '</strong></div>';
      });
      html += '</div><div class="wk-body"><div class="wk-times">';
      hours.forEach((h) => { html += '<div class="wk-hour"><span>' + fmtHour(h) + '</span></div>'; });
      html += '</div>';

      days.forEach((d) => {
        html += '<div class="wk-col' + (sameDay(d, today) ? ' is-today' : '') + '">';
        occurrences(d).forEach((t) => {
          const top = (hrs(t.start) - HOUR_START) * HOUR_H;
          const h = Math.max((hrs(t.end) - hrs(t.start)) * HOUR_H, 30);
          const on = selected && selected.key === t.key && sameDay(selected.date, d);
          html += '<button type="button" class="ev t-' + t.color_key + (on ? ' is-selected' : '') + '" style="top:' + top + 'px;height:' + h + 'px" data-key="' + t.key + '" data-date="' + iso(d) + '">'
            + '<span class="ev-name"><i class="' + t.icon + '"></i> ' + esc(t.label) + '</span><span class="ev-time">' + range(t) + '</span></button>';
        });
        if (sameDay(d, today)) {
          const now = new Date(), nh = now.getHours() + now.getMinutes() / 60;
          if (nh >= HOUR_START && nh <= HOUR_END) html += '<div class="wk-now" style="top:' + (nh - HOUR_START) * HOUR_H + 'px"></div>';
        }
        html += '</div>';
      });
      html += '</div></div></div>';
      $('calBody').innerHTML = html;
    }

    function renderMonth() {
      const first = new Date(cursor.getFullYear(), cursor.getMonth(), 1);
      const gridStart = addDays(first, -first.getDay());
      let html = '<div class="mo-scroll"><div class="mo"><div class="mo-head">';
      DOW.forEach((n) => { html += '<div>' + n + '</div>'; });
      html += '</div><div class="mo-grid">';
      for (let i = 0; i < 42; i++) {
        const d = addDays(gridStart, i);
        const occ = occurrences(d);
        const cls = ['mo-cell'];
        if (d.getMonth() !== cursor.getMonth()) cls.push('is-out');
        if (sameDay(d, today)) cls.push('is-today');
        if (selected && sameDay(selected.date, d)) cls.push('is-selected');
        html += '<div class="' + cls.join(' ') + '" data-date="' + iso(d) + '"><span class="mo-num">' + d.getDate() + '</span><div class="mo-evs">';
        occ.forEach((t) => {
          html += '<button type="button" class="chip t-' + t.color_key + '" data-key="' + t.key + '" data-date="' + iso(d) + '" title="' + esc(t.label) + ', ' + range(t) + '">'
            + '<span class="chip-time">' + fmt(t.start).replace(':00', '') + '</span><span class="chip-name">' + esc(t.label) + '</span></button>';
        });
        html += '</div></div>';
      }
      html += '</div></div></div>';
      $('calBody').innerHTML = html;
    }

    // ---------- Details ----------
    function renderDetails() {
      const card = $('detailsCard');
      if (!selected) { card.innerHTML = ''; return; }

      if (!selected.key) {
        const nxt = nextOccurrence(addDays(selected.date, 1));
        card.innerHTML = '<div class="side-title"><span class="form-section-icon"><i class="fa-regular fa-calendar"></i></span><h3>' + longDate(selected.date) + '</h3></div>'
          + '<p class="side-hint">No collection scheduled on this day.</p>'
          + (nxt ? '<button type="button" class="btn-secondary" data-pick="' + nxt.key + '|' + iso(nxt.date) + '">Show next collection</button>' : '');
        return;
      }

      const t = TYPES[selected.key];
      const diff = Math.round((selected.date - today) / 86400000);
      const when = diff === 0 ? 'Today' : diff === 1 ? 'Tomorrow' : diff > 1 ? 'In ' + diff + ' days' : 'Past';
      const on = !!reminders.types[t.key];

      card.innerHTML =
        '<div class="detail-head t-' + t.color_key + '"><span class="detail-icon"><i class="' + t.icon + '"></i></span>'
        + '<div><h3>' + esc(t.label) + '</h3><p>' + longDate(selected.date) + '</p></div>'
        + '<span class="when-pill">' + when + '</span></div>'
        + '<dl class="detail-rows">'
        + '<div><dt><i class="fa-regular fa-clock"></i> Time</dt><dd>' + range(t) + '</dd></div>'
        + '<div><dt><i class="fa-solid fa-repeat"></i> Repeats</dt><dd>Every ' + daysSummary(t) + '</dd></div>'
        + '<div><dt><i class="fa-solid fa-location-dot"></i> Barangay</dt><dd>' + esc(BARANGAY_NAME) + '</dd></div>'
        + '<div><dt><i class="fa-solid fa-route"></i> Route</dt><dd>' + esc(t.route_name || 'Route not specified') + '</dd></div>'
        + (t.contact_name ? '<div><dt><i class="fa-regular fa-address-card"></i> Contact</dt><dd>' + esc(t.contact_name) + '</dd></div>' : '')
        + (t.contact_phone ? '<div><dt><i class="fa-solid fa-phone"></i> Phone</dt><dd>' + esc(t.contact_phone) + '</dd></div>' : '')
        + '</dl>'
        + '<div class="detail-lists"><div><h4><i class="fa-solid fa-check"></i> Put out</h4><ul>' + t.accepts.map((x) => '<li>' + esc(x) + '</li>').join('') + '</ul></div>'
        + '<div><h4 class="no"><i class="fa-solid fa-xmark"></i> Keep out</h4><ul>' + t.rejects.map((x) => '<li>' + esc(x) + '</li>').join('') + '</ul></div></div>'
        + '<p class="detail-tip"><i class="fa-regular fa-lightbulb"></i> ' + esc(t.tip) + '</p>'
        + ((t.exceptions || []).find((x) => x.date === iso(selected.date) || x.replacement_date === iso(selected.date)) ? '<p class="detail-tip"><i class="fa-solid fa-circle-info"></i> ' + esc(((t.exceptions || []).find((x) => x.date === iso(selected.date) || x.replacement_date === iso(selected.date))).note || ((t.exceptions || []).find((x) => x.date === iso(selected.date) || x.replacement_date === iso(selected.date))).reason) + '</p>' : '')
        + '<button type="button" class="btn-remind' + (on ? ' is-on' : '') + '" data-remind="' + t.key + '">'
        + '<i class="' + (on ? 'fa-solid fa-bell' : 'fa-regular fa-bell') + '"></i> ' + (on ? 'Reminder on' : 'Remind me about this') + '</button>';
    }

    // ---------- Reminder panel ----------
    function renderReminders() {
      $('reminderList').innerHTML = Object.values(TYPES).map((t) => {
        const on = !!reminders.types[t.key];
        return '<div class="reminder-row"><span class="circle-icon"><i class="' + t.icon + '"></i></span>'
          + '<div class="reminder-text"><div class="item-title">' + esc(t.label) + '</div><div class="item-subtext">' + daysSummary(t) + ' &bull; ' + fmt(t.start) + '</div></div>'
          + '<button type="button" role="switch" class="switch" aria-checked="' + on + '" aria-label="Remind me about ' + esc(t.label) + '" data-switch="' + t.key + '"><span></span></button></div>';
      }).join('');

      $('leadTime').value = reminders.lead;

      const anyOn = Object.values(reminders.types).some(Boolean);
      const status = $('reminderStatus');
      if (!anyOn) {
        status.textContent = 'Reminders are off.';
      } else if (!('Notification' in window)) {
        status.textContent = 'Saved. This browser can\'t show notifications, so reminders will come through the app.';
      } else if (Notification.permission === 'denied') {
        status.textContent = 'Notifications are blocked in your browser. Allow them in site settings to get reminders.';
      } else if (Notification.permission === 'default') {
        status.textContent = 'Allow notifications when your browser asks.';
      } else {
        status.textContent = 'Reminders are on.';
      }
    }

    function renderAll() {
      renderRange();
      view === 'week' ? renderWeek() : renderMonth();
      renderDetails();
      renderReminders();
      $('viewWeek').setAttribute('aria-pressed', view === 'week');
      $('viewMonth').setAttribute('aria-pressed', view === 'month');
    }

    // ---------- Events ----------
    $('calPrev').addEventListener('click', () => {
      cursor = view === 'week' ? addDays(cursor, -7) : new Date(cursor.getFullYear(), cursor.getMonth() - 1, 1);
      renderAll();
    });
    $('calNext').addEventListener('click', () => {
      cursor = view === 'week' ? addDays(cursor, 7) : new Date(cursor.getFullYear(), cursor.getMonth() + 1, 1);
      renderAll();
    });
    $('calToday').addEventListener('click', () => { cursor = new Date(today); renderAll(); });
    $('viewWeek').addEventListener('click', () => { view = 'week'; renderAll(); });
    $('viewMonth').addEventListener('click', () => { view = 'month'; renderAll(); });

    $('calBody').addEventListener('click', (e) => {
      const item = e.target.closest('[data-key]');
      if (item) {
        selected = { key: item.dataset.key, date: fromIso(item.dataset.date) };
        return renderAll();
      }
      const cell = e.target.closest('.mo-cell');
      if (cell) {
        const d = fromIso(cell.dataset.date);
        const first = occurrences(d)[0];
        selected = { key: first ? first.key : null, date: d };
        renderAll();
      }
    });

    $('detailsCard').addEventListener('click', (e) => {
      const pick = e.target.closest('[data-pick]');
      if (pick) {
        const [key, date] = pick.dataset.pick.split('|');
        selected = { key, date: fromIso(date) };
        cursor = fromIso(date);
        return renderAll();
      }
      const btn = e.target.closest('[data-remind]');
      if (btn) toggleReminder(btn.dataset.remind);
    });

    $('reminderList').addEventListener('click', (e) => {
      const sw = e.target.closest('[data-switch]');
      if (sw) toggleReminder(sw.dataset.switch);
    });

    $('leadTime').addEventListener('change', (e) => { reminders.lead = e.target.value; saveReminders(); });

    // Leaflet route map. The calendar, week/month views, reminders and moving current-time line remain intact.
    const routeMap = L.map('collectionRouteMap').setView([12.8797, 121.7740], 5);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      maxZoom: 19, attribution: '&copy; OpenStreetMap contributors'
    }).addTo(routeMap);
    let routeLayer = null;
    function renderRouteMap() {
      const selectedType = selected && selected.key ? TYPES[selected.key] : null;
      const points = selectedType && Array.isArray(selectedType.route_points) ? selectedType.route_points : [];
      $('routeMapSubtitle').textContent = selectedType
        ? (selectedType.route_name || 'Collection route') + (selectedType.route_description ? ' — ' + selectedType.route_description : '')
        : 'Select a collection from the calendar to view its route and collection stops.';
      $('collectionRouteStops').innerHTML = points.length
        ? '<ol>' + points.map((p, i) => '<li><span>' + (i + 1) + '</span><div><strong>' + esc(p.name || ('Stop ' + (i + 1))) + '</strong><small>' + Number(p.lat).toFixed(5) + ', ' + Number(p.lng).toFixed(5) + '</small></div></li>').join('') + '</ol>'
        : '<p class="side-hint">No route has been mapped for this collection yet. Please check with your Barangay Hall.</p>';
      if (routeLayer) { routeMap.removeLayer(routeLayer); routeLayer = null; }
      if (points.length) {
        const latlngs = points.map(p => [Number(p.lat), Number(p.lng)]);
        const line = L.polyline(latlngs, { color: '#2f6b3b', weight: 5, opacity: 0.85 });
        const markers = points.map((p, i) => L.marker([Number(p.lat), Number(p.lng)]).bindPopup('<strong>' + esc(p.name || ('Stop ' + (i + 1))) + '</strong>'));
        routeLayer = L.featureGroup([line, ...markers]).addTo(routeMap);
        routeMap.fitBounds(routeLayer.getBounds().pad(0.18));
      } else {
        routeMap.setView([12.8797, 121.7740], 5);
      }
      setTimeout(() => routeMap.invalidateSize(), 80);
    }

    selected = nextOccurrence(today);
    renderAll();
    renderRouteMap();
    setInterval(() => { if (view === 'week') renderWeek(); }, 60000);
    // Refresh the selected route whenever the calendar selection or displayed period changes.
    ['calPrev','calNext','calToday','viewWeek','viewMonth','calBody','detailsCard'].forEach(id => {
      const element = $(id);
      if (element) element.addEventListener('click', () => setTimeout(renderRouteMap, 0));
    });
  </script>
</body>
</html>
