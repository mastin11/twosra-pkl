export function formatDateWib(val?: string | null): string {
    if (!val) return '-';
    return new Date(val).toLocaleDateString('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
}

export function formatTimeWib(val?: string | null): string {
    if (!val) return '';
    return new Date(val).toLocaleTimeString('en-GB', {
        timeZone: 'Asia/Jakarta',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false,
    });
}
