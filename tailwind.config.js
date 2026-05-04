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
                // Set Inter as the default sans font everywhere
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                primary: {
                    50: '#e5f2f1',
                    100: '#cce5e3',
                    500: '#239a90',
                    600: '#1B7B73',  // Root color
                    700: '#145c56',  // Hover state
                    800: '#0f4541',
                }
            },
            maxWidth: {
                '1440': '1440px',
            }
        },
    },

    plugins: [forms],
};
