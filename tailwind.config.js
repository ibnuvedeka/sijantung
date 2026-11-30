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
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                navy: {
                    DEFAULT: '#001F5B',
                    900: '#001F5B',
                    950: '#00143d',
                },
                gold: {
                    DEFAULT: '#FFC000',
                    400: '#ffd043',
                    500: '#FFC000',
                    600: '#e6ac00',
                },
                darkbg: '#090e1a',
                darkcard: '#0f172a',
                darkborder: '#1e293b',
            },
        },
    },

    plugins: [forms],
};
