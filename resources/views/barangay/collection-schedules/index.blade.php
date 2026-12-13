@extends('layouts.barangay')
@section('title', 'Collection Schedule Management')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@endpush
@section('content')
<div class="page-heading">
  <div><span class="eyebrow">BARANGAY OPERATIONS</span><h1>Collection Schedule Management</h1><p>Create and maintain waste collection days, times, accepted materials, and mapped routes for your barangay.</p></div>
</div>
@if(session('success'))<div class="schedule-alert success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="schedule-alert error"><strong>Please check the form:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

<div class="schedule-manager-grid">
  <section class="schedule-panel schedule-form-panel" id="schedule-form">
    <div class="schedule-panel-heading"><div><span class="eyebrow">{{ $editing ? 'UPDATE EXISTING' : 'NEW SCHEDULE' }}</span><h2>{{ $editing ? 'Edit collection schedule' : 'Create collection schedule' }}</h2><p>Schedules are visible to residents and volunteers in your assigned barangay once published.</p></div></div>
    <form method="POST" action="{{ $editing ? route('barangay-collection-schedules.update', $editing) : route('barangay-collection-schedules.store') }}" id="collectionScheduleForm">
      @csrf @if($editing) @method('PUT') @endif
      <div class="schedule-form-grid">
        <label class="schedule-field full"><span>Schedule title *</span><input name="title" maxlength="120" required value="{{ old('title', $editing?->title) }}" placeholder="e.g. Biodegradable waste collection"></label>
        <fieldset class="schedule-field full"><legend>Waste types collected *</legend><div class="schedule-checks">
          @php($wasteOptions = ['General waste','Recyclables','Biodegradable','Residual waste','Hazardous household waste','Electronic waste','Bulky waste','Other'])
          @foreach($wasteOptions as $option)<label><input type="checkbox" name="waste_types[]" value="{{ $option }}" @checked(in_array($option, old('waste_types', $editing?->waste_types ?? []), true))><span>{{ $option }}</span></label>@endforeach
        </div></fieldset>
        <fieldset class="schedule-field full"><legend>Collection days *</legend><div class="schedule-checks days">
          @foreach(['Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'] as $day => $label)<label><input type="checkbox" name="days_of_week[]" value="{{ $day }}" @checked(in_array($day, old('days_of_week', $editing?->days_of_week ?? [])))><span>{{ $label }}</span></label>@endforeach
        </div></fieldset>
        <label class="schedule-field"><span>Start time *</span><input type="time" name="start_time" required value="{{ old('start_time', $editing ? substr($editing->start_time,0,5) : '06:00') }}"></label>
        <label class="schedule-field"><span>End time *</span><input type="time" name="end_time" required value="{{ old('end_time', $editing ? substr($editing->end_time,0,5) : '09:00') }}"></label>
        <label class="schedule-field"><span>Effective from *</span><input type="date" name="effective_from" required value="{{ old('effective_from', $editing?->effective_from?->format('Y-m-d') ?? now()->toDateString()) }}"></label>
        <label class="schedule-field"><span>Effective until <small>(optional)</small></span><input type="date" name="effective_until" value="{{ old('effective_until', $editing?->effective_until?->format('Y-m-d')) }}"></label>
        <label class="schedule-field"><span>Route name</span><input name="route_name" maxlength="120" value="{{ old('route_name', $editing?->route_name) }}" placeholder="e.g. Main road and market loop"></label>
        <label class="schedule-field"><span>Calendar color</span><select name="color_key"><option value="general" @selected(old('color_key',$editing?->color_key)==='general')>Green – General</option><option value="recycle" @selected(old('color_key',$editing?->color_key)==='recycle')>Blue – Recyclables</option><option value="bio" @selected(old('color_key',$editing?->color_key)==='bio')>Olive – Biodegradable</option><option value="special" @selected(old('color_key',$editing?->color_key)==='special')>Orange – Special collection</option></select></label>
        <label class="schedule-field full"><span>Route description</span><textarea name="route_description" rows="2" maxlength="2000" placeholder="Describe the streets or landmarks covered by this route.">{{ old('route_description', $editing?->route_description) }}</textarea></label>
        <div class="schedule-field full"><span class="field-label">Map the collection route *</span><p class="field-help">Click the map to add stops in collection order. Add at least a starting point and an endpoint. You can remove a stop from the list.</p><div id="leaderRouteMap" class="leader-route-map"></div><ol id="leaderRouteStops" class="leader-route-stop-list"></ol><input type="hidden" name="route_points" id="routePointsInput" value='@json(old("route_points") ? json_decode(old("route_points"), true) : ($editing?->route_points ?? []))'><button type="button" class="schedule-button light small" id="clearRoutePoints">Clear route points</button></div>
        <label class="schedule-field full"><span>Accepted items <small>(one item per line)</small></span><textarea name="accepted_items_text" rows="3" placeholder="Plastic bottles&#10;Clean cardboard&#10;Metal cans">{{ old('accepted_items_text', implode("\n", $editing?->accepted_items ?? [])) }}</textarea></label>
        <label class="schedule-field full"><span>Items not accepted <small>(one item per line)</small></span><textarea name="rejected_items_text" rows="3" placeholder="Batteries&#10;Medical waste&#10;Loose broken glass">{{ old('rejected_items_text', implode("\n", $editing?->rejected_items ?? [])) }}</textarea></label>
        <label class="schedule-field full"><span>Resident set-out instructions</span><textarea name="setout_instructions" rows="2" maxlength="2000" placeholder="Tell residents how and when to prepare their waste.">{{ old('setout_instructions', $editing?->setout_instructions) }}</textarea></label>
        <label class="schedule-field"><span>Contact person / office</span><input name="contact_name" maxlength="120" value="{{ old('contact_name', $editing?->contact_name) }}"></label>
        <label class="schedule-field"><span>Contact number</span><input name="contact_phone" maxlength="40" value="{{ old('contact_phone', $editing?->contact_phone) }}"></label>
      </div>
      <div class="schedule-form-actions"><button class="schedule-button primary" type="submit"><i class="fa-solid fa-check"></i> {{ $editing ? 'Save changes' : 'Publish schedule' }}</button>@if($editing)<a class="schedule-button light" href="{{ route('barangay-collection-schedules.index') }}">Cancel editing</a>@endif</div>
    </form>
  </section>

  <section class="schedule-panel">
    <div class="schedule-panel-heading"><div><span class="eyebrow">YOUR BARANGAY</span><h2>Existing schedules</h2><p>{{ $schedules->count() }} schedule(s) recorded.</p></div></div>
    <div class="schedule-record-list">
      @forelse($schedules as $schedule)
        <article class="schedule-record">
          <div class="schedule-record-top"><div><h3>{{ $schedule->title }}</h3><p>{{ collect($schedule->waste_types)->join(', ') }}</p></div><span class="schedule-state state-{{ $schedule->status }}">{{ ucfirst($schedule->status) }}</span></div>
          <div class="schedule-record-meta"><span><i class="fa-regular fa-calendar"></i> {{ collect($schedule->days_of_week)->map(fn($d)=>['Sun','Mon','Tue','Wed','Thu','Fri','Sat'][$d] ?? '')->join(', ') }}</span><span><i class="fa-regular fa-clock"></i> {{ \Carbon\Carbon::parse($schedule->start_time)->format('g:i A') }} – {{ \Carbon\Carbon::parse($schedule->end_time)->format('g:i A') }}</span><span><i class="fa-solid fa-route"></i> {{ $schedule->route_name ?: 'Route not named' }}</span></div>
          <div class="schedule-record-actions"><a class="schedule-button light small" href="{{ route('barangay-collection-schedules.index', ['edit'=>$schedule->id]) }}#schedule-form"><i class="fa-regular fa-pen-to-square"></i> Edit</a>
            @if($schedule->status === 'published')<form method="POST" action="{{ route('barangay-collection-schedules.status',$schedule) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="paused"><button class="schedule-button light small" type="submit">Pause</button></form>@elseif($schedule->status === 'paused')<form method="POST" action="{{ route('barangay-collection-schedules.status',$schedule) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="published"><button class="schedule-button light small" type="submit">Publish</button></form>@endif
            @if($schedule->status !== 'archived')<form method="POST" action="{{ route('barangay-collection-schedules.status',$schedule) }}" onsubmit="return confirm('Archive this schedule? It will no longer appear to residents.');">@csrf @method('PATCH')<input type="hidden" name="status" value="archived"><button class="schedule-button danger small" type="submit">Archive</button></form>@endif
          </div>
        </article>
      @empty<div class="schedule-empty"><i class="fa-regular fa-calendar-plus"></i><h3>No collection schedules yet</h3><p>Create your first schedule using the form.</p></div>@endforelse
    </div>
  </section>
</div>

<section class="schedule-panel exception-panel">
  <div class="schedule-panel-heading"><div><span class="eyebrow">HOLIDAYS & SERVICE CHANGES</span><h2>Schedule exceptions</h2><p>Publish one-off cancellations or rescheduled collection dates for weather, holidays, or service interruptions.</p></div></div>
  <form method="POST" action="{{ route('barangay-collection-schedule-exceptions.store') }}" class="exception-form">@csrf
    <label><span>Collection schedule</span><select name="collection_schedule_id" required>@foreach($schedules->where('status','published') as $schedule)<option value="{{ $schedule->id }}">{{ $schedule->title }}</option>@endforeach</select></label>
    <label><span>Original date</span><input type="date" name="exception_date" min="{{ now()->toDateString() }}" required></label>
    <label><span>Change type</span><select name="type" id="exceptionType"><option value="cancelled">Cancelled</option><option value="rescheduled">Rescheduled</option></select></label>
    <label id="replacementDateField" hidden><span>Replacement date</span><input type="date" name="replacement_date" min="{{ now()->addDay()->toDateString() }}"></label>
    <label class="exception-reason"><span>Reason</span><input name="reason" maxlength="180" required placeholder="e.g. Public holiday / Heavy rainfall"></label>
    <label class="exception-reason"><span>Public notice</span><input name="public_note" maxlength="1000" placeholder="Explain what residents should do."></label>
    <button class="schedule-button primary" type="submit">Publish change</button>
  </form>
  <div class="exception-list">@forelse($exceptions as $exception)<div class="exception-row"><div><strong>{{ $exception->schedule?->title }}</strong><span>{{ $exception->exception_date->format('M d, Y') }} · {{ ucfirst($exception->type) }}@if($exception->replacement_date) → {{ $exception->replacement_date->format('M d, Y') }}@endif</span><small>{{ $exception->reason }}{{ $exception->public_note ? ' — '.$exception->public_note : '' }}</small></div><form method="POST" action="{{ route('barangay-collection-schedule-exceptions.destroy',$exception) }}" onsubmit="return confirm('Remove this schedule change?');">@csrf @method('DELETE')<button class="schedule-button danger small" type="submit">Remove</button></form></div>@empty<p class="schedule-empty-text">No upcoming schedule changes.</p>@endforelse</div>
</section>
@endsection
@push('scripts')
<script>
(function () {
  const type = document.getElementById('exceptionType');
  const replacement = document.getElementById('replacementDateField');
  type?.addEventListener('change', () => { replacement.hidden = type.value !== 'rescheduled'; replacement.querySelector('input').required = type.value === 'rescheduled'; });
  const map = L.map('leaderRouteMap').setView([12.8797, 121.7740], 5);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
  let points = @json(old('route_points') ? (json_decode(old('route_points'), true) ?: []) : ($editing?->route_points ?? []));
  let layers = L.featureGroup().addTo(map);
  const input = document.getElementById('routePointsInput');
  function render() {
    layers.clearLayers();
    points.forEach((point, index) => L.marker([point.lat, point.lng]).bindPopup('Stop ' + (index + 1) + ': ' + (point.name || 'Collection stop')).addTo(layers));
    if (points.length > 1) L.polyline(points.map(p => [p.lat, p.lng]), { color: '#2f6b3b', weight: 4 }).addTo(layers);
    if (points.length) map.fitBounds(layers.getBounds().pad(.2));
    document.getElementById('leaderRouteStops').innerHTML = points.map((p, i) => '<li><label>Stop ' + (i + 1) + '<input type="text" maxlength="100" data-name-point="' + i + '" value="' + String(p.name || '').replace(/[&<>"']/g, '') + '" aria-label="Name for stop ' + (i + 1) + '"></label><small>' + Number(p.lat).toFixed(5) + ', ' + Number(p.lng).toFixed(5) + '</small><button type="button" data-remove-point="' + i + '" aria-label="Remove stop ' + (i + 1) + '"><i class="fa-solid fa-xmark"></i></button></li>').join('');
    input.value = JSON.stringify(points);
  }
  map.on('click', event => { points.push({ lat: Number(event.latlng.lat.toFixed(6)), lng: Number(event.latlng.lng.toFixed(6)), name: 'Stop ' + (points.length + 1) }); render(); });
  document.getElementById('leaderRouteStops').addEventListener('click', event => { const button = event.target.closest('[data-remove-point]'); if (button) { points.splice(Number(button.dataset.removePoint), 1); points = points.map((p, i) => ({...p, name: 'Stop ' + (i + 1)})); render(); } });
  document.getElementById('leaderRouteStops').addEventListener('change', event => { const inputName = event.target.closest('[data-name-point]'); if (inputName) { points[Number(inputName.dataset.namePoint)].name = inputName.value.trim() || 'Collection stop'; input.value = JSON.stringify(points); } });
  document.getElementById('clearRoutePoints').addEventListener('click', () => { points = []; render(); });
  render(); setTimeout(() => map.invalidateSize(), 100);
})();
</script>
@endpush
