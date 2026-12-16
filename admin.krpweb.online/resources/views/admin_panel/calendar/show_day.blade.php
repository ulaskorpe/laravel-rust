<div class="card mt-2" id="calendar-day-detail-card">
    <div class="card-header py-2 d-flex align-items-center justify-content-between">
        <strong>{{ __('calendar.day_detail') }}</strong>
        <div class="d-flex align-items-center" style="gap: 8px;">
            <button type="button"
                    class="btn btn-sm btn-primary calendar-add-todo-open"
                    data-has-customer="{{ isset($currentCustomerId) && $currentCustomerId ? '1' : '0' }}">
                {{ __('calendar.add_todo') }}
            </button>
            <button type="button"
                    class="btn btn-sm btn-secondary calendar-back-to-month"
                    data-year="{{ $calendar->year }}"
                    data-month="{{ $calendar->month }}">
                {{ __('calendar.back_to_month') }}
            </button>
            @php
                $dateObj = \Carbon\Carbon::create($calendar->year, $calendar->month, $calendar->day);
            @endphp
            <span class="badge badge-primary">{{ $dateObj->format('d.m.Y') }}</span>
        </div>
    </div>
    <div class="card-body p-2">
        <div class="mb-2 text-muted small">
            {{ __('calendar.week') }} {{ $calendar->week }} | {{ $weekdayLabel ?? ucfirst($calendar->week_day ?? $calendar->weekday ?? '-') }}
        </div>

        <h5 class="mb-2">{{ __('calendar.tasks') }}</h5>
        @if($toDos->count() > 0)
            <div class="row">
                @foreach($toDos as $todo)
                    @php
                        $isCompleted = !is_null($todo->is_completed);
                        $borderClass = '';
                        // if ($todo->is_urgent) {
                        //     $borderClass = 'border-danger';
                        // } elseif ($isCompleted) {
                        //     $borderClass = 'border-success';
                        // }
                        if ($isCompleted) {
                            $borderClass = 'border-success';
                        }elseif($todo->is_urgent) { 
                            $borderClass = 'border-danger';
                        }
                        $isOwnTodo = ($todo->user_id && auth('admin')->id() && (int) $todo->user_id === (int) auth('admin')->id());
                        $completedAtFormatted = $isCompleted && $todo->is_completed
                            ? \Carbon\Carbon::parse($todo->is_completed)->format('d.m.Y H:i')
                            : '';
                    @endphp
                    <div class="col-12 col-md-4 mb-3">
                        <div class="list-group-item px-2 py-2 calendar-todo-item {{ $borderClass }} position-relative"
                            data-todo-id="{{ $todo->id }}"
                            data-todo-title="{{ $todo->title }}"
                            data-todo-description="{{ $todo->description }}"
                            data-todo-time="{{ $todo->time ? \Carbon\Carbon::parse($todo->time)->format('H:i') : '-' }}"
                            data-todo-completed="{{ $isCompleted ? '1' : '0' }}"
                            data-todo-urgent="{{ $todo->is_urgent ? '1' : '0' }}"
                            data-todo-user-id="{{ $todo->user_id }}"
                            data-todo-update-url="{{ route('todo.todos.update', ['todo' => $todo->id]) }}"
                            data-todo-complete-url="{{ route('todo.todos.complete', ['todo' => $todo->id]) }}"
                            style="{{ $isCompleted ? '' : 'cursor: pointer;' }}">
                            <div class="d-flex flex-column">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div class="pr-2 flex-grow-1">
                                        <strong>{{ $todo->title }}</strong>
                                        @if(!empty($todoUsers[$todo->user_id ?? 0] ?? null))
                                            <div class="small text-primary">
                                                {{ $todoUsers[$todo->user_id] }}
                                            </div>
                                        @endif
                                        @if($todo->description)
                                            <div class="small text-muted">{{ Str::limit($todo->description, 80) }}</div>
                                        @endif
                                    </div>
                                    <div class="d-flex flex-column align-items-end" style="gap: 4px;">
                                        @if($isCompleted)
                                        <span style="
                                        background-color: #198754; 
                                        color: white; 
                                        padding: 0.35em 0.65em; 
                                        font-size: 0.875em; 
                                        font-weight: 700; 
                                        line-height: 1; 
                                        border-radius: 0.375rem; 
                                        display: inline-block;
                                      ">{{ __('calendar.completed') }}</span>
                                        @endif
                                        @if($todo->is_urgent)
                                        <span style="
                                        background-color: #c50d0d; 
                                        color: white; 
                                        padding: 0.35em 0.65em; 
                                        font-size: 0.875em; 
                                        font-weight: 700; 
                                        line-height: 1; 
                                        border-radius: 0.375rem; 
                                        display: inline-block;
                                      ">
                                                
                                                {{ __('calendar.todo_urgent') }}</span>
                                        @endif
                                    </div>
                                </div>
                                @if($isCompleted && $completedAtFormatted)
                                    <div class="small text-muted mt-1">{{ __('calendar.completed_on', ['date' => $completedAtFormatted]) }}</div>
                                @endif
                                <div class="mt-2">
                                    <span class="small">{{ $todo->time ? \Carbon\Carbon::parse($todo->time)->format('H:i') : '-' }}</span>
                                    @if(!$isCompleted)
                                        
                                    <span style="
  background-color: #152d70; 
  color: white; 
  padding: 0.35em 0.65em; 
  font-size: 0.875em; 
  font-weight: 700; 
  line-height: 1; 
  border-radius: 0.375rem; 
  display: inline-block;
"> 
                                    {{ __('calendar.pending') }}</span>
                                    @endif
                                </div>
                                @if(!$isCompleted && $isOwnTodo)
                                    <div class="mt-2 d-flex flex-wrap" style="gap: 4px;">
                                        <button type="button"
                                                class="btn btn-xs btn-danger calendar-todo-delete-btn"
                                                data-todo-id="{{ $todo->id }}"
                                                data-calendar-id="{{ $calendar->id }}"
                                                data-delete-url="{{ route('todo.todos.destroy', ['todo' => $todo->id]) }}">
                                            {{ __('calendar.todo_delete') }}
                                        </button>
                                        <button type="button"
                                                class="btn btn-xs btn-success calendar-todo-complete-btn">
                                            {{ __('calendar.todo_complete') }}
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="text-muted">{{ __('calendar.no_todos') }}</div>
        @endif
    </div>
</div>

{{-- Seçili güne ToDo ekleme modali --}}
<div class="modal fade" id="calendarAddTodoModal" tabindex="-1" role="dialog" aria-labelledby="calendarAddTodoModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="calendarAddTodoModalLabel">
                    {{ __('calendar.add_todo_for_day', ['date' => $dateObj->format('d.m.Y')]) }}
                </h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST"
                  action="{{ route('calendar.todos.store', ['calendar_id' => $calendar->id]) }}"
                  class="calendar-add-todo-form">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="todo-user-id">{{ __('calendar.todo_user') }}</label>
                        <select id="todo-user-id"
                                name="user_id"
                                class="form-control"
                                @if(($assignableUsers ?? collect())->isEmpty()) disabled @endif>
                            <option value="">{{ __('calendar.todo_user_placeholder') }}</option>
                            @foreach($assignableUsers ?? collect() as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="todo-title">{{ __('calendar.todo_title') }}</label>
                        <input type="text"
                               id="todo-title"
                               name="title"
                               class="form-control"
                               required
                               maxlength="255"
                               placeholder="{{ __('calendar.todo_title_placeholder') }}">
                    </div>
                    <div class="form-group">
                        <label for="todo-description">{{ __('calendar.todo_description') }}</label>
                        <textarea id="todo-description"
                                  name="description"
                                  class="form-control"
                                  rows="3"
                                  placeholder="{{ __('calendar.todo_description_placeholder') }}"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="todo-time">{{ __('calendar.todo_time') }}</label>
                        <input type="time"
                               id="todo-time"
                               name="time"
                               class="form-control">
                    </div>
                    <div class="form-group form-check ml-3">
                        <input type="checkbox"
                               class="form-check-input"
                               id="todo-urgent"
                               name="is_urgent"
                               value="1">

                               <label class="form-check-label" for="todo-urgent">{{ __('calendar.todo_urgent') }}</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('calendar.modal_close') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('calendar.modal_save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ToDo detay modali --}}
<div class="modal fade" id="calendarTodoDetailModal" tabindex="-1" role="dialog" aria-labelledby="calendarTodoDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="calendarTodoDetailModalLabel">{{ __('calendar.todo_detail') }}</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <form method="POST" class="calendar-update-todo-form">
                @csrf
                <div class="modal-body">
                    <div class="form-group">
                        <label for="edit-todo-user-id">{{ __('calendar.todo_user') }}</label>
                        <select id="edit-todo-user-id"
                                name="user_id"
                                class="form-control"
                                @if(($assignableUsers ?? collect())->isEmpty()) disabled @endif>
                            <option value="">{{ __('calendar.todo_user_placeholder') }}</option>
                            @foreach($assignableUsers ?? collect() as $user)
                                <option value="{{ $user->id }}">{{ $user->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit-todo-title">{{ __('calendar.todo_title') }}</label>
                        <input type="text"
                               id="edit-todo-title"
                               name="title"
                               class="form-control"
                               required
                               maxlength="255"
                               placeholder="{{ __('calendar.todo_title_placeholder') }}">
                    </div>
                    <div class="form-group">
                        <label for="edit-todo-description">{{ __('calendar.todo_description') }}</label>
                        <textarea id="edit-todo-description"
                                  name="description"
                                  class="form-control"
                                  rows="3"
                                  placeholder="{{ __('calendar.todo_description_placeholder') }}"></textarea>
                    </div>
                    <div class="form-group">
                        <label for="edit-todo-time">{{ __('calendar.todo_time') }}</label>
                        <input type="time"
                               id="edit-todo-time"
                               name="time"
                               class="form-control">
                    </div>
                    <div class="form-group form-check ml-3">
                        <input type="checkbox"
                               class="form-check-input"
                               id="edit-todo-urgent"
                               name="is_urgent"
                               value="1">
                        <label class="form-check-label" for="edit-todo-urgent">{{ __('calendar.todo_urgent') }}</label>
                    </div>
                    <div class="form-group form-check ml-3">
                        <input type="checkbox"
                               class="form-check-input"
                               id="edit-todo-completed"
                               name="is_completed"
                               value="1">
                        <label class="form-check-label" for="edit-todo-completed">{{ __('calendar.todo_completed') }}</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">{{ __('calendar.modal_close') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('calendar.modal_save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
