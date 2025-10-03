/**
 * WP Calendar Manager Frontend JavaScript
 */

(function($) {
    'use strict';
    
    var WCMPublic = {
        calendars: {},
        
        initCalendar: function(calendarId) {
            var $calendarEl = $('#' + calendarId);
            if (!$calendarEl.length) return;
            
            var isReadonly = $calendarEl.data('readonly') === 'true' || $calendarEl.data('readonly') === true;
            var initialView = $calendarEl.data('view') || 'dayGridMonth';
            var timeFormat = $calendarEl.data('time-format') || '24';
            var weekStarts = parseInt($calendarEl.data('week-starts')) || 1;
            
            var calendarConfig = {
                initialView: initialView,
                firstDay: weekStarts,
                headerToolbar: {
                    left: 'prev,next today',
                    center: 'title',
                    right: 'dayGridMonth,timeGridWeek,timeGridDay'
                },
                height: 'auto',
                dayMaxEvents: true,
                weekNumbers: false,
                navLinks: true,
                
                // Time format
                eventTimeFormat: {
                    hour: timeFormat === '12' ? 'numeric' : '2-digit',
                    minute: '2-digit',
                    meridiem: timeFormat === '12'
                },
                
                // Event sources
                eventSources: [{
                    url: wcm_public.ajax_url,
                    method: 'GET',
                    extraParams: {
                        action: 'wcm_get_events_public',
                        nonce: wcm_public.nonce
                    },
                    failure: function() {
                        console.error('Error loading events');
                    }
                }],
                
                // Event handlers
                eventClick: function(info) {
                    if (!isReadonly) {
                        WCMPublic.showEventDetails(info.event);
                    }
                },
                
                // Loading
                loading: function(isLoading) {
                    if (isLoading) {
                        $calendarEl.addClass('wcm-calendar-loading');
                    } else {
                        $calendarEl.removeClass('wcm-calendar-loading');
                    }
                }
            };
            
            // Disable editing features if readonly
            if (isReadonly) {
                calendarConfig.editable = false;
                calendarConfig.selectable = false;
            }
            
            // Create calendar instance
            var calendar = new FullCalendar.Calendar($calendarEl[0], calendarConfig);
            calendar.render();
            
            // Store calendar instance
            this.calendars[calendarId] = calendar;
            
            // Bind calendar toggle events
            this.bindCalendarToggles(calendarId);
        },
        
        bindCalendarToggles: function(calendarId) {
            var self = this;
            
            $(document).on('change', '[data-calendar-id="' + calendarId + '"].wcm-calendar-toggle', function() {
                self.updateCalendarVisibility(calendarId);
            });
        },
        
        updateCalendarVisibility: function(calendarId) {
            var calendar = this.calendars[calendarId];
            if (!calendar) return;
            
            var checkedCalendars = [];
            $('[data-calendar-id="' + calendarId + '"].wcm-calendar-toggle:checked').each(function() {
                checkedCalendars.push($(this).val());
            });
            
            // Update event source
            var eventSources = calendar.getEventSources();
            if (eventSources.length > 0) {
                var eventSource = eventSources[0];
                
                // Remove old source
                eventSource.remove();
                
                // Add new source with filtered calendars
                calendar.addEventSource({
                    url: wcm_public.ajax_url,
                    method: 'GET',
                    extraParams: {
                        action: 'wcm_get_events_public',
                        nonce: wcm_public.nonce,
                        calendar_ids: checkedCalendars.join(',')
                    },
                    failure: function() {
                        console.error('Error loading filtered events');
                    }
                });
            }
        },
        
        showEventDetails: function(event) {
            var $popup = this.createEventPopup(event);
            $popup.show();
            
            // Position popup near the event (simplified positioning)
            var $calendar = $(event.el).closest('.wcm-calendar-display');
            $calendar.append($popup);
            
            // Close popup on click outside
            $(document).on('click.wcm-popup', function(e) {
                if (!$(e.target).closest('.wcm-event-popup').length) {
                    $popup.remove();
                    $(document).off('click.wcm-popup');
                }
            });
            
            // Close popup on escape
            $(document).on('keyup.wcm-popup', function(e) {
                if (e.keyCode === 27) {
                    $popup.remove();
                    $(document).off('keyup.wcm-popup');
                }
            });
        },
        
        createEventPopup: function(event) {
            var $popup = $('<div class="wcm-event-popup">');
            
            var title = $('<h4>').text(event.title);
            $popup.append(title);
            
            // Time info
            var timeText = this.formatEventTime(event);
            if (timeText) {
                var time = $('<p class="wcm-event-time">').text(timeText);
                $popup.append(time);
            }
            
            // Location
            if (event.extendedProps && event.extendedProps.location) {
                var location = $('<p class="wcm-event-location">').text('📍 ' + event.extendedProps.location);
                $popup.append(location);
            }
            
            // Description
            if (event.extendedProps && event.extendedProps.description) {
                var description = $('<p>').text(event.extendedProps.description);
                $popup.append(description);
            }
            
            // Calendar info
            if (event.extendedProps && event.extendedProps.calendar) {
                var calendar = $('<p>').html(
                    '<span class="wcm-calendar-color" style="background-color: ' + 
                    event.backgroundColor + ';"></span> ' + 
                    event.extendedProps.calendar.name
                );
                $popup.append(calendar);
            }
            
            // Close button
            var closeBtn = $('<button type="button" style="float: right; margin-top: 10px;">×</button>');
            closeBtn.on('click', function() {
                $popup.remove();
                $(document).off('click.wcm-popup keyup.wcm-popup');
            });
            $popup.append(closeBtn);
            
            return $popup;
        },
        
        formatEventTime: function(event) {
            if (!event.start) return '';
            
            var start = event.start;
            var end = event.end;
            
            if (event.allDay) {
                if (end && start.toDateString() !== end.toDateString()) {
                    return start.toLocaleDateString() + ' - ' + end.toLocaleDateString();
                } else {
                    return start.toLocaleDateString();
                }
            } else {
                var timeOptions = {
                    hour: 'numeric',
                    minute: '2-digit',
                    hour12: true
                };
                
                var startTime = start.toLocaleTimeString([], timeOptions);
                
                if (end) {
                    var endTime = end.toLocaleTimeString([], timeOptions);
                    
                    if (start.toDateString() === end.toDateString()) {
                        return start.toLocaleDateString() + ' ' + startTime + ' - ' + endTime;
                    } else {
                        return start.toLocaleDateString() + ' ' + startTime + ' - ' + 
                               end.toLocaleDateString() + ' ' + endTime;
                    }
                } else {
                    return start.toLocaleDateString() + ' ' + startTime;
                }
            }
        },
        
        // Utility method to refresh calendar
        refreshCalendar: function(calendarId) {
            var calendar = this.calendars[calendarId];
            if (calendar) {
                calendar.refetchEvents();
            }
        },
        
        // Utility method to change view
        changeView: function(calendarId, viewName) {
            var calendar = this.calendars[calendarId];
            if (calendar) {
                calendar.changeView(viewName);
            }
        },
        
        // Utility method to go to date
        goToDate: function(calendarId, date) {
            var calendar = this.calendars[calendarId];
            if (calendar) {
                calendar.gotoDate(date);
            }
        }
    };
    
    // Global access
    window.WCMPublic = WCMPublic;
    
    // Auto-initialize any calendars on page load
    $(document).ready(function() {
        $('.wcm-calendar-display').each(function() {
            var calendarId = $(this).attr('id');
            if (calendarId && typeof FullCalendar !== 'undefined') {
                WCMPublic.initCalendar(calendarId);
            }
        });
    });
    
})(jQuery);