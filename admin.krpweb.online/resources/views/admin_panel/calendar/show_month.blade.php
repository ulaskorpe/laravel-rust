<style>
    .calendar-day-cell {
        transition: all 0.15s ease;
        min-height: 100px;
        height: 100px;
        vertical-align: top !important;
        padding: 6px !important;
        cursor: pointer;
    }

    .calendar-day-cell:hover {
        background-color: #e9f3ff;
        box-shadow: inset 0 0 0 1px #007bff;
        transform: scale(1.02);
    }

    .calendar-day-num {
        font-weight: 700;
        font-size: 1rem;
        margin-bottom: 4px;
    }

    .calendar-day-badges {
        display: flex;
        flex-direction: column;
        gap: 4px;
        align-items: center;
        justify-content: flex-start;
    }

    /* Bar şeklinde sayı etiketleri (nav-inbox-count benzeri, yuvarlak değil) */
    .calendar-day-badge {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 48px;
        height: 20px;
        padding: 0 6px;
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        border-radius: 4px;
        line-height: 1;
    }
    .calendar-day-badge-todo {
        background-color: #28a745;
    }
    .calendar-day-badge-urgent {
        background-color: #d32f2f;
    }
</style>

<div class="card">
    <div class="card-header py-2 d-flex align-items-center justify-content-between">
        <strong>{{ __('calendar.month') }}: {{ $monthData['label'] }}</strong>
        <span class="badge badge-info">{{ __('calendar.year') }} {{ $year }}</span>
    </div>
    <div class="card-body p-2">
        <table class="table table-sm table-bordered mb-0 calendar-month-table">
            <thead>
                <tr class="text-center">
                    @foreach($monthData['weekdaysShort'] as $dayLabel)
                        <th>{{ $dayLabel }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @php $dayCounts = $monthData['dayCounts'] ?? []; @endphp
                @forelse($monthData['weeks'] as $week)
                    <tr>
                        @for($day = 1; $day <= 7; $day++)
                            @php
                                $cell = $week[$day] ?? null;
                                $counts = $cell ? ($dayCounts[$cell['id']] ?? ['todo_count' => 0, 'urgent_count' => 0]) : ['todo_count' => 0, 'urgent_count' => 0];
                                $normalCount = max(0, (int) $counts['todo_count'] - (int) $counts['urgent_count']);
                                $urgentCount = (int) $counts['urgent_count'];
                            @endphp
                            <td class="text-center {{ $cell ? 'calendar-day-cell' : '' }}"
                                style="{{ $cell ? 'min-height:100px; height:100px; vertical-align:top; padding:6px;' : 'height: 42px; vertical-align: middle;' }} {{ $cell ? 'cursor:pointer;' : '' }}"
                                @if($cell) data-calendar-id="{{ $cell['id'] }}" title="{{ __('calendar.week') }} {{ $cell['week'] }} - {{ $cell['weekday'] }}" @endif>
                                @if($cell)
                                    <div class="calendar-day-num">{{ $cell['day'] }}</div>
                                    <div class="calendar-day-badges">
                                        @if($normalCount > 0 || $urgentCount > 0)
                                            @if($normalCount > 0)
                                                <span class="calendar-day-badge calendar-day-badge-todo">{{ __("calendar.todo_count_label", ['count' => $normalCount]) }}</span>
                                            @endif
                                            @if($urgentCount > 0)
                                                <span class="calendar-day-badge calendar-day-badge-urgent">{{ __("calendar.urgent_count_label", ['count' => $urgentCount]) }}</span>
                                            @endif
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </div>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        @endfor
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted">{{ __('calendar.no_data') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
