<?php $__env->startSection('content'); ?>
<div class="row">
    <div class="col-12">
        <div class="card mb-3">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0"><?php echo e(__('calendar.title')); ?></h3>
                <div class="d-flex align-items-center" style="gap: 10px; flex-wrap: nowrap;">
                    <label for="calendar-year" class="mb-0"><?php echo e(__('calendar.year')); ?></label>
                    <select id="calendar-year" class="form-control form-control-sm d-inline-block" style="width: auto; min-width: 110px;">
                        <?php $__currentLoopData = $yearOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $yearOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($yearOption); ?>" <?php echo e($yearOption == $year ? 'selected' : ''); ?>><?php echo e($yearOption); ?></option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>

                    <label for="calendar-month" class="mb-0"><?php echo e(__('calendar.month')); ?></label>
                    <select id="calendar-month" class="form-control form-control-sm d-inline-block" style="width: auto; min-width: 170px;">
                        <option value=""><?php echo e(__('calendar.select_month')); ?></option>
                        <?php $__currentLoopData = $monthOptions; $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $monthOption): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                            <option value="<?php echo e($monthOption); ?>" <?php echo e($monthOption == $month ? 'selected' : ''); ?>>
                                <?php echo e(__('calendar.months.' . $monthOption)); ?>

                            </option>
                        <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div id="calendar-year-container" style="<?php echo e($month ? 'display:none;' : ''); ?>">
            <?php echo $__env->make('admin_panel.calendar.show_year', ['year' => $year, 'yearData' => $yearData], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>
    </div>
</div>

<div class="row mt-2">
    <div class="col-12">
        <div id="calendar-month-container" style="<?php echo e($month ? '' : 'display:none;'); ?>">
            <?php echo $__env->make('admin_panel.calendar.show_month', ['year' => $year, 'month' => $month, 'monthData' => $monthData], \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?>
        </div>
    </div>
</div>
<?php $__env->stopSection(); ?>

<?php $__env->startSection('scripts'); ?>
<script>
    (function() {
        const yearSelect = document.getElementById('calendar-year');
        const monthSelect = document.getElementById('calendar-month');
        const yearContainer = document.getElementById('calendar-year-container');
        const monthContainer = document.getElementById('calendar-month-container');
        let currentMode = monthSelect.value ? 'month' : 'year';
        
        function togglePanels() {
            const hasMonth = !!monthSelect.value;
            if (currentMode === 'day') {
                yearContainer.style.display = 'none';
                monthContainer.style.display = '';
                return;
            }
            yearContainer.style.display = hasMonth ? 'none' : '';
            monthContainer.style.display = hasMonth ? '' : 'none';
        }

        async function loadYear(year) {
            const url = '<?php echo e(route("calendar.show-year", ["year" => "__YEAR__"])); ?>'.replace('__YEAR__', year);
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            yearContainer.innerHTML = await response.text();
        }

        async function loadMonth(year, month) {
            const url = '<?php echo e(route("calendar.show-month", ["year" => "__YEAR__", "month" => "__MONTH__"])); ?>'
                .replace('__YEAR__', year)
                .replace('__MONTH__', month);
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            monthContainer.innerHTML = await response.text();
        }

        async function loadDay(calendarId) {
            const url = '<?php echo e(route("calendar.show-day", ["calendar_id" => "__ID__"])); ?>'.replace('__ID__', calendarId);
            const response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            monthContainer.innerHTML = await response.text();
            currentMode = 'day';
            togglePanels();
        }

        yearSelect.addEventListener('change', async function() {
            const year = this.value;
            await loadYear(year);
            monthSelect.value = '';
            currentMode = 'year';
            togglePanels();
        });

        monthSelect.addEventListener('change', async function() {
            const year = yearSelect.value;
            const month = this.value;
            if (!month) {
                currentMode = 'year';
                togglePanels();
                return;
            }
            await loadMonth(year, month);
            currentMode = 'month';
            togglePanels();
        });

        document.addEventListener('click', function(event) {
            const monthCard = event.target.closest('.calendar-month-card');
            if (!monthCard) {
                const dayCell = event.target.closest('.calendar-day-cell');
                if (!dayCell) {
                    return;
                }
                const calendarId = dayCell.getAttribute('data-calendar-id');
                if (!calendarId) {
                    return;
                }
                loadDay(calendarId);
                return;
            }
            const selectedMonth = monthCard.getAttribute('data-month');
            if (!selectedMonth) {
                return;
            }
            monthSelect.value = selectedMonth;
            monthSelect.dispatchEvent(new Event('change'));
        });

        document.addEventListener('click', async function(event) {
            const backBtn = event.target.closest('.calendar-back-to-month');
            if (!backBtn) {
                return;
            }
            const year = backBtn.getAttribute('data-year') || yearSelect.value;
            const month = backBtn.getAttribute('data-month') || monthSelect.value;
            yearSelect.value = year;
            monthSelect.value = month;
            await loadMonth(year, month);
            currentMode = 'month';
            togglePanels();
        });

        // Gün detayındaki "Görev Ekle" formunu AJAX ile gönder ve günü yenile
        document.addEventListener('submit', async function(event) {
            const form = event.target.closest('.calendar-add-todo-form');
            if (!form) {
                return;
            }
            event.preventDefault();

            const action = form.getAttribute('action');
            const formData = new FormData(form);
            const addTodoModal = document.getElementById('calendarAddTodoModal');

            // Frontend validation - user_id ve title zorunlu
            const userId = (form.querySelector('[name="user_id"]')?.value || '').trim();
            const title = (form.querySelector('[name="title"]')?.value || '').trim();

            if (!userId) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: '<?php echo e(__('calendar.todo_required_user')); ?>',
                    });
                }
                return;
            }

            if (!title) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: '<?php echo e(__('calendar.todo_required_title')); ?>',
                    });
                }
                return;
            }

            try {
                const response = await fetch(action, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const html = await response.text();
                // Once mevcut modal'i kapat
                if (addTodoModal) {
                    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                        jQuery(addTodoModal).modal('hide');
                    } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        const modalInstance = bootstrap.Modal.getInstance(addTodoModal) || new bootstrap.Modal(addTodoModal);
                        modalInstance.hide();
                    } else {
                        addTodoModal.style.display = 'none';
                    }
                }

                // Backdrop ve body class'larini temizle
                const backdrops = document.querySelectorAll('.modal-backdrop');
                backdrops.forEach(function (el) {
                    if (el && el.parentNode) {
                        el.parentNode.removeChild(el);
                    }
                });
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');

                // Guncel gun gorunumunu yukle
                monthContainer.innerHTML = html;
                currentMode = 'day';
                togglePanels();
            } catch (e) {
                // Hata durumunda şimdilik sadece konsola yazıyoruz
                console.error('Görev ekleme sırasında hata:', e);
            }
        });

        // "Gorev Ekle" butonuna tiklandiginda musteri secili degilse uyari goster
        document.addEventListener('click', function(event) {
            const addBtn = event.target.closest('.calendar-add-todo-open');
            if (!addBtn) {
                return;
            }
            event.preventDefault();

            const hasCustomer = addBtn.getAttribute('data-has-customer') === '1';

            if (!hasCustomer) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: '<?php echo e(__('calendar.customer_required_title')); ?>',
                        text: '<?php echo e(__('calendar.customer_required_text')); ?>',
                    });
                }
                return;
            }

            const addTodoModal = document.getElementById('calendarAddTodoModal');
            if (!addTodoModal) {
                return;
            }

            if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                jQuery(addTodoModal).modal('show');
            } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const modalInstance = bootstrap.Modal.getInstance(addTodoModal) || new bootstrap.Modal(addTodoModal);
                modalInstance.show();
            } else {
                addTodoModal.style.display = 'block';
                addTodoModal.classList.add('in');
            }
        });

        // ToDo listesinde satıra tıklayınca update modali ac
        document.addEventListener('click', function(event) {
            const item = event.target.closest('.calendar-todo-item');
            if (!item) {
                return;
            }

            // Delete veya complete butonu tiklandiginda detay modali acma
            const deleteBtn = event.target.closest('.calendar-todo-delete-btn');
            const completeBtn = event.target.closest('.calendar-todo-complete-btn');
            if (deleteBtn || completeBtn) {
                return;
            }

            const updateForm = document.querySelector('.calendar-update-todo-form');
            if (!updateForm) {
                return;
            }

            const title = item.getAttribute('data-todo-title') || '';
            const description = item.getAttribute('data-todo-description') || '';
            const time = item.getAttribute('data-todo-time') || '';
            const isCompletedForForm = item.getAttribute('data-todo-completed') === '1';
            const isUrgent = item.getAttribute('data-todo-urgent') === '1';
            const userId = item.getAttribute('data-todo-user-id') || '';
            const updateUrl = item.getAttribute('data-todo-update-url') || '';

            updateForm.setAttribute('data-update-url', updateUrl);

            const userSelect = document.getElementById('edit-todo-user-id');
            const titleInput = document.getElementById('edit-todo-title');
            const descInput = document.getElementById('edit-todo-description');
            const timeInput = document.getElementById('edit-todo-time');
            const urgentCheckbox = document.getElementById('edit-todo-urgent');
            const completedCheckbox = document.getElementById('edit-todo-completed');

            if (userSelect) {
                userSelect.value = userId || '';
                userSelect.disabled = isCompletedForForm;
            }
            if (titleInput) {
                titleInput.value = title || '';
                titleInput.disabled = isCompletedForForm;
            }
            if (descInput) {
                descInput.value = description || '';
                descInput.disabled = isCompletedForForm;
            }
            if (timeInput) {
                timeInput.value = time || '';
                timeInput.disabled = isCompletedForForm;
            }
            if (urgentCheckbox) {
                urgentCheckbox.checked = isUrgent;
                urgentCheckbox.disabled = isCompletedForForm;
            }
            if (completedCheckbox) {
                completedCheckbox.checked = isCompletedForForm;
                completedCheckbox.disabled = isCompletedForForm;
            }

            const detailModal = document.getElementById('calendarTodoDetailModal');
            const saveButton = detailModal ? detailModal.querySelector('.calendar-update-todo-form button[type="submit"]') : null;
            if (saveButton) {
                saveButton.style.display = isCompletedForForm ? 'none' : '';
            }

            if (detailModal) {
                if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                    jQuery(detailModal).modal('show');
                } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    const modalInstance = bootstrap.Modal.getInstance(detailModal) || new bootstrap.Modal(detailModal);
                    modalInstance.show();
                } else {
                    detailModal.style.display = 'block';
                    detailModal.classList.add('in');
                }
            }
        });

        // ToDo update formunu AJAX ile gonder
        document.addEventListener('submit', async function(event) {
            const form = event.target.closest('.calendar-update-todo-form');
            if (!form) {
                return;
            }
            event.preventDefault();

            const updateUrl = form.getAttribute('data-update-url');
            if (!updateUrl) {
                return;
            }

            const formData = new FormData(form);

            // Frontend validation - user_id ve title zorunlu
            const userId = (form.querySelector('[name="user_id"]')?.value || '').trim();
            const title = (form.querySelector('[name="title"]')?.value || '').trim();

            if (!userId) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: '<?php echo e(__('calendar.todo_required_user')); ?>',
                    });
                }
                return;
            }

            if (!title) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: '<?php echo e(__('calendar.todo_required_title')); ?>',
                    });
                }
                return;
            }
            formData.append('_method', 'PUT');

            const detailModal = document.getElementById('calendarTodoDetailModal');

            try {
                const response = await fetch(updateUrl, {
                    method: 'POST',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: formData
                });

                const html = await response.text();

                if (detailModal) {
                    if (typeof jQuery !== 'undefined' && jQuery.fn.modal) {
                        jQuery(detailModal).modal('hide');
                    } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                        const modalInstance = bootstrap.Modal.getInstance(detailModal) || new bootstrap.Modal(detailModal);
                        modalInstance.hide();
                    } else {
                        detailModal.style.display = 'none';
                    }
                }

                const backdrops = document.querySelectorAll('.modal-backdrop');
                backdrops.forEach(function (el) {
                    if (el && el.parentNode) {
                        el.parentNode.removeChild(el);
                    }
                });
                document.body.classList.remove('modal-open');
                document.body.style.removeProperty('padding-right');

                monthContainer.innerHTML = html;
                currentMode = 'day';
                togglePanels();
            } catch (e) {
                console.error('Görev guncelleme sırasında hata:', e);
            }
        });

        // ToDo silme butonu - Swal confirm + AJAX
        document.addEventListener('click', function(event) {
            const deleteBtn = event.target.closest('.calendar-todo-delete-btn');
            if (!deleteBtn) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();

            const deleteUrl = deleteBtn.getAttribute('data-delete-url');
            if (!deleteUrl) {
                return;
            }

            if (typeof Swal === 'undefined') {
                return;
            }

            Swal.fire({
                title: '<?php echo e(__('calendar.todo_delete_confirm_title')); ?>',
                text: '<?php echo e(__('calendar.todo_delete_confirm_text')); ?>',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: '<?php echo e(__('calendar.todo_delete_confirm_yes')); ?>',
                cancelButtonText: '<?php echo e(__('calendar.todo_delete_confirm_no')); ?>'
            }).then(async function(result) {
                if (!result.isConfirmed) {
                    return;
                }

                try {
                    const formData = new FormData();
                    formData.append('_method', 'DELETE');
                    formData.append('_token', '<?php echo e(csrf_token()); ?>');

                    const response = await fetch(deleteUrl, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const html = await response.text();
                    monthContainer.innerHTML = html;
                    currentMode = 'day';
                    togglePanels();

                    Swal.fire({
                        icon: 'success',
                        title: '<?php echo e(__('calendar.todo_deleted_success')); ?>',
                        showConfirmButton: false,
                        timer: 1500
                    });
                } catch (e) {
                    console.error('Görev silme sırasında hata:', e);
                }
            });
        });

        // ToDo tamamla butonu - Swal confirm + AJAX
        document.addEventListener('click', function(event) {
            const completeBtn = event.target.closest('.calendar-todo-complete-btn');
            if (!completeBtn) {
                return;
            }
            event.preventDefault();
            event.stopPropagation();

            const item = completeBtn.closest('.calendar-todo-item');
            if (!item) {
                return;
            }

            const completeUrl = item.getAttribute('data-todo-complete-url');
            if (!completeUrl) {
                return;
            }

            if (typeof Swal === 'undefined') {
                return;
            }

            Swal.fire({
                title: '<?php echo e(__('calendar.todo_complete_confirm_title')); ?>',
                text: '<?php echo e(__('calendar.todo_complete_confirm_text')); ?>',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: '<?php echo e(__('calendar.todo_complete_confirm_yes')); ?>',
                cancelButtonText: '<?php echo e(__('calendar.todo_complete_confirm_no')); ?>'
            }).then(async function(result) {
                if (!result.isConfirmed) {
                    return;
                }

                try {
                    const formData = new FormData();
                    formData.append('_token', '<?php echo e(csrf_token()); ?>');

                    const response = await fetch(completeUrl, {
                        method: 'POST',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: formData
                    });

                    const html = await response.text();
                    monthContainer.innerHTML = html;
                    currentMode = 'day';
                    togglePanels();

                    Swal.fire({
                        icon: 'success',
                        title: '<?php echo e(__('calendar.todo_completed_success')); ?>',
                        showConfirmButton: false,
                        timer: 1500
                    });
                } catch (e) {
                    console.error('Görev tamamlama sırasında hata:', e);
                }
            });
        });

        togglePanels();
    })();
</script>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('admin_panel.main_layout', \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path']))->render(); ?><?php /**PATH /home/u2501026/admin.krpweb.online/resources/views/admin_panel/calendar/index.blade.php ENDPATH**/ ?>