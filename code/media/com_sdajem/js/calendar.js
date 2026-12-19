document.addEventListener('DOMContentLoaded', () => {
    const startInput = document.getElementById('jform_startDateTime');
    const endInput = document.getElementById('jform_endDateTime');

    if (!startInput || !endInput) return;

    const endCalendarWrapper = endInput.closest('.field-calendar');

    // Helper: Parse "dd.mm.YYYY hh:mm:ss" into a valid JS Date object
    const parseEuroDateTime = (str) => {
        const [datePart, timePart = '00:00:00'] = str.trim().split(' ');
        const [dd, mm, yyyy] = datePart.split('.').map(Number);
        const [hh = 0, min = 0, ss = 0] = timePart.split(':').map(Number);

        if (!yyyy || !mm || !dd) return null;
        return new Date(yyyy, mm - 1, dd, hh, min, ss);
    };

    // Helper: Format JS Date back to "dd.mm.YYYY hh:mm:ss"
    const formatEuroDateTime = (date) => {
        const pad = (n) => String(n).padStart(2, '0');
        const dd = pad(date.getDate());
        const mm = pad(date.getMonth() + 1);
        const yyyy = date.getFullYear();
        const hh = pad(date.getHours());
        const min = pad(date.getMinutes());
        const ss = pad(date.getSeconds());

        return `${dd}.${mm}.${yyyy} ${hh}:${min}:${ss}`;
    };

    const updateEndDate = () => {
        const rawDateTime = startInput.getAttribute('data-alt-value') || startInput.value;
        if (!rawDateTime) return;

        const targetDate = parseEuroDateTime(rawDateTime);
        if (!targetDate || isNaN(targetDate.getTime())) return;

        // Example offset: Add 2 hours (or use setDate() to add days)
        targetDate.setDate(targetDate.getDate() + 2);

        const formattedDateTime = formatEuroDateTime(targetDate);

        // 1. Update visible input and alt-value
        endInput.value = formattedDateTime;
        endInput.setAttribute('data-alt-value', formattedDateTime);

        // 2. Sync Joomla's internal calendar picker instance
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
    // Also listen for manual typing into the input
    startInput.addEventListener('change', updateEndDate);
});
