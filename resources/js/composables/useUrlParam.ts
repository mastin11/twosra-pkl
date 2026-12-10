import { ref, watch } from 'vue';

export function useUrlParam<T extends string>(key: string, defaultValue: T, allowed?: readonly T[]) {
    const readInitial = (): T => {
        if (typeof window === 'undefined') return defaultValue;
        const val = new URLSearchParams(window.location.search).get(key) as T | null;
        if (!val) return defaultValue;
        if (allowed && !allowed.includes(val)) return defaultValue;
        return val;
    };

    const state = ref<T>(readInitial());

    watch(state, (val) => {
        if (typeof window === 'undefined') return;
        const url = new URL(window.location.href);
        url.searchParams.set(key, val);
        window.history.replaceState(window.history.state, '', url.toString());
    });

    return state;
}
