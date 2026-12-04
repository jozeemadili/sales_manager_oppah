@extends('layouts.admin.master')
@section('title')
App Notifications
@endsection
@push('css')
<style>
    .ntf-status { display: flex; flex-wrap: wrap; gap: 12px; }
    .ntf-status .pill { padding: 10px 14px; border-radius: 8px; background: #f5f7fb; font-size: 13px; }
    .ntf-status .pill b { display: block; font-size: 15px; }
    .ntf-on { color: #2f9e44; }
    .ntf-off { color: #d9534f; }
    .ntf-table td, .ntf-table th { vertical-align: middle; font-size: 13px; }
    .ntf-table .muted { color: #898989; font-size: 12px; }
</style>
@endpush

@section('content')
  @component('components.breadcrumb')
    @slot('breadcrumb_title')
      <h3>App Notifications</h3>
    @endslot
    @slot('breadcrumb_action_buttons')
      <li>
        <form method="POST" action="{{ route('app-notifications-test') }}">
          @csrf
          <button class="btn btn-primary" type="submit">Send test to me <i class="icofont icofont-notification"></i></button>
        </form>
      </li>
    @endslot
  @endcomponent

  <div class="container-fluid">
    @if(session('push_ok'))
      <div class="alert alert-success">{{ session('push_ok') }}</div>
    @endif
    @if(session('push_error'))
      <div class="alert alert-danger">{{ session('push_error') }}</div>
    @endif
    @if($errors->any())
      <div class="alert alert-danger">{{ implode(' ', $errors->all()) }}</div>
    @endif

    <div class="card">
      <div class="card-body ntf-status">
        <div class="pill">Push (Firebase)
          <b class="{{ $fcmOn ? 'ntf-on' : 'ntf-off' }}">{{ $fcmOn ? 'ON' : 'OFF - set FCM_CREDENTIALS' }}</b>
        </div>
        <div class="pill">Phones registered
          <b>{{ $devices->count() }}</b>
        </div>
        <div class="pill">Automatic alerts (cron) last ran
          @php $ago = $lastRun ? \Carbon\Carbon::parse($lastRun) : null; @endphp
          <b class="{{ $ago && $ago->gt(now()->subMinutes(5)) ? 'ntf-on' : 'ntf-off' }}">
            {{ $ago ? $ago->format('d M H:i').' ('.$ago->diffForHumans().')' : 'Never - set the cPanel cron' }}
          </b>
        </div>
      </div>
    </div>

    <div class="row">
      <div class="col-xl-5">
        <div class="card">
          <div class="card-header pb-0"><h5>Send a notification to the app</h5></div>
          <div class="card-body">
            <form method="POST" action="{{ route('app-notifications-send') }}">
              @csrf
              <div class="mb-3">
                <label class="form-label">To</label>
                <select name="to" id="ntfTo" class="form-select">
                  <option value="me" @selected(old('to') === 'me')>Me only (test)</option>
                  <option value="admins" @selected(old('to') === 'admins')>All admins / owners</option>
                  <option value="devices" @selected(old('to') === 'devices')>Everyone who has the app (registered phones)</option>
                  <option value="user" @selected(old('to') === 'user')>One user</option>
                </select>
              </div>
              <div class="mb-3" id="ntfUser" style="display: {{ old('to') === 'user' ? 'block' : 'none' }};">
                <label class="form-label">User</label>
                <select name="user_id" class="form-select">
                  <option value="">-- choose --</option>
                  @foreach($staff as $u)
                    <option value="{{ $u->id }}" @selected((string) old('user_id') === (string) $u->id)>
                      {{ trim($u->first_name.' '.$u->last_name) }} ({{ $u->role }}){{ $devices->where('user_id', $u->id)->count() ? ' - has app' : '' }}
                    </option>
                  @endforeach
                </select>
              </div>
              <div class="mb-3">
                <label class="form-label">Title</label>
                <input name="title" class="form-control" maxlength="120" required value="{{ old('title') }}" placeholder="e.g. Meeting / Kikao">
              </div>
              <div class="mb-3">
                <label class="form-label">Message</label>
                <textarea name="body" class="form-control" rows="3" maxlength="500" required placeholder="Write the message">{{ old('body') }}</textarea>
                <small class="text-muted">Tip: write "English / Kiswahili" and each phone shows its own language.</small>
              </div>
              <button class="btn btn-success" type="submit">Send</button>
            </form>
          </div>
        </div>
      </div>

      <div class="col-xl-7">
        <div class="card">
          <div class="card-header pb-0"><h5>Registered phones</h5></div>
          <div class="card-body table-responsive">
            <table class="table ntf-table">
              <thead><tr><th>User</th><th>Phone</th><th>Language</th><th>App</th><th>Last seen</th></tr></thead>
              <tbody>
                @forelse($devices as $d)
                  @php $u = $deviceUsers->get($d->user_id); @endphp
                  <tr>
                    <td>{{ $u ? trim($u->first_name.' '.$u->last_name) : '#'.$d->user_id }}<br><span class="muted">{{ $u->role ?? '' }}</span></td>
                    <td>{{ ucfirst($d->platform) }}</td>
                    <td>{{ $d->lang === 'en' ? 'English' : 'Kiswahili' }}</td>
                    <td>{{ $d->app_version ?: '-' }}</td>
                    <td>{{ $d->last_seen_at ? \Carbon\Carbon::parse($d->last_seen_at)->diffForHumans() : '-' }}</td>
                  </tr>
                @empty
                  <tr><td colspan="5" class="text-center text-muted">No phone yet. Log in on the Oppah app and allow notifications.</td></tr>
                @endforelse
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <div class="card">
      <div class="card-header pb-0"><h5>Latest notifications (30)</h5></div>
      <div class="card-body table-responsive">
        <table class="table ntf-table">
          <thead><tr><th>Time</th><th>To</th><th>Type</th><th>Title / Message</th><th>Phone</th><th>Read</th></tr></thead>
          <tbody>
            @forelse($recent as $n)
              @php $u = $names->get($n->user_id); @endphp
              <tr>
                <td>{{ $n->created_at->format('d M H:i') }}</td>
                <td>{{ $u ? trim($u->first_name.' '.$u->last_name) : '#'.$n->user_id }}</td>
                <td><span class="badge bg-light text-dark">{{ $n->type }}</span></td>
                <td><b>{{ $n->title }}</b><br><span class="muted">{{ $n->body }}</span></td>
                <td>{!! $n->pushed ? '<span class="badge bg-success">Pushed</span>' : '<span class="badge bg-secondary">App list only</span>' !!}</td>
                <td>{{ $n->read_at ? $n->read_at->format('d M H:i') : '-' }}</td>
              </tr>
            @empty
              <tr><td colspan="6" class="text-center text-muted">No notifications yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>
  </div>
@endsection

@push('scripts')
<script>
  document.getElementById('ntfTo').addEventListener('change', function () {
    document.getElementById('ntfUser').style.display = this.value === 'user' ? 'block' : 'none';
  });
</script>
@endpush
