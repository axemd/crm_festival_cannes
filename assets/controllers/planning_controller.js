import { Controller } from '@hotwired/stimulus';


export default class extends Controller {
    static targets = [
        'calendar',
        'sidebar',
        'seanceSearch',
        'seanceSelectionFilter',
        'seancesCount',
        'selectedSeancePreview',
        'selectedFilmTitre',
        'selectedSalle',
        'selectedDuree',
        'selectedSelection'
    ];

    static values = {
        locale: { type: String, default: 'fr' },
        dateDebut: String,
        dateFinPlusUn: String,
        eventsUrl: String,
        createUrl: String,
        validateUrl: String,
        deleteUrl: String,
        moveUrl: String
    };

    calendar = null;
    allEvents = [];
    currentFilter = 'all';
    eventsLoaded = false;
    currentEventId = null;
    currentEventData = null;
    selectedSeance = null;
    draggedSeance = null;
    ghostEvent = null;
    editMode = false;
    pendingEditData = null;
    pendingProjectionData = null;


    clickedSlotData = null;

    eventModal = null;
    previewModal = null;
    confirmProjectionModal = null;
    editProjectionModal = null;

    connect() {
        if (this.calendarTarget.dataset.initialized === 'true') return;
        this.calendarTarget.dataset.initialized = 'true';

        this.initModals();
        this.initCalendar();
        this.initEventListeners();

        setTimeout(() => this.attachCalendarInteractions(), 500);
    }

    disconnect() {
        this.calendarTarget.dataset.initialized = 'false';
        if (this.calendar) {
            this.calendar.destroy();
        }
        this.hideAllModals();
    }


    initModals() {
        const eventModalEl = document.getElementById('eventModal');
        const previewModalEl = document.getElementById('previewModal');
        const confirmProjectionModalEl = document.getElementById('confirmProjectionModal');
        const editProjectionModalEl = document.getElementById('editProjectionModal');

        if (eventModalEl) this.eventModal = new bootstrap.Modal(eventModalEl);
        if (previewModalEl) this.previewModal = new bootstrap.Modal(previewModalEl);
        if (confirmProjectionModalEl) this.confirmProjectionModal = new bootstrap.Modal(confirmProjectionModalEl);
        if (editProjectionModalEl) this.editProjectionModal = new bootstrap.Modal(editProjectionModalEl);

        if (previewModalEl) {
            previewModalEl.addEventListener('hidden.bs.modal', () => {
                this.removeGhostEvent();
                this.clearConflictHighlights();
                this.pendingProjectionData = null;
            });
        }

        if (editProjectionModalEl) {
            editProjectionModalEl.addEventListener('hidden.bs.modal', () => {
                this.removeGhostEvent();
                this.pendingEditData = null;
                document.body.classList.remove('modal-open');
                document.body.style.paddingRight = '';
                document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
            });
        }

        if (confirmProjectionModalEl) {
            confirmProjectionModalEl.addEventListener('hidden.bs.modal', () => {

                this.clickedSlotData = null;
                document.body.classList.remove('modal-open');
                document.body.style.paddingRight = '';
                document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
            });
        }
    }

    initCalendar() {

        const isMobile = window.innerWidth < 768;
        const isTablet = window.innerWidth >= 768 && window.innerWidth < 992;

        let initialView = 'timeGridWeek';
        let headerToolbarConfig = {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,timeGridDay'
        };

        if (isMobile) {
            initialView = 'timeGridDay';
            headerToolbarConfig = {
                left: 'prev,next',
                center: 'title',
                right: 'today'
            };
        } else if (isTablet) {
            initialView = 'timeGridWeek';
            headerToolbarConfig = {
                left: 'prev,next',
                center: 'title',
                right: 'today,timeGridDay'
            };
        }

        this.calendar = new FullCalendar.Calendar(this.calendarTarget, {
            initialView: initialView,
            locale: this.localeValue,
            initialDate: this.dateDebutValue,
            validRange: {
                start: this.dateDebutValue,
                end: this.dateFinPlusUnValue
            },
            headerToolbar: headerToolbarConfig,
            slotMinTime: '08:00:00',
            slotMaxTime: '24:00:00',
            allDaySlot: false,
            height: 'auto',
            expandRows: true,
            slotDuration: '00:30:00',
            slotLabelInterval: '01:00',
            slotEventOverlap: false,
            eventMaxStack: 4,
            editable: false,
            eventResizableFromStart: false,
            eventDurationEditable: false,
            eventStartEditable: false,
            droppable: false,
            selectable: false,
            selectMirror: false,
            unselectAuto: true,

            slotMinHeight: isMobile ? 25 : 40,
            events: (fetchInfo, successCallback, failureCallback) => {
                if (this.eventsLoaded) {
                    successCallback(this.filterEvents(this.allEvents));
                    return;
                }
                this.loadEvents()
                    .then(filteredEvents => successCallback(filteredEvents))
                    .catch(error => {
                        console.error('Error fetching events:', error);
                        failureCallback(error);
                    });
            },
            datesSet: () => {
                setTimeout(() => this.attachCalendarInteractions(), 100);
            },
            eventClick: (info) => this.handleEventClick(info),
            eventDidMount: (info) => this.handleEventDidMount(info),

            windowResize: (arg) => {
                this.handleWindowResize(arg);
            }
        });

        this.calendar.render();

        window.addEventListener('orientationchange', () => {
            setTimeout(() => {
                this.calendar.updateSize();
            }, 200);
        });
    }

    initEventListeners() {

        const toggleBtn = document.getElementById('toggleSidebar');
        if (toggleBtn && this.hasSidebarTarget) {
            toggleBtn.addEventListener('click', () => this.toggleSidebar());
        }

        if (this.hasSeanceSearchTarget) {
            this.seanceSearchTarget.addEventListener('input', () => this.filterSeances());
        }

        if (this.hasSeanceSelectionFilterTarget) {
            this.seanceSelectionFilterTarget.addEventListener('change', () => this.filterSeances());
        }

        const clearBtn = document.getElementById('clearSelectedSeance');
        if (clearBtn) {
            clearBtn.addEventListener('click', () => this.clearSelection());
        }

        const closeSidebarMobileBtn = document.getElementById('closeSidebarMobile');
        if (closeSidebarMobileBtn) {
            closeSidebarMobileBtn.addEventListener('click', () => this.toggleSidebar());
        }

        const deleteBtn = document.getElementById('deleteProjectionBtn');
        if (deleteBtn) {
            deleteBtn.addEventListener('click', () => this.deleteProjection());
        }

        const editBtn = document.getElementById('editProjectionBtn');
        if (editBtn) {
            editBtn.addEventListener('click', () => this.openEditModal());
        }

        const confirmCreateBtn = document.getElementById('confirmCreateBtn');
        if (confirmCreateBtn) {
            confirmCreateBtn.addEventListener('click', () => this.confirmCreateFromPreview());
        }

        const startEditModeBtn = document.getElementById('startEditModeBtn');
        if (startEditModeBtn) {
            startEditModeBtn.addEventListener('click', () => this.startEditMode());
        }

        const confirmEditBtn = document.getElementById('confirmEditProjectionBtn');
        if (confirmEditBtn) {
            confirmEditBtn.addEventListener('click', () => this.confirmEdit());
        }

        const confirmCreateProjectionBtn = document.getElementById('confirmCreateProjectionBtn');
        if (confirmCreateProjectionBtn) {
            confirmCreateProjectionBtn.addEventListener('click', () => this.confirmCreateProjection());
        }

        document.querySelectorAll('.btn-filter').forEach(btn => {
            btn.addEventListener('click', (e) => this.handleFilterClick(e));
        });

        document.querySelectorAll('.seance-draggable').forEach(el => {
            el.removeAttribute('draggable');
            el.addEventListener('click', () => this.selectSeance(el));
            el.addEventListener('mouseenter', () => this.handleSeanceHover(el, true));
            el.addEventListener('mouseleave', () => this.handleSeanceHover(el, false));
        });

        document.addEventListener('turbo:before-cache', () => {
            this.disconnect();
        }, { once: true });
    }


    handleEventClick(info) {
        if (this.editMode) return;
        if (info.event.id === 'ghost-event' || info.event.extendedProps?.isGhost) return;
        if (!this.eventModal) return;

        info.jsEvent.preventDefault();
        info.jsEvent.stopPropagation();

        const event = info.event;
        const props = event.extendedProps;

        this.currentEventId = event.id;
        this.currentEventData = {
            id: event.id,
            title: event.title,
            start: event.start,
            end: event.end,
            salle: props.salle || 'TBA',
            selectionId: props.selectionId,
            selectionLibelle: props.selectionLibelle || 'Non classé',
            realisateur: props.realisateur || 'Non spécifié',
            synopsis: props.synopsis || ''
        };

        document.getElementById('eventModalLabel').textContent = event.title;

        const startTime = event.start.toLocaleTimeString(this.localeValue, { hour: '2-digit', minute: '2-digit' });
        const endTime = event.end.toLocaleTimeString(this.localeValue, { hour: '2-digit', minute: '2-digit' });
        document.getElementById('eventTime').textContent = startTime + ' - ' + endTime;

        document.getElementById('eventSalle').innerHTML = '<i class="bi bi-geo-alt me-1"></i>' + (props.salle || 'TBA');
        document.getElementById('eventSelection').textContent = props.selectionLibelle || 'Non classé';
        document.getElementById('eventRealisateur').textContent = props.realisateur || 'Non spécifié';
        document.getElementById('eventSynopsis').textContent = props.synopsis || 'Aucun synopsis disponible.';

        this.eventModal.show();
    }

    handleEventDidMount(info) {
        const selectionId = info.event.extendedProps.selectionId;
        if (selectionId) {
            info.el.setAttribute('data-selection-id', selectionId);
        }

        const selectionLibelle = info.event.extendedProps.selectionLibelle;
        if (selectionLibelle && !info.event.extendedProps.isGhost) {
            const titleEl = info.el.querySelector('.fc-event-title');
            if (titleEl && !titleEl.querySelector('.fc-event-selection')) {
                const selectionSpan = document.createElement('div');
                selectionSpan.className = 'fc-event-selection';
                selectionSpan.innerHTML = `<i class="bi bi-collection-fill me-1"></i>${selectionLibelle}`;
                titleEl.appendChild(selectionSpan);
            }
        }

        const salle = info.event.extendedProps.salle;
        if (salle && !info.event.extendedProps.isGhost) {
            const titleEl = info.el.querySelector('.fc-event-title');
            if (titleEl && !titleEl.querySelector('.fc-event-salle')) {
                const salleSpan = document.createElement('div');
                salleSpan.className = 'fc-event-salle';
                salleSpan.style.cssText = 'font-size: 0.65rem; opacity: 0.6; font-weight: 400; margin-top: 2px;';
                salleSpan.innerHTML = `<i class="bi bi-door-open me-1"></i>${salle}`;
                titleEl.appendChild(salleSpan);
            }
        }
    }

    handleFilterClick(e) {
        const btn = e.currentTarget;
        document.querySelectorAll('.btn-filter').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        this.currentFilter = btn.dataset.selection;
        this.calendar.refetchEvents();
    }

    handleSeanceHover(el, entering) {
        if (!this.selectedSeance) {
            if (entering) {
                this.draggedSeance = this.extractSeanceData(el);
            } else {
                this.draggedSeance = null;
                this.removeGhostEvent();
            }
        }
    }


    toggleSidebar() {
        const toggleBtn = document.getElementById('toggleSidebar');
        const calendarContainer = document.getElementById('calendarContainer');
        const isMobile = window.innerWidth < 768;

        if (this.sidebarTarget.style.display === 'none') {
            this.sidebarTarget.style.display = 'block';

            if (isMobile) {

                this.sidebarTarget.classList.add('show');
                this.createSidebarBackdrop();
            } else {

                calendarContainer.classList.remove('col-12');
                calendarContainer.classList.add('col-lg-9', 'col-md-8');
            }

            toggleBtn.innerHTML = '<i class="bi bi-x-lg me-1"></i>Fermer';
            toggleBtn.classList.add('active');
        } else {
            this.sidebarTarget.style.display = 'none';
            this.sidebarTarget.classList.remove('show');
            this.removeSidebarBackdrop();

            if (!isMobile) {
                calendarContainer.classList.remove('col-lg-9', 'col-md-8');
                calendarContainer.classList.add('col-12');
            }

            toggleBtn.innerHTML = '<i class="bi bi-plus-lg me-1"></i>Projection';
            toggleBtn.classList.remove('active');
            this.clearSelection();
        }

        this.calendar.updateSize();
    }

    createSidebarBackdrop() {
        if (document.querySelector('.sidebar-backdrop')) return;

        const backdrop = document.createElement('div');
        backdrop.className = 'sidebar-backdrop show';
        backdrop.addEventListener('click', () => {
            this.toggleSidebar();
        });
        document.body.appendChild(backdrop);
    }

    removeSidebarBackdrop() {
        const backdrop = document.querySelector('.sidebar-backdrop');
        if (backdrop) {
            backdrop.remove();
        }
    }

    
    handleWindowResize(arg) {
        const width = arg.view.calendar.el.offsetWidth;

        if (width < 768 && this.calendar.view.type !== 'timeGridDay') {
            this.calendar.changeView('timeGridDay');
        } else if (width >= 768 && width < 992 && this.calendar.view.type === 'dayGridMonth') {

            this.calendar.changeView('timeGridWeek');
        }
    }


    selectSeance(el) {
        document.querySelectorAll('.seance-draggable.selected').forEach(s => s.classList.remove('selected'));
        el.classList.add('selected');

        this.selectedSeance = this.extractSeanceData(el);

        if (this.hasSelectedSeancePreviewTarget) {
            this.selectedSeancePreviewTarget.style.display = 'block';
            this.selectedFilmTitreTarget.textContent = this.selectedSeance.filmTitre;
            this.selectedSalleTarget.textContent = this.selectedSeance.salle;
            this.selectedDureeTarget.textContent = this.formatDuration(this.selectedSeance.filmDuree);
            this.selectedSelectionTarget.textContent = this.selectedSeance.selectionLibelle || 'Non classé';
        }

        document.querySelectorAll('.fc-timegrid-slot').forEach(slot => {
            slot.classList.add('clickable-slot');
        });
    }

    clearSelection() {
        document.querySelectorAll('.seance-draggable.selected').forEach(s => s.classList.remove('selected'));
        this.selectedSeance = null;

        if (this.hasSelectedSeancePreviewTarget) {
            this.selectedSeancePreviewTarget.style.display = 'none';
        }

        this.removeGhostEvent();

        document.querySelectorAll('.fc-timegrid-slot').forEach(slot => {
            slot.classList.remove('clickable-slot');
        });
    }

    extractSeanceData(el) {
        return {
            seanceId: el.dataset.seanceId,
            filmTitre: el.dataset.filmTitre,
            filmDuree: parseInt(el.dataset.filmDuree) || 120,
            salle: el.dataset.salle,
            selectionId: el.dataset.selectionId,
            selectionLibelle: el.dataset.selectionLibelle
        };
    }

    filterSeances() {
        const searchQuery = this.hasSeanceSearchTarget ? this.seanceSearchTarget.value.toLowerCase() : '';
        const selectionFilter = this.hasSeanceSelectionFilterTarget ? this.seanceSelectionFilterTarget.value : 'all';
        let visibleCount = 0;

        document.querySelectorAll('.seance-draggable').forEach(el => {
            const titre = el.dataset.filmTitre.toLowerCase();
            const salle = el.dataset.salle.toLowerCase();
            const selectionId = el.dataset.selectionId;
            const selectionLibelle = (el.dataset.selectionLibelle || '').toLowerCase();

            const matchesSearch = titre.includes(searchQuery) || salle.includes(searchQuery) || selectionLibelle.includes(searchQuery);
            const matchesSelection = selectionFilter === 'all' || selectionId === selectionFilter;

            if (matchesSearch && matchesSelection) {
                el.style.display = 'flex';
                visibleCount++;
            } else {
                el.style.display = 'none';
            }
        });

        if (this.hasSeancesCountTarget) {
            this.seancesCountTarget.textContent = visibleCount;
        }
    }


    loadEvents() {
        return fetch(this.eventsUrlValue)
            .then(response => response.json())
            .then(data => {
                this.allEvents = data;
                this.eventsLoaded = true;
                return this.filterEvents(data);
            });
    }

    filterEvents(events) {
        if (this.currentFilter === 'all') {
            return events;
        }
        return events.filter(event =>
            event.extendedProps &&
            event.extendedProps.selectionId &&
            event.extendedProps.selectionId.toString() === this.currentFilter
        );
    }


    createGhostEvent(start, end, className = '') {
        this.removeGhostEvent();
        const seance = this.selectedSeance || this.draggedSeance;
        if (!seance) return;

        const dureeFormatee = this.formatDuration(seance.filmDuree || 120);
        const endTime = end.toLocaleTimeString(this.localeValue, { hour: '2-digit', minute: '2-digit' });

        this.ghostEvent = this.calendar.addEvent({
            id: 'ghost-event',
            title: `${seance.filmTitre} (${dureeFormatee}) → ${endTime}`,
            start: start,
            end: end,
            className: 'ghost-event ' + className,
            editable: false,
            extendedProps: {
                isGhost: true,
                salle: seance.salle,
                selectionLibelle: seance.selectionLibelle
            }
        });
    }

    removeGhostEvent() {
        if (this.ghostEvent) {
            this.ghostEvent.remove();
            this.ghostEvent = null;
        }
        const existing = this.calendar.getEventById('ghost-event');
        if (existing) {
            existing.remove();
        }
    }


    highlightConflicts(conflicts) {
        this.clearConflictHighlights();
        if (!conflicts || conflicts.length === 0) return;

        this.calendar.getEvents().forEach(event => {
            if (event.id === 'ghost-event') return;

            conflicts.forEach(conflict => {
                if (event.title === conflict.film) {
                    const eventEl = document.querySelector(`.fc-event[data-event-id="${event.id}"]`) ||
                        Array.from(document.querySelectorAll('.fc-event')).find(el =>
                            el.querySelector('.fc-event-title')?.textContent.includes(conflict.film)
                        );

                    if (eventEl) {
                        if (conflict.isSameSelection) {
                            eventEl.classList.add('conflict-same-selection');
                        } else {
                            eventEl.classList.add('conflict-other');
                        }
                    }
                }
            });
        });
    }

    clearConflictHighlights() {
        document.querySelectorAll('.fc-event.conflict-same-selection, .fc-event.conflict-other').forEach(el => {
            el.classList.remove('conflict-same-selection', 'conflict-other');
        });
    }

    validateAndShowGhost(start, end, seance) {
        const events = this.calendar.getEvents();
        let hasConflict = false;
        let hasSameSelectionConflict = false;
        let hasSameSalleConflict = false;

        for (const event of events) {
            if (event.id === 'ghost-event' || event.extendedProps.isGhost) continue;

            const eventStart = event.start;
            const eventEnd = event.end;

            if (eventStart < end && eventEnd > start) {
                hasConflict = true;

                if (seance.selectionId && event.extendedProps.selectionId &&
                    seance.selectionId === event.extendedProps.selectionId.toString()) {
                    hasSameSelectionConflict = true;
                    break;
                }

                if (seance.salle && event.extendedProps.salle &&
                    seance.salle === event.extendedProps.salle) {
                    hasSameSalleConflict = true;
                    break;
                }
            }
        }

        let ghostClass = '';
        if (hasSameSelectionConflict || hasSameSalleConflict) {
            ghostClass = 'ghost-event-conflict';
        } else if (hasConflict) {
            ghostClass = 'ghost-event-warning';
        }

        this.removeGhostEvent();
        if (!seance) return;

        const dureeFormatee = this.formatDuration(seance.filmDuree || 120);
        const endTime = end.toLocaleTimeString(this.localeValue, { hour: '2-digit', minute: '2-digit' });

        this.ghostEvent = this.calendar.addEvent({
            id: 'ghost-event',
            title: `${seance.filmTitre} (${dureeFormatee}) → ${endTime}`,
            start: start,
            end: end,
            className: 'ghost-event ' + ghostClass,
            editable: false,
            extendedProps: {
                isGhost: true,
                salle: seance.salle,
                selectionLibelle: seance.selectionLibelle
            }
        });
    }


    attachCalendarInteractions() {
        this.setupCalendarHoverPreview();
        this.setupCalendarClickHandlers();
    }

    setupCalendarHoverPreview() {
        let lastHoveredSlot = null;

        const timeGridBody = this.calendarTarget.querySelector('.fc-timegrid-body');
        if (!timeGridBody) return;

        timeGridBody.addEventListener('mousemove', (e) => {
            if (!this.selectedSeance && !this.draggedSeance) return;
            if (!this.editMode && this.hasSidebarTarget && this.sidebarTarget.style.display === 'none') return;

            const seance = this.selectedSeance || this.draggedSeance;
            if (!seance) return;

            const start = this.calculateDateFromPosition(e);
            if (!start) return;

            const slotKey = start.toISOString();
            if (lastHoveredSlot === slotKey) return;

            lastHoveredSlot = slotKey;

            const duree = seance.filmDuree || 120;
            const end = new Date(start.getTime() + duree * 60000);

            this.validateAndShowGhost(start, end, seance);
        });

        timeGridBody.addEventListener('mouseleave', () => {
            lastHoveredSlot = null;
            if (!this.selectedSeance) {
                this.removeGhostEvent();
            }
        });
    }

    setupCalendarClickHandlers() {
        const timeGridBody = this.calendarTarget.querySelector('.fc-timegrid-body');
        if (!timeGridBody) return;

        timeGridBody.addEventListener('click', (e) => {
            if (this.editMode && this.selectedSeance && this.selectedSeance.isEdit) {
                this.handleEditModeClick(e);
                return;
            }

            if (!this.selectedSeance) return;
            if (!this.hasSidebarTarget || this.sidebarTarget.style.display === 'none') return;

            const start = this.calculateDateFromPosition(e);
            if (!start) return;

            const duree = this.selectedSeance.filmDuree || 120;
            const end = new Date(start.getTime() + duree * 60000);


            this.clickedSlotData = {
                start: new Date(start.getTime()),
                end: new Date(end.getTime()),
                seanceId: this.selectedSeance.seanceId,
                filmTitre: this.selectedSeance.filmTitre,
                filmDuree: this.selectedSeance.filmDuree,
                salle: this.selectedSeance.salle,
                selectionLibelle: this.selectedSeance.selectionLibelle,
                timestamp: Date.now()
            };


            this.showConfirmProjectionModalInstant();

            this.validateProjectionInBackground(start, end);
        });
    }

    calculateDateFromPosition(e) {
        const timeCols = this.calendarTarget.querySelectorAll('.fc-timegrid-col:not(.fc-timegrid-axis)');
        if (!timeCols || timeCols.length === 0) return null;

        let targetCol = null;
        const mouseX = e.clientX;

        for (const col of timeCols) {
            const rect = col.getBoundingClientRect();
            if (mouseX >= rect.left && mouseX <= rect.right) {
                targetCol = col;
                break;
            }
        }

        if (!targetCol) return null;

        const dateAttr = targetCol.getAttribute('data-date');
        if (!dateAttr) return null;

        const rect = targetCol.getBoundingClientRect();
        const y = e.clientY - rect.top;
        const totalHeight = rect.height;

        if (y < 0 || y > totalHeight) return null;

        const minHour = 8;
        const maxHour = 24;
        const totalHours = maxHour - minHour;

        const percentY = Math.max(0, Math.min(1, y / totalHeight));
        const hourDecimal = minHour + (percentY * totalHours);

        const hour = Math.floor(hourDecimal);
        const minute = Math.floor((hourDecimal - hour) * 60);
        const roundedMinute = Math.floor(minute / 30) * 30;

        const [year, month, day] = dateAttr.split('-').map(Number);
        return new Date(year, month - 1, day, hour, roundedMinute, 0, 0);
    }

    
    formatDateToLocalISO(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        const hours = String(date.getHours()).padStart(2, '0');
        const minutes = String(date.getMinutes()).padStart(2, '0');
        const seconds = String(date.getSeconds()).padStart(2, '0');

        return `${year}-${month}-${day}T${hours}:${minutes}:${seconds}`;
    }


    
    showConfirmProjectionModalInstant() {
        const slotData = this.clickedSlotData;
        if (!slotData) return;

        document.getElementById('confirmFilmTitle').textContent = slotData.filmTitre;
        document.getElementById('confirmFilmSelection').textContent = slotData.selectionLibelle || 'Non classé';

        const dateOptions = { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' };
        document.getElementById('confirmDate').textContent = slotData.start.toLocaleDateString(this.localeValue, dateOptions);
        document.getElementById('confirmSalle').textContent = slotData.salle;

        const startTimeStr = slotData.start.toLocaleTimeString(this.localeValue, { hour: '2-digit', minute: '2-digit' });
        const endTimeStr = slotData.end.toLocaleTimeString(this.localeValue, { hour: '2-digit', minute: '2-digit' });
        document.getElementById('confirmStartTime').textContent = startTimeStr;
        document.getElementById('confirmEndTime').textContent = endTimeStr;
        document.getElementById('confirmDuration').textContent = this.formatDuration(slotData.filmDuree);

        const conflictsZone = document.getElementById('confirmConflictsZone');
        conflictsZone.innerHTML = `
            <div class="text-center py-2">
                <div class="spinner-border spinner-border-sm text-secondary" role="status">
                    <span class="visually-hidden">Vérification...</span>
                </div>
                <span class="ms-2 text-white-50 small">Vérification des conflits...</span>
            </div>
        `;
        conflictsZone.style.display = 'block';

        this.confirmProjectionModal.show();
    }

    
    validateProjectionInBackground(start, end) {
        fetch(this.validateUrlValue, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                seanceId: this.clickedSlotData.seanceId,
                start: this.formatDateToLocalISO(start),
                end: this.formatDateToLocalISO(end)
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.updateConflictsZone(data);
                } else {
                    this.showValidationError(data.error || 'Erreur lors de la validation');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                this.showValidationError('Erreur de connexion');
            });
    }

    
    updateConflictsZone(validationData) {
        const conflictsZone = document.getElementById('confirmConflictsZone');

        if (validationData.hasSameSelectionConflicts || validationData.hasSameSalleConflicts || validationData.hasOtherConflicts) {
            let conflictsHtml = '';

            if (validationData.hasSameSelectionConflicts) {
                conflictsHtml += `
                    <div class="alert alert-danger mb-3" style="border-left: 4px solid #dc3545; border-radius: 0; animation: shake 0.5s;">
                        <div class="d-flex align-items-start">
                            <i class="bi bi-exclamation-triangle-fill me-2" style="font-size: 1.5rem;"></i>
                            <div>
                                <strong class="d-block mb-1">Conflit critique détecté !</strong>
                                <small>Cette projection chevauche d'autres projections de la même sélection</small>
                            </div>
                        </div>
                    </div>
                `;
            }

            if (validationData.hasSameSalleConflicts) {
                conflictsHtml += `
                    <div class="alert alert-danger mb-3" style="border-left: 4px solid #dc3545; border-radius: 0; animation: shake 0.5s;">
                        <div class="d-flex align-items-start">
                            <i class="bi bi-exclamation-triangle-fill me-2" style="font-size: 1.5rem;"></i>
                            <div>
                                <strong class="d-block mb-1">Conflit de salle détecté !</strong>
                                <small>La salle est déjà occupée pour cette période</small>
                            </div>
                        </div>
                    </div>
                `;
            }

            if (validationData.hasOtherConflicts && !validationData.hasSameSelectionConflicts && !validationData.hasSameSalleConflicts) {
                conflictsHtml += `
                    <div class="alert alert-warning mb-3" style="border-left: 4px solid #fd7e14; border-radius: 0;">
                        <div class="d-flex align-items-start">
                            <i class="bi bi-exclamation-circle-fill me-2" style="font-size: 1.5rem;"></i>
                            <div>
                                <strong class="d-block mb-1">Attention</strong>
                                <small>D'autres projections ont lieu en même temps</small>
                            </div>
                        </div>
                    </div>
                `;
            }

            conflictsZone.innerHTML = conflictsHtml;
            conflictsZone.style.display = 'block';
        } else {

            conflictsZone.innerHTML = `
                <div class="alert alert-success mb-0" style="border-left: 4px solid #28a745; border-radius: 0; background: rgba(40, 167, 69, 0.1);">
                    <div class="d-flex align-items-center">
                        <i class="bi bi-check-circle-fill me-2" style="font-size: 1.2rem; color: #28a745;"></i>
                        <span style="color: #28a745;">Aucun conflit détecté</span>
                    </div>
                </div>
            `;
            conflictsZone.style.display = 'block';
        }
    }

    
    showValidationError(errorMessage) {
        const conflictsZone = document.getElementById('confirmConflictsZone');
        conflictsZone.innerHTML = `
            <div class="alert alert-warning mb-0" style="border-left: 4px solid #fd7e14; border-radius: 0;">
                <div class="d-flex align-items-center">
                    <i class="bi bi-exclamation-circle me-2" style="font-size: 1.2rem;"></i>
                    <span>${errorMessage}</span>
                </div>
            </div>
        `;
        conflictsZone.style.display = 'block';
    }

    createProjectionDirectly(seanceId, start, end) {
        fetch(this.createUrlValue, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                seanceId: seanceId,
                start: this.formatDateToLocalISO(start),
                end: this.formatDateToLocalISO(end)
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.clearSelection();
                    this.allEvents.push(data.projection);
                    this.removeGhostEvent();
                    this.clearConflictHighlights();
                    this.calendar.addEvent({
                        id: data.projection.id,
                        title: data.projection.title,
                        start: data.projection.start,
                        end: data.projection.end,
                        extendedProps: data.projection.extendedProps
                    });

                    this.showSuccessToast('Projection créée avec succès !');
                } else {
                    alert(data.error || 'Erreur lors de la création');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erreur lors de la création');
            });
    }

    deleteProjection() {
        if (!this.currentEventId) return;
        if (!confirm('Êtes-vous sûr de vouloir supprimer cette projection ?')) return;

        const url = this.deleteUrlValue.replace('__ID__', this.currentEventId);

        fetch(url, {
            method: 'DELETE',
            headers: { 'Content-Type': 'application/json' }
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const event = this.calendar.getEventById(this.currentEventId);
                    if (event) event.remove();
                    this.allEvents = this.allEvents.filter(e => e.id !== this.currentEventId);
                    this.eventModal.hide();
                } else {
                    alert(data.error || 'Erreur lors de la suppression');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erreur lors de la suppression');
            });
    }



    confirmCreateFromPreview() {
        if (!this.pendingProjectionData) return;

        const { seanceId, start, end } = this.pendingProjectionData;

        fetch(this.createUrlValue, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                seanceId: seanceId,
                start: this.formatDateToLocalISO(start),
                end: this.formatDateToLocalISO(end)
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    this.clearSelection();
                    this.allEvents.push(data.projection);
                    this.removeGhostEvent();
                    this.clearConflictHighlights();
                    this.calendar.addEvent({
                        id: data.projection.id,
                        title: data.projection.title,
                        start: data.projection.start,
                        end: data.projection.end,
                        extendedProps: data.projection.extendedProps
                    });
                    this.previewModal.hide();
                    this.pendingProjectionData = null;
                    this.showSuccessToast('Projection créée avec succès !');
                } else {
                    alert(data.error || 'Erreur lors de la création');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erreur lors de la création');
            });
    }

    confirmCreateProjection() {

        if (!this.clickedSlotData) {
            console.error('❌ Aucune donnée de clic enregistrée pour la création!');
            return;
        }

        const { seanceId, start, end } = this.clickedSlotData;

        console.log('🎬 Création projection avec coordonnées figées:', {
            seanceId,
            start: start.toISOString(),
            end: end.toISOString()
        });

        const modal = bootstrap.Modal.getInstance(document.getElementById('confirmProjectionModal'));
        if (modal) modal.hide();

        this.createProjectionDirectly(seanceId, start, end);

        this.clickedSlotData = null;
    }


    openEditModal() {
        if (!this.currentEventId || !this.currentEventData) return;

        this.eventModal.hide();

        document.getElementById('editFilmTitle').textContent = this.currentEventData.title;
        document.getElementById('editFilmSelection').textContent = this.currentEventData.selectionLibelle;
        document.getElementById('editFilmSalle').innerHTML = '<i class="bi bi-door-open me-1"></i>' + this.currentEventData.salle;

        const startTime = this.currentEventData.start.toLocaleTimeString(this.localeValue, { hour: '2-digit', minute: '2-digit' });
        const endTime = this.currentEventData.end.toLocaleTimeString(this.localeValue, { hour: '2-digit', minute: '2-digit' });
        const dateOptions = { weekday: 'long', day: 'numeric', month: 'long' };
        document.getElementById('editCurrentTime').textContent = startTime + ' - ' + endTime;
        document.getElementById('editCurrentDate').textContent = this.currentEventData.start.toLocaleDateString(this.localeValue, dateOptions);

        document.getElementById('editNewTime').textContent = 'Non défini';
        document.getElementById('editNewDate').textContent = '';
        document.getElementById('editConflictsZone').style.display = 'none';
        document.getElementById('confirmEditProjectionBtn').disabled = true;

        this.pendingEditData = null;
        this.editProjectionModal.show();
    }

    startEditMode() {
        this.editProjectionModal.hide();
        this.editMode = true;

        const duration = (this.currentEventData.end - this.currentEventData.start) / 60000;

        this.selectedSeance = {
            seanceId: null,
            filmTitre: this.currentEventData.title,
            filmDuree: duration,
            salle: this.currentEventData.salle,
            selectionId: this.currentEventData.selectionId,
            selectionLibelle: this.currentEventData.selectionLibelle,
            isEdit: true,
            projectionId: this.currentEventId
        };

        this.showEditModeToast();
        this.attachCalendarInteractions();
    }

    showEditModeToast() {
        const toast = document.createElement('div');
        toast.id = 'editModeToast';
        toast.className = 'position-fixed top-0 start-50 translate-middle-x p-3';
        toast.style.zIndex = '9999';
        toast.style.marginTop = '20px';
        toast.innerHTML = `
            <div class="toast show edit-mode-toast" role="alert">
                <div class="toast-body d-flex align-items-center justify-content-between gap-3 py-3">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-pencil-square" style="color: var(--brand-gold); font-size: 1.5rem;"></i>
                        <div>
                            <strong style="color: var(--brand-gold);">Mode modification</strong>
                            <p class="mb-0 small text-white-50">Cliquez sur le calendrier pour placer la projection</p>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="cancelEditMode">
                        <i class="bi bi-x-lg"></i> Annuler
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(toast);

        document.getElementById('cancelEditMode').addEventListener('click', () => this.cancelEditMode());
    }

    cancelEditMode() {
        this.editMode = false;
        this.selectedSeance = null;
        this.pendingEditData = null;
        this.removeGhostEvent();

        const toast = document.getElementById('editModeToast');
        if (toast) toast.remove();
    }

    handleEditModeClick(e) {
        const start = this.calculateDateFromPosition(e);
        if (!start) return;

        const duree = this.selectedSeance.filmDuree || 120;
        const end = new Date(start.getTime() + duree * 60000);

        const toast = document.getElementById('editModeToast');
        if (toast) toast.remove();

        this.editMode = false;

        this.pendingEditData = { start, end };

        const startTime = start.toLocaleTimeString(this.localeValue, { hour: '2-digit', minute: '2-digit' });
        const endTime = end.toLocaleTimeString(this.localeValue, { hour: '2-digit', minute: '2-digit' });
        const dateOptions = { weekday: 'long', day: 'numeric', month: 'long' };

        document.getElementById('editNewTime').textContent = startTime + ' - ' + endTime;
        document.getElementById('editNewDate').textContent = start.toLocaleDateString(this.localeValue, dateOptions);

        const events = this.calendar.getEvents();
        let hasConflict = false;
        let hasSameSelectionConflict = false;

        for (const event of events) {
            if (event.id === 'ghost-event' || event.extendedProps?.isGhost) continue;
            if (String(event.id) === String(this.currentEventId)) continue;

            const eventStart = event.start;
            const eventEnd = event.end;

            if (eventStart < end && eventEnd > start) {
                hasConflict = true;
                if (this.selectedSeance.selectionId && event.extendedProps.selectionId &&
                    this.selectedSeance.selectionId.toString() === event.extendedProps.selectionId.toString()) {
                    hasSameSelectionConflict = true;
                    break;
                }
            }
        }

        const conflictsZone = document.getElementById('editConflictsZone');
        if (hasConflict) {
            let html = '';
            if (hasSameSelectionConflict) {
                html += `<div class="alert alert-danger mb-2" style="border-left: 4px solid #dc3545; border-radius: 0;">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <strong>Conflit avec la même sélection !</strong>
                </div>`;
            } else {
                html += `<div class="alert alert-warning mb-2" style="border-left: 4px solid #fd7e14; border-radius: 0;">
                    <i class="bi bi-exclamation-circle me-2"></i>
                    Attention : d'autres projections ont lieu en même temps
                </div>`;
            }
            conflictsZone.innerHTML = html;
            conflictsZone.style.display = 'block';
        } else {
            conflictsZone.style.display = 'none';
        }

        document.getElementById('confirmEditProjectionBtn').disabled = false;
        this.selectedSeance = null;
        this.editProjectionModal.show();
    }

    confirmEdit() {
        if (!this.pendingEditData || !this.currentEventId) return;

        const url = this.moveUrlValue.replace('__ID__', this.currentEventId);

        fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                start: this.formatDateToLocalISO(this.pendingEditData.start),
                end: this.formatDateToLocalISO(this.pendingEditData.end)
            })
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const event = this.calendar.getEventById(this.currentEventId);
                    if (event) {
                        event.setStart(this.pendingEditData.start);
                        event.setEnd(this.pendingEditData.end);
                    }

                    const eventIndex = this.allEvents.findIndex(e => e.id === this.currentEventId);
                    if (eventIndex !== -1) {
                        this.allEvents[eventIndex].start = this.formatDateToLocalISO(this.pendingEditData.start);
                        this.allEvents[eventIndex].end = this.formatDateToLocalISO(this.pendingEditData.end);
                    }

                    this.editProjectionModal.hide();
                    this.removeGhostEvent();
                    this.pendingEditData = null;
                    this.showSuccessToast('Projection modifiée avec succès !');
                } else {
                    alert(data.error || 'Erreur lors de la modification');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Erreur lors de la modification');
            });
    }


    formatDuration(minutes) {
        const hours = Math.floor(minutes / 60);
        const mins = minutes % 60;
        if (hours > 0 && mins > 0) {
            return `${hours}h${mins.toString().padStart(2, '0')}`;
        } else if (hours > 0) {
            return `${hours}h`;
        } else {
            return `${mins} min`;
        }
    }

    showSuccessToast(message) {
        const toast = document.createElement('div');
        toast.className = 'position-fixed bottom-0 end-0 p-3';
        toast.style.zIndex = '9999';
        toast.innerHTML = `
            <div class="toast show planning-toast success" role="alert">
                <div class="toast-body d-flex align-items-center gap-2">
                    <i class="bi bi-check-circle-fill" style="color: #28a745; font-size: 1.2rem;"></i>
                    <span style="color: white;">${message}</span>
                </div>
            </div>
        `;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }

    hideAllModals() {
        if (this.eventModal) this.eventModal.hide();
        if (this.previewModal) this.previewModal.hide();
        if (this.confirmProjectionModal) this.confirmProjectionModal.hide();
        if (this.editProjectionModal) this.editProjectionModal.hide();
    }
}

