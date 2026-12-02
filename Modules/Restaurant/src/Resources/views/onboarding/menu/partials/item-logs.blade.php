<section id="food-item-logs" class="menu-panel food-item-logs" aria-labelledby="food-item-logs-heading">
    <div class="menu-toolbar">
        <div><h2 id="food-item-logs-heading">Logs <span class="menu-chip">{{ $foodItemLogs->total() }}</span></h2><p>Creation and edit history for this food item. Times use {{ config('app.timezone', 'UTC') }}.</p></div>
    </div>
    @php
        $logFilterKeys = ['logs_from', 'logs_to', 'logs_action', 'logs_source', 'logs_per_page', 'logs_page'];
        $logFiltersActive = collect(request()->only(['logs_from', 'logs_to', 'logs_action', 'logs_source']))->contains(fn ($value) => filled($value));
        $logResetUrl = request()->fullUrlWithQuery(array_replace(array_fill_keys($logFilterKeys, null), ['logs_page' => 1])) . '#food-item-logs';
        $formatLogValue = function ($value) use (&$formatLogValue): string {
            if ($value === null || $value === '') return '—';
            if (is_bool($value)) return $value ? 'Yes' : 'No';
            if (is_array($value)) {
                if ($value === []) return 'None';
                return implode("\n", array_map(function ($key) use ($value, &$formatLogValue) {
                    return (is_int($key) ? '' : \Illuminate\Support\Str::headline($key).': ').$formatLogValue($value[$key]);
                }, array_keys($value)));
            }
            return (string) $value;
        };
    @endphp
    <form method="GET" action="{{ request()->url() }}#food-item-logs" class="food-item-log-filters">
        @foreach(\Illuminate\Support\Arr::dot(request()->except($logFilterKeys)) as $key => $value)
            @php($queryName = preg_replace('/\.([^\.]+)/', '[$1]', $key))
            <input type="hidden" name="{{ $queryName }}" value="{{ $value }}">
        @endforeach
        <input type="hidden" name="logs_page" value="1">
        <label for="logs-from">From date<input id="logs-from" name="logs_from" type="date" value="{{ old('logs_from', request('logs_from')) }}"></label>
        <label for="logs-to">To date<input id="logs-to" name="logs_to" type="date" value="{{ old('logs_to', request('logs_to')) }}"></label>
        <label for="logs-action">Action<select id="logs-action" name="logs_action"><option value="">All actions</option>@foreach(['created' => 'Created', 'updated' => 'Updated'] as $value => $label)<option value="{{ $value }}" @selected(old('logs_action', request('logs_action')) === $value)>{{ $label }}</option>@endforeach</select></label>
        <label for="logs-source">Source<select id="logs-source" name="logs_source"><option value="">All sources</option>@foreach(['web' => 'Dashboard', 'api' => 'App / API'] as $value => $label)<option value="{{ $value }}" @selected(old('logs_source', request('logs_source')) === $value)>{{ $label }}</option>@endforeach</select></label>
        <label for="logs-per-page">Records per page<select id="logs-per-page" name="logs_per_page">@foreach([10, 25, 50] as $size)<option value="{{ $size }}" @selected((int) old('logs_per_page', request('logs_per_page', 10)) === $size)>{{ $size }}</option>@endforeach</select></label>
        <button type="submit">Apply filters</button>
        <a href="{{ $logResetUrl }}">Reset</a>
    </form>
    @foreach($logFilterKeys as $key)
        @error($key)<p class="food-item-log-error" role="alert">{{ $message }}</p>@enderror
    @endforeach
    @forelse($foodItemLogs as $log)
        <article class="food-item-log-entry">
            <header>
                <div><strong>{{ $log->action === 'created' ? 'Food item created' : 'Food item updated' }}</strong><p>{{ $log->actor_name ?: 'System' }} · {{ $log->source === 'api' ? 'App / API' : 'Dashboard' }}</p></div>
                <time datetime="{{ $log->created_at->toIso8601String() }}">{{ $log->created_at->timezone(config('app.timezone', 'UTC'))->format('d M Y, h:i:s A') }}</time>
            </header>
            <details>
                <summary>View {{ count($log->changes) }} {{ \Illuminate\Support\Str::plural('field', count($log->changes)) }}</summary>
                <div class="food-item-log-table-scroll">
                    <table><thead><tr><th scope="col">Field</th><th scope="col">Previous value</th><th scope="col">New value</th></tr></thead>
                        <tbody>@foreach($log->changes as $field => $change)<tr><th scope="row">{{ \Illuminate\Support\Str::headline($field) }}</th><td>{{ $formatLogValue($change['old']) }}</td><td>{{ $formatLogValue($change['new']) }}</td></tr>@endforeach</tbody>
                    </table>
                </div>
            </details>
        </article>
    @empty
        <p class="food-item-log-empty">{{ $logFiltersActive ? 'No history matches these filters. Try another date range or reset the filters.' : 'No history recorded yet. New edits will appear here; earlier changes cannot be reconstructed.' }}</p>
    @endforelse
    <p class="food-item-log-count">Showing {{ $foodItemLogs->firstItem() ?? 0 }}–{{ $foodItemLogs->lastItem() ?? 0 }} of {{ $foodItemLogs->total() }} entries</p>
    @if($foodItemLogs->hasPages())<div class="food-item-log-pagination">{{ $foodItemLogs->links() }}</div>@endif
</section>
@once
    <style>
        .food-item-logs { margin-top: 24px; padding: 24px; border: 1px solid #e2e8f0; border-radius: 14px; background: #fff; }
        .food-item-logs .menu-toolbar h2 { margin: 0; font-size: 18px; font-weight: 600; }
        .food-item-logs .menu-toolbar p { color: #64748b; font-size: 12px; margin-top: 6px; }
        .food-item-log-filters { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; margin: 20px 0; }
        .food-item-log-filters label { display: flex; flex: 1 1 140px; min-width: 0; flex-direction: column; gap: 6px; font-size: 12px; color: #475569; }
        .food-item-log-filters :is(input, select) { width: 100%; min-width: 0; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 8px; background: #fff; font: inherit; color: #172033; }
        .food-item-log-filters button { padding: 11px 16px; border-radius: 8px; background: #ff6210; color: #fff; font-size: 13px; cursor: pointer; }
        .food-item-log-filters a { padding: 11px 4px; color: #c2470b; font-size: 13px; }
        .food-item-log-count { margin-top: 16px; color: #64748b; font-size: 12px; }
        .food-item-log-error { color: #b91c1c; font-size: 12px; margin: 8px 0; }
        .food-item-log-entry { padding: 18px 0; border-top: 1px solid #e2e8f0; }
        .food-item-log-entry header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; }
        .food-item-log-entry header strong { color: #172033; font-size: 14px; }
        .food-item-log-entry header p, .food-item-log-entry time, .food-item-log-empty { margin-top: 5px; color: #64748b; font-size: 12px; }
        .food-item-log-entry summary { width: fit-content; margin-top: 12px; color: #c2470b; cursor: pointer; font-size: 13px; font-weight: 600; }
        .food-item-log-entry summary:focus-visible { outline: 2px solid #ff6210; outline-offset: 4px; }
        .food-item-log-table-scroll { max-width: 100%; overflow-x: auto; margin-top: 12px; }
        .food-item-log-entry table { width: 100%; min-width: 520px; table-layout: fixed; border-collapse: collapse; font-size: 12px; }
        .food-item-log-entry :is(th, td) { padding: 10px 12px; border: 1px solid #e2e8f0; text-align: left; vertical-align: top; overflow-wrap: anywhere; white-space: pre-wrap; }
        .food-item-log-entry thead th { background: #f8fafc; }
        .food-item-log-entry th:first-child { width: 24%; }
        .food-item-log-pagination { margin-top: 16px; }
    </style>
@endonce
