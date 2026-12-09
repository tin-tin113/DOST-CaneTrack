<?php

return [
    'app_subtitle' => 'Pagbantay sang Tubo',
    'system_name' => 'Sistema sa Pagbantay sang Produksyon kag Pag-ani sang Tubo',
    'locale_banner' => 'Brgy. Matab-ang, Talisay City, Negros Occidental',

    'nav' => [
        'overview' => 'Kabilugan',
        'dashboard' => 'Dashboard',
        'farm_registry' => 'Rehistro sang Uma',
        'farmers' => 'Mga Mangunguma',
        'farms_plots' => 'Mga Uma kag Plot',
        'cropping_cycles' => 'Siklo sang Pagtanom',
        'production_monitoring' => 'Pagbantay sang Obra',
        'cultivation_activities' => 'Mga Obra sa Uma',
        'agricultural_inputs' => 'Mga Materyales / Input',
        'production_expenses' => 'Mga Gasto sa Uma',
        'harvest_monitoring' => 'Pag-ani (Harvest)',
        'insights_admin' => 'Report kag Pagdumala',
        'reports' => 'Mga Report',
        'user_management' => 'Pagdumala sang User',
        'audit_logs' => 'Rekord sang Pagbag-o (Audit)',
        'logout' => 'Mag-logout',
        'my_profile' => 'Akon Profile',
    ],

    'auth' => [
        'sign_in_title' => 'Mag-sulod sa imo account',
        'sign_in_subtitle' => 'Isulod ang imo rehistrado nga CaneTrack account sa idalom.',
        'email' => 'Email Address',
        'password' => 'Password',
        'forgot_password' => 'Nalipatan ang password?',
        'remember_me' => 'Tandaan ang akon login sa sini nga device',
        'sign_in_btn' => 'Mag-sulod (Sign In)',
        'authorized_only' => 'Para lamang sa mga otorisado nga user. Makig-angot sa Administrator para sa account.',
    ],

    'dashboard' => [
        'title' => 'Dashboard sang Produksyon',
        'subtitle_admin' => 'Kabilugan nga kahimtangan sang tanan nga rehistrado nga katubuhan',
        'subtitle_recordkeeper' => 'Sumaryo sang mga uma nga gin-assign sa imo',
        'assigned_farms' => 'Mga Gin-assign nga Uma:',
        'no_assigned_farms' => 'Wala pa sang uma nga gin-assign sa imo. Makig-angot sa Administrator.',
        'open_reports' => 'Buksan ang Mga Report',
        'kpi_farmers' => 'Rehistrado nga Mangunguma',
        'kpi_farmers_link' => 'Tan-awon ang listahan',
        'kpi_farms_plots' => 'Mga Uma kag Plot',
        'kpi_farms_plots_link' => 'Tan-awon ang uma kag plot',
        'kpi_active_cycles' => 'Aktibo nga Siklo sang Pagtanom',
        'kpi_cycles_link' => 'Tan-awon tanan nga siklo',
        'kpi_inputs' => 'Narekord nga Materyales / Input',
        'kpi_inputs_link' => 'Tan-awon ang mga materyales',
        'kpi_expenses' => 'Kabug-usan nga Gasto',
        'kpi_expenses_link' => 'Tan-awon ang mga gasto',
        'kpi_harvest' => 'Kabug-usan nga Ani',
        'kpi_harvest_link' => 'Tan-awon ang mga ani',
        'quick_record' => 'Madasig nga Pagrekord',
        'input_cost_prefix' => 'Materyales:',
        'chart_harvest_cycle' => 'Kadakuon sang Ani kada Siklo',
        'chart_expenses_cat' => 'Narekord nga Gasto kada Kategorya',
        'chart_harvest_plot' => 'Kadakuon sang Ani kada Plot',
        'recent_activities' => 'Bag-o nga mga Obra sa Uma',
        'recent_harvests' => 'Bag-o nga mga Rekord sang Ani',
        'view_all' => 'Tan-awon Tanan',
        'no_activities' => 'Wala pa sang narekord nga obra sa uma.',
        'no_harvests' => 'Wala pa sang narekord nga ani.',
    ],

    'actions' => [
        'confirm_deletion' => 'Kumpirmaha ang Pag-delete',
        'delete_confirm_template' => 'Sigurado ka bala nga i-delete sing permanente ang :label? Indi na ini mabalik.',
        'cancel' => 'Kanselahon',
        'delete_record' => 'I-delete ang Rekord',
        'save' => 'I-save',
        'filter' => 'I-filter',
        'reset' => 'I-reset',
        'search' => 'Pangitaon',
    ],

    'roles' => [
        'admin' => 'Administrator',
        'recordkeeper' => 'Farm Recordkeeper (Tagtipig sang Rekord)',
    ],

    'statuses' => [
        'active' => 'Aktibo',
        'inactive' => 'Indi Aktibo',
        'fallow' => 'Pahuway ang Duta (Fallow)',
        'planned' => 'Ginplano Pa Lang',
        'harvested' => 'Na-ani Na',
        'closed' => 'Tapos Na (Closed)',
    ],

    'crop_types' => [
        'Plant Cane' => 'Bag-ong Tanom (Plant Cane)',
        'Ratoon 1' => 'Una nga Suli (1st Ratoon)',
        'Ratoon 2' => 'Ikaduha nga Suli (2nd Ratoon)',
        'Ratoon 3+' => 'Ikatlo+ nga Suli (3rd+ Ratoon)',
    ],

    'activity_types' => [
        'land_preparation' => 'Preparasyon sang Duta / Pag-arado',
        'planting' => 'Pagtanom (Planting)',
        'fertilizer_application' => 'Pag-abono (Fertilizer)',
        'weeding' => 'Pagpanghilamon (Weeding)',
        'irrigation' => 'Pagpatubig / Irigasyon',
        'pest_management' => 'Pagkontrol sang Peste',
        'other' => 'Iban nga Obra sa Uma',
    ],

    'input_categories' => [
        'fertilizer' => 'Abono (Fertilizer)',
        'planting_material' => 'Patdan / Binhi (Planting Material)',
        'agricultural_chemical' => 'Kemikal sa Uma (Herbicide/Insecticide)',
        'other' => 'Iban nga Materyales',
    ],

    'expense_categories' => [
        'labor' => 'Suhol / Obra (Tapas-Karga / Labor)',
        'land_preparation' => 'Preparasyon sang Duta / Arado',
        'planting' => 'Pagtanom',
        'fertilizer' => 'Abono (Direkta nga Bakal)',
        'farm_supplies' => 'Gamit sa Uma',
        'transportation' => 'Karga kag Transportasyon',
        'other' => 'Iban nga Gasto',
    ],

    'harvest_units' => [
        'kg' => 'Kilo (kg)',
        'tons' => 'Tonelada (MT)',
    ],
];
