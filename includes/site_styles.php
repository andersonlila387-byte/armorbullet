    <?php
    require_once __DIR__ . '/ab_theme.php';
    require_once __DIR__ . '/fonts.php';
    ab_theme_boot();
    ab_fonts_link();
    if (is_file(__DIR__ . '/ab_alert.php')) {
        require_once __DIR__ . '/ab_alert.php';
        ab_alert_assets('');
    }
    ab_theme_assets('');
    ?>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        fancy: ['Violet Sans', 'system-ui', 'sans-serif'],
                        sans: ['Violet Sans', 'system-ui', 'sans-serif'],
                    },
                    colors: {
                        olive: {
                            50: '#f5f6f2', 100: '#e6e9de', 200: '#ced3be', 300: '#abb295',
                            400: '#868f6d', 500: '#68714f', 600: '#51593c', 700: '#3f4430',
                            800: '#2c3022', 900: '#1d2016', 950: '#0f110c',
                        },
                        dark: { DEFAULT: '#0B0C0A', surface: '#121410', border: '#1E221A' }
                    }
                }
            }
        }
    </script>
    <style>
        .theme-transition {
            transition: background-color 0.4s cubic-bezier(0.4, 0, 0.2, 1),
                        border-color 0.4s cubic-bezier(0.4, 0, 0.2, 1),
                        color 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        body.shell-lock {
            overflow-x: hidden;
            overflow-y: auto;
            min-height: 100dvh;
        }
        .shell-grid { min-height: 100dvh; }
        .shell-header { position: sticky; top: 0; z-index: 50; }
        @media (min-width: 1024px) {
            .shell-sidebar {
                position: sticky;
                top: 0;
                height: 100dvh;
                align-self: start;
            }
        }
        .sidebar-clock {
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            letter-spacing: 0.04em;
        }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #51593c; border-radius: 3px; }

        /* Pricing table: horizontal scroll on small screens */
        .pricing-table-wrap {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .pricing-table {
            min-width: 640px;
            border-collapse: collapse;
            width: 100%;
        }
        .pricing-table th,
        .pricing-table td {
            border: 1px solid rgba(30, 34, 26, 0.12);
            padding: 0.85rem 1rem;
            text-align: left;
            vertical-align: top;
        }
        .dark .pricing-table th,
        .dark .pricing-table td {
            border-color: #1E221A;
        }
        .pricing-table thead th {
            position: sticky;
            top: 0;
            z-index: 1;
        }
        .pricing-table tbody th {
            font-weight: 600;
            white-space: nowrap;
        }
        .pricing-table .feat-col {
            position: sticky;
            left: 0;
            z-index: 2;
            background: #f5f6f2;
        }
        .dark .pricing-table .feat-col {
            background: #121410;
        }
        .pricing-table thead th.feat-col {
            z-index: 3;
            background: #e6e9de;
        }
        .dark .pricing-table thead th.feat-col {
            background: #0B0C0A;
        }
    </style>
