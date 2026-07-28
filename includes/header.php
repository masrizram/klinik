<?php
require_once __DIR__ . '/../config/config.php';

// Check if header should be skipped (for print pages)
if (isset($skip_header) && $skip_header === true) {
    return;
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?php echo APP_NAME; ?> - Sistem Pakar Diagnosa Penyakit Gigi & Mulut">
    <meta name="theme-color" content="#6366f1">
    <title><?php echo isset($pageTitle) ? $pageTitle . ' - ' . APP_NAME : APP_NAME; ?></title>
    
    
    
    <link href="<?php echo asset_url('vendor/fonts/inter/inter.css'); ?>" rel="stylesheet">
    
    <link href="<?php echo asset_url('vendor/daisyui/full.min.css'); ?>" rel="stylesheet" type="text/css" />
    
    <script src="<?php echo asset_url('vendor/tailwind/tailwind.js'); ?>"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            DEFAULT: '#6366f1',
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
                        secondary: {
                            DEFAULT: '#ec4899',
                            50: '#fdf2f8',
                            100: '#fce7f3',
                            200: '#fbcfe8',
                            300: '#f9a8d4',
                            400: '#f472b6',
                            500: '#ec4899',
                            600: '#db2777',
                            700: '#be185d',
                            800: '#9d174d',
                            900: '#831843',
                        },
                        accent: {
                            DEFAULT: '#f59e0b',
                            50: '#fffbeb',
                            100: '#fef3c7',
                            200: '#fde68a',
                            300: '#fcd34d',
                            400: '#fbbf24',
                            500: '#f59e0b',
                            600: '#d97706',
                            700: '#b45309',
                            800: '#92400e',
                            900: '#78350f',
                        },
                    },
                }
            }
        }
    </script>
    
    <link rel="stylesheet" href="<?php echo asset_url('vendor/fontawesome/css/all.min.css'); ?>">
    
    <link rel="stylesheet" href="<?php echo asset_url('vendor/datatables/css/dataTables.tailwindcss.min.css'); ?>">
    <link rel="stylesheet" href="<?php echo asset_url('vendor/datatables/css/responsive.dataTables.min.css'); ?>">
    
    <script src="<?php echo asset_url('vendor/sweetalert2/sweetalert2.all.min.js'); ?>"></script>
    
    <script src="<?php echo asset_url('vendor/chart/chart.umd.min.js'); ?>"></script>
    
    <script src="<?php echo asset_url('vendor/jspdf/jspdf.umd.min.js'); ?>"></script>
    <script src="<?php echo asset_url('vendor/jspdf-autotable/jspdf.plugin.autotable.min.js'); ?>"></script>
    
    <script src="<?php echo asset_url('vendor/sheetjs/xlsx.full.min.js'); ?>"></script>
    
    <link rel="stylesheet" href="<?php echo base_url('assets/css/style.css'); ?>">
    
    <style>
        /* Override DaisyUI drawer for Nexus layout */
        .drawer {
            display: flex !important;
            min-height: 100vh;
        }
        .drawer-content {
            display: flex !important;
            flex-direction: column !important;
        }
        @media (min-width: 1024px) {
            .drawer-content {
                margin-left: var(--sidebar-width);
            }
        }
        .drawer-toggle {
            display: none;
        }
        .drawer-overlay {
            display: none;
        }
        .dataTables_wrapper .dataTables_filter input {
            border: 1px solid var(--color-base-300);
            border-radius: 0.5rem;
            padding: 0.35rem 0.75rem;
            margin-left: 0.5rem;
            background: var(--color-base-100);
            color: var(--color-base-content);
        }
        .dataTables_wrapper .dataTables_length select {
            border: 1px solid var(--color-base-300);
            border-radius: 0.5rem;
            padding: 0.35rem;
            background: var(--color-base-100);
            color: var(--color-base-content);
        }
        .dataTables_wrapper .dataTables_info {
            padding-top: 0.75rem;
            font-size: 0.875rem;
            color: var(--color-base-content);
            opacity: 0.6;
        }
        .dt-buttons .btn {
            border-radius: 0.5rem;
            padding: 0.35rem 0.75rem;
            font-size: 0.75rem;
            margin-right: 0.25rem;
            border: 1px solid var(--color-base-300);
            background: var(--color-base-100);
            color: var(--color-base-content);
        }
        .dt-buttons .btn:hover {
            border-color: var(--color-primary);
            color: var(--color-primary);
        }
        table.dataTable tbody tr {
            transition: background-color 0.15s;
        }
        table.dataTable tbody tr:hover {
            background: var(--color-base-200) !important;
        }
        table.dataTable thead th {
            border-bottom: 1px solid var(--color-base-300) !important;
        }
        table.dataTable.no-footer {
            border-bottom: 1px solid var(--color-base-300) !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button {
            border-radius: 8px !important;
            padding: 0.25rem 0.625rem !important;
            font-size: 0.8rem !important;
            color: var(--color-base-content) !important;
            opacity: 0.55;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button.current {
            background: var(--color-primary) !important;
            color: #fff !important;
            opacity: 1;
            border-color: transparent !important;
        }
        .dataTables_wrapper .dataTables_paginate .paginate_button:hover {
            background: var(--color-base-200) !important;
            opacity: 1;
        }
        
        /* Admin page - force white background */
        body.admin {
            background: #ffffff !important;
        }
        body.admin .nexus-main {
            background: #ffffff !important;
        }
        body.admin .nexus-content {
            background: #ffffff !important;
        }
    </style>
</head>
<body<?php echo isset($current_page) ? ' class="admin" style="background-color: #ffffff !important;"' : ''; ?>>
