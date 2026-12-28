/** Format a calendar date such as "2027-01-31" without shifting it to another day. */
export function formatDate(date: string): string {
    return new Date(date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });
}
