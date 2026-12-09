// XD Panel: format tanggal Indonesia, mis. "9 Desember 2026".
export const formatDate = (date: Date | null | undefined, withTime = false): string => {
    if (!date || isNaN(date.getTime())) return '—';

    return date.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        ...(withTime ? { hour: '2-digit', minute: '2-digit' } : {}),
    });
};
