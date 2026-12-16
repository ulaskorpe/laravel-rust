<style>
    .calendar-month-card {
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .calendar-month-card:hover {
        border-color: #007bff !important;
        box-shadow: 0 4px 12px rgba(0, 123, 255, 0.15);
        transform: translateY(-2px);
    }
</style>

<div class="card mb-3">
    <div class="card-header py-2">
        <strong>{{ __('calendar.year') }}: {{ $year }}</strong>
    </div>
    <div class="card-body p-2">
        <div class="row">
            @foreach($yearData as $item)
                <div class="col-md-4 col-12 mb-2">
                    <div class="border rounded p-2 h-100 calendar-month-card" data-month="{{ $item['month'] }}" title="{{ __('calendar.months.' . $item['month']) }}">
                        <div class="font-weight-bold mb-1">{{ $item['label'] }}</div>
                        <div class="small text-muted">{{ __('calendar.total_days') }}: {{ $item['day_count'] }}</div>
                        <div class="small text-muted">{{ __('calendar.total_weeks') }}: {{ $item['week_count'] }}</div>
                        <div class="small text-muted">
                            {{ __('calendar.range') }}:
                            @if($item['day_count'] > 0)
                                {{ $item['first_day'] }} - {{ $item['last_day'] }}
                            @else
                                -
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
