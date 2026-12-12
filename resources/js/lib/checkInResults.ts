type Tone = 'good' | 'bad' | 'warn';

export const RESULTS: Record<string, { label: string; tone: Tone }> = {
    success: { label: 'Checked in', tone: 'good' },
    already: { label: 'Already in', tone: 'good' },
    not_office_network: { label: 'Not office Wi-Fi', tone: 'bad' },
    home_network: { label: 'Home Wi-Fi', tone: 'warn' },
    outside_hours: { label: 'Outside office hours', tone: 'warn' },
    agent_error: { label: 'Laptop script error', tone: 'bad' },
    invalid_token: { label: 'Bad token', tone: 'bad' },
    wrong_ip: { label: 'Wrong IP', tone: 'bad' },
    validation_error: { label: 'Bad request', tone: 'warn' },
};

export const toneClass = (tone: Tone) =>
    tone === 'good'
        ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300'
        : tone === 'warn'
          ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
          : 'bg-red-100 text-red-800 dark:bg-red-950 dark:text-red-300';

export const resultBadge = (result: string) => RESULTS[result] ?? { label: result, tone: 'warn' as const };
