@if($recordId && ($allowed ?? (auth('admin')->user()?->hasPermission($routeName) ?? false)))
    <a class="ad-reference-link" href="{{ route($routeName, $recordId) }}" aria-label="View details for {{ $reference }}">{{ $reference }}</a>
@else
    {{ $reference }}
@endif
