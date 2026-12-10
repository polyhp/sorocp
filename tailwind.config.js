import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Enums/**/*.php',
    ],

    theme: {
        extend: {
            colors: {
                primary: {
                    DEFAULT: 'var(--color-primary)',
                    dark: 'var(--color-primary-dark)',
                    soft: 'var(--color-primary-soft)',
                    foreground: 'var(--primary-foreground)',
                    50: 'var(--color-primary-soft)',
                    100: '#CDEBD8',
                    200: '#9FD8B4',
                    500: 'var(--color-accent)',
                    600: 'var(--color-brand)',
                    700: 'var(--color-primary-dark)',
                },
                'primary-dark': 'var(--color-primary-dark)',
                'primary-soft': 'var(--color-primary-soft)',
                brand: 'var(--color-brand)',
                accent: {
                    DEFAULT: 'var(--color-accent)',
                    foreground: 'var(--accent-foreground)',
                },
                background: 'var(--color-background)',
                surface: 'var(--color-surface)',
                foreground: 'var(--color-foreground)',
                card: {
                    DEFAULT: 'var(--card)',
                    foreground: 'var(--card-foreground)',
                },
                muted: {
                    DEFAULT: 'var(--muted)',
                    foreground: 'var(--color-muted-foreground)',
                },
                'muted-foreground': 'var(--color-muted-foreground)',
                border: 'var(--color-border)',
                input: 'var(--input)',
                ring: 'var(--ring)',
                destructive: {
                    DEFAULT: 'var(--color-destructive)',
                    foreground: 'var(--destructive-foreground)',
                },
                warning: 'var(--color-warning)',
                info: 'var(--color-info)',
                secondary: {
                    DEFAULT: 'var(--color-foreground)',
                },
            },
            borderRadius: {
                lg: 'var(--radius)',
                md: 'calc(var(--radius) - 0.25rem)',
                sm: 'calc(var(--radius) - 0.5rem)',
            },
            fontFamily: {
                sans: ['Inter', 'Poppins', ...defaultTheme.fontFamily.sans],
            },
        },
    },

    plugins: [forms],
};
