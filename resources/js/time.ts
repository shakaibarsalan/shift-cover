import type { Shift } from './types';

const hour = (clock: string) => Number(clock.slice(0, 2)) + Number(clock.slice(3)) / 60;

/** Hours from Monday 00:00 on the clock. Before the week began it is negative. */
export function place(shift: Pick<Shift, 'date' | 'from' | 'to'>, monday: string): { start: number; end: number } {
    const day = (Date.parse(shift.date) - Date.parse(monday)) / 86_400_000;
    const start = day * 24 + hour(shift.from);
    const end = day * 24 + hour(shift.to);
    return { start, end: end > start ? end : end + 24 };
}

export function tone(from: string): string {
    const at = hour(from);
    return at >= 4 && at < 11 ? 'tone-early' : at >= 11 && at < 18 ? 'tone-late' : 'tone-night';
}

/** "07:00" as "7" and "07:30" as "7:30": a strip has little room. */
export const short = (clock: string) => clock.replace(/^0/, '').replace(':00', '');
