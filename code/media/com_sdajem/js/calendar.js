document.addEventListener('DOMContentLoaded', () => {
    const startInput = document.getElementById('jform_startDateTime');
    const endInput = document.getElementById('jform_endDateTime');

    if (!startInput || !endInput) return;

    const endCalendarWrapper = endInput.closest('.field-calendar');
    const dateOffset = document.getElementById('dateOffset');

    // Helper: Erkennt automatisch ISO (YYYY-MM-DD) und Euro (dd.mm.YYYY) Formate
    const parseFlexibleDateTime = (str) => {
        if (!str) return null;
        const [datePart, timePart = '00:00:00'] = str.trim().split(' ');
        const [hh = 0, min = 0, ss = 0] = timePart.split(':').map(Number);

        let yyyy, mm, dd;

        if (datePart.includes('-')) {
            // Standard ISO-Format: YYYY-MM-DD
            [yyyy, mm, dd] = datePart.split('-').map(Number);
        } else if (datePart.includes('.')) {
            // Euro-Format: dd.mm.YYYY
            [dd, mm, yyyy] = datePart.split('.').map(Number);
        } else {
            return null;
        }

        if (!yyyy || !mm || !dd) return null;
        return new Date(yyyy, mm - 1, dd, hh, min, ss);
    };

    const pad = (n) => String(n).padStart(2, '0');

    // Helper: Formatiert JS Date zu "dd.mm.YYYY HH:MM:SS"
    const formatEuroDateTime = (date) => {
        const dd = pad(date.getDate());
        const mm = pad(date.getMonth() + 1);
        const yyyy = date.getFullYear();
        const hh = pad(date.getHours());
        const min = pad(date.getMinutes());
        const ss = pad(date.getSeconds());
        return `${dd}.${mm}.${yyyy} ${hh}:${min}:${ss}`;
    };

    // Helper: Formatiert JS Date zu "YYYY-MM-DD HH:MM:SS"
    const formatIsoDateTime = (date) => {
        const dd = pad(date.getDate());
        const mm = pad(date.getMonth() + 1);
        const yyyy = date.getFullYear();
        const hh = pad(date.getHours());
        const min = pad(date.getMinutes());
        const ss = pad(date.getSeconds());
        return `${yyyy}-${mm}-${dd} ${hh}:${min}:${ss}`;
    };

    const updateEndDate = () => {
        const rawDateTime = startInput.getAttribute('data-alt-value') || startInput.value;
        if (!rawDateTime) return;

        const targetDate = parseFlexibleDateTime(rawDateTime);
        if (!targetDate || isNaN(targetDate.getTime())) return;

        // Offset: x Tage hinzufügen
        targetDate.setDate(targetDate.getDate() + Math.round(dateOffset.value));

        const formattedEuro = formatEuroDateTime(targetDate);
        const formattedIso = formatIsoDateTime(targetDate);

        // Prüfen, welches Format das End-Feld aktuell nutzt (Standard in Joomla: value = Euro, alt-value = ISO)
        const currentAlt = endInput.getAttribute('data-alt-value') || '';
        const usesIsoInAlt = currentAlt.includes('-') || rawDateTime.includes('-');

        // 1. Sichtbares Input und data-alt-value passend aktualisieren
        endInput.value = formattedEuro;
        endInput.setAttribute('data-alt-value', usesIsoInAlt ? formattedIso : formattedEuro);

        // 2. Interne Joomla-Kalenderinstanz synchronisieren
        if (endCalendarWrapper && endCalendarWrapper._joomlaCalendar) {
            endCalendarWrapper._joomlaCalendar.setDate(targetDate);
        }
    };

    const observer = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            if (mutation.attributeName === 'data-alt-value') {
                updateEndDate();
            }
        }
    });

    observer.observe(startInput, { attributes: true });

    // Auf manuelle Eingaben per Tastatur reagieren
    startInput.addEventListener('change', updateEndDate);
});
