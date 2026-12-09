// XD Panel: format tanggal panel (Inggris), mis. "Dec 9, 2026".
export const formatDate = (date: Date | null | undefined, withTime = false): string => {
    if (!date || isNaN(date.getTime())) return '—';

    return date.toLocaleDateString('en-US', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
    });
};
