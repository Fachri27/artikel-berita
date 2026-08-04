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
            fontFamily: {
                sans: ['Poppins', ...defaultTheme.fontFamily.sans],
                mono: ['Poppins', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                ink: '#1f2a24',
                paper: '#e6e8e1',
                bone: '#eef0e9',
                moss: '#5c6e4b',
                water: '#2e6b86',
                ledger: '#e8ece2',
                press: '#14130e',
                stamp: '#7a1f2b',
                mute: '#6b6b5e',
            },
        },
    },

    plugins: [forms],
};