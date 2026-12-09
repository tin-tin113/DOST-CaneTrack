<?php

return [
    'app_subtitle' => 'Sugarcane Monitoring',
    'system_name' => 'Sugarcane Production & Harvest Monitoring System',
    'locale_banner' => 'Brgy. Matab-ang, Talisay City, Negros Occidental',

    'nav' => [
        'overview' => 'Overview',
        'dashboard' => 'Dashboard',
        'farm_registry' => 'Farm Registry',
        'farmers' => 'Farmers',
        'farms_plots' => 'Farms & Plots',
        'cropping_cycles' => 'Cropping Cycles',
        'production_monitoring' => 'Production Monitoring',
        'cultivation_activities' => 'Cultivation Activities',
        'agricultural_inputs' => 'Agricultural Inputs',
        'production_expenses' => 'Production Expenses',
        'harvest_monitoring' => 'Harvest Monitoring',
        'insights_admin' => 'Insights & Administration',
        'reports' => 'Reports',
        'user_management' => 'User Management',
        'audit_logs' => 'Audit Logs',
        'logout' => 'Logout',
        'my_profile' => 'My Profile',
    ],

    'auth' => [
        'sign_in_title' => 'Sign in to your account',
        'sign_in_subtitle' => 'Enter your authorized CaneTrack credentials below.',
        'email' => 'Email Address',
        'password' => 'Password',
        'forgot_password' => 'Forgot password?',
        'remember_me' => 'Keep me signed in on this device',
        'sign_in_btn' => 'Sign In',
        'authorized_only' => 'Authorized personnel only. Contact your administrator for account access.',
    ],

    'dashboard' => [
        'title' => 'Production Dashboard',
        'subtitle_admin' => 'System-wide overview across all registered sugarcane farms',
        'subtitle_recordkeeper' => 'Summary scoped strictly to your assigned sugarcane farms',
        'assigned_farms' => 'Assigned Farms:',
        'no_assigned_farms' => 'No farms assigned yet. Contact an administrator to assign your farm records.',
        'open_reports' => 'Open Reports',
        'kpi_farmers' => 'Registered Farmers',
        'kpi_farmers_link' => 'View farmer registry',
        'kpi_farms_plots' => 'Farms & Farm Plots',
        'kpi_farms_plots_link' => 'Manage farms & plots',
        'kpi_active_cycles' => 'Active Cropping Cycles',
        'kpi_cycles_link' => 'View all cycles',
        'kpi_inputs' => 'Recorded Agricultural Inputs',
        'kpi_inputs_link' => 'View agricultural inputs',
        'kpi_expenses' => 'Total Production Expenses',
        'kpi_expenses_link' => 'View production expenses',
        'kpi_harvest' => 'Total Recorded Harvest',
        'kpi_harvest_link' => 'View harvest records',
        'quick_record' => 'Quick Record',
        'input_cost_prefix' => 'Input:',
        'chart_harvest_cycle' => 'Harvest Quantities by Cropping Cycle',
        'chart_expenses_cat' => 'Recorded Expenses by Category',
        'chart_harvest_plot' => 'Harvest Quantities by Farm Plot',
        'recent_activities' => 'Recent Cultivation Activities',
        'recent_harvests' => 'Recent Harvest Records',
        'view_all' => 'View All',
        'no_activities' => 'No cultivation activities recorded yet.',
        'no_harvests' => 'No harvest records logged yet.',
    ],

    'actions' => [
        'confirm_deletion' => 'Confirm Deletion',
        'delete_confirm_template' => 'Are you sure you want to permanently delete :label? This action cannot be undone.',
        'cancel' => 'Cancel',
        'delete_record' => 'Delete Record',
        'save' => 'Save',
        'filter' => 'Filter',
        'reset' => 'Reset',
        'search' => 'Search',
    ],

    'roles' => [
        'admin' => 'Administrator',
        'recordkeeper' => 'Farm Recordkeeper',
    ],

    'statuses' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'fallow' => 'Fallow',
        'planned' => 'Planned',
        'harvested' => 'Harvested',
        'closed' => 'Closed',
    ],

    'crop_types' => [
        'Plant Cane' => 'Plant Cane',
        'Ratoon 1' => '1st Ratoon',
        'Ratoon 2' => '2nd Ratoon',
        'Ratoon 3+' => '3rd+ Ratoon',
    ],

    'activity_types' => [
        'land_preparation' => 'Land Preparation',
        'planting' => 'Planting',
        'fertilizer_application' => 'Fertilizer Application',
        'weeding' => 'Weeding',
        'irrigation' => 'Irrigation',
        'pest_management' => 'Pest Management',
        'other' => 'Other Cultivation Activity',
    ],

    'input_categories' => [
        'fertilizer' => 'Fertilizer',
        'planting_material' => 'Planting Material',
        'agricultural_chemical' => 'Agricultural Chemical',
        'other' => 'Other Farm Input',
    ],

    'expense_categories' => [
        'labor' => 'Labor',
        'land_preparation' => 'Land Preparation',
        'planting' => 'Planting',
        'fertilizer' => 'Fertilizer (Direct)',
        'farm_supplies' => 'Farm Supplies',
        'transportation' => 'Transportation & Hauling',
        'other' => 'Other Recorded Expenses',
    ],

    'harvest_units' => [
        'kg' => 'Kilograms (kg)',
        'tons' => 'Metric Tons (MT)',
    ],
];
