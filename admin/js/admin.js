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
                initialView: 'dayGridMonth',
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                editable: true,
                selectable: true,
                selectMirror: true,
                dayMaxEvents: true,
                weekNumbers: true,
                navLinks: true,
                
                // Event sources
                eventSources: [{
                    url: wcm_ajax.ajax_url,
                    method: 'GET',
                    extraParams: {
                        action: 'wcm_get_events',
                        nonce: wcm_ajax.nonce
                    },
                    failure: function() {
                        alert('There was an error while fetching events!');
                    }
                }],
                
                // Event handlers
                select: this.handleDateSelect.bind(this),
                eventClick: this.handleEventClick.bind(this),
                eventDrop: this.handleEventDrop.bind(this),
                eventResize: this.handleEventResize.bind(this),
                
                // Loading
                loading: function(isLoading) {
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
            var formData = $form.serialize();
            formData += '&action=wcm_create_event&nonce=' + wcm_ajax.nonce;
            
            $.post(wcm_ajax.ajax_url, formData, function(response) {
                if (response.success) {
                    $form[0].reset();
                    WCMAdmin.calendar.refetchEvents();
                    WCMAdmin.showNotice('Event created successfully', 'success');
                } else {
                    WCMAdmin.showNotice(response.data || 'Error creating event', 'error');
                }
            }).fail(function() {
                WCMAdmin.showNotice('Network error. Please try again.', 'error');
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
            if (!confirm(wcm_ajax.strings.confirm_delete)) {
                return;
            }
            
            var eventId = $('#wcm-modal-event-id').val();
            
            $.post(wcm_ajax.ajax_url, {
                action: 'wcm_delete_event',
                nonce: wcm_ajax.nonce,
                id: eventId
            }, function(response) {
                if (response.success) {
                    WCMAdmin.closeModal();
                    WCMAdmin.calendar.refetchEvents();
                    WCMAdmin.showNotice('Event deleted successfully', 'success');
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
            $.post(wcm_ajax.ajax_url, {
                action: 'wcm_delete_event',
                nonce: wcm_ajax.nonce,
                id: eventId
            }, function(response) {
                if (response.success) {
                    $('tr[data-event-id="' + eventId + '"]').fadeOut(function() {
                        $(this).remove();
                    });
                    WCMAdmin.showNotice('Event deleted successfully', 'success');
                } else {
                    WCMAdmin.showNotice(response.data || 'Error deleting event', 'error');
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
            var date = new Date(dateTime);
            if (allDay) {
                return date.toISOString().split('T')[0];
            } else {
                var offset = date.getTimezoneOffset();
                date.setMinutes(date.getMinutes() - offset);
                return date.toISOString().slice(0, 16);
            }
        },
        
        showNotice: function(message, type) {
            type = type || 'info';
            var $notice = $('<div class="wcm-notice ' + type + '"><p>' + message + '</p></div>');
            
            $('.wrap h1').after($notice);
            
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