import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    // The site is always dark; the class on <html> also switches Laravel's own pagination links.
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/livewire/livewire/src/Features/SupportPagination/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Enums/*.php',
    ],

    theme: {
        extend: {
            colors: {
                // From the MAGICOR logo.
                brand: { 50: '#f9f5ff', 100: '#f1e7ff', 200: '#e2cfff', 300: '#caa7fd', 400: '#ab75f6', 500: '#8d47ea', 600: '#7427d2', 700: '#5f1cb1', 800: '#4c178e', 900: '#38126a', 950: '#210845' },
                gold: { 50: '#fffbeb', 100: '#fff3cd', 200: '#ffe594', 300: '#ffd561', 400: '#fdbf2d', 500: '#f2a30d', 600: '#c67905', 700: '#985609' },
                // Dark maroon behind everything, and the text colours on the purple cards.
                night: { 700: '#5a1228', 800: '#34081c', 900: '#1f0412', 950: '#14020c' },
                mist: { 100: '#f3eeff', 200: '#e2d9fb', 300: '#d0c4f2' },
            },
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                grotesk: ['Space Grotesk', ...defaultTheme.fontFamily.sans],
                orbitron: ['Orbitron', 'Space Grotesk', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
