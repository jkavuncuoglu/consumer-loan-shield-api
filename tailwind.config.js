/** @type {import('tailwindcss').Config} */
module.exports = {
    darkMode: 'class',
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.vue',
        './resources/**/*.ts',
        './resources/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                // Semantic tokens driven by CSS variables (set in app.css)
                bg: 'var(--bg)',
                'bg-muted': 'var(--bg-muted)',
                'bg-elevated': 'var(--bg-elevated)',
                card: 'var(--card)',
                'card-contrast': 'var(--card-contrast)',
                border: 'var(--border)',
                ring: 'var(--ring)',
                fg: 'var(--fg)',
                'fg-muted': 'var(--fg-muted)',

                primary: {
                    DEFAULT: 'var(--primary)',
                    fg: 'var(--primary-fg)',
                    50: '#eef2ff',
                    100: '#e0e7ff',
                    200: '#c7d2fe',
                    300: '#a5b4fc',
                    400: '#818cf8',
                    500: '#6366f1',
                    600: '#4f46e5',
                    700: '#4338ca',
                    800: '#3730a3',
                    900: '#312e81',
                },
                success: {
                    DEFAULT: 'var(--success)',
                    fg: 'var(--success-fg)',
                },
                warning: {
                    DEFAULT: 'var(--warning)',
                    fg: 'var(--warning-fg)',
                },
                danger: {
                    DEFAULT: 'var(--danger)',
                    fg: 'var(--danger-fg)',
                },
            },
            borderRadius: {
                lg: '12px',
                xl: '16px',
                '2xl': '20px',
            },
            boxShadow: {
                soft: '0 1px 2px rgba(0, 0, 0, 0.06), 0 8px 24px rgba(0, 0, 0, 0.04)',
                'soft-dark': '0 1px 2px rgba(0, 0, 0, 0.25), 0 8px 24px rgba(0, 0, 0, 0.35)',
                card: '0 2px 12px rgba(0, 0, 0, 0.06)',
                'card-dark': '0 2px 16px rgba(0, 0, 0, 0.55)',
                inset: 'inset 0 1px 0 rgba(255,255,255,0.06)',
            },
            transitionTimingFunction: {
                smooth: 'cubic-bezier(0.16, 1, 0.3, 1)',
            },
        },
    },
    plugins: [],
};
