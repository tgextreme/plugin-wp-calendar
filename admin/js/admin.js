/**
 * WP Calendar Manager Admin JavaScript
 */

(function($) {
    'use strict';
    
    var WCMAdmin = {
        calendar: null,
        
        init: function() {
            this.initCalendar();
            this.bindEvents();
            this.loadCalendars();
        },
        
        initCalendar: function() {
            var calendarEl = document.getElementById('wcm-admin-calendar');
            if (!calendarEl) return;
            
            this.calendar = new FullCalendar.Calendar(calendarEl, {
                initialView: 'timeGridWeek', // Start in week view to show hours better
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                
                // Enable all interactions
                editable: true,
                selectable: true,
                selectMirror: true,
                dayMaxEvents: true,
                weekNumbers: true,
                navLinks: true,
                
                // Time settings
                slotMinTime: '06:00:00',
                slotMaxTime: '22:00:00',
                slotDuration: '00:30:00', // 30-minute slots
                
                // Enable interactions
                dateClick: this.handleDateClick.bind(this),
                selectAllow: function(selectInfo) {
                    return true; // Allow all selections
                },
                
                // Business hours
                businessHours: {
                    daysOfWeek: [1, 2, 3, 4, 5], // Monday - Friday
                    startTime: '08:00',
                    endTime: '18:00'
                },
                
                // Enable selection
                selectConstraint: false,
                selectOverlap: true,
                
                // Event sources - simplified
                events: function(info, successCallback, failureCallback) {
                    console.log('Loading events from:', info.startStr, 'to:', info.endStr);
                    
                    $.get(wcm_ajax.ajax_url, {
                        action: 'wcm_get_events',
                        nonce: wcm_ajax.nonce,
                        start: info.startStr,
                        end: info.endStr
                    })
                    .done(function(data) {
                        console.log('Events loaded successfully:', data);
                        successCallback(data);
                    })
                    .fail(function(xhr, status, error) {
                        console.error('Failed to load events:', status, error, xhr.responseText);
                        failureCallback(error);
                    });
                },
                
                // Event handlers
                select: this.handleDateSelect.bind(this),
                eventClick: this.handleEventClick.bind(this),
                eventDrop: this.handleEventDrop.bind(this),
                eventResize: this.handleEventResize.bind(this),
                
                // Loading
                loading: function(isLoading) {
                    console.log('Calendar loading:', isLoading);
                    if (isLoading) {
                        $('#wcm-admin-calendar').addClass('wcm-loading');
                    } else {
                        $('#wcm-admin-calendar').removeClass('wcm-loading');
                    }
                }
            });
            
            this.calendar.render();
        },
        
        bindEvents: function() {
            var self = this;
            
            // Calendar toggle
            $(document).on('change', '.wcm-calendar-toggle', function() {
                self.updateCalendarVisibility();
            });
            
            // Quick add event form
            $('#wcm-quick-add-event').on('submit', function(e) {
                e.preventDefault();
                self.quickAddEvent($(this));
            });
            
            // Modal events
            $('.wcm-modal-close').on('click', function() {
                self.closeModal();
            });
            
            $('#wcm-event-modal').on('click', function(e) {
                if (e.target === this) {
                    self.closeModal();
                }
            });
            
            $('#wcm-event-form').on('submit', function(e) {
                e.preventDefault();
                self.saveEvent($(this));
            });
            
            $('#wcm-modal-delete').off('click').on('click', function() {
                console.log('WCM: Clic en botón eliminar del modal');
                self.deleteEvent();
            });
            
            // Events page
            $('.wcm-edit-event').on('click', function(e) {
                e.preventDefault();
                var eventId = $(this).closest('tr').data('event-id');
                self.editEventFromList(eventId);
            });
            
            $('.wcm-delete-event').on('click', function(e) {
                e.preventDefault();
                if (confirm(wcm_ajax.strings.confirm_delete)) {
                    var eventId = $(this).closest('tr').data('event-id');
                    self.deleteEventFromList(eventId);
                }
            });
            
            // Filter events
            $('#wcm-apply-filter').on('click', function() {
                self.filterEvents();
            });
            
            // Recurrence field toggle
            $(document).on('change', '#wcm-event-recurrence, #wcm-modal-event-recurrence', function() {
                var $this = $(this);
                var recurrenceValue = $this.val();
                
                console.log('Recurrence changed to:', recurrenceValue);
                
                // Determinar el campo de fecha final correcto según el contexto
                var $endDateField;
                if ($this.attr('id') === 'wcm-modal-event-recurrence') {
                    $endDateField = $('#wcm-modal-recurrence-options');
                } else {
                    $endDateField = $('#wcm-recurrence-options');
                }
                
                if (recurrenceValue && recurrenceValue !== 'none') {
                    $endDateField.show();
                    console.log('Showing recurrence end date field');
                } else {
                    $endDateField.hide();
                    console.log('Hiding recurrence end date field');
                }
            });
            
            // Also trigger on page load to set initial state
            $('#wcm-event-recurrence').trigger('change');
        },
        
        loadCalendars: function() {
            $.get(wcm_ajax.ajax_url, {
                action: 'wcm_get_calendars',
                nonce: wcm_ajax.nonce
            }, function(response) {
                if (response.success) {
                    // Update calendar list if needed
                    // For now, we rely on server-side rendering
                }
            });
        },
        
        updateCalendarVisibility: function() {
            var checkedCalendars = [];
            $('.wcm-calendar-toggle:checked').each(function() {
                checkedCalendars.push($(this).val());
            });
            
            // Update calendar event source
            if (this.calendar) {
                var eventSource = this.calendar.getEventSources()[0];
                if (eventSource) {
                    eventSource.url = wcm_ajax.ajax_url + '?' + $.param({
                        action: 'wcm_get_events',
                        nonce: wcm_ajax.nonce,
                        calendar_ids: checkedCalendars.join(',')
                    });
                    eventSource.refetch();
                }
            }
        },
        
        handleDateClick: function(info) {
            console.log('Date clicked:', info.dateStr);
            
            // If it's an all-day click, set up for all-day event
            if (info.allDay) {
                $('#wcm-event-start').val(info.dateStr);
                $('#wcm-event-end').val('');
                $('#wcm-event-all-day').prop('checked', true);
            } else {
                // For time slots, create 1-hour event
                var startTime = new Date(info.date);
                var endTime = new Date(startTime.getTime() + 60 * 60 * 1000); // Add 1 hour
                
                $('#wcm-event-start').val(this.formatDateTimeLocal(startTime.toISOString()));
                $('#wcm-event-end').val(this.formatDateTimeLocal(endTime.toISOString()));
                $('#wcm-event-all-day').prop('checked', false);
            }
            
            // Focus on title field
            $('#wcm-event-title').focus();
        },
        
        handleDateSelect: function(selectInfo) {
            var start = selectInfo.startStr;
            var end = selectInfo.endStr;
            var allDay = selectInfo.allDay;
            
            // Populate quick add form
            $('#wcm-event-start').val(this.formatDateTimeLocal(start, allDay));
            if (end && !allDay) {
                $('#wcm-event-end').val(this.formatDateTimeLocal(end, allDay));
            }
            $('#wcm-event-all-day').prop('checked', allDay);
            
            // Focus on title field
            $('#wcm-event-title').focus();
            
            this.calendar.unselect();
        },
        
        handleEventClick: function(clickInfo) {
            this.openEventModal(clickInfo.event);
        },
        
        handleEventDrop: function(dropInfo) {
            this.updateEventDateTime(dropInfo.event);
        },
        
        handleEventResize: function(resizeInfo) {
            this.updateEventDateTime(resizeInfo.event);
        },
        
        quickAddEvent: function($form) {
            console.log('Quick Add Event triggered');
            
            // Get form data
            var formData = {
                action: 'wcm_create_event',
                nonce: wcm_ajax.nonce,
                title: $('#wcm-event-title').val(),
                calendar_id: $('#wcm-event-calendar').val(),
                start_datetime: $('#wcm-event-start').val(),
                end_datetime: $('#wcm-event-end').val(),
                is_all_day: $('#wcm-event-all-day').is(':checked') ? 1 : 0,
                description: $('#wcm-event-description').val(),
                recurrence_type: $('#wcm-event-recurrence').val(),
                recurrence_until_date: $('#wcm-event-end-date').val()
            };
            
            console.log('Form data:', formData);
            console.log('Recurrence type value:', $('#wcm-event-recurrence').val());
            console.log('Recurrence end date value:', $('#wcm-event-end-date').val());
            
            // Verificar que los campos existan en el DOM
            console.log('Recurrence field exists:', $('#wcm-event-recurrence').length);
            console.log('Recurrence end date field exists:', $('#wcm-event-end-date').length);
            console.log('Recurrence field visible:', $('#wcm-event-recurrence').is(':visible'));
            console.log('Recurrence end date field visible:', $('#wcm-event-end-date').is(':visible'));
            
            // Validate required fields
            if (!formData.title) {
                alert(wcm_i18n.title_required || 'Please enter a title for the event');
                return;
            }
            
            if (!formData.calendar_id) {
                alert(wcm_i18n.calendar_required || 'Please select a calendar');
                return;
            }
            
            if (!formData.start_datetime) {
                alert(wcm_i18n.start_date_required || 'Please select a start date/time');
                return;
            }
            
            $.post(wcm_ajax.ajax_url, formData)
            .done(function(response) {
                console.log('AJAX response:', response);
                
                if (response.success) {
                    $form[0].reset();
                    WCMAdmin.calendar.refetchEvents();
                    WCMAdmin.showNotice(wcm_i18n.event_created || 'Event created successfully', 'success');
                } else {
                    WCMAdmin.showNotice(response.data || 'Error creating event', 'error');
                }
            })
            .fail(function(xhr, status, error) {
                console.log('AJAX error:', status, error, xhr.responseText);
                WCMAdmin.showNotice(wcm_i18n.network_error || 'Network error. Please try again.', 'error');
            });
        },
        
        openEventModal: function(event) {
            console.log('WCM: Abriendo modal para evento:', event);
            console.log('WCM: Extended props:', event.extendedProps);
            
            $('#wcm-modal-event-id').val(event.id);
            $('#wcm-modal-event-title').val(event.title);
            $('#wcm-modal-event-calendar').val(event.extendedProps.calendar_id || '');
            $('#wcm-modal-event-start').val(this.formatDateTimeLocal(event.start));
            $('#wcm-modal-event-end').val(event.end ? this.formatDateTimeLocal(event.end) : '');
            $('#wcm-modal-event-all-day').prop('checked', event.allDay);
            $('#wcm-modal-event-location').val(event.extendedProps.location || '');
            $('#wcm-modal-event-description').val(event.extendedProps.description || '');
            
            // Cargar datos de recurrencia - necesitamos obtenerlos del servidor
            var eventId = event.id;
            var self = this;
            
            // Obtener datos completos del evento desde el servidor
            $.get(wcm_ajax.ajax_url, {
                action: 'wcm_get_event',
                nonce: wcm_ajax.nonce,
                id: eventId
            }, function(response) {
                if (response.success && response.data.event) {
                    var eventData = response.data.event;
                    console.log('WCM: Datos completos del evento:', eventData);
                    
                    // Mapear recurrence_rule a recurrence_type para el dropdown
                    var recurrenceType = 'none';
                    if (eventData.recurrence_rule && eventData.recurrence_rule !== 'none' && eventData.recurrence_rule !== '') {
                        if (eventData.recurrence_rule.indexOf('child_of_') === -1) {
                            // Es el evento padre, usar su regla
                            recurrenceType = eventData.recurrence_rule;
                        }
                    }
                    
                    console.log('WCM: Tipo de recurrencia a establecer:', recurrenceType);
                    
                    // Establecer el valor del dropdown de recurrencia
                    if ($('#wcm-modal-event-recurrence').length) {
                        $('#wcm-modal-event-recurrence').val(recurrenceType);
                        $('#wcm-modal-event-recurrence').trigger('change');
                    }
                    
                    // Establecer fecha final de recurrencia si existe
                    if ($('#wcm-modal-event-end-date').length && eventData.recurrence_until_date) {
                        $('#wcm-modal-event-end-date').val(eventData.recurrence_until_date);
                    }
                }
            });
            
            console.log('WCM: Modal poblado, mostrando modal');
            $('#wcm-event-modal').show();
        },
        
        closeModal: function() {
            $('#wcm-event-modal').hide();
            $('#wcm-event-form')[0].reset();
        },
        
        saveEvent: function($form) {
            var formData = $form.serialize();
            formData += '&action=wcm_update_event&nonce=' + wcm_ajax.nonce;
            
            console.log('WCM: Guardando evento, datos del formulario:', formData);
            
            $.post(wcm_ajax.ajax_url, formData, function(response) {
                console.log('WCM: Respuesta de actualización:', response);
                if (response.success) {
                    WCMAdmin.closeModal();
                    WCMAdmin.calendar.refetchEvents();
                    WCMAdmin.showNotice('Event updated successfully', 'success');
                } else {
                    WCMAdmin.showNotice(response.data || 'Error updating event', 'error');
                }
            }).fail(function(xhr, status, error) {
                console.error('WCM: Error actualizando evento:', {xhr, status, error});
                WCMAdmin.showNotice('Network error. Please try again.', 'error');
            });
        },
        
        deleteEvent: function() {
            console.log('WCM: Función deleteEvent llamada');
            var eventId = $('#wcm-modal-event-id').val();
            console.log('WCM: ID del evento a eliminar:', eventId);
            
            if (!eventId) {
                console.error('WCM: No se encontró ID del evento');
                WCMAdmin.showNotice('Error: No se pudo obtener el ID del evento', 'error');
                return;
            }
            
            // First check if this is a recurring event
            console.log('WCM: Haciendo petición GET para obtener evento');
            $.get(wcm_ajax.ajax_url, {
                action: 'wcm_get_event',
                nonce: wcm_ajax.nonce,
                id: eventId
            }, function(response) {
                console.log('WCM: Respuesta GET recibida:', response);
                if (response.success) {
                    var event = response.data.event;
                    console.log('WCM: Datos del evento:', event);
                    console.log('WCM: Regla de recurrencia:', event.recurrence_rule);
                    var isRecurring = event.recurrence_rule && event.recurrence_rule !== 'none' && event.recurrence_rule !== '';
                    console.log('WCM: ¿Es recurrente?:', isRecurring);
                    
                    if (isRecurring) {
                        console.log('WCM: Evento recurrente, mostrando diálogo personalizado');
                        
                        // Por ahora, simplificar para eventos recurrentes
                        var userChoice = confirm('Este es un evento recurrente.\n\n¿Quieres eliminar TODOS los eventos futuros de esta serie?\n\n- OK: Eliminar esta y todas las futuras ocurrencias\n- Cancelar: Eliminar solo esta ocurrencia');
                        
                        if (userChoice !== null) {
                            console.log('WCM: Usuario eligió eliminar futuros:', userChoice);
                            WCMAdmin.performDelete(eventId, userChoice);
                        } else {
                            console.log('WCM: Usuario canceló eliminación');
                        }
                        
                    } else {
                        console.log('WCM: Evento no recurrente, mostrando confirmación simple');
                        // Regular event deletion
                        var confirmMessage = (wcm_ajax.strings && wcm_ajax.strings.confirm_delete) 
                            ? wcm_ajax.strings.confirm_delete 
                            : '¿Estás seguro de que quieres eliminar este evento?';
                        console.log('WCM: Mensaje de confirmación:', confirmMessage);
                        
                        if (confirm(confirmMessage)) {
                            console.log('WCM: Usuario confirmó eliminación');
                            WCMAdmin.performDelete(eventId, false);
                        } else {
                            console.log('WCM: Usuario canceló eliminación');
                        }
                    }
                } else {
                    console.error('WCM: Error al obtener evento:', response);
                    // Si no podemos obtener el evento, proceder con eliminación simple
                    if (confirm('¿Estás seguro de que quieres eliminar este evento?')) {
                        WCMAdmin.performDelete(eventId, false);
                    }
                }
            }).fail(function(xhr, status, error) {
                console.error('WCM: Error en petición GET:', {xhr: xhr, status: status, error: error});
                // Si falla la petición, proceder con eliminación simple
                if (confirm('¿Estás seguro de que quieres eliminar este evento?')) {
                    WCMAdmin.performDelete(eventId, false);
                }
            });
        },
        
        performDelete: function(eventId, deleteFuture) {
            console.log('WCM: Iniciando eliminación de evento', eventId);
            
            // Mostrar indicador de carga
            WCMAdmin.showNotice('Eliminando evento...', 'info');
            
            var ajaxData = {
                action: 'wcm_delete_event',
                nonce: wcm_ajax.nonce,
                event_id: eventId,
                delete_future: deleteFuture || false
            };
            
            console.log('WCM: Datos AJAX:', ajaxData);
            console.log('WCM: URL AJAX:', wcm_ajax.ajax_url);
            
            $.ajax({
                url: wcm_ajax.ajax_url,
                type: 'POST',
                data: ajaxData,
                dataType: 'json',
                timeout: 30000, // 30 segundos timeout
                success: function(response) {
                    console.log('WCM: Respuesta exitosa:', response);
                    
                    if (response && response.success) {
                        WCMAdmin.closeModal();
                        
                        // Refrescar calendario
                        if (WCMAdmin.calendar) {
                            WCMAdmin.calendar.refetchEvents();
                        }
                        
                        WCMAdmin.showNotice(response.data || 'Evento eliminado exitosamente', 'success');
                    } else {
                        console.error('WCM: Error en respuesta:', response);
                        WCMAdmin.showNotice(
                            (response && response.data) ? response.data : 'Error al eliminar el evento', 
                            'error'
                        );
                        // Cerrar modal después de 3 segundos en caso de error
                        setTimeout(function() {
                            WCMAdmin.closeModal();
                        }, 3000);
                    }
                },
                error: function(xhr, status, error) {
                    console.error('WCM: Error AJAX:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText,
                        statusCode: xhr.status
                    });
                    
                    var errorMsg = 'Error de conexión';
                    
                    if (xhr.status === 403) {
                        errorMsg = 'Sin permisos para eliminar eventos';
                    } else if (xhr.status === 404) {
                        errorMsg = 'Función de eliminación no encontrada';
                    } else if (xhr.status === 500) {
                        errorMsg = 'Error del servidor: ' + error;
                    } else if (status === 'timeout') {
                        errorMsg = 'Tiempo de espera agotado';
                    }
                    
                    WCMAdmin.showNotice(errorMsg, 'error');
                    // Cerrar modal después de 3 segundos en caso de error
                    setTimeout(function() {
                        WCMAdmin.closeModal();
                    }, 3000);
                }
            });
        },
        
        updateEventDateTime: function(event) {
            $.post(wcm_ajax.ajax_url, {
                action: 'wcm_update_event',
                nonce: wcm_ajax.nonce,
                id: event.id,
                start_datetime: event.start.toISOString(),
                end_datetime: event.end ? event.end.toISOString() : null
            }, function(response) {
                if (!response.success) {
                    WCMAdmin.showNotice(response.data || 'Error updating event', 'error');
                    WCMAdmin.calendar.refetchEvents(); // Revert on error
                }
            }).fail(function() {
                WCMAdmin.showNotice('Network error. Please try again.', 'error');
                WCMAdmin.calendar.refetchEvents(); // Revert on error
            });
        },
        
        editEventFromList: function(eventId) {
            // Load event data and open modal
            $.get(wcm_ajax.ajax_url, {
                action: 'wcm_get_event',
                nonce: wcm_ajax.nonce,
                id: eventId
            }, function(response) {
                if (response.success) {
                    var event = response.data.event;
                    $('#wcm-modal-event-id').val(event.id);
                    $('#wcm-modal-event-title').val(event.title);
                    $('#wcm-modal-event-start').val(WCMAdmin.formatDateTimeLocal(event.start_datetime));
                    $('#wcm-modal-event-end').val(event.end_datetime ? WCMAdmin.formatDateTimeLocal(event.end_datetime) : '');
                    $('#wcm-modal-event-all-day').prop('checked', event.is_all_day == 1);
                    $('#wcm-modal-event-location').val(event.location || '');
                    $('#wcm-modal-event-description').val(event.description || '');
                    
                    $('#wcm-event-modal').show();
                }
            });
        },
        
        deleteEventFromList: function(eventId) {
            // Check if this is a recurring event first
            $.get(wcm_ajax.ajax_url, {
                action: 'wcm_get_event',
                nonce: wcm_ajax.nonce,
                id: eventId
            }, function(response) {
                if (response.success) {
                    var event = response.data.event;
                    var isRecurring = event.recurrence_rule && event.recurrence_rule !== 'none' && event.recurrence_rule !== '';
                    
                    if (isRecurring) {
                        // Show custom confirmation for recurring events
                        var message = wcm_ajax.strings.delete_recurring_confirmation || 
                                    'This is a recurring event. Do you want to delete all future occurrences?';
                        
                        var deleteOnlyThis = wcm_ajax.strings.delete_only_this || 'Delete only this event';
                        var deleteAllFuture = wcm_ajax.strings.delete_all_future || 'Delete this and all future events';
                        
                        var confirmHtml = '<div id="wcm-delete-confirmation" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000;">' +
                            '<div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 5px; max-width: 400px;">' +
                            '<h3>' + message + '</h3>' +
                            '<button id="wcm-delete-single" class="button" style="margin-right: 10px;">' + deleteOnlyThis + '</button>' +
                            '<button id="wcm-delete-future" class="button button-primary" style="margin-right: 10px;">' + deleteAllFuture + '</button>' +
                            '<button id="wcm-delete-cancel" class="button" style="margin-left: 10px;">Cancel</button>' +
                            '</div></div>';
                        
                        $('body').append(confirmHtml);
                        
                        $('#wcm-delete-single').on('click', function() {
                            WCMAdmin.performDeleteFromList(eventId, false);
                            $('#wcm-delete-confirmation').remove();
                        });
                        
                        $('#wcm-delete-future').on('click', function() {
                            WCMAdmin.performDeleteFromList(eventId, true);
                            $('#wcm-delete-confirmation').remove();
                        });
                        
                        $('#wcm-delete-cancel').on('click', function() {
                            $('#wcm-delete-confirmation').remove();
                        });
                    } else {
                        // Regular confirmation
                        if (confirm(wcm_ajax.strings.confirm_delete)) {
                            WCMAdmin.performDeleteFromList(eventId, false);
                        }
                    }
                }
            });
        },
        
        performDeleteFromList: function(eventId, deleteFuture) {
            console.log('WCM: Eliminando desde lista, evento ID:', eventId);
            
            WCMAdmin.showNotice('Eliminando evento...', 'info');
            
            $.ajax({
                url: wcm_ajax.ajax_url,
                type: 'POST',
                data: {
                    action: 'wcm_delete_event',
                    nonce: wcm_ajax.nonce,
                    event_id: eventId,
                    delete_future: deleteFuture || false
                },
                dataType: 'json',
                timeout: 30000,
                success: function(response) {
                    console.log('WCM: Eliminación desde lista exitosa:', response);
                    
                    if (response && response.success) {
                        // Remover fila de la tabla
                        $('tr[data-event-id="' + eventId + '"]').fadeOut(function() {
                            $(this).remove();
                        });
                        
                        WCMAdmin.showNotice(response.data || 'Evento eliminado exitosamente', 'success');
                    } else {
                        WCMAdmin.showNotice(
                            (response && response.data) ? response.data : 'Error al eliminar evento',
                            'error'
                        );
                    }
                },
                error: function(xhr, status, error) {
                    console.error('WCM: Error eliminando desde lista:', {
                        status: status,
                        error: error,
                        responseText: xhr.responseText
                    });
                    
                    WCMAdmin.showNotice('Error de conexión: ' + error, 'error');
                }
            });
        },
        
        filterEvents: function() {
            var calendarId = $('#wcm-filter-calendar').val();
            
            // Reload events table with filter
            $.get(wcm_ajax.ajax_url, {
                action: 'wcm_get_events_list',
                nonce: wcm_ajax.nonce,
                calendar_id: calendarId
            }, function(response) {
                if (response.success) {
                    $('#wcm-events-tbody').html(response.data.html);
                }
            });
        },
        
        formatDateTimeLocal: function(dateTime, allDay) {
            if (!dateTime) return '';
            
            var date = new Date(dateTime);
            
            if (allDay) {
                // For all-day events, return just the date
                return date.toISOString().split('T')[0];
            } else {
                // For timed events, adjust for timezone and return datetime-local format
                var offset = date.getTimezoneOffset();
                date.setMinutes(date.getMinutes() - offset);
                return date.toISOString().slice(0, 16);
            }
        },
        
        showNotice: function(message, type) {
            type = type || 'info';
            
            // Use WordPress admin notice classes
            var noticeClass = 'notice ';
            if (type === 'success') {
                noticeClass += 'notice-success';
            } else if (type === 'error') {
                noticeClass += 'notice-error';
            } else {
                noticeClass += 'notice-info';
            }
            
            var $notice = $('<div class="' + noticeClass + ' is-dismissible"><p>' + message + '</p></div>');
            
            // Find the right place to insert the notice
            var $target = $('.wrap h1').length ? $('.wrap h1').first() : $('.wrap').first();
            $target.after($notice);
            
            // Auto-hide after 5 seconds
            setTimeout(function() {
                $notice.fadeOut(function() {
                    $notice.remove();
                });
            }, 5000);
        }
    };
    
    // Initialize when document is ready
    $(document).ready(function() {
        WCMAdmin.init();
        
        // Initialize Calendar Management if we're on the edit calendar page
        if ($('#wcm-edit-calendar-modal').length) {
            WCMCalendarManager.init();
        }
    });
    
    // Calendar Management Functions for Edit Calendar Page
    var WCMCalendarManager = {
        
        init: function() {
            this.bindEvents();
        },
        
        bindEvents: function() {
            var self = this;
            
            // Edit Calendar
            $(document).on('click', '.wcm-edit-calendar', function(e) {
                e.preventDefault();
                var calendarId = $(this).data('id');
                self.openEditCalendarModal(calendarId);
            });
            
            // Delete Calendar
            $(document).on('click', '.wcm-delete-calendar', function(e) {
                e.preventDefault();
                var calendarId = $(this).data('id');
                var calendarName = $(this).data('name');
                self.confirmDeleteCalendar(calendarId, calendarName);
            });
            
            // Modal Close
            $(document).on('click', '.wcm-modal-close', function() {
                self.closeModals();
            });
            
            // Form Submission
            $(document).on('submit', '#wcm-edit-calendar-form', function(e) {
                e.preventDefault();
                self.updateCalendar($(this));
            });
        },
        
        openEditCalendarModal: function(calendarId) {
            var $row = $('tr[data-calendar-id="' + calendarId + '"]');
            
            // Populate form with current values
            $('#wcm-edit-calendar-id').val(calendarId);
            $('#wcm-edit-calendar-name').val($row.find('.wcm-calendar-name').text().trim().replace(' (Default)', ''));
            
            var description = $row.find('.wcm-calendar-description').text().trim();
            if (description === 'No description') {
                description = '';
            }
            $('#wcm-edit-calendar-description').val(description);
            
            // Extract color from style
            var colorStyle = $row.find('.wcm-calendar-color').attr('style');
            var colorMatch = colorStyle.match(/background-color:\s*([^;]+)/);
            if (colorMatch) {
                var color = colorMatch[1].trim();
                // Convert rgb to hex if necessary
                if (color.startsWith('rgb')) {
                    color = this.rgbToHex(color);
                }
                $('#wcm-edit-calendar-color').val(color);
            }
            
            $('#wcm-edit-calendar-public').prop('checked', $row.find('.wcm-calendar-public .dashicons-yes-alt').length > 0);
            $('#wcm-edit-calendar-default').prop('checked', $row.hasClass('wcm-default-calendar'));
            
            $('#wcm-edit-calendar-modal').show();
            $('#wcm-edit-calendar-name').focus();
        },
        
        confirmDeleteCalendar: function(calendarId, calendarName) {
            if (confirm('¿Estás seguro de que quieres eliminar el calendario "' + calendarName + '"?\n\nEsta acción no se puede deshacer y eliminará todos los eventos del calendario.')) {
                this.deleteCalendar(calendarId);
            }
        },
        
        updateCalendar: function($form) {
            var formData = $form.serialize();
            formData += '&action=wcm_update_calendar&nonce=' + wcm_ajax.nonce;
            
            this.showLoading('Updating calendar...');
            
            $.post(wcm_ajax.ajax_url, formData, function(response) {
                WCMCalendarManager.hideLoading();
                if (response.success) {
                    WCMCalendarManager.closeModals();
                    WCMCalendarManager.showNotice('Calendar updated successfully!', 'success');
                    location.reload(); // Reload to show changes
                } else {
                    WCMCalendarManager.showNotice(response.data || 'Error updating calendar', 'error');
                }
            }).fail(function() {
                WCMCalendarManager.hideLoading();
                WCMCalendarManager.showNotice('Network error. Please try again.', 'error');
            });
        },
        
        deleteCalendar: function(calendarId) {
            var data = {
                action: 'wcm_delete_calendar',
                nonce: wcm_ajax.nonce,
                id: calendarId
            };
            
            this.showLoading('Deleting calendar...');
            
            $.post(wcm_ajax.ajax_url, data, function(response) {
                WCMCalendarManager.hideLoading();
                if (response.success) {
                    $('tr[data-calendar-id="' + calendarId + '"]').fadeOut(function() {
                        $(this).remove();
                    });
                    WCMCalendarManager.showNotice('Calendar deleted successfully!', 'success');
                } else {
                    WCMCalendarManager.showNotice(response.data || 'Error deleting calendar', 'error');
                }
            }).fail(function() {
                WCMCalendarManager.hideLoading();
                WCMCalendarManager.showNotice('Network error. Please try again.', 'error');
            });
        },
        
        closeModals: function() {
            $('#wcm-edit-calendar-modal').hide();
        },
        
        showLoading: function(message) {
            if (!$('#wcm-loading').length) {
                $('body').append('<div id="wcm-loading" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 999999; display: flex; align-items: center; justify-content: center;"><div style="background: white; padding: 20px; border-radius: 5px;">' + message + '</div></div>');
            }
        },
        
        hideLoading: function() {
            $('#wcm-loading').remove();
        },
        
        showNotice: function(message, type) {
            var $notice = $('<div class="notice notice-' + type + ' is-dismissible"><p>' + message + '</p></div>');
            $('#wcm-notifications').html($notice);
            
            setTimeout(function() {
                $notice.fadeOut();
            }, 5000);
        },
        
        rgbToHex: function(rgb) {
            var match = rgb.match(/rgb\((\d+),\s*(\d+),\s*(\d+)\)/);
            if (match) {
                return "#" + ((1 << 24) + (parseInt(match[1]) << 16) + (parseInt(match[2]) << 8) + parseInt(match[3])).toString(16).slice(1);
            }
            return rgb;
        }
    };
    
    // Global access
    window.WCMAdmin = WCMAdmin;
    window.WCMCalendarManager = WCMCalendarManager;
    
})(jQuery);