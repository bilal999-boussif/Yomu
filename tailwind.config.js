import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                raspberry: '#B50938',
                spotify: '#1DB954',
                'bm-dark': '#0B0B0B',
                'bm-main': '#121212',
                'bm-card': '#181818',
                'bm-hover': '#282828',
                'bm-sidebar': '#0B1D3A',
                subdued: '#b3b3b3',
                'bm-muted': '#b3b3b3',
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            borderRadius: {
                card: '12px',
            },
        },
    },
    plugins: [forms],
};
