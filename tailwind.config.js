import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                // The app's old teal classes now draw from the Ink ramp.
                teal: { 50: '#eef2fa', 100: '#e1e8f5', 200: '#c4d1ea', 300: '#a9b7d0', 400: '#6f85b0', 500: '#3f5d99', 600: '#27458f', 700: '#1d3f8f', 800: '#14294f', 900: '#0b1a33', 950: '#07122a' },
            },
            fontFamily: {
                sans: ['Atkinson Hyperlegible Next', ...defaultTheme.fontFamily.sans],
                mono: ['Atkinson Hyperlegible Mono', ...defaultTheme.fontFamily.mono],
            },
        },
    },

    plugins: [forms],
};
