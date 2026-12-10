import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
        './resources/js/**/*.ts',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                forest: {
                    900: '#12372A',
                    950: '#0C261D',
                },
                sage: {
                    50: '#F6FAF7',
                    100: '#EEF6F0',
                    200: '#E2EBE5',
                },
                limeaccent: '#A3E635',
            },
        },
    },

    plugins: [forms],
};
