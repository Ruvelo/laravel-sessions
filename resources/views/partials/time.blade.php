<time datetime="{{ $at->toIso8601String() }}" title="{{ $at->copy()->setTimezone(config('app.timezone') ?: 'UTC')->format('j M Y, H:i T') }}">{{ $prefix ?? '' }}{{ $at->diffForHumans() }}</time>
