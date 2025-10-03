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
            
            $('#wcm-modal-delete').on('click', function() {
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
                var $endDateField = $('#wcm-recurrence-options');
                
                console.log('Recurrence changed to:', $this.val());
                
                if ($this.val() && $this.val() !== 'none') {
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
            $('#wcm-modal-event-id').val(event.id);
            $('#wcm-modal-event-title').val(event.title);
            $('#wcm-modal-event-start').val(this.formatDateTimeLocal(event.start));
            $('#wcm-modal-event-end').val(event.end ? this.formatDateTimeLocal(event.end) : '');
            $('#wcm-modal-event-all-day').prop('checked', event.allDay);
            $('#wcm-modal-event-location').val(event.extendedProps.location || '');
            $('#wcm-modal-event-description').val(event.extendedProps.description || '');
            
            $('#wcm-event-modal').show();
        },
        
        closeModal: function() {
            $('#wcm-event-modal').hide();
            $('#wcm-event-form')[0].reset();
        },
        
        saveEvent: function($form) {
            var formData = $form.serialize();
            formData += '&action=wcm_update_event&nonce=' + wcm_ajax.nonce;
            
            $.post(wcm_ajax.ajax_url, formData, function(response) {
                if (response.success) {
                    WCMAdmin.closeModal();
                    WCMAdmin.calendar.refetchEvents();
                    WCMAdmin.showNotice('Event updated successfully', 'success');
                } else {
                    WCMAdmin.showNotice(response.data || 'Error updating event', 'error');
                }
            }).fail(function() {
                WCMAdmin.showNotice('Network error. Please try again.', 'error');
            });
        },
        
        deleteEvent: function() {
            var eventId = $('#wcm-modal-event-id').val();
            
            // First check if this is a recurring event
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
                        
                        // Create custom confirmation dialog
                        var confirmHtml = '<div id="wcm-delete-confirmation" style="position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000;">' +
                            '<div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 20px; border-radius: 5px; max-width: 400px;">' +
                            '<h3>' + message + '</h3>' +
                            '<button id="wcm-delete-single" class="button" style="margin-right: 10px;">' + deleteOnlyThis + '</button>' +
                            '<button id="wcm-delete-future" class="button button-primary" style="margin-right: 10px;">' + deleteAllFuture + '</button>' +
                            '<button id="wcm-delete-cancel" class="button" style="margin-left: 10px;">Cancel</button>' +
                            '</div></div>';
                        
                        $('body').append(confirmHtml);
                        
                        // Handle confirmation choices
                        $('#wcm-delete-single').on('click', function() {
                            WCMAdmin.performDelete(eventId, false);
                            $('#wcm-delete-confirmation').remove();
                        });
                        
                        $('#wcm-delete-future').on('click', function() {
                            WCMAdmin.performDelete(eventId, true);
                            $('#wcm-delete-confirmation').remove();
                        });
                        
                        $('#wcm-delete-cancel').on('click', function() {
                            $('#wcm-delete-confirmation').remove();
                        });
                        
                    } else {
                        // Regular event deletion
                        if (confirm(wcm_ajax.strings.confirm_delete)) {
                            WCMAdmin.performDelete(eventId, false);
                        }
                    }
                }
            });
        },
        
        performDelete: function(eventId, deleteFuture) {
            $.post(wcm_ajax.ajax_url, {
                action: 'wcm_delete_event',
                nonce: wcm_ajax.nonce,
                event_id: eventId,
                delete_future: deleteFuture
            }, function(response) {
                if (response.success) {
                    WCMAdmin.closeModal();
                    WCMAdmin.calendar.refetchEvents();
                    WCMAdmin.showNotice(wcm_ajax.strings.event_deleted || 'Event deleted successfully', 'success');
                } else {
                    WCMAdmin.showNotice(response.data || 'Error deleting event', 'error');
                }
            }).fail(function() {
                WCMAdmin.showNotice('Network error. Please try again.', 'error');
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
            $.post(wcm_ajax.ajax_url, {
                action: 'wcm_delete_event',
                nonce: wcm_ajax.nonce,
                event_id: eventId,
                delete_future: deleteFuture
            }, function(response) {
                if (response.success) {
                    $('tr[data-event-id="' + eventId + '"]').fadeOut(function() {
                        $(this).remove();
                    });
                    WCMAdmin.showNotice(wcm_ajax.strings.event_deleted || 'Event deleted successfully', 'success');
                } else {
                    WCMAdmin.showNotice(response.data || 'Error deleting event', 'error');
                }
            }).fail(function() {
                WCMAdmin.showNotice('Network error. Please try again.', 'error');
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
    });
    
    // Global access
    window.WCMAdmin = WCMAdmin;
    
})(jQuery);