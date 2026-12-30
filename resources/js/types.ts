export interface Shift {
    id: number;
    person: number | null;
    date: string;
    from: string;
    to: string;
    skill: string | null;
    over: boolean;
    needsCover: boolean;
}

export interface Day {
    date: string;
    name: string;
    number: string;
    today: boolean;
}

export interface Person {
    id: number;
    name: string;
    skills: string[];
    hours: number;
}

export interface CoverRequest {
    id: number;
    shift: number;
    label: string;
    skill: string | null;
    reason: string | null;
    asker: string;
    mine: boolean;
    asked: { name: string; answer: 'yes' | 'no' | null }[];
    answer: 'yes' | 'no' | null;
    problems: string[];
}

export interface Rota {
    team: { name: string; rest: number; hours: number; skills: { id: number; name: string }[] };
    week: { start: string; previous: string; next: string; label: string; days: Day[] };
    people: Person[];
    shifts: Shift[];
    requests: CoverRequest[];
}

export interface Candidates {
    can: number;
    of: number;
    people: { id: number; problems: string[] }[] | null;
}

/** On every page, from HandleInertiaRequests. */
export interface Shared {
    me: { id: number; name: string; manager: boolean } | null;
    said: string | null;
    errors: Record<string, string>;
    [key: string]: unknown;
}
