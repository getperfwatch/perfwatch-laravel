import { router } from '@inertiajs/vue3';

/** Ask for the same page with other choices, leaving out the empty ones. */
export function show(url, query) {
    const filled = Object.fromEntries(Object.entries(query).filter(([, value]) => value !== ''));
    router.get(url, filled, { preserveScroll: true, preserveState: true, replace: true });
}
