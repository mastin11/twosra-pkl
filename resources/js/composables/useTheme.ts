import { ref, onMounted } from 'vue';

const isDark = ref(false);

export function useTheme() {
    const apply = (dark: boolean) => {
        isDark.value = dark;
        document.documentElement.classList.toggle('dark', dark);
        localStorage.setItem('jurnal_pkl_theme', dark ? 'dark' : 'light');
    };

    const toggleTheme = () => apply(!isDark.value);

    onMounted(() => {
        const saved = localStorage.getItem('jurnal_pkl_theme');
        if (saved === 'dark') {
            apply(true);
        }
    });

    return { isDark, toggleTheme };
}
