    <!DOCTYPE html>
    <html>
      <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <link rel="icon" type="image/png" href="{{url('public/logo', $general_setting->site_logo)}}" />
          @if(!Route::is('report.customer'))
            <title>{{$general_setting->site_title}}</title>
          @else
              <title>Customer Name: {{ $customer_name }}</title>
          @endif
        <meta name="description" content="">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="robots" content="all,follow">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @include('components.pwa')
        <!-- Bootstrap CSS-->
        <link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap/css/bootstrap.min.css') ?>" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap-toggle/css/bootstrap-toggle.min.css') ?>" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap/css/bootstrap-datepicker.min.css') ?>" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/vendor/jquery-timepicker/jquery.timepicker.min.css') ?>" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap/css/awesome-bootstrap-checkbox.css') ?>" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/vendor/bootstrap/css/bootstrap-select.min.css') ?>" type="text/css">
        <!-- Font Awesome CSS-->
        <link rel="stylesheet" href="<?php echo asset('public/vendor/font-awesome/css/font-awesome.min.css') ?>" type="text/css">
        <!-- Drip icon font-->
        <link rel="stylesheet" href="<?php echo asset('public/vendor/dripicons/webfont.css') ?>" type="text/css">
        <!-- Google fonts - Roboto -->
        <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Nunito:400,500,700">
        <!-- jQuery Circle-->
        <link rel="stylesheet" href="<?php echo asset('public/css/grasp_mobile_progress_circle-1.0.0.min.css') ?>" type="text/css">
        <!-- Custom Scrollbar-->
        <link rel="stylesheet" href="<?php echo asset('public/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.css') ?>" type="text/css">

        @if(optional(Route::current())->getName() != '/')
        <!-- date range stylesheet-->
        <link rel="stylesheet" href="<?php echo asset('public/vendor/daterange/css/daterangepicker.min.css') ?>" type="text/css">
        <!-- table sorter stylesheet-->
        <link rel="stylesheet" type="text/css" href="<?php echo asset('public/vendor/datatable/dataTables.bootstrap4.min.css') ?>">
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/fixedheader/3.1.6/css/fixedHeader.bootstrap.min.css">
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/2.2.3/css/responsive.bootstrap.min.css">
        @endif

        <link rel="stylesheet" href="<?php echo asset('public/css/style.default.css') ?>" id="theme-stylesheet" type="text/css">
        <link rel="stylesheet" href="<?php echo asset('public/css/dropzone.css') ?>">
        <link rel="stylesheet" href="<?php echo asset('public/css/custom.css') ?>">
        @if(request()->routeIs('sale.pos'))
        <link rel="stylesheet" href="<?php echo asset('public/css/pos-mobile.css') ?>?v=10">
        @endif


        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery/jquery.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery/jquery-ui.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery/bootstrap-datepicker.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery/jquery.timepicker.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/popper.js/umd/popper.min.js') ?>">
        </script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/bootstrap/js/bootstrap.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/bootstrap-toggle/js/bootstrap-toggle.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/bootstrap/js/bootstrap-select.min.js') ?>"></script>

        <script type="text/javascript" src="<?php echo asset('public/js/grasp_mobile_progress_circle-1.0.0.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery.cookie/jquery.cookie.js') ?>">
        </script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/chart.js/Chart.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/js/charts-custom.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/jquery-validation/jquery.validate.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/malihu-custom-scrollbar-plugin/jquery.mCustomScrollbar.concat.min.js')?>"></script>

        <script type="text/javascript" src="<?php echo asset('public/js/front.js') ?>?v={{ \App\Support\AppVersion::erp() }}-{{ @filemtime(public_path('js/front.js')) }}"></script>

        @if(optional(Route::current())->getName() != '/')
        <script type="text/javascript" src="<?php echo asset('public/vendor/daterange/js/moment.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/daterange/js/knockout-3.4.2.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/daterange/js/daterangepicker.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/tinymce/js/tinymce/tinymce.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/js/dropzone.js') ?>"></script>

        <!-- table sorter js-->
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/pdfmake.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/vfs_fonts.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/jquery.dataTables.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/dataTables.bootstrap4.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/dataTables.buttons.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/buttons.bootstrap4.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/buttons.colVis.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/buttons.html5.min.js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/buttons.print.min.js') ?>"></script>

        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/sum().js') ?>"></script>
        <script type="text/javascript" src="<?php echo asset('public/vendor/datatable/dataTables.checkboxes.min.js') ?>"></script>
        <script type="text/javascript" src="https://cdn.datatables.net/fixedheader/3.1.6/js/dataTables.fixedHeader.min.js"></script>
        <script type="text/javascript" src="https://cdn.datatables.net/responsive/2.2.3/js/dataTables.responsive.min.js"></script>
        <script type="text/javascript" src="https://cdn.datatables.net/responsive/2.2.3/js/responsive.bootstrap.min.js"></script>
        <script type="text/javascript" src="<?php echo asset('public/js/list-sort.js') ?>?v=1"></script>
        @endif

        <!-- Custom stylesheet - for your changes-->
        <link rel="stylesheet" href="<?php echo asset('public/css/custom-'.$general_setting->theme) ?>" type="text/css" id="custom-style">
        <style>
            :root {
                --beyond-primary: #0c1830;
                --beyond-primary-dark: #07111c;
                --beyond-accent: #e1b368;
                --beyond-bg: #f3f6fb;
                --beyond-card: #ffffff;
                --beyond-text: #1f2a44;
                --beyond-muted: #6f7b91;
            }

            body {
                background: var(--beyond-bg);
                color: var(--beyond-text);
            }

            .side-navbar {
                background: var(--beyond-primary);
                box-shadow: 2px 0 14px rgba(5, 28, 64, 0.25);
                position: fixed;
                top: 0 !important;
                left: 0;
                bottom: 0 !important;
                height: 100vh !important;
                max-height: 100vh !important;
                z-index: 1030;
            }

            .side-navbar-wrapper {
                display: flex;
                flex-direction: column;
                height: 100vh;
                max-height: 100vh;
                overflow: hidden !important;
            }

            .sidebar-brand-block {
                flex-shrink: 0;
                min-height: 63px;
                padding: 14px 16px;
                border-bottom: 1px solid rgba(255, 255, 255, 0.12);
                display: flex;
                align-items: center;
            }

            .sidebar-brand-header {
                display: flex;
                align-items: center;
                width: 100%;
                min-width: 0;
            }

            .sidebar-brand-text {
                flex: 1;
                min-width: 0;
                text-align: left;
            }

            .sidebar-brand-block img {
                width: 52px;
                height: 52px;
                object-fit: contain;
                margin-bottom: 8px;
            }

            .sidebar-brand-title,
            a.sidebar-brand-title {
                color: var(--beyond-accent) !important;
                font-size: 18px;
                font-weight: 800;
                line-height: 1.2;
                word-break: break-word;
            }

            a.sidebar-brand-title:hover {
                color: #fff !important;
            }

            .sidebar-brand-subtitle {
                margin-top: 4px;
                color: rgba(255, 255, 255, 0.82);
                font-size: 11px;
                font-weight: 700;
                letter-spacing: 0.14em;
                text-transform: uppercase;
            }

            .side-navbar .main-menu {
                flex: 1 1 auto;
                min-height: 0;
                overflow-x: hidden;
                overflow-y: auto;
                -webkit-overflow-scrolling: touch;
            }

            .sidebar-user-panel {
                flex-shrink: 0;
                background: #07111c;
                border-top: 1px solid rgba(255, 255, 255, 0.12);
                padding: 16px 14px;
            }

            .sidebar-user-meta {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-bottom: 12px;
            }

            .sidebar-user-avatar {
                width: 42px;
                height: 42px;
                border-radius: 50%;
                background: var(--beyond-accent);
                color: var(--beyond-primary-dark);
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 800;
                font-size: 18px;
                flex-shrink: 0;
            }

            .sidebar-user-name {
                color: #fff;
                font-size: 13px;
                font-weight: 700;
                line-height: 1.3;
            }

            .sidebar-user-role {
                display: inline-block;
                margin-top: 4px;
                padding: 2px 8px;
                border-radius: 999px;
                background: rgba(225, 179, 104, 0.18);
                color: #fff6df;
                font-size: 10px;
                font-weight: 700;
                text-transform: uppercase;
            }

            .sidebar-user-link {
                display: flex;
                align-items: center;
                gap: 10px;
                padding: 10px 8px;
                border-radius: 8px;
                color: #dce7ff;
                text-decoration: none !important;
                font-size: 14px;
                font-weight: 600;
            }

            .sidebar-user-link i {
                color: var(--beyond-accent) !important;
                width: 18px;
                text-align: center;
            }

            .sidebar-user-link:hover {
                background: rgba(255, 255, 255, 0.08);
                color: #fff;
            }

            .sidebar-user-link.logout-link,
            button.sidebar-user-link.logout-link {
                color: #fff;
                width: 100%;
                min-height: 48px;
                margin-top: 6px;
                background: #9b1c1c;
                border: 0;
                border-radius: 12px;
                cursor: pointer;
                text-align: left;
                font-family: inherit;
                justify-content: center;
            }

            .sidebar-user-link.logout-link i {
                color: #fff !important;
            }

            .account-dock {
                position: fixed;
                left: 10px;
                bottom: 10px;
                z-index: 1042;
            }
            .account-dock-btn {
                display: flex;
                align-items: center;
                gap: 8px;
                min-height: 48px;
                max-width: calc(100vw - 148px);
                padding: 6px 14px 6px 6px;
                border: 0;
                border-radius: 999px;
                background: #0c1830;
                color: #fff;
                box-shadow: 0 10px 28px rgba(12, 24, 48, 0.28);
                cursor: pointer;
            }
            .account-dock-avatar {
                width: 36px;
                height: 36px;
                border-radius: 50%;
                background: #e1b368;
                color: #0c1830;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-weight: 800;
                flex-shrink: 0;
            }
            .account-dock-name {
                font-weight: 700;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .account-dock-menu {
                position: absolute;
                left: 0;
                bottom: 56px;
                width: 230px;
                background: #fff;
                border: 1px solid #e3e9f4;
                border-radius: 16px;
                box-shadow: 0 16px 40px rgba(12, 24, 48, 0.2);
                padding: 8px;
            }
            .account-dock-menu a,
            .account-dock-menu button {
                display: flex;
                align-items: center;
                width: 100%;
                min-height: 44px;
                padding: 10px 12px;
                border: 0;
                border-radius: 10px;
                background: transparent;
                color: #0c1830;
                font-weight: 700;
                text-align: left;
                text-decoration: none;
            }
            .account-dock-menu a:hover,
            .account-dock-menu button:hover {
                background: #f3f6fb;
            }
            .account-dock-menu .is-logout,
            .account-dock-logout {
                color: #fff;
                background: #9b1c1c;
                border-radius: 999px;
                min-height: 48px;
                padding: 0 16px;
                font-weight: 700;
                border: 0;
                cursor: pointer;
            }
            .account-dock-row {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            @media (min-width: 1200px) {
                .account-dock { display: none; }
            }
            body.sidebar-open .account-dock { display: none; }
            @media (max-width: 1199.98px) {
                .account-dock { bottom: calc(10px + env(safe-area-inset-bottom)); }
                #content { padding-bottom: calc(84px + env(safe-area-inset-bottom)); }
            }

            .side-navbar .side-menu li a {
                color: #eef3ff;
                border-radius: 10px;
                margin: 4px 10px;
                padding: 13px 14px;
                font-size: 15px;
                font-weight: 600;
                line-height: 1.35;
            }

            .side-navbar .side-menu li a i,
            .side-navbar .side-menu li a [class*="dripicons-"],
            .side-navbar .side-menu li a [class*="fa-"],
            .side-navbar .side-menu li a i::before {
                color: var(--beyond-accent) !important;
                font-size: 18px;
                width: 22px;
                margin-right: 4px;
            }

            .side-navbar .side-menu > li > a:hover,
            .side-navbar .side-menu > li > a:focus {
                background: rgba(225, 179, 104, 0.18);
                color: #fff6df;
            }

            .side-navbar .side-menu > li > a.menu-parent-active,
            .side-navbar .side-menu > li > a[aria-expanded="true"],
            .side-navbar .side-menu > li.active > a {
                background: var(--beyond-accent) !important;
                color: var(--beyond-primary-dark) !important;
                font-weight: 700;
            }

            .side-navbar .side-menu > li > a.menu-parent-active i,
            .side-navbar .side-menu > li > a[aria-expanded="true"] i,
            .side-navbar .side-menu > li.active > a i,
            .side-navbar .side-menu > li > a.menu-parent-active [class*="dripicons-"],
            .side-navbar .side-menu > li > a.menu-parent-active [class*="fa-"] {
                color: var(--beyond-primary-dark) !important;
            }

            #side-main-menu ul.collapse,
            #side-main-menu ul.collapse.show,
            #side-main-menu ul.collapse.collapsing {
                display: none !important;
                height: 0 !important;
                max-height: 0 !important;
                overflow: hidden !important;
                visibility: hidden !important;
                opacity: 0 !important;
                pointer-events: none !important;
                padding: 0 !important;
                margin: 0 !important;
                border: 0 !important;
                background: transparent !important;
            }
            #side-main-menu ul#report > li > a {
                margin-left: 28px;
                font-size: 13px;
            }

            #side-main-menu ul#report .report-sub {
                display: none;
            }

            #side-main-menu ul#report > li.active > .report-sub {
                display: block;
            }

            .side-navbar .side-menu > li > a[data-toggle="collapse"]::after,
            .side-navbar .side-menu > li > a[data-toggle="collapse"]::before,
            .side-navbar .side-menu li a[data-toggle="collapse"]::after,
            .side-navbar .side-menu li a[data-toggle="collapse"]::before {
                display: none !important;
                content: none !important;
            }

            .side-navbar .side-menu > li > a > span:empty,
            .side-navbar .side-menu li a > span:empty {
                display: none !important;
            }

            .side-navbar .side-menu li a .fa-angle-down,
            .side-navbar .side-menu li a .fa-angle-left,
            .side-navbar .side-menu li a .fa-angle-right,
            .side-navbar .side-menu li a .fa-chevron-down,
            .side-navbar .side-menu li a .fa-chevron-left,
            .side-navbar .side-menu li a .fa-chevron-right,
            .side-navbar .side-menu li a .dripicons-chevron-down {
                display: none !important;
            }

            .beyond-module-tabs {
                display: none;
                background: #fff;
                border: 0;
                border-bottom: 1px solid #e3e9f4;
                border-radius: 0;
                padding: 0;
                margin-bottom: 18px;
                box-shadow: none;
            }

            .beyond-module-tabs.is-visible {
                display: block;
            }

            .beyond-module-tabs-row {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 16px;
            }

            .beyond-module-tabs-main { flex: 1; min-width: 0; }

            .momo-wallet-corner {
                flex: 0 0 auto;
                margin: 12px 16px 10px auto;
                padding: 8px 14px;
                border: 1px solid rgba(225, 179, 104, .45);
                border-radius: 12px;
                background: rgba(255, 255, 255, .06);
                color: #fff6df;
                text-align: right;
            }

            .momo-wallet-corner strong {
                display: block;
                font-size: 18px;
                font-weight: 700;
                line-height: 1.2;
                white-space: nowrap;
            }

            .beyond-module-tabs-label {
                font-size: 11px;
                font-weight: 700;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                color: var(--beyond-muted);
                padding: 14px 18px 0;
                margin-bottom: 0;
            }

            .beyond-module-tabs-nav,
            .beyond-module-tabs-sub {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
                overflow: visible;
                padding: 12px 10px 10px;
            }

            .beyond-module-tabs-sub {
                display: none;
                padding-top: 0;
                margin: 0 10px 10px 18px;
            }

            .beyond-module-tabs-sub.is-visible {
                display: flex;
            }

            .beyond-module-tabs-sub .beyond-module-tab {
                padding: 7px 12px;
                font-size: 12px;
                background: #f7f1e3;
                border: 1px solid #e1b368;
                color: #6b5420;
            }

            .beyond-module-tabs-sub .beyond-module-tab i {
                color: #8a7424 !important;
            }

            .beyond-module-tabs-sub .beyond-module-tab.is-active,
            .beyond-module-tabs-sub .beyond-module-tab.is-active i {
                background: #e1b368 !important;
                border-color: #e1b368 !important;
                color: #0c1830 !important;
            }

            .beyond-module-tab {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                padding: 10px 14px;
                border-radius: 10px;
                border: 2px solid #d7e0ef;
                background: #fff;
                color: #4b5870;
                font-size: 13px;
                font-weight: 700;
                text-decoration: none !important;
                transition: all 0.15s ease;
                white-space: nowrap;
                margin: 0;
                position: relative;
            }

            .beyond-attention-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 20px;
                height: 20px;
                padding: 0 5px;
                margin-left: 6px;
                border-radius: 999px;
                background: #0c1830;
                border: 2px solid #e1b368;
                color: #e1b368;
                font-size: 11px;
                font-weight: 800;
                line-height: 1;
            }
            .beyond-module-tab .beyond-attention-badge {
                position: absolute;
                top: -8px;
                right: -8px;
                left: auto;
                margin: 0;
                box-shadow: 0 2px 6px rgba(0,0,0,.2);
            }
            .beyond-module-tab .badge-count {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                min-width: 18px;
                height: 18px;
                padding: 0 5px;
                margin-left: 4px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 800;
                line-height: 1;
            }
            .beyond-module-tab.is-active .badge-count {
                background: rgba(255,255,255,.25);
                color: #fff;
            }
            .side-navbar .beyond-attention-badge {
                float: right;
                margin-top: 2px;
            }

            .beyond-module-tab i {
                font-size: 15px;
            }

            .beyond-module-tab:hover {
                transform: translateY(-1px);
                box-shadow: 0 4px 12px rgba(11, 63, 144, 0.12);
                text-decoration: none !important;
            }

            .beyond-module-tab.is-active {
                color: #fff !important;
                box-shadow: 0 6px 16px rgba(11, 63, 144, 0.18);
            }

            .beyond-module-tab.is-active i {
                color: #fff !important;
            }

            .beyond-module-tab.tone-blue { border-color: #0b3f90; color: #0b3f90; }
            .beyond-module-tab.tone-blue.is-active { background: #0b3f90 !important; border-color: #0b3f90 !important; }
            .beyond-module-tab.tone-blue i { color: #0b3f90 !important; }

            .beyond-module-tab.tone-gold { border-color: #c6ab47; color: #8a7424; }
            .beyond-module-tab.tone-gold.is-active { background: #c6ab47 !important; border-color: #c6ab47 !important; color: #10213d !important; }
            .beyond-module-tab.tone-gold i { color: #8a7424 !important; }
            .beyond-module-tab.tone-gold.is-active i { color: #10213d !important; }

            .beyond-module-tab.tone-purple { border-color: #7b61ff; color: #7b61ff; }
            .beyond-module-tab.tone-purple.is-active { background: #7b61ff !important; border-color: #7b61ff !important; }
            .beyond-module-tab.tone-purple i { color: #7b61ff !important; }

            .beyond-module-tab.tone-pink { border-color: #e91e8c; color: #e91e8c; }
            .beyond-module-tab.tone-pink.is-active { background: #e91e8c !important; border-color: #e91e8c !important; }
            .beyond-module-tab.tone-pink i { color: #e91e8c !important; }

            .beyond-module-tab.tone-green { border-color: #10b981; color: #10b981; }
            .beyond-module-tab.tone-green.is-active { background: #10b981 !important; border-color: #10b981 !important; }
            .beyond-module-tab.tone-green i { color: #10b981 !important; }

            .beyond-module-tab.tone-orange { border-color: #f59e0b; color: #c77708; }
            .beyond-module-tab.tone-orange.is-active { background: #f59e0b !important; border-color: #f59e0b !important; color: #10213d !important; }
            .beyond-module-tab.tone-orange i { color: #c77708 !important; }
            .beyond-module-tab.tone-orange.is-active i { color: #10213d !important; }

            .beyond-module-tab.tone-teal { border-color: #06b6d4; color: #0891b2; }
            .beyond-module-tab.tone-teal.is-active { background: #06b6d4 !important; border-color: #06b6d4 !important; }
            .beyond-module-tab.tone-teal i { color: #0891b2 !important; }

            .beyond-module-tab.tone-red { border-color: #ef4444; color: #ef4444; }
            .beyond-module-tab.tone-red.is-active { background: #ef4444 !important; border-color: #ef4444 !important; }
            .beyond-module-tab.tone-red i { color: #ef4444 !important; }

            .beyond-module-tabs {
                background: #0c1830;
                border-bottom-color: #C5A059;
            }
            .beyond-module-tabs-label {
                color: #C5A059;
            }
            .beyond-module-tab,
            .beyond-module-tab[class*="tone-"] {
                background: #fffaf3;
                border: 2px solid #C5A059;
                color: #3f2a12 !important;
            }
            .beyond-module-tab i,
            .beyond-module-tab[class*="tone-"] i {
                color: #8a6230 !important;
            }
            .beyond-module-tab:hover {
                background: #f6ead0;
                border-color: #8a6230;
                color: #1a1208 !important;
                box-shadow: none;
            }
            .beyond-module-tab:hover i {
                color: #1a1208 !important;
            }
            .beyond-module-tab.is-active,
            .beyond-module-tab[class*="tone-"].is-active {
                background: #C5A059 !important;
                border-color: #8a6230 !important;
                color: #1a1208 !important;
                box-shadow: 0 4px 12px rgba(63, 42, 18, 0.18);
            }
            .beyond-module-tab.is-active i,
            .beyond-module-tab[class*="tone-"].is-active i {
                color: #1a1208 !important;
            }
            #beyond-module-tabs .beyond-module-tab,
            #beyond-module-tabs .beyond-module-tab[class*="tone-"] {
                background: transparent;
                border-color: #C5A059;
                color: #fff6df !important;
            }
            #beyond-module-tabs .beyond-module-tab i,
            #beyond-module-tabs .beyond-module-tab[class*="tone-"] i {
                color: #C5A059 !important;
            }
            #beyond-module-tabs .beyond-module-tab:hover {
                background: rgba(197, 160, 89, 0.22);
                color: #fff !important;
            }
            #beyond-module-tabs .beyond-module-tab:hover i {
                color: #fff6df !important;
            }
            #beyond-module-tabs .beyond-module-tab.is-active,
            #beyond-module-tabs .beyond-module-tab[class*="tone-"].is-active {
                background: #C5A059 !important;
                border-color: #C5A059 !important;
                color: #1a1208 !important;
            }
            #beyond-module-tabs .beyond-module-tab.is-active i,
            #beyond-module-tabs .beyond-module-tab[class*="tone-"].is-active i {
                color: #1a1208 !important;
            }

            .header .navbar {
                background: var(--beyond-primary) !important;
                border-bottom: 1px solid rgba(255, 255, 255, 0.08);
                box-shadow: 0 2px 12px rgba(5, 28, 64, 0.18);
                min-height: 63px;
                padding-top: 0;
                padding-bottom: 0;
            }

            .header .navbar .container-fluid,
            .header .navbar-holder {
                min-height: 63px;
            }

            .header .navbar,
            .header .navbar a,
            .header .nav-menu .nav-item > a,
            .header #toggle-btn,
            .header .menu-btn {
                color: #ffffff !important;
            }

            .header #toggle-btn,
            .header .menu-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 40px;
                height: 40px;
                margin: 0;
                padding: 0;
                border: 1px solid rgba(255, 255, 255, 0.28);
                border-radius: 8px;
                background: rgba(255, 255, 255, 0.06);
                line-height: 1;
                text-decoration: none !important;
            }

            .header #toggle-btn:hover,
            .header .menu-btn:hover {
                background: rgba(255, 255, 255, 0.14) !important;
            }

            .header .brand-big {
                display: none;
            }

            .header .btn-pos {
                background: var(--beyond-accent) !important;
                border-color: var(--beyond-accent) !important;
                color: #10213d !important;
                border-radius: 8px;
            }

            .header .nav-menu > li.nav-item > a i,
            .header .nav-menu > li.nav-item > a i:before,
            .header .nav-menu > li.nav-item > a [class*="dripicons-"]:before {
                color: var(--beyond-accent) !important;
            }

            .header .nav-menu > li.nav-item > a:hover i,
            .header .nav-menu > li.nav-item > a:hover i:before {
                color: #fff !important;
            }

            .header .nav-menu > li.nav-item > a.btn-pos,
            .header .nav-menu > li.nav-item > a.btn-pos i,
            .header .nav-menu > li.nav-item > a.btn-pos i:before,
            .header .nav-menu > li.nav-item > a.btn-pos span {
                color: #10213d !important;
            }
            .header .btn-pos {
                display: inline-flex !important;
                align-items: center;
                justify-content: center;
                gap: 4px;
                min-height: 36px;
                padding: 0 10px !important;
            }

            .header .badge-danger {
                background: #dc3545 !important;
            }

            .header .right-sidebar {
                background: #fff;
            }

            .header .right-sidebar a {
                color: var(--beyond-primary) !important;
            }

            .btn-primary,
            .btn-pos,
            .btn-info {
                background: var(--beyond-primary) !important;
                border-color: var(--beyond-primary) !important;
            }

            .btn-primary:hover,
            .btn-primary:focus,
            .btn-pos:hover,
            .btn-pos:focus,
            .btn-info:hover,
            .btn-info:focus {
                background: var(--beyond-primary-dark) !important;
                border-color: var(--beyond-primary-dark) !important;
            }

            .btn-warning,
            .badge-warning {
                background: var(--beyond-accent) !important;
                border-color: var(--beyond-accent) !important;
                color: #10213d !important;
            }

            .badge-primary {
                background: var(--beyond-primary) !important;
            }

            .btn-link,
            a {
                color: var(--beyond-primary);
            }

            .card,
            .table,
            .modal-content {
                border-color: #e3e9f4;
            }

            .page-content,
            .content-inner {
                background: var(--beyond-bg);
            }

            .content-inner {
                display: flex;
                flex-direction: column;
                min-height: calc(100vh - 70px);
            }

            .content-inner > .page-content {
                flex: 1 1 auto;
                padding-bottom: 24px;
            }

            .main-footer {
                position: relative !important;
                z-index: 1;
                margin-top: auto;
                padding: 14px 0;
                background: #fff;
                border-top: 1px solid #e3e9f4;
            }

            .main-footer p {
                margin: 0;
                color: #5f6776;
                font-size: 13px;
            }

            .side-navbar .main-menu {
                overflow-y: auto !important;
                overflow-x: hidden;
                scrollbar-width: auto;
                scrollbar-color: var(--beyond-accent) rgba(255, 255, 255, 0.2);
            }

            .side-navbar .main-menu::-webkit-scrollbar {
                width: 10px;
            }

            .side-navbar .main-menu::-webkit-scrollbar-track {
                background: rgba(255, 255, 255, 0.14);
                border-radius: 10px;
            }

            .side-navbar .main-menu::-webkit-scrollbar-thumb {
                background: var(--beyond-accent);
                border-radius: 10px;
            }

            .mCSB_scrollTools {
                opacity: 1 !important;
            }

            .mCSB_scrollTools .mCSB_dragger .mCSB_dragger_bar {
                background-color: var(--beyond-accent) !important;
                width: 12px !important;
                border-radius: 10px !important;
            }

            .mCSB_scrollTools .mCSB_draggerRail {
                background-color: rgba(255, 255, 255, 0.2) !important;
            }

            nav.side-navbar .side-menu li a i,
            nav.side-navbar .side-menu li a span i,
            nav.side-navbar [class^="dripicons-"]:before,
            nav.side-navbar [class*=" dripicons-"]:before {
                color: var(--beyond-accent) !important;
            }

            .beyond-dashboard {
                padding: 4px 0 24px;
            }

            .beyond-dashboard-hero {
                display: flex;
                flex-wrap: wrap;
                align-items: flex-start;
                justify-content: space-between;
                gap: 16px;
                margin-bottom: 24px;
            }

            .beyond-dashboard-hero h1 {
                color: var(--beyond-primary);
                font-size: 32px;
                font-weight: 800;
                margin: 0 0 8px;
            }

            .beyond-dashboard-hero .welcome-line {
                color: var(--beyond-muted);
                font-size: 15px;
                margin: 0;
            }

            .beyond-role-badge {
                display: inline-block;
                margin-left: 8px;
                padding: 3px 10px;
                border-radius: 999px;
                background: rgba(11, 63, 144, 0.1);
                color: var(--beyond-primary);
                font-size: 12px;
                font-weight: 700;
                text-transform: lowercase;
            }

            .beyond-dashboard-actions {
                display: flex;
                align-items: center;
                gap: 10px;
            }

            .beyond-stat-grid {
                display: grid;
                grid-template-columns: repeat(4, minmax(0, 1fr));
                gap: 18px;
                margin-bottom: 24px;
            }

            @media (max-width: 1199px) {
                .beyond-stat-grid {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
            }

            @media (max-width: 575px) {
                .beyond-stat-grid {
                    grid-template-columns: 1fr;
                }
            }

            .beyond-stat-grid-ops {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }

            @media (max-width: 991px) {
                .beyond-stat-grid-ops {
                    grid-template-columns: 1fr;
                }
            }

            .beyond-stat-card .hint {
                margin-top: 6px;
                color: var(--beyond-muted);
                font-size: 12px;
                font-weight: 600;
                line-height: 1.35;
            }

            .beyond-stat-card {
                background: #fff;
                border: 1px solid #e3e9f4;
                border-radius: 14px;
                padding: 20px 18px;
                box-shadow: 0 8px 24px rgba(15, 35, 80, 0.05);
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                text-decoration: none !important;
                color: inherit;
                transition: transform .15s ease, box-shadow .15s ease, border-color .15s ease;
                cursor: pointer;
            }

            a.beyond-stat-card:hover {
                transform: translateY(-2px);
                box-shadow: 0 12px 28px rgba(15, 35, 80, 0.1);
                border-color: #c6d4ef;
                text-decoration: none !important;
                color: inherit;
            }

            .beyond-stat-card .label {
                color: var(--beyond-muted);
                font-size: 13px;
                font-weight: 600;
                margin-bottom: 6px;
            }

            .beyond-stat-card .value {
                color: var(--beyond-text);
                font-size: 28px;
                font-weight: 800;
                line-height: 1.1;
            }

            .beyond-chart-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 16px;
                margin: 0 0 24px;
            }
            @media (max-width: 991px) {
                .beyond-chart-grid { grid-template-columns: 1fr; }
            }
            .beyond-chart-grid.beyond-ops-charts {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
            @media (max-width: 1199px) {
                .beyond-chart-grid.beyond-ops-charts { grid-template-columns: 1fr; }
            }
            .beyond-chart-panel {
                background: #fff;
                border: 1px solid #e3e9f4;
                border-radius: 14px;
                box-shadow: 0 8px 24px rgba(15, 35, 80, 0.05);
                padding: 18px 20px 16px;
            }
            .beyond-chart-panel h5 {
                margin: 0 0 12px;
                color: var(--beyond-primary);
                font-size: 16px;
                font-weight: 800;
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .beyond-chart-panel h5 i { font-size: 18px; }
            .beyond-chart-canvas-wrap {
                height: 260px;
                position: relative;
            }
            .beyond-chart-canvas-wrap.is-sm {
                height: 200px;
            }
            .beyond-chart-legend {
                display: flex;
                flex-wrap: wrap;
                gap: 10px 14px;
                margin-top: 10px;
                font-size: 12px;
                color: #64748b;
                font-weight: 600;
            }
            .beyond-chart-legend span {
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }
            .beyond-chart-legend i {
                width: 10px;
                height: 10px;
                border-radius: 3px;
                display: inline-block;
            }

            .beyond-stat-icon {
                width: 48px;
                height: 48px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                flex-shrink: 0;
            }

            .beyond-stat-icon.blue { background: rgba(11, 63, 144, 0.12); color: var(--beyond-primary); }
            .beyond-stat-icon.green { background: rgba(0, 198, 137, 0.12); color: #00a86b; }
            .beyond-stat-icon.gold { background: rgba(198, 171, 71, 0.18); color: #9a7b1a; }
            .beyond-stat-icon.purple { background: rgba(115, 54, 134, 0.12); color: #733686; }
            .beyond-stat-icon.orange { background: rgba(245, 158, 11, 0.16); color: #b45309; }
            .beyond-stat-icon.teal { background: rgba(13, 148, 136, 0.14); color: #0d9488; }
            .beyond-stat-icon.rose { background: rgba(225, 29, 72, 0.12); color: #be123c; }

            .beyond-section-head {
                display: flex;
                align-items: flex-end;
                justify-content: space-between;
                gap: 12px;
                margin: 4px 0 14px;
            }
            .beyond-section-head h3 {
                margin: 0 0 4px;
                color: var(--beyond-primary);
                font-size: 18px;
                font-weight: 800;
            }
            .beyond-section-head p {
                margin: 0;
                color: var(--beyond-muted);
                font-size: 13px;
            }

            .beyond-ops-feeds {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 16px;
                margin-bottom: 24px;
            }
            @media (max-width: 1199px) {
                .beyond-ops-feeds { grid-template-columns: 1fr; }
            }
            .beyond-feed-panel { margin-bottom: 0; }
            .beyond-feed-header {
                display: flex;
                align-items: flex-start;
                justify-content: space-between;
                gap: 12px;
            }
            .beyond-feed-link {
                font-size: 12px;
                font-weight: 700;
                color: var(--beyond-primary);
                white-space: nowrap;
                padding-top: 4px;
            }
            .beyond-feed-list {
                padding: 0 8px 12px;
            }
            .beyond-feed-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 12px 12px;
                border-bottom: 1px solid #eef2f8;
                text-decoration: none !important;
                color: inherit;
            }
            .beyond-feed-row:last-child { border-bottom: 0; }
            .beyond-feed-row:hover {
                background: #f8fafc;
                border-radius: 10px;
            }
            .beyond-feed-row > div {
                min-width: 0;
                flex: 1;
            }
            .beyond-feed-row strong {
                display: block;
                color: var(--beyond-text);
                font-size: 13px;
                font-weight: 700;
                line-height: 1.3;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .beyond-feed-row > div span {
                color: var(--beyond-muted);
                font-size: 12px;
            }
            .beyond-feed-row .beyond-status-badge {
                flex-shrink: 0;
            }
            .beyond-feed-empty {
                padding: 18px 20px 22px;
                color: var(--beyond-muted);
                font-size: 13px;
            }

            .beyond-panel {
                background: #fff;
                border: 1px solid #e3e9f4;
                border-radius: 14px;
                box-shadow: 0 8px 24px rgba(15, 35, 80, 0.05);
                margin-bottom: 24px;
            }

            .beyond-panel-header {
                padding: 18px 20px 0;
            }

            .beyond-panel-header h4 {
                margin: 0 0 4px;
                color: var(--beyond-primary);
                font-size: 18px;
                font-weight: 800;
            }

            .beyond-panel-header p {
                margin: 0 0 16px;
                color: var(--beyond-muted);
                font-size: 13px;
            }

            .beyond-quick-grid {
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 16px;
                padding: 0 20px 20px;
            }

            .beyond-quick-card {
                display: flex;
                align-items: flex-start;
                gap: 14px;
                padding: 18px;
                border: 1px solid #e8edf5;
                border-radius: 12px;
                text-decoration: none !important;
                transition: all 0.15s ease;
                background: #fafbfd;
            }

            .beyond-quick-card:hover {
                border-color: var(--beyond-primary);
                box-shadow: 0 8px 20px rgba(11, 63, 144, 0.08);
                transform: translateY(-1px);
            }

            .beyond-quick-card .icon-wrap {
                width: 44px;
                height: 44px;
                border-radius: 12px;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                flex-shrink: 0;
            }

            .beyond-quick-card h5 {
                margin: 0 0 4px;
                color: var(--beyond-text);
                font-size: 15px;
                font-weight: 700;
            }

            .beyond-quick-card p {
                margin: 0;
                color: var(--beyond-muted);
                font-size: 12px;
                line-height: 1.45;
            }

            .beyond-status-list {
                padding: 0 20px 20px;
            }

            .beyond-status-item {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 14px 0;
                border-bottom: 1px solid #eef2f8;
            }

            .beyond-status-item:last-child {
                border-bottom: 0;
            }

            .beyond-status-item strong {
                display: block;
                color: var(--beyond-text);
                font-size: 14px;
            }

            .beyond-status-item span {
                color: var(--beyond-muted);
                font-size: 12px;
            }

            .beyond-status-badge {
                padding: 4px 10px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 700;
                white-space: nowrap;
            }

            .beyond-status-badge.ok {
                background: rgba(0, 198, 137, 0.14);
                color: #008f5d;
            }

            .beyond-status-badge.info {
                background: rgba(11, 63, 144, 0.12);
                color: var(--beyond-primary);
            }

            .beyond-status-badge.warn {
                background: rgba(245, 158, 11, 0.16);
                color: #b45309;
            }

            .beyond-profile-cta {
                margin: 0 20px 20px;
                padding: 16px;
                border-radius: 12px;
                background: linear-gradient(135deg, #f7f9fd, #eef3fb);
                border: 1px solid #e3e9f4;
            }

            .beyond-profile-cta p {
                margin: 0 0 12px;
                color: var(--beyond-muted);
                font-size: 13px;
            }

            .beyond-analytics-section {
                margin-top: 8px;
            }

            .beyond-analytics-section > .card,
            .beyond-analytics-section .dashboard-counts .wrapper.count-title {
                border-radius: 14px;
            }

            .filter-toggle .btn-secondary {
                border-radius: 8px;
                font-weight: 600;
            }

            .filter-toggle .btn-secondary.active {
                background: var(--beyond-primary) !important;
                border-color: var(--beyond-primary) !important;
                color: #fff !important;
            }

            .sidebar-backdrop {
                display: none;
            }
            .sidebar-close-btn {
                display: none;
            }

            /* Off-canvas sidebar + full-width content on phones/tablets */
            @media (max-width: 1199.98px) {
                html, body {
                    overflow-x: hidden;
                    max-width: 100%;
                }
                body.sidebar-open {
                    overflow: hidden;
                }
                .page {
                    margin-left: 0 !important;
                    width: 100% !important;
                    max-width: 100%;
                    padding-bottom: 76px;
                }
                header.header {
                    position: sticky;
                    top: 0;
                    z-index: 1040;
                    width: 100%;
                    margin-left: 0;
                }
                nav.side-navbar,
                nav.side-navbar.shrink {
                    top: 63px !important;
                    height: calc(100vh - 63px) !important;
                    height: calc(100dvh - 63px) !important;
                    max-height: calc(100vh - 63px) !important;
                    max-height: calc(100dvh - 63px) !important;
                    width: min(280px, 86vw) !important;
                    max-width: 280px !important;
                    left: 0 !important;
                    transform: translateX(-110%);
                    opacity: 1 !important;
                    visibility: hidden;
                    pointer-events: none;
                    overflow: hidden;
                    transition: transform 0.22s ease, visibility 0.22s;
                    z-index: 1035;
                }
                nav.side-navbar.is-open {
                    transform: translateX(0);
                    visibility: visible;
                    pointer-events: auto;
                }
                nav.side-navbar .side-navbar-wrapper {
                    height: 100% !important;
                    max-height: 100% !important;
                }
                .sidebar-user-panel {
                    padding-bottom: calc(10px + env(safe-area-inset-bottom));
                }
                .sidebar-backdrop {
                    display: none;
                    position: fixed;
                    top: 63px;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background: rgba(4, 20, 48, 0.52);
                    z-index: 1032;
                }
                .sidebar-backdrop.is-visible {
                    display: block;
                }
                .sidebar-close-btn {
                    display: inline-flex;
                    align-items: center;
                    justify-content: center;
                    width: 36px;
                    height: 36px;
                    margin-left: auto;
                    border: 1px solid rgba(255, 255, 255, 0.28);
                    border-radius: 8px;
                    background: rgba(255, 255, 255, 0.08);
                    color: #fff;
                    font-size: 22px;
                    line-height: 1;
                    cursor: pointer;
                    flex-shrink: 0;
                }
                .header #toggle-btn,
                .header .menu-btn {
                    position: relative;
                    z-index: 1041;
                }
                .header .nav-menu {
                    flex-wrap: nowrap;
                    overflow-x: auto;
                    -webkit-overflow-scrolling: touch;
                    max-width: calc(100vw - 64px);
                    margin: 0;
                }
                .header .nav-menu .nav-item {
                    flex-shrink: 0;
                }
                .header .btn-pos span {
                    display: inline !important;
                    font-weight: 800;
                    font-size: 13px;
                }
                .content-inner > .page-content,
                .page .container-fluid {
                    padding-left: 12px;
                    padding-right: 12px;
                }
                .beyond-dashboard-hero h1 {
                    font-size: 24px;
                }
                .beyond-stat-card .value {
                    font-size: 22px;
                }
                .beyond-module-tabs-nav,
                .qt-nav {
                    flex-wrap: wrap;
                    overflow: visible;
                }
                .table-responsive,
                div.dataTables_wrapper {
                    width: 100%;
                    overflow-x: auto;
                    -webkit-overflow-scrolling: touch;
                }
            }

            @media (max-width: 767.98px) {
                .beyond-dashboard-hero {
                    gap: 10px;
                    margin-bottom: 16px;
                }
                .beyond-dashboard-hero h1 {
                    font-size: 20px;
                }
                .beyond-dashboard-actions {
                    width: 100%;
                    flex-wrap: wrap;
                }
                .beyond-stat-card {
                    padding: 14px 12px;
                }
                nav.navbar a {
                    padding: 0 6px;
                    line-height: 48px;
                }
                .header .navbar,
                .header .navbar .container-fluid,
                .header .navbar-holder {
                    min-height: 56px;
                }
                nav.side-navbar,
                nav.side-navbar.shrink {
                    top: 56px !important;
                    height: calc(100vh - 56px) !important;
                    height: calc(100dvh - 56px) !important;
                    max-height: calc(100vh - 56px) !important;
                    max-height: calc(100dvh - 56px) !important;
                }
                .sidebar-backdrop {
                    top: 56px;
                }
                .card-body,
                .card-header {
                    padding-left: 12px;
                    padding-right: 12px;
                }
                .btn-group,
                .dropdown-menu {
                    max-width: calc(100vw - 24px);
                }
                section {
                    padding-top: 12px;
                }
                .side-menu > li > a,
                .side-menu .collapse li a {
                    min-height: 44px;
                    display: flex;
                    align-items: center;
                }
                .form-control, .btn, select.form-control {
                    min-height: 44px;
                    font-size: 16px;
                }
                .btn-sm { min-height: 40px; font-size: 14px; }
                .modal-dialog {
                    width: auto;
                    margin: 12px;
                    max-width: calc(100vw - 24px);
                }
                .pull-right {
                    float: none !important;
                    display: flex;
                    flex-wrap: wrap;
                    gap: 8px;
                }
                .pull-right .btn { flex: 1 1 calc(50% - 8px); }
                .dataTables_wrapper .dataTables_length,
                .dataTables_wrapper .dataTables_filter {
                    float: none;
                    text-align: left;
                }
                .dataTables_wrapper .dataTables_filter input {
                    width: 100%;
                    margin-left: 0;
                    min-height: 44px;
                }
            }

            @media (min-width: 1200px) {
                .sidebar-backdrop,
                .sidebar-close-btn {
                    display: none !important;
                }
                nav.side-navbar {
                    transform: none;
                    visibility: visible;
                    pointer-events: auto;
                }
            }

            body.app-focus-mode nav.side-navbar,
            body.app-focus-mode .sidebar-backdrop {
                display: none !important;
            }
            body.app-focus-mode .page {
                margin-left: 0 !important;
                width: 100% !important;
            }

            .bootstrap-select.form-control,
            .bootstrap-select {
                height: auto !important;
                min-height: 0 !important;
                padding: 0 !important;
                border: 0 !important;
                background: transparent !important;
                box-shadow: none !important;
            }
        </style>
      </head>

      <body onload="myFunction()">
        <div id="loader" style="display:none"></div>
          <!-- Side Navbar -->
          <nav class="side-navbar">
            <div class="side-navbar-wrapper">
              @php
                  $brandTitle = $general_setting->site_title ?? config('app.name', 'Application');
                  $cloudTenant = app(\App\Services\Cloud\CloudTenantContext::class)->tenant();
                  if ($cloudTenant && $cloudTenant->type === \App\Cloud\CloudTenantType::CUSTOMER) {
                      $brandTitle = $cloudTenant->system_name ?: $cloudTenant->name;
                  }
                  $userInitial = strtoupper(substr(Auth::user()->name, 0, 1));
              @endphp
              <div class="sidebar-brand-block">
                  <div class="sidebar-brand-header">
                      <div class="sidebar-brand-text">
                          <a href="{{ url('/admin') }}" class="sidebar-brand-title" style="text-decoration:none; display:block;">{{ $brandTitle }}</a>
                      </div>
                      <button type="button" class="sidebar-close-btn" id="sidebar-close-btn" aria-label="Close menu">&times;</button>
                  </div>
              </div>
                @include('layout.partials.menu_search')
                <div class="main-menu">
                    <ul id="side-main-menu" class="side-menu list-unstyled">
                        @php
                            $role = \Spatie\Permission\Models\Role::find(Auth::user()->role_id);
                            if (! $role) {
                                $role = (object) ['id' => Auth::user()->role_id, 'name' => '', 'permissions' => collect()];
                            }
                            if (!isset($all_permission) || !is_array($all_permission)) {
                                $all_permission = [];
                            }
                            if ($role && isset($role->permissions)) {
                                foreach ($role->permissions as $permission) {
                                    $all_permission[] = $permission->name;
                                }
                            }
                            $all_permission = array_values(array_unique($all_permission));
                            $skyCan = function ($name) use ($all_permission) {
                                return in_array($name, $all_permission, true);
                            };
                            $skyAny = function ($names) use ($skyCan) {
                                foreach ($names as $name) {
                                    if ($skyCan($name)) {
                                        return true;
                                    }
                                }
                                return false;
                            };
                        @endphp
                        @if((!Auth::user()->isAssetStaff()) && ($skyCan('dashboard') || Auth::user()->hasFullAdminAccess()))
                            <li id="sidebar-dashboard"><a href="{{ \App\Support\InternCompliance::dashboardUrl(Auth::user()) }}" data-nav-key="dashboard"> <i class="dripicons-meter"></i><span>{{ __('file.dashboard') }}</span></a></li>
                        @endif
                        @if(Auth::user()->hasFullAdminAccess() || (int) Auth::user()->role_id === 2 || $skyCan('site-content') || $skyCan('gallery') || $skyCan('menu-photos') || $skyCan('guest-reviews') || $skyCan('leaders'))
                            @if(Auth::user()->hasFullAdminAccess() || (int) Auth::user()->role_id === 2 || $skyCan('site-content'))
                            <li><a href="{{ url('/admin/site-content') }}" data-nav-key="site-content"> <i class="dripicons-web"></i><span>Site Content</span></a></li>
                            @endif
                            @if(Auth::user()->hasFullAdminAccess() || (int) Auth::user()->role_id === 2 || $skyCan('gallery'))
                            <li><a href="{{ url('/admin/gallery') }}" data-nav-key="gallery"> <i class="dripicons-photo-group"></i><span>Gallery</span></a></li>
                            @endif
                            @if(Auth::user()->hasFullAdminAccess() || (int) Auth::user()->role_id === 2 || $skyCan('menu-photos'))
                            <li><a href="{{ url('/admin/menu') }}" data-nav-key="menu-photos"> <i class="dripicons-menu"></i><span>Menu</span></a></li>
                            @endif
                            @if(Auth::user()->hasFullAdminAccess() || (int) Auth::user()->role_id === 2 || $skyCan('guest-reviews'))
                            <li><a href="{{ url('/admin/guest-reviews') }}" data-nav-key="guest-reviews"> <i class="dripicons-message"></i><span>Guest Reviews</span></a></li>
                            @endif
                            {{-- Membership disabled for now --}}
                            {{-- <li><a href="{{ url('/admin/membership') }}" data-nav-key="membership"> <i class="dripicons-card"></i><span>Membership</span></a></li> --}}
                            @if(Auth::user()->hasFullAdminAccess() || (int) Auth::user()->role_id === 2 || $skyCan('leaders'))
                            <li><a href="{{ url('/admin/leaders') }}" data-nav-key="leaders"> <i class="dripicons-user-group"></i><span>About Us Leaders</span></a></li>
                            @endif
                        @endif
                        @php
                            $canCothDesk = Auth::user()->hasFullAdminAccess() || in_array((int) Auth::user()->role_id, [2, 4], true) || $skyCan('coth-reservations');
                            if (! $canCothDesk) {
                                try {
                                    $canCothDesk = Auth::user()->hasPermissionTo('coth-reservations');
                                } catch (\Throwable $e) {
                                    $canCothDesk = false;
                                }
                            }
                        @endphp
                        @if($canCothDesk)
                            <li id="coth-reservations-menu"><a href="{{ route('coth.admin', ['tab' => 'tables']) }}" data-nav-key="coth"> <i class="dripicons-calendar"></i><span>COTH Reservations</span></a></li>
                        @endif
                        @if($skyCan('help') || Auth::user()->hasFullAdminAccess())
                        <li><a href="{{ route('admin.help') }}" data-nav-key="help"> <i class="dripicons-question"></i><span>Help</span></a></li>
                        @endif
                        <?php
                        $category_permission_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'category'],
                                ['role_id', $role->id] ])->first();
                        $index_permission = DB::table('permissions')->where('name', 'products-index')->first();
                        $index_permission_active = $index_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $index_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;

                        $print_barcode = DB::table('permissions')->where('name', 'print_barcode')->first();
                        $print_barcode_active = $print_barcode ? DB::table('role_has_permissions')->where([
                            ['permission_id', $print_barcode->id],
                            ['role_id', $role->id]
                        ])->first() : null;

                        $stock_count = DB::table('permissions')->where('name', 'stock_count')->first();
                        $stock_count_active = $stock_count ? DB::table('role_has_permissions')->where([
                            ['permission_id', $stock_count->id],
                            ['role_id', $role->id]
                        ])->first() : null;

                        $adjustment = DB::table('permissions')->where('name', 'adjustment')->first();
                        $adjustment_active = $adjustment ? DB::table('role_has_permissions')->where([
                            ['permission_id', $adjustment->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        ?>
                        @if($category_permission_active || $index_permission_active || $print_barcode_active || $stock_count_active || $adjustment_active || (Auth::check() && (int) Auth::user()->role_id === 9))
                            <li class="has-product-nav">
                                <a href="{{ ($index_permission_active || (Auth::check() && (int) Auth::user()->role_id === 9)) ? route('products.index') : '#product' }}" data-nav-key="product"> <i class="dripicons-list"></i><span>{{__('file.product')}}</span></a>
                                <a href="#product" class="product-submenu-toggle" data-toggle="collapse" aria-expanded="false" aria-label="Open product menu"><i class="dripicons-chevron-down"></i></a>
                                <ul id="product" class="collapse list-unstyled ">
                                    @if($index_permission_active || (Auth::check() && (int) Auth::user()->role_id === 9))
                                        <li id="product-list-menu"><a href="{{route('products.index')}}">{{__('file.product_list')}}</a></li>
                                            <?php
                                            $add_permission = DB::table('permissions')->where('name', 'products-add')->first();
                                            $add_permission_active = $add_permission ? DB::table('role_has_permissions')->where([
                                                ['permission_id', $add_permission->id],
                                                ['role_id', $role->id]
                                            ])->first() : null;
                                            ?>
                                        @if($add_permission_active)
                                            <li id="product-create-menu"><a href="{{route('products.create')}}">{{__('file.add_product')}}</a></li>
                                        @endif
                                    @endif
                                    @if($category_permission_active)
                                        <li id="category-menu"><a href="{{route('category.index')}}">{{__('file.category')}}</a></li>
                                    @endif
                                    @if($print_barcode_active)
                                        <li id="printBarcode-menu"><a href="{{route('product.printBarcode')}}">{{__('file.print_barcode')}}</a></li>
                                    @endif
                                    @if($adjustment_active)
                                        <li id="adjustment-list-menu"><a href="{{route('qty_adjustment.index')}}">{{trans('file.Adjustment List')}}</a></li>
                                        <li id="adjustment-create-menu"><a href="{{route('qty_adjustment.create')}}">{{trans('file.Add Adjustment')}}</a></li>
                                    @endif
                                    @if($stock_count_active)
                                        <li id="stock-count-menu"><a href="{{route('stock-count.index')}}">{{trans('file.Stock Count')}}</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        <?php
                        $index_permission = DB::table('permissions')->where('name', 'purchases-index')->first();
                        $index_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $index_permission->id],
                            ['role_id', $role->id]
                        ])->first();
                        ?>
                        @if($index_permission_active || $skyCan('purchases-add') || $skyCan('purchases-import'))
                            <li><a href="#purchase" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-card"></i><span>{{trans('file.Purchase')}}</span></a>
                                <ul id="purchase" class="collapse list-unstyled ">
                                    <li id="purchase-list-menu"><a href="{{route('purchases.index')}}">{{trans('file.Purchase List')}}</a></li>
                                        <?php
                                        $add_permission = DB::table('permissions')->where('name', 'purchases-add')->first();
                                        $add_permission_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $add_permission->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($add_permission_active)
                                        <li id="purchase-create-menu"><a href="{{route('purchases.create')}}">{{trans('file.Add Purchase')}}</a></li>
                                    @endif
                                    @if($skyCan('purchases-import'))
                                        <li id="purchase-import-menu"><a href="{{url('purchases/purchase_by_csv')}}">{{trans('file.Import Purchase By CSV')}}</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        <?php
                        $sale_index_permission = DB::table('permissions')->where('name', 'sales-index')->first();
                        $sale_index_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $sale_index_permission->id],
                            ['role_id', $role->id]
                        ])->first();

                        $gift_card_permission = DB::table('permissions')->where('name', 'gift_card')->first();
                        $gift_card_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $gift_card_permission->id],
                            ['role_id', $role->id]
                        ])->first();

                        $coupon_permission = DB::table('permissions')->where('name', 'coupon')->first();
                        $coupon_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $coupon_permission->id],
                            ['role_id', $role->id]
                        ])->first();

                        $delivery_permission_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'delivery'],
                                ['role_id', $role->id] ])->first();

                        $sale_add_permission = DB::table('permissions')->where('name', 'sales-add')->first();
                        $sale_add_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $sale_add_permission->id],
                            ['role_id', $role->id]
                        ])->first();
                        ?>
                        @php
                            $sale_pos_permission = DB::table('permissions')->where('name', 'sales-pos')->first();
                            $sale_pos_permission_active = $sale_pos_permission ? DB::table('role_has_permissions')->where([
                                ['permission_id', $sale_pos_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                            $sale_import_permission = DB::table('permissions')->where('name', 'sales-import')->first();
                            $sale_import_permission_active = $sale_import_permission ? DB::table('role_has_permissions')->where([
                                ['permission_id', $sale_import_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @if(auth()->check() && strcasecmp((string) auth()->user()->roleName(), 'Waiter') === 0 && $sale_pos_permission_active)
                            <li id="sale-pos-menu"><a href="{{ route('sale.pos') }}" data-nav-key="sale"><i class="dripicons-shopping-bag"></i><span>POS</span></a></li>
                        @elseif($sale_index_permission_active || $sale_pos_permission_active || $sale_add_permission_active || $sale_import_permission_active || $gift_card_permission_active || $coupon_permission_active || $skyCan('delivery-list') || $skyCan('delivery-pending') || $skyCan('delivery-signed'))
                            <li><a href="#sale" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-cart"></i><span>{{trans('file.Sale')}}</span></a>
                                <ul id="sale" class="collapse list-unstyled ">
                                    @if($sale_index_permission_active)
                                        <li id="sale-list-menu"><a href="{{route('sales.index')}}">{{trans('file.Sale List')}}</a></li>
                                    @endif
                                    @if($sale_pos_permission_active)
                                        <li><a href="{{route('sale.pos')}}">POS</a></li>
                                    @endif
                                    @if($sale_add_permission_active)
                                        <li id="sale-create-menu"><a href="{{route('sales.create')}}">{{trans('file.Add Sale')}}</a></li>
                                    @endif
                                    @if($sale_import_permission_active)
                                        <li id="sale-import-menu"><a href="{{url('sales/sale_by_csv')}}">{{trans('file.Import Sale By CSV')}}</a></li>
                                    @endif

                                    @if($gift_card_permission_active)
                                        <li id="gift-card-menu"><a href="{{route('gift_cards.index')}}">{{trans('file.Gift Card List')}}</a> </li>
                                    @endif
                                    @if($coupon_permission_active)
                                        <li id="coupon-menu"><a href="{{route('coupons.index')}}">{{trans('file.Coupon List')}}</a> </li>
                                    @endif
                                    @if($skyCan('delivery-list'))
                                        <li id="delivery-menu"><a href="{{route('delivery.index')}}">{{trans('file.Delivery List')}}</a></li>
                                    @endif
                                    @if($skyCan('delivery-pending'))
                                        <li id="delivery-pending-menu"><a href="{{route('delivery.index', ['filter' => 'pending'])}}">Delivery Sign.. Pending</a></li>
                                    @endif
                                    @if($skyCan('delivery-signed'))
                                        <li id="delivery-signed-menu"><a href="{{route('delivery.index', ['filter' => 'signed'])}}">Signed Delivery</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        @php
                            $restaurantMenu = false;
                            try {
                                $restaurantMenu = \App\Services\Restaurant\RestaurantAccess::canSeeOrders(auth()->user())
                                    || \App\Services\Restaurant\RestaurantAccess::can(auth()->user(), 'sales-add');
                            } catch (\Throwable $e) {
                                $restaurantMenu = false;
                            }
                        @endphp
                        @if($restaurantMenu && !(auth()->check() && strcasecmp((string) auth()->user()->roleName(), 'Waiter') === 0))
                            <li><a href="#restaurant-orders" data-nav-key="orders" aria-expanded="false" data-toggle="collapse"><i class="fa fa-cutlery"></i><span>Orders</span></a>
                                <ul id="restaurant-orders" class="collapse list-unstyled">
                                    @php
                                        $orderLanes = \App\Services\Restaurant\RestaurantAccess::lanes();
                                        $orderTabs = \App\Services\Restaurant\RestaurantAccess::statuses();
                                        $orderCounts = \App\Services\Restaurant\RestaurantAccess::queueCounts();
                                        $onOrders = request()->routeIs('restaurant.orders');
                                        $openLane = $onOrders ? request()->query('lane', 'restaurant') : request()->query('lane', '');
                                    @endphp
                                    @foreach($orderLanes as $laneKey => $laneLabel)
                                        @if(\App\Services\Restaurant\RestaurantAccess::seeLane(auth()->user(), $laneKey))
                                            @php
                                                $laneTab = \App\Services\Restaurant\RestaurantAccess::seeStatus(auth()->user(), 'awaiting') ? 'awaiting' : 'ready';
                                                $laneTotal = (int) ($orderCounts[$laneKey][$laneTab] ?? 0);
                                            @endphp
                                            <li id="order-lane-{{ $laneKey }}">
                                                <a href="{{ route('restaurant.orders', ['lane' => $laneKey, 'tab' => $laneTab]) }}">{{ $laneLabel }}@if($laneTotal)<span class="badge">{{ $laneTotal }}</span>@endif</a>
                                                @if($onOrders && $openLane === $laneKey)
                                                    <ul>
                                                        @foreach($orderTabs as $tabKey => $tabLabel)
                                                            @if(\App\Services\Restaurant\RestaurantAccess::seeStatus(auth()->user(), $tabKey))
                                                                @php $tabCount = (int) ($orderCounts[$laneKey][$tabKey] ?? 0); @endphp
                                                                <li><a href="{{ route('restaurant.orders', ['lane' => $laneKey, 'tab' => $tabKey]) }}">{{ $tabLabel }}@if($tabCount)<span class="badge">{{ $tabCount }}</span>@endif</a></li>
                                                            @endif
                                                        @endforeach
                                                        @if(\App\Services\Restaurant\RestaurantAccess::can(auth()->user(), 'order-logs') && ! \App\Services\Restaurant\RestaurantAccess::hidesOrderLog(auth()->user()))
                                                            <li><a href="{{ route('restaurant.logs', ['lane' => $laneKey]) }}">Log</a></li>
                                                        @endif
                                                    </ul>
                                                @endif
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            </li>
                        @endif
                        @if(\App\Support\TableBoard::canView(auth()->user()))
                            <li id="tables-menu"><a href="{{ route('tables.index') }}" data-nav-key="tables"><i class="fa fa-th-large"></i><span>Tables</span></a></li>
                        @endif
                        @if(\App\Services\Restaurant\RestaurantAccess::installed() && \App\Services\Restaurant\RestaurantAccess::canReadyDesk(auth()->user()))
                            @php
                                $readyDeliveryCount = 0;
                                try {
                                    $readyDeliveryCount = \App\RestaurantOrderItem::where('status', 'ready')->count();
                                } catch (\Throwable $e) {
                                    $readyDeliveryCount = 0;
                                }
                            @endphp
                            <li id="ready-delivery-menu"><a href="{{ route('restaurant.ready') }}" data-nav-key="ready-delivery"><i class="fa fa-check"></i><span>Ready for Delivery</span>@if($readyDeliveryCount)<span class="badge">{{ $readyDeliveryCount }}</span>@endif</a></li>
                        @endif
                        <?php
                        $index_permission_booking = DB::table('permissions')->where('name', 'booking_module')->first();
                        $index_permission_booking_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $index_permission_booking->id],
                            ['role_id', $role->id]
                        ])->first();
                        ?>
                        @if($index_permission_booking_active || $skyAny(['booking_create', 'booking-list', 'booking-request', 'booking-products', 'booking-reminder', 'booking_awaiting_signature', 'booking_pending_review', 'booking_signed_contracts', 'booking_report']))
                            <?php
                                $booking_list_count = \App\Booking::query()->count();
                                $booking_request_count = \App\Booking::where('is_frontend', 1)->where('booking_status', 2)->count();
                                $booking_awaiting_count = \App\BookingContract::where('review_status', \App\BookingContract::STATUS_PENDING_CLIENT)->count();
                                $booking_pending_review_count = \App\BookingContract::where('review_status', \App\BookingContract::STATUS_PENDING_REVIEW)->count();
                                $booking_reminder_count = 0;
                                try {
                                    if (\Illuminate\Support\Facades\Schema::hasTable('booking_reminders')) {
                                        $booking_reminder_count = \App\BookingReminder::whereDate('remind_at', '>=', now()->toDateString())
                                            ->whereDate('remind_at', '<=', now()->addDays(3)->toDateString())
                                            ->count();
                                    }
                                } catch (\Throwable $e) {
                                    $booking_reminder_count = 0;
                                }
                            ?>
                            <li><a href="#booking" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-exchange"></i><span>{{trans('file.Booking Module')}}</span></a>
                                <ul id="booking" class="collapse list-unstyled ">
                                        <?php
                                        $create_permission_booking = DB::table('permissions')->where('name', 'booking_create')->first();
                                        $create_permission_booking_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $create_permission_booking->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        $booking_report = DB::table('permissions')->where('name', 'booking_report')->first();
                                        $booking_report_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $booking_report->id],
                                            ['role_id', $role->id]
                                        ])->first();

                                        ?>
                                    @if($create_permission_booking_active)
                                        <li id="booking-create-menu"><a href="{{route('booking.create')}}">Booking Create</a></li>
                                    @endif
                                        <?php
                                        $create_permission_booking = DB::table('permissions')->where('name', 'booking_index')->first();
                                        $create_permission_booking_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $create_permission_booking->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($skyCan('booking-list'))
                                        <li id="booking-index-menu"><a href="{{route('booking.index')}}">Booking List
                                                @if($booking_list_count > 0)<span class="beyond-attention-badge" data-count="{{ $booking_list_count }}">{{ $booking_list_count > 99 ? '99+' : $booking_list_count }}</span>@endif
                                            </a></li>
                                    @endif
                                    @if($skyCan('booking-request'))
                                        <li id="booking-requests-menu">
                                            <a href="{{route('booking.requests')}}">Booking Request
                                                @if($booking_request_count > 0)<span class="beyond-attention-badge" data-count="{{ $booking_request_count }}">{{ $booking_request_count > 99 ? '99+' : $booking_request_count }}</span>@endif
                                            </a>
                                        </li>
                                    @endif
                                    @if($skyCan('booking-products'))
                                        <li id="booking-product-menu"><a href="{{route('booking.product')}}">Booked Products</a></li>
                                    @endif
                                    @if($skyCan('booking-reminder'))
                                        <li id="booking-reminders-menu">
                                            <a href="{{route('booking.reminders')}}">Booking Reminder
                                                @if($booking_reminder_count > 0)<span class="beyond-attention-badge" data-count="{{ $booking_reminder_count }}">{{ $booking_reminder_count > 99 ? '99+' : $booking_reminder_count }}</span>@endif
                                            </a>
                                        </li>
                                    @endif
                                    @if(in_array('booking_awaiting_signature', $all_permission))
                                        <li id="booking-awaiting-menu">
                                            <a href="{{route('booking.awaiting-signature')}}">Awaiting Signature
                                                @if($booking_awaiting_count > 0)<span class="beyond-attention-badge" data-count="{{ $booking_awaiting_count }}">{{ $booking_awaiting_count > 99 ? '99+' : $booking_awaiting_count }}</span>@endif
                                            </a>
                                        </li>
                                    @endif
                                    @if(in_array('booking_pending_review', $all_permission))
                                        <li id="booking-pending-menu">
                                            <a href="{{route('booking.pending-review')}}">Pending Review
                                                @if($booking_pending_review_count > 0)<span class="beyond-attention-badge" data-count="{{ $booking_pending_review_count }}">{{ $booking_pending_review_count > 99 ? '99+' : $booking_pending_review_count }}</span>@endif
                                            </a>
                                        </li>
                                    @endif
                                    @if(in_array('booking_signed_contracts', $all_permission))
                                        <li id="booking-signed-menu"><a href="{{route('booking.signed-contracts')}}">Signed Contracts</a></li>
                                    @endif
                                    @if($booking_report_active)
                                        <li id="booking-report-menu">
                                            <a href="{{url('report/daily_booking/'.date('Y').'/'.date('m'))}}">Booking Calender</a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        <?php
                        $events_module_permission = DB::table('permissions')->where('name', 'events_module')->first();
                        $events_module_active = $events_module_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $events_module_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        ?>
                        <?php
                        $permissions_module = DB::table('permissions')->where('name', 'permissions_module')->first();
                        $permissions_module_active = $permissions_module ? DB::table('role_has_permissions')->where([
                            ['permission_id', $permissions_module->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        $perm_pending_count = 0;
                        try {
                            if (\Illuminate\Support\Facades\Schema::hasTable('staff_permissions')) {
                                $perm_pending_count = \App\StaffPermission::where('status', 'pending')->count();
                            }
                        } catch (\Throwable $e) {
                            $perm_pending_count = 0;
                        }
                        ?>
                        <?php
                        $hrm_for_perms = DB::table('permissions')->where('name', 'hrm')->first();
                        $hrm_for_perms_active = $hrm_for_perms ? DB::table('role_has_permissions')->where([
                            ['permission_id', $hrm_for_perms->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        ?>
                        @if($permissions_module_active || $hrm_for_perms_active || $skyAny(['permissions-awaiting', 'permissions-approved', 'permissions-denied', 'permissions-list']))
                            <li><a href="#staff-permissions" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-checkmark"></i><span>Permissions</span></a>
                                <ul id="staff-permissions" class="collapse list-unstyled ">
                                    @if($skyCan('permissions-awaiting'))
                                    <li id="perm-requests-menu">
                                        <a href="{{ route('permissions.requests') }}">Awaiting Approval
                                            @if($perm_pending_count > 0)<span class="beyond-attention-badge" data-count="{{ $perm_pending_count }}">{{ $perm_pending_count > 99 ? '99+' : $perm_pending_count }}</span>@endif
                                        </a>
                                    </li>
                                    @endif
                                    @if($skyCan('permissions-approved'))
                                    <li id="perm-approved-menu"><a href="{{ route('permissions.approved') }}">Approved Permissions</a></li>
                                    @endif
                                    @if($skyCan('permissions-denied'))
                                    <li id="perm-denied-menu"><a href="{{ route('permissions.denied') }}">Denied Permissions</a></li>
                                    @endif
                                    @if($skyCan('permissions-list'))
                                    <li id="perm-list-menu"><a href="{{ route('permissions.index') }}">Permissions Listings</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        @if($events_module_active || $skyAny(['events-dashboard', 'events-all', 'events-calendar', 'events.create', 'events.manage_workforce', 'events-timesheets', 'events-payments', 'events-reminders', 'event_contracts.view', 'events.settings']))
                            <li><a href="#events-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-calendar"></i><span>Events</span></a>
                                <ul id="events-module" class="collapse list-unstyled ">
                                    @if($skyCan('events-dashboard'))
                                        <li id="events-dashboard-menu"><a href="{{ route('events.dashboard') }}">Events Dashboard</a></li>
                                    @endif
                                    @if($skyCan('events-all'))
                                        <li id="events-list-menu"><a href="{{ route('events.index') }}">All Events</a></li>
                                    @endif
                                    @if($skyCan('events-calendar'))
                                        <li id="events-calendar-menu"><a href="{{ route('events.calendar') }}">Event Calendar</a></li>
                                    @endif
                                    @if(in_array('events.create', $all_permission))
                                        <li id="events-create-menu"><a href="{{ route('events.create') }}">Create Event</a></li>
                                    @endif
                                    @if(in_array('events.manage_workforce', $all_permission) || in_array('event_workers.view', $all_permission))
                                        <li id="events-workforce-menu"><a href="{{ route('events.workforce.profiles') }}">Event Workforce</a></li>
                                    @endif
                                    @if($skyCan('events-timesheets'))
                                        <li id="events-timesheets-menu"><a href="{{ route('events.timesheets.index') }}">Event Timesheets</a></li>
                                    @endif
                                    @if($skyCan('events-payments'))
                                        <li id="events-payments-menu"><a href="{{ route('events.payments.index') }}">Labour Payments</a></li>
                                    @endif
                                    @if($skyCan('events-reminders'))
                                        <li id="events-reminders-menu"><a href="{{ route('events.reminders.index') }}">Event Reminders</a></li>
                                    @endif
                                    @if(in_array('event_contracts.view', $all_permission))
                                        <li id="events-contract-templates-menu"><a href="{{ route('events.settings.contract-templates') }}">Contract Templates</a></li>
                                    @endif
                                    @if(in_array('events.settings', $all_permission))
                                        <li id="events-settings-menu"><a href="{{ route('events.settings.categories') }}">Event Settings</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        <?php
                        $invitations_module_permission = DB::table('permissions')->where('name', 'invitations_module')->first();
                        $invitations_module_active = $invitations_module_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $invitations_module_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        if (! $invitations_module_active && in_array('invitations.view', $all_permission ?? [])) {
                            $invitations_module_active = true;
                        }
                        if (! $invitations_module_active) {
                            foreach (['online_invitation_category','online_invitation_template','online_invitation_event','online_invitation_send_invitation','invitations-all','invitations-awaiting','invitations-sent','invitations-used','invitations-failed','invitations-attending','invitations-request-links','invitations-reminders','invitations-queued','invitations-create'] as $oiPerm) {
                                if (in_array($oiPerm, $all_permission ?? [])) {
                                    $invitations_module_active = true;
                                    break;
                                }
                            }
                        }
                        if (! $invitations_module_active && in_array($role->id ?? 0, [1, 2])) {
                            $invitations_module_active = true;
                        }
                        ?>
                        @if($invitations_module_active)
                            @php
                                $oi_cat = in_array('online_invitation_category', $all_permission ?? []) || in_array($role->id ?? 0, [1, 2]);
                                $oi_tpl = in_array('online_invitation_template', $all_permission ?? []) || in_array($role->id ?? 0, [1, 2]);
                                $oi_evt = in_array('online_invitation_event', $all_permission ?? []) || in_array($role->id ?? 0, [1, 2]);
                                $oi_send = in_array('online_invitation_send_invitation', $all_permission ?? [])
                                    || in_array('invitations.view', $all_permission ?? [])
                                    || in_array($role->id ?? 0, [1, 2]);
                            @endphp
                            @if($oi_cat || $oi_tpl || $oi_evt || $oi_send || $skyAny(['invitations-all','invitations-awaiting','invitations-sent','invitations-used','invitations-failed','invitations-attending','invitations-request-links','invitations-reminders','invitations-queued','invitations-create']))
                            <li><a href="#online_invitation" data-nav-key="invitations" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-ticket"></i><span>Digital Invitations</span></a>
                                <ul id="online_invitation" class="collapse list-unstyled ">
                                    @if($oi_cat)
                                        <li id="online-invitation-category-menu"><a href="{{ route('online_invitation.categories.index') }}">Categories</a></li>
                                    @endif
                                    @if($oi_tpl)
                                        <li id="online-invitation-template-menu"><a href="{{ route('online_invitation.templates.index') }}">Templates</a></li>
                                    @endif
                                    @if($oi_evt)
                                        <li id="online-invitation-event-menu"><a href="{{ route('online_invitation.events.index') }}">Events</a></li>
                                    @endif
                                    @if($skyCan('invitations-all'))<li id="online-invitation-invitation-menu"><a href="{{ route('online_invitation.invitations.index') }}">All Invitations</a></li>@endif
                                    @if($skyCan('invitations-awaiting'))<li id="online-invitation-invitation-awaiting-menu"><a href="{{ route('online_invitation.invitations.index') }}?status=awaiting_sending">Awaiting Sending</a></li>@endif
                                    @if($skyCan('invitations-sent'))<li id="online-invitation-invitation-sent-menu"><a href="{{ route('online_invitation.invitations.index') }}?status=sent">Sent</a></li>@endif
                                    @if($skyCan('invitations-used'))<li id="online-invitation-invitation-used-menu"><a href="{{ route('online_invitation.invitations.index') }}?status=used">Used</a></li>@endif
                                    @if($skyCan('invitations-failed'))<li id="online-invitation-invitation-failed-menu"><a href="{{ route('online_invitation.invitations.index') }}?status=failed">Failed</a></li>@endif
                                    @if($skyCan('invitations-attending'))<li id="online-invitation-attending-menu"><a href="{{ route('online_invitation.invitations.attending') }}">Attending</a></li>@endif
                                    @if($skyCan('invitations-request-links'))<li id="online-invitation-request-links-menu"><a href="{{ route('online_invitation.request_links.index') }}">Request Links</a></li>@endif
                                    @if($skyCan('invitations-reminders'))<li id="online-invitation-reminders-menu"><a href="{{ route('online_invitation.reminders.index') }}">Reminders</a></li>@endif
                                    @if($skyCan('invitations-queued'))<li id="online-invitation-queued-menu"><a href="{{ route('online_invitation.queued') }}">Queued Messages</a></li>@endif
                                    @if($skyCan('invitations-create'))<li id="online-invitation-create-menu"><a href="{{ route('online_invitation.invitations.create') }}">Create Invitation</a></li>@endif
                                </ul>
                            </li>
                            @endif
                        @endif
                        <?php
                        $tasks_module_permission = DB::table('permissions')->where('name', 'tasks_module')->first();
                        $tasks_module_active = $tasks_module_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $tasks_module_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        ?>
                        @if($tasks_module_active || $skyAny(['tasks-dashboard', 'tasks-all', 'tasks-scheduled', 'tasks-reminders', 'tasks-pending', 'tasks.create', 'tasks.settings']))
                            <li><a href="#tasks-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-checklist"></i><span>Task Manager</span></a>
                                <ul id="tasks-module" class="collapse list-unstyled ">
                                    @if($skyCan('tasks-dashboard'))
                                        <li id="tasks-dashboard-menu"><a href="{{ route('tasks.dashboard') }}">Task Dashboard</a></li>
                                    @endif
                                    @if($skyCan('tasks-all'))
                                        <li id="tasks-list-menu"><a href="{{ route('tasks.index') }}">All Tasks</a></li>
                                    @endif
                                    @if($skyCan('tasks-scheduled'))
                                        <li id="tasks-scheduled-menu"><a href="{{ route('tasks.scheduled') }}">Scheduled</a></li>
                                    @endif
                                    @if($skyCan('tasks-reminders'))
                                        <li id="tasks-reminders-menu"><a href="{{ route('tasks.reminders') }}">Reminders</a></li>
                                    @endif
                                    @if($skyCan('tasks-pending'))
                                        <li id="tasks-pending-menu"><a href="{{ route('tasks.pending') }}">Pending Acceptances</a></li>
                                    @endif
                                    @if(in_array('tasks.create', $all_permission))
                                        <li id="tasks-create-menu"><a href="{{ route('tasks.create') }}">Create Task</a></li>
                                    @endif
                                    @if(in_array('tasks.settings', $all_permission))
                                        <li id="tasks-settings-menu"><a href="{{ route('tasks.settings') }}">Task Settings</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        @php
                            $jobs_module_permission = \Spatie\Permission\Models\Permission::where('name', 'jobs_module')->first();
                            $jobs_module_active = $role && $jobs_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $jobs_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @if($jobs_module_active || $skyAny(['jobs-applicants', 'jobs-postings', 'jobs.create', 'jobs-applications', 'jobs-awaiting', 'jobs-selected', 'jobs-rejected']))
                            <li><a href="#jobs-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-briefcase"></i><span>Job Board</span></a>
                                <ul id="jobs-module" class="collapse list-unstyled ">
                                    @if($skyCan('jobs-applicants'))<li id="jobs-applicants-menu"><a href="{{ route('jobs.applicants') }}">Applicants</a></li>@endif
                                    @if($skyCan('jobs-postings'))<li id="jobs-list-menu"><a href="{{ route('jobs.index') }}">Job Postings</a></li>@endif
                                    @if($skyCan('jobs.create'))<li id="jobs-create-menu"><a href="{{ route('jobs.create') }}">Add Job</a></li>@endif
                                    @if($skyCan('jobs-applications'))<li id="jobs-apps-menu"><a href="{{ route('jobs.applications') }}">All Applications</a></li>@endif
                                    @if($skyCan('jobs-awaiting'))<li id="jobs-awaiting-menu"><a href="{{ route('jobs.awaiting') }}">Awaiting Approval</a></li>@endif
                                    @if($skyCan('jobs-selected'))<li id="jobs-selected-menu"><a href="{{ route('jobs.selected') }}">Selected</a></li>@endif
                                    @if($skyCan('jobs-rejected'))<li id="jobs-rejected-menu"><a href="{{ route('jobs.rejected') }}">Rejected</a></li>@endif
                                </ul>
                            </li>
                        @endif
                        @php
                            $contracts_module_permission = \Spatie\Permission\Models\Permission::where('name', 'contracts_module')->first();
                            $contracts_module_active = $role && $contracts_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $contracts_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @if($contracts_module_active || $skyAny(['contracts-dashboard', 'contracts-list', 'contracts-client-sign', 'contracts-admin-sign', 'contracts-signed', 'contracts.create', 'contracts.templates', 'contracts.clauses', 'contracts.report', 'contracts.settings']))
                            <li><a href="#contracts-module" data-nav-key="contracts" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-document-edit"></i><span>Contracts</span></a>
                                <ul id="contracts-module" class="collapse list-unstyled ">
                                    @if($skyCan('contracts-dashboard'))<li id="contracts-dashboard-menu"><a href="{{ route('contracts.dashboard') }}">Dashboard</a></li>@endif
                                    @if($skyCan('contracts-list'))<li id="contracts-list-menu"><a href="{{ route('contracts.index') }}">Contract List</a></li>@endif
                                    @if($skyCan('contracts-client-sign'))<li id="contracts-awaiting-client-menu"><a href="{{ route('contracts.awaiting_client') }}">Awaiting Client Signature</a></li>@endif
                                    @if($skyCan('contracts-admin-sign'))<li id="contracts-awaiting-admin-menu"><a href="{{ route('contracts.awaiting_admin') }}">Awaiting Admin Signature</a></li>@endif
                                    @if($skyCan('contracts-signed'))<li id="contracts-signed-menu"><a href="{{ route('contracts.signed') }}">Signed</a></li>@endif
                                    @if($skyCan('contracts.create'))<li id="contracts-create-menu"><a href="{{ route('contracts.create') }}">Create Contract</a></li>@endif
                                    @if($skyCan('contracts.templates'))<li id="contracts-templates-menu"><a href="{{ route('contracts.templates') }}">Templates</a></li>@endif
                                    @if($skyCan('contracts.clauses'))<li id="contracts-clauses-menu"><a href="{{ route('contracts.clauses') }}">Clause Library</a></li>@endif
                                    @if($skyCan('contracts.report'))<li id="contracts-report-menu"><a href="{{ route('contracts.report') }}">Reports</a></li>@endif
                                    @if($skyCan('contracts.settings'))<li id="contracts-settings-menu"><a href="{{ route('contracts.settings') }}">Settings</a></li>@endif
                                </ul>
                            </li>
                        @endif
                        @php
                            $timesheets_module_permission = \Spatie\Permission\Models\Permission::where('name', 'timesheets_module')->first();
                            $timesheets_module_active = $role && $timesheets_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $timesheets_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @if($timesheets_module_active || $skyAny(['timesheets-activity', 'timesheets-fill', 'timesheets-week']))
                            <li><a href="#timesheets-module" data-nav-key="timesheets" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-clock"></i><span>TimeSheets (Employee)</span></a>
                                <ul id="timesheets-module" class="collapse list-unstyled ">
                                    @if($skyCan('timesheets-activity'))<li id="ts-activities-menu"><a href="{{ route('timesheet.activities') }}">Create Activity</a></li>@endif
                                    @if($skyCan('timesheets-fill'))<li id="ts-fill-menu"><a href="{{ route('timesheet.fill') }}">Fill Time Sheet</a></li>@endif
                                    @if($skyCan('timesheets-week'))<li id="ts-week-menu"><a href="{{ route('timesheet.working-week') }}">Working Week</a></li>@endif
                                </ul>
                            </li>
                        @endif
                        @if($skyAny(['timesheets-admin-report', 'timesheets-admin-overtime', 'timesheets-admin-manage', 'timesheets-admin-categories']) || Auth::user()->hasFullAdminAccess())
                            <li><a href="#timesheet-admin-module" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-graph-bar"></i><span>TimeSheet Admin</span></a>
                                <ul id="timesheet-admin-module" class="collapse list-unstyled ">
                                    @if($skyCan('timesheets-admin-report') || Auth::user()->hasFullAdminAccess())<li id="tsa-report-menu"><a href="{{ route('timesheet.admin.report') }}">Reports</a></li>@endif
                                    @if($skyCan('timesheets-admin-overtime') || Auth::user()->hasFullAdminAccess())<li id="tsa-ot-menu"><a href="{{ route('timesheet.admin.overtime') }}">Overtime Report</a></li>@endif
                                    @if($skyCan('timesheets-admin-manage') || Auth::user()->hasFullAdminAccess())<li id="tsa-manage-menu"><a href="{{ route('timesheet.admin.manage') }}">Manage All</a></li>@endif
                                    @if($skyCan('timesheets-admin-categories') || Auth::user()->hasFullAdminAccess())<li id="tsa-cat-menu"><a href="{{ route('timesheet.admin.categories') }}">Categories</a></li>@endif
                                </ul>
                            </li>
                        @endif
                        @if(in_array('shops-index', $all_permission))
                            <li>
                                <a href="#shop" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-building"></i><span>Shops</span><span></a>
                                <ul id="shop" class="collapse list-unstyled ">
                                    <li id="shop-list-menu"><a href="{{route('shop.index')}}">Shop Listing</a></li>
                                </ul>
                            </li>
                        @endif
                        @if(in_array('orders-index', $all_permission))
                            <li><a href="#order" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-document"></i><span>{{trans('file.order')}}</span><span></a>
                                <ul id="order" class="collapse list-unstyled ">
                                    <li id="order-list-menu"><a href="{{route('order.index')}}">{{trans('file.Order List')}}</a></li>
                                    @if(Auth::user()->role_id != 12 || Auth::user()->can_donation == 1)
                                        @if(in_array('donations-index', $all_permission))<li id="donation-list-menu"><a href="{{route('donation.list')}}">Donation List</a></li>@endif
                                    @endif
                                    @if(Auth::user()->role_id != 12 || Auth::user()->can_service == 1)
                                        @if(in_array('services-index', $all_permission))<li id="service-list-menu"><a href="{{route('services.list')}}">Service List</a></li>@endif
                                    @endif
                                    @if(Auth::user()->role_id != 12 || Auth::user()->can_booking == 1)
                                        @if($skyCan('online-booking-index') || in_array('booking_index', $all_permission))
                                            <li id="online-booking-index-menu"><a href="{{route('online.booking.index')}}">Online Booking List</a></li>
                                        @endif
                                    @endif
                                </ul>
                            </li>
                        @endif
                        {{--                        @if(in_array('payments-index', $all_permission))--}}
                        {{--                        <li>--}}
                        {{--                            <a href="#payment_request" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-money"></i><span>Payment Request</span><span></a>--}}
                        {{--                            <ul id="payment_request" class="collapse list-unstyled ">--}}
                        {{--                                <li id="payment-list-menu"><a href="{{route('payment.list')}}">Payment Request</a></li>--}}
                        {{--                            </ul>--}}
                        {{--                        </li>--}}
                        {{--                        @endif--}}
                        @if($skyAny(['payments-awaiting', 'payments-collected', 'payments-list', 'payments-payout-tab', 'payments-request', 'payments-index']))
                            <li>
                                <a href="#payments" data-nav-key="payments" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-dollar"></i><span>Payments</span></a>
                                <ul id="payments" class="collapse list-unstyled ">
                                    @if($skyCan('payments-awaiting'))<li id="payment-index-menu"><a href="{{route('payment.index')}}">Awaiting Payment</a></li>@endif
                                    @if($skyCan('payments-list'))<li id="desposit-index-menu"><a href="{{route('deposit.index')}}">Deposit</a></li>@endif
                                    @if($skyCan('payments-payout-tab'))<li id="payout-index-menu"><a href="{{route('payout.index')}}">Payout</a></li>@endif
                                    <li id="payment-transactions-menu"><a href="{{route('payment.transactions')}}">Transactions</a></li>
                                </ul>
                            </li>
                        @endif
                        @php
                            $expenseMenu = \App\Support\ExpenseBoard::canView(Auth::user());
                            $expenseCategories = \App\Support\ExpenseBoard::canManageCategories(Auth::user());
                        @endphp
                        @if($expenseMenu || $expenseCategories)
                            <li>
                                <a href="#expense" data-nav-key="expenses" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-wallet"></i><span>Expenses</span></a>
                                <ul id="expense" class="collapse list-unstyled ">
                                    @if($expenseMenu)
                                    <li id="exp-list-menu"><a href="{{ route('expenses.index') }}">Expenses</a></li>
                                    @endif
                                    @if($expenseCategories)
                                    <li id="exp-cat-menu"><a href="{{ route('expense_categories.index') }}">Categories &amp; budgets</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        <?php
                        $index_permission_letter = DB::table('permissions')->where('name', 'letter_module')->first();
                        $index_permission_letter_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $index_permission_letter->id],
                            ['role_id', $role->id]
                        ])->first();

                        $letter_model = new \App\Letter();
                        $total_letters = $letter_model->where('is_active', true)->count();
                        $rejected_letters = $letter_model->where('is_active', true)->where('is_rejected', 1)->count();
                        $awaiting_editing_letters = $letter_model->where('is_active', true)->where('is_edit', 0)->where('is_approve', 0)->where('is_sign', 0)->where('is_sent', 0)->where('is_rejected', 0)->count();
                        $awaiting_approve_letters = $letter_model->where('is_active', true)->where('is_edit', 1)->where('is_approve', 0)->where('is_sign', 0)->where('is_sent', 0)->where('is_rejected', 0)->count();
                        $awaiting_sign_letters = $letter_model->where('is_active', true)->where('is_approve', 1)->where('is_sign', 0)->where('is_sent', 0)->where('is_rejected', 0)->count();
                        $ready_to_send_letters = $letter_model->where('is_active', true)->where('is_approve', 1)->where('is_sign', 1)->where('is_sent', 0)->where('is_rejected', 0)->count();
                        $sent_letters = $letter_model->where('is_active', true)->where('is_approve', 1)->where('is_sign', 1)->where('is_sent', 1)->where('is_rejected', 0)->count();

                        ?>
                        @if($index_permission_letter_active)
                            <li><a href="#letter" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-newspaper-o"></i><span>{{trans('file.Letters')}}</span></a>
                                <ul id="letter" class="collapse list-unstyled ">
                                        <?php
                                        $create_permission_letter = DB::table('permissions')->where('name', 'letter_create')->first();
                                        $create_permission_letter_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $create_permission_letter->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        $category_permission_letter = DB::table('permissions')->where('name', 'letter_category')->first();
                                        $category_permission_letter_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $category_permission_letter->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>


                                    @if($category_permission_letter_active)
                                        <li id="letter-category-menu"><a href="{{route('letter.category')}}">Letter Categories</a></li>
                                    @endif

                                        <?php
                                        $index_permission_letter = DB::table('permissions')->where('name', 'letter_index')->first();
                                        $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $index_permission_letter->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($index_permission_letter_active)
                                        <li id="letter-index-menu">
                                            <a href="{{route('letter.all')}}">Letter Listing</a>
                                            <span class="badge badge-info badge-count">{{ $total_letters }}</span>
                                        </li>
                                    @endif

                                    @if($create_permission_letter_active)
                                        <li id="letter-create-menu"><a href="{{route('letter.create')}}">Create Letter</a></li>
                                    @endif
                                        <?php
                                        $index_permission_letter_rejected = DB::table('permissions')->where('name', 'letter_rejected')->first();
                                        $index_permission_letter_rejected_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $index_permission_letter_rejected->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($index_permission_letter_rejected_active)
                                        <li id="letter-rejected-menu"><a href="{{route('letter.index.rejected')}}">Rejected Letters</a>
                                            <span class="badge badge-danger badge-count">{{ $rejected_letters }}</span></li>
                                    @endif
                                        <?php
                                        $index_permission_letter = DB::table('permissions')->where('name', 'letter_awaiting_edit')->first();
                                        $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $index_permission_letter->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($index_permission_letter_active)
                                        <li id="letter-awaiting-menu"><a href="{{route('letter.index')}}">Awaiting Editing</a>
                                            <span class="badge badge-primary badge-count">{{ $awaiting_editing_letters }}</span></li>
                                    @endif
                                        <?php
                                        $index_permission_letter = DB::table('permissions')->where('name', 'letter_edited_index')->first();
                                        $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $index_permission_letter->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($index_permission_letter_active)
                                        <li id="letter-edited-menu">
                                            <a href="{{route('letter.index.edited')}}">
                                                Awaiting Approval
                                                @if((int) $awaiting_approve_letters > 0)
                                                    <span class="beyond-attention-badge" title="{{ (int) $awaiting_approve_letters }} awaiting approval">{{ (int) $awaiting_approve_letters }}</span>
                                                @else
                                                    <span class="badge badge-primary badge-count">0</span>
                                                @endif
                                            </a>
                                        </li>
                                    @endif
                                        <?php
                                        $index_permission_letter = DB::table('permissions')->where('name', 'letter_approve_index')->first();
                                        $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $index_permission_letter->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($index_permission_letter_active)
                                        <li id="letter-approved-menu">
                                            <a href="{{route('letter.index.approved')}}">
                                                Awaiting Signature
                                                @if((int) $awaiting_sign_letters > 0)
                                                    <span class="beyond-attention-badge" title="{{ (int) $awaiting_sign_letters }} awaiting signature">{{ (int) $awaiting_sign_letters }}</span>
                                                @else
                                                    <span class="badge badge-primary badge-count">0</span>
                                                @endif
                                            </a>
                                        </li>
                                    @endif

                                        <?php
                                        $index_permission_letter = DB::table('permissions')->where('name', 'letter_sign_index')->first();
                                        $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $index_permission_letter->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($index_permission_letter_active)
                                        <li id="letter-signed-menu"><a href="{{route('letter.index.signed')}}">Ready To Send</a>
                                            <span class="badge badge-primary badge-count">{{ $ready_to_send_letters }}</span></li>
                                    @endif

                                        <?php
                                        $index_permission_letter = DB::table('permissions')->where('name', 'letter_send_index')->first();
                                        $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $index_permission_letter->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($index_permission_letter_active)
                                        <li id="letter-queued-menu">
                                            <a href="{{ route('message.delivery.index') }}">Queued Messages</a>
                                        </li>
                                        <li id="letter-sent-menu"><a href="{{route('letter.index.sent')}}">Sent Letters</a>
                                            <span class="badge badge-primary badge-count">{{ $sent_letters }}</span></li>
                                        <li id="letter-sent-print-menu"><a href="{{route('letter.index.sent.print')}}">Print Letters</a>
                                            <span class="badge badge-primary badge-count">{{ $sent_letters }}</span></li>
                                        <li id="letter-sent-download-menu"><a href="{{route('letter.index.sent.download')}}">Download Letters</a>
                                            <span class="badge badge-primary badge-count">{{ $sent_letters }}</span></li>
                                    @endif
                                        <?php
                                        $index_permission_letter = DB::table('permissions')->where('name', 'letter_template')->first();
                                        $index_permission_letter_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $index_permission_letter->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($index_permission_letter_active)
                                        <li id="letter-template-menu"><a href="{{route('letter.template.index')}}">Templates Letter</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        @php
                            $announcements_module_permission = \Spatie\Permission\Models\Permission::where('name', 'announcements_module')->first();
                            $announcements_module_active = $role && $announcements_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $announcements_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                            if (! $announcements_module_active && in_array('announcement_index', $all_permission ?? [])) {
                                $announcements_module_active = true;
                            }
                        @endphp
                        @php
                            $create_sms_permission = DB::table('permissions')->where('name', 'create_sms')->first();
                            $create_sms_permission_active = $create_sms_permission ? DB::table('role_has_permissions')->where([
                                ['permission_id', $create_sms_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                            $sms_setting_permission = DB::table('permissions')->where('name', 'sms_setting')->first();
                            $sms_setting_permission_active = $sms_setting_permission ? DB::table('role_has_permissions')->where([
                                ['permission_id', $sms_setting_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                        @endphp
                        @if($announcements_module_active || $skyAny(['announcements.compose', 'announcements-all', 'announcements-scheduled', 'announcements-reminders', 'announcements.templates', 'announcements.categories', 'create_sms', 'sms_setting', 'announcements.settings']))
                            <li><a href="#announcements-module" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-bullhorn"></i><span>Announcements</span></a>
                                <ul id="announcements-module" class="collapse list-unstyled ">
                                    @if($skyCan('announcements.compose'))<li id="announcements-compose-menu"><a href="{{ route('announcements.compose') }}">Compose</a></li>@endif
                                    @if($skyCan('announcements-all'))<li id="announcements-list-menu"><a href="{{ route('announcements.index') }}">All Announcements</a></li>@endif
                                    @if($skyCan('announcements-scheduled'))<li id="announcements-scheduled-menu"><a href="{{ route('announcements.scheduled') }}">Scheduled</a></li>@endif
                                    @if($skyCan('announcements-reminders'))<li id="announcements-reminders-menu"><a href="{{ route('announcements.reminders') }}">Reminders</a></li>@endif
                                    @if($skyCan('announcements.templates'))<li id="announcements-templates-menu"><a href="{{ route('announcements.templates') }}">Templates</a></li>@endif
                                    @if($skyCan('announcements.categories'))<li id="announcements-categories-menu"><a href="{{ route('announcements.categories') }}">Categories</a></li>@endif
                                    @if($create_sms_permission_active)
                                        <li id="create-sms-menu"><a href="{{route('setting.createSms')}}">{{trans('file.Create SMS')}}</a></li>
                                    @endif
                                    @if($sms_setting_permission_active)
                                        <li id="sms-setting-menu"><a href="{{route('setting.messaging')}}">{{trans('file.SMS Setting')}}</a></li>
                                    @endif
                                    @if($skyCan('announcements.settings'))<li id="announcements-settings-menu"><a href="{{ route('announcements.settings') }}">Settings</a></li>@endif
                                    @if(in_array('announcement_index', $all_permission ?? []))
                                        <li id="announcement-legacy-menu"><a href="{{ route('announcement.index') }}">Legacy Letters</a></li>
                                    @endif
                                </ul>
                            </li>
                        @elseif(in_array('announcement_index', $all_permission))
                            <li id="announcement-main-menu">
                                <a href="{{ route('announcement.index') }}"> <i class="fa fa-bullhorn"></i><span>{{trans('file.Announcement')}}</span></a>
                            </li>
                        @endif
                        @if($skyCan('call-center') || Auth::user()->hasFullAdminAccess())
                        <li id="call-center-menu"><a href="{{ route('calls.index') }}" data-nav-key="calls"><i class="fa fa-phone"></i><span>Call Center</span></a></li>
                        @endif
                        @php
                            $whatsapp_module_permission = \Spatie\Permission\Models\Permission::where('name', 'whatsapp_module')->first();
                            $whatsapp_module_active = $role && $whatsapp_module_permission ? \DB::table('role_has_permissions')->where([
                                ['permission_id', $whatsapp_module_permission->id],
                                ['role_id', $role->id]
                            ])->first() : null;
                            if (! $whatsapp_module_active && $role) {
                                foreach (['whatsapp.view', 'whatsapp.manage'] as $waPermName) {
                                    $waPerm = \Spatie\Permission\Models\Permission::where('name', $waPermName)->first();
                                    if ($waPerm && \DB::table('role_has_permissions')->where([
                                        ['permission_id', $waPerm->id],
                                        ['role_id', $role->id]
                                    ])->first()) {
                                        $whatsapp_module_active = true;
                                        break;
                                    }
                                }
                            }
                        @endphp
                        @if((Auth::check() && Auth::user()->isSuperAdmin()) || $skyCan('mai-voice'))
                            <li id="mai-voice-menu"><a href="{{ route('mai.voice') }}" data-nav-key="mai-voice"><i class="fa fa-phone"></i><span>MAI Voice</span></a></li>
                        @endif
                        @if($whatsapp_module_active || $skyAny(['whatsapp-command', 'whatsapp-conversations', 'whatsapp-leads', 'whatsapp-groups', 'whatsapp-rentals', 'whatsapp-attendance', 'whatsapp-calls', 'whatsapp-assistant', 'whatsapp-brief', 'whatsapp-people', 'whatsapp-settings']))
                            <li><a href="#whatsapp-module" data-nav-key="whatsapp" aria-expanded="false" data-toggle="collapse"> <i class="fa fa-whatsapp"></i><span>WhatsApp Hub</span></a>
                                <ul id="whatsapp-module" class="collapse list-unstyled ">
                                    @if($skyCan('whatsapp-command'))<li id="whatsapp-command-menu"><a href="{{ route('whatsapp.index') }}">Command Center</a></li>@endif
                                    @if($skyCan('whatsapp-conversations'))<li id="whatsapp-conversations-menu"><a href="{{ route('whatsapp.conversations') }}">Conversations</a></li>@endif
                                    @if($skyCan('whatsapp-leads'))<li id="whatsapp-leads-menu"><a href="{{ route('whatsapp.leads') }}">Leads</a></li>@endif
                                    @if($skyCan('whatsapp-groups'))<li id="whatsapp-groups-menu"><a href="{{ route('whatsapp.groups') }}">Groups</a></li>@endif
                                    @if($skyCan('whatsapp-rentals'))<li id="whatsapp-rentals-menu"><a href="{{ route('whatsapp.rentals') }}">Rentals</a></li>@endif
                                    @if($skyCan('whatsapp-attendance'))<li id="whatsapp-attendance-menu"><a href="{{ route('whatsapp.attendance') }}">Attendance</a></li>@endif
                                    @if($skyCan('whatsapp-calls'))<li id="whatsapp-calls-menu"><a href="{{ route('whatsapp.calls') }}">Calls</a></li>@endif
                                    @if($skyCan('whatsapp-assistant'))<li id="whatsapp-assistant-menu"><a href="{{ route('whatsapp.assistant') }}">AI Assistant</a></li>@endif
                                    @if($skyCan('whatsapp-brief'))<li id="whatsapp-brief-menu"><a href="{{ route('whatsapp.brief') }}">AI brief</a></li>@endif
                                    @if($skyCan('whatsapp-people'))<li id="whatsapp-people-menu"><a href="{{ route('whatsapp.people') }}">People I know</a></li>@endif
                                    @if($skyCan('whatsapp-settings'))<li id="whatsapp-settings-menu"><a href="{{ route('whatsapp.settings') }}">Settings</a></li>@endif
                                </ul>
                            </li>
                        @endif
                        <?php
                        $index_permission = DB::table('permissions')->where('name', 'quotes-index')->first();
                        $index_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $index_permission->id],
                            ['role_id', $role->id]
                        ])->first();
                        ?>
                        @if($index_permission_active)
                            <li><a href="#quotation" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-document"></i><span>{{trans('file.Quotation')}}</span><span></a>
                                <ul id="quotation" class="collapse list-unstyled ">
                                    <li id="quotation-list-menu"><a href="{{route('quotations.index')}}">{{trans('file.Quotation List')}}</a></li>
                                        <?php
                                        $add_permission = DB::table('permissions')->where('name', 'quotes-add')->first();
                                        $add_permission_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $add_permission->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($add_permission_active)
                                        <li id="quotation-create-menu"><a href="{{route('quotations.create')}}">{{trans('file.Add Quotation')}}</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        {{--                    fixed assets--}}
                        <?php
                        $index_permission = DB::table('permissions')->where('name', 'fixed_assets')->first();
                        $index_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $index_permission->id],
                            ['role_id', $role->id]
                        ])->first();
                        $index_permission_report = DB::table('permissions')->where('name', 'fixed_assets_report')->first();
                        $index_permission_report_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $index_permission_report->id],
                            ['role_id', $role->id]
                        ])->first();

                        $asset_index = DB::table('permissions')->where('name', 'asset-index')->first();
                        $asset_index_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $asset_index->id],
                            ['role_id', $role->id]
                        ])->first();

                        $asset_add = DB::table('permissions')->where('name', 'asset-add')->first();
                        $asset_add_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $asset_add->id],
                            ['role_id', $role->id]
                        ])->first();

                        $donor_index = DB::table('permissions')->where('name', 'donor-index')->first();
                        $donor_index_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $donor_index->id],
                            ['role_id', $role->id]
                        ])->first();

                        $station_index = DB::table('permissions')->where('name', 'station-index')->first();
                        $station_index_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $station_index->id],
                            ['role_id', $role->id]
                        ])->first();

                        $region_index = DB::table('permissions')->where('name', 'region-index')->first();
                        $region_index_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $region_index->id],
                            ['role_id', $role->id]
                        ])->first();

                        $asset_type_index = DB::table('permissions')->where('name', 'asset-type-index')->first();
                        $asset_type_index_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $asset_type_index->id],
                            ['role_id', $role->id]
                        ])->first();

                        $activity_index = DB::table('permissions')->where('name', 'activity-index')->first();
                        $activity_index_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $activity_index->id],
                            ['role_id', $role->id]
                        ])->first();

                        $asset_expense_index = DB::table('permissions')->where('name', 'asset-expense-index')->first();
                        $asset_expense_index_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $asset_expense_index->id],
                            ['role_id', $role->id]
                        ])->first();

                        $asset_sale = DB::table('permissions')->where('name', 'asset-sale')->first();
                        $asset_sale_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $asset_sale->id],
                            ['role_id', $role->id]
                        ])->first();

                        $asset_transfer = DB::table('permissions')->where('name', 'asset-transfer')->first();
                        $asset_transfer_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $asset_transfer->id],
                            ['role_id', $role->id]
                        ])->first();

                        $asset_disppose = DB::table('permissions')->where('name', 'asset-disppose')->first();
                        $asset_disppose_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $asset_disppose->id],
                            ['role_id', $role->id]
                        ])->first();
                        ?>
                        @if($index_permission_active || (Auth::check() && (int) Auth::user()->role_id === 9))
                            <li><a href="#assets" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-home"></i><span>{{trans('file.Fixed Assets')}}</span><span></a>
                                <ul id="assets" class="collapse list-unstyled ">
                                    @if($skyCan('asset-dashboard'))<li id="assets-dashboard-menu"><a href="{{route('asset.dashboard')}}">{{trans('file.Assets Dashboard')}}</a></li>@endif
                                    @if($region_index_active)<li id="region-menu"><a href="{{route('region.index')}}">{{trans('file.Assets Region')}}</a></li>@endif
                                    @if($station_index_active)<li id="station-menu"><a href="{{route('station.index')}}">{{trans('file.Assets Station')}}</a></li>@endif
                                    @if($donor_index_active)<li id="donor-menu"><a href="{{route('donor.index')}}">{{trans('file.Assets Donor')}}</a></li>@endif
                                    @if($asset_type_index_active)<li id="assets-category-menu"><a href="{{route('assetCategory.index')}}">{{trans('file.Assets Type')}}</a></li>@endif
                                    @if($asset_add_active)<li id="assets-add-menu"><a href="{{route('asset.create')}}">{{trans('file.Add Assets')}}</a></li>@endif
                                    @if($asset_index_active)<li id="assets-list-menu"><a href="{{route('asset.index')}}">{{trans('file.Assets List')}}</a></li>@endif
                                    @if($skyCan('asset-repair'))<li id="assets-activity-menu-repair"><a href="{{ route('asset.activity.repair') }}"> Repair Activity</a></li>@endif
                                    @if($skyCan('asset-activity'))<li id="assets-activity-menu"><a href="{{ route('asset.activity') }}"> Asset Activity</a></li>@endif
                                    @if($asset_expense_index_active)<li id="assets-expense-menu"><a href="{{ route('asset.expense') }}"> Asset Expense</a></li>@endif
                                    @if($asset_disppose_active)<li id="assets-dispose-menu"><a href="{{ route('asset.dispose.list') }}"> Dispose Assets</a></li>@endif
                                    @if($asset_transfer_active)<li id="assets-transfer-menu"><a href="{{ route('asset.transfer.list') }}"> Transfer Assets</a></li>@endif
                                    @if($asset_sale_active)<li id="assets-sale-menu"><a href="{{ route('asset.sale.list') }}"> Asset Sales</a></li>@endif
                                    @if($index_permission_report_active)<li id="assets-report-menu"><a href="{{route('asset.report.dashboard')}}">{{trans('file.Assets Report')}}</a></li>@endif
                                    @if($index_permission_report_active)<li id="assets-report-menu"><a href="{{route('asset.report.category')}}">{{trans('file.Asset Category Report')}}</a></li>@endif
                                    @if($index_permission_report_active)<li id="assets-report-menu-refined"><a href="{{route('asset.report.category.new')}}">Refined Asset Category Report</a></li>@endif

                                </ul>
                            </li>
                        @endif
                        {{--                    end fixed assets--}}
                        <?php
                        $index_permission = DB::table('permissions')->where('name', 'transfers-index')->first();
                        $index_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $index_permission->id],
                            ['role_id', $role->id]
                        ])->first();
                        ?>
                        @if($index_permission_active)
                            <li><a href="#transfer" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-export"></i><span>{{trans('file.Transfer')}}</span></a>
                                <ul id="transfer" class="collapse list-unstyled ">
                                    <li id="transfer-list-menu"><a href="{{route('transfers.index')}}">{{trans('file.Transfer List')}}</a></li>
                                        <?php
                                        $add_permission = DB::table('permissions')->where('name', 'transfers-add')->first();
                                        $add_permission_active = DB::table('role_has_permissions')->where([
                                            ['permission_id', $add_permission->id],
                                            ['role_id', $role->id]
                                        ])->first();
                                        ?>
                                    @if($add_permission_active)
                                        <li id="transfer-create-menu"><a href="{{route('transfers.create')}}">{{trans('file.Add Transfer')}}</a></li>
                                        <li id="transfer-import-menu"><a href="{{url('transfers/transfer_by_csv')}}">{{trans('file.Import Transfer By CSV')}}</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif

                        <?php
                        $sale_return_index_permission = DB::table('permissions')->where('name', 'returns-index')->first();

                        $sale_return_index_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $sale_return_index_permission->id],
                            ['role_id', $role->id]
                        ])->first();

                        $purchase_return_index_permission = DB::table('permissions')->where('name', 'purchase-return-index')->first();

                        $purchase_return_index_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $purchase_return_index_permission->id],
                            ['role_id', $role->id]
                        ])->first();
                        ?>
                        @if($sale_return_index_permission_active || $purchase_return_index_permission_active)
                            <li><a href="#return" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-return"></i><span>{{trans('file.return')}}</span></a>
                                <ul id="return" class="collapse list-unstyled ">
                                    @if($sale_return_index_permission_active)
                                        <li id="sale-return-menu"><a href="{{route('return-sale.index')}}">{{trans('file.Sale')}}</a></li>
                                    @endif
                                    @if($purchase_return_index_permission_active)
                                        <li id="purchase-return-menu"><a href="{{route('return-purchase.index')}}">{{trans('file.Purchase')}}</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        <?php
                        $department = DB::table('permissions')->where('name', 'department')->first();
                        $department_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $department->id],
                            ['role_id', $role->id]
                        ])->first();
                        $index_permission = DB::table('permissions')->where('name', 'account-index')->first();
                        $index_permission_active = $index_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $index_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;

                        $money_transfer_permission = DB::table('permissions')->where('name', 'money-transfer')->first();
                        $money_transfer_permission_active = $money_transfer_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $money_transfer_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;

                        $balance_sheet_permission = DB::table('permissions')->where('name', 'balance-sheet')->first();
                        $balance_sheet_permission_active = $balance_sheet_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $balance_sheet_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;

                        $account_statement_permission = DB::table('permissions')->where('name', 'account-statement')->first();
                        $account_statement_permission_active = $account_statement_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $account_statement_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        $JE_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'JE-method'],
                                ['role_id', $role->id]])->first();

                        ?>
                        @php
                            $showChart = Auth::user() && (Auth::user()->hasFullAdminAccess() || in_array((int) Auth::user()->role_id, array(9, 10, 11), true));
                        @endphp
                        @if($index_permission_active || $balance_sheet_permission_active || $account_statement_permission_active || $money_transfer_permission_active || $showChart)
                            <li class=""><a href="#account" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-briefcase"></i><span>{{trans('file.Accounting')}}</span></a>
                                <ul id="account" class="collapse list-unstyled ">
                                    <li id="chart-of-account-menu"><a href="{{ route('accounts.chart') }}">Chart of Account</a></li>
                                    <li id="bank-menu"><a href="{{ route('banks.index') }}">Banks</a></li>
                                    @if($index_permission_active || $showChart)
                                        <li id="account-list-menu"><a href="{{route('accounts.index')}}">{{trans('file.Account List')}}</a></li>
                                    @endif
                                    @if($money_transfer_permission_active)
                                        <li id="money-transfer-menu"><a href="{{route('money-transfers.index')}}">{{trans('file.Money Transfer')}}</a></li>
                                    @endif
                                    @if($account_statement_permission_active)
                                        <li id="account-statement-menu"><a id="account-statement" href="#" data-toggle="modal" data-target="#account-statement-modal">{{trans('file.Account Statement')}}</a></li>
                                    @endif
                                    @if($balance_sheet_permission_active || $showChart)
                                        <li id="balance-sheet-menu"><a href="{{route('accounts.balancesheet')}}">{{trans('file.Balance Sheet')}}</a></li>
                                        <li id="income-statement-menu"><a href="{{route('accounts.income')}}">Income Statement</a></li>
                                    @endif
                                </ul>
                            </li>
                        @endif
                        <?php
                        $index_employee = DB::table('permissions')->where('name', 'employees-index')->first();
                        $index_employee_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $index_employee->id],
                            ['role_id', $role->id]
                        ])->first();
                        $attendance = DB::table('permissions')->where('name', 'attendance')->first();
                        $attendance_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $attendance->id],
                            ['role_id', $role->id]
                        ])->first();
                        $payroll = DB::table('permissions')->where('name', 'payroll')->first();
                        $payroll_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $payroll->id],
                            ['role_id', $role->id]
                        ])->first();
                        $hrm = DB::table('permissions')->where('name', 'hrm')->first();
                        $hrm_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $hrm->id],
                            ['role_id', $role->id]
                        ])->first();
                        $hrm_setting_permission = DB::table('permissions')->where('name', 'hrm_setting')->first();
                        $hrm_setting_permission_active = $hrm_setting_permission ? DB::table('role_has_permissions')->where([
                            ['permission_id', $hrm_setting_permission->id],
                            ['role_id', $role->id]
                        ])->first() : null;
                        ?>
                        @if($hrm_active)
                            @if(!Auth::user()->isShopCustomer())
                                <li class=""><a href="#hrm" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-user-group"></i><span>HRM</span></a>
                                    <ul id="hrm" class="collapse list-unstyled ">
                                        @if($department_active)
                                            <li id="hrm-dept-menu"><a href="{{ route('departments.index', ['module' => 'hrm']) }}">{{trans('file.Department')}}</a></li>
                                        @endif
                                        @if($index_employee_active)
                                            <li id="employee-menu"><a href="{{route('employees.index')}}">{{trans('file.Employee')}}</a></li>
                                        @endif
                                        @if($attendance_active)
                                            <li id="attendance-menu"><a href="{{route('attendance.index')}}">{{trans('file.Attendance')}}</a></li>
                                        @endif
                                        @if($payroll_active)
                                            <li id="payroll-menu"><a href="{{route('payroll.index')}}">{{trans('file.Payroll')}}</a></li>
                                        @endif
                                        <li id="holiday-menu"><a href="{{route('holidays.index')}}">{{trans('file.Holiday')}}</a></li>
                                        <li id="my-holiday-menu"><a href="{{url('holidays/my-holiday/'.date('Y').'/'.date('m'))}}">{{trans('file.My Holiday')}}</a></li>
                                        @if($hrm_setting_permission_active)
                                            <li id="hrm-setting-menu"><a href="{{route('setting.hrm')}}">{{trans('file.HRM Setting')}}</a></li>
                                        @endif
                                    </ul>
                                </li>
                            @endif
                        @endif
                        <?php
                        $user_index_permission_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'users-index'],
                                ['role_id', $role->id] ])->first();

                        $customer_index_permission = DB::table('permissions')->where('name', 'customers-index')->first();

                        $customer_index_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $customer_index_permission->id],
                            ['role_id', $role->id]
                        ])->first();

                        $biller_index_permission = DB::table('permissions')->where('name', 'billers-index')->first();

                        $biller_index_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $biller_index_permission->id],
                            ['role_id', $role->id]
                        ])->first();

                        $supplier_index_permission = DB::table('permissions')->where('name', 'suppliers-index')->first();

                        $supplier_index_permission_active = DB::table('role_has_permissions')->where([
                            ['permission_id', $supplier_index_permission->id],
                            ['role_id', $role->id]
                        ])->first();
                        ?>
                        @if($user_index_permission_active || $customer_index_permission_active || $biller_index_permission_active || $supplier_index_permission_active)
                            <li><a href="#people" data-nav-key="people" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-user"></i><span>{{trans('file.People')}}</span></a>
                                <ul id="people" class="collapse list-unstyled ">

                                    @if($customer_index_permission_active)
                                        <li id="customer-list-menu"><a href="{{route('customer.index')}}">{{trans('file.Customer List')}}</a>
                                            <?php
                                            $customer_add_permission = DB::table('permissions')->where('name', 'customers-add')->first();
                                            $customer_add_permission_active = $customer_add_permission ? DB::table('role_has_permissions')->where([
                                                ['permission_id', $customer_add_permission->id],
                                                ['role_id', $role->id]
                                            ])->first() : null;
                                            ?>
                                            @if($customer_add_permission_active)
                                                <ul class="people-sub">
                                                    <li id="customer-create-menu"><a href="{{route('customer.create')}}">{{trans('file.Add Customer')}}</a></li>
                                                </ul>
                                            @endif
                                        </li>
                                    @endif

                                    @if($user_index_permission_active)
                                        <li id="user-list-menu"><a href="{{route('user.index')}}">{{trans('file.User List')}}</a>
                                            <?php $user_add_permission_active = DB::table('permissions')
                                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                                            ->where([
                                                ['permissions.name', 'users-add'],
                                                ['role_id', $role->id] ])->first();
                                            ?>
                                            @if($user_add_permission_active)
                                                <ul class="people-sub">
                                                    <li id="user-create-menu"><a href="{{route('user.create')}}">{{trans('file.Add User')}}</a></li>
                                                </ul>
                                            @endif
                                        </li>
                                    @endif

                                    @if($biller_index_permission_active)
                                        <li id="biller-list-menu"><a href="{{route('biller.index')}}">{{trans('file.Biller List')}}</a>
                                            <?php
                                            $biller_add_permission = DB::table('permissions')->where('name', 'billers-add')->first();
                                            $biller_add_permission_active = $biller_add_permission ? DB::table('role_has_permissions')->where([
                                                ['permission_id', $biller_add_permission->id],
                                                ['role_id', $role->id]
                                            ])->first() : null;
                                            ?>
                                            @if($biller_add_permission_active)
                                                <ul class="people-sub">
                                                    <li id="biller-create-menu"><a href="{{route('biller.create')}}">{{trans('file.Add Biller')}}</a></li>
                                                </ul>
                                            @endif
                                        </li>
                                    @endif

                                    @if($supplier_index_permission_active)
                                        <li id="supplier-list-menu"><a href="{{route('supplier.index')}}">{{trans('file.Supplier List')}}</a>
                                            <?php
                                            $supplier_add_permission = DB::table('permissions')->where('name', 'suppliers-add')->first();
                                            $supplier_add_permission_active = $supplier_add_permission ? DB::table('role_has_permissions')->where([
                                                ['permission_id', $supplier_add_permission->id],
                                                ['role_id', $role->id]
                                            ])->first() : null;
                                            ?>
                                            @if($supplier_add_permission_active)
                                                <ul class="people-sub">
                                                    <li id="supplier-create-menu"><a href="{{route('supplier.create')}}">{{trans('file.Add Supplier')}}</a></li>
                                                </ul>
                                            @endif
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif

                        <?php
                        $profit_loss_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'profit-loss'],
                                ['role_id', $role->id] ])->first();
                        $best_seller_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'best-seller'],
                                ['role_id', $role->id] ])->first();
                        $warehouse_report_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'warehouse-report'],
                                ['role_id', $role->id] ])->first();
                        $warehouse_stock_report_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'warehouse-stock-report'],
                                ['role_id', $role->id] ])->first();
                        $product_report_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'product-report'],
                                ['role_id', $role->id] ])->first();
                        $daily_sale_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'daily-sale'],
                                ['role_id', $role->id] ])->first();
                        $monthly_sale_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'monthly-sale'],
                                ['role_id', $role->id]])->first();
                        $average_sale_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'average-report'],
                                ['role_id', $role->id]])->first();
                        $daily_purchase_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'daily-purchase'],
                                ['role_id', $role->id] ])->first();
                        $monthly_purchase_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'monthly-purchase'],
                                ['role_id', $role->id] ])->first();
                        $purchase_report_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'purchase-report'],
                                ['role_id', $role->id] ])->first();
                        $sale_report_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'sale-report'],
                                ['role_id', $role->id] ])->first();
                        $payment_report_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'payment-report'],
                                ['role_id', $role->id] ])->first();
                        $product_qty_alert_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'product-qty-alert'],
                                ['role_id', $role->id] ])->first();
                        $user_report_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'user-report'],
                                ['role_id', $role->id] ])->first();

                        $customer_report_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'customer-report'],
                                ['role_id', $role->id] ])->first();
                        $supplier_report_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'supplier-report'],
                                ['role_id', $role->id] ])->first();
                        $due_report_active = DB::table('permissions')
                            ->join('role_has_permissions', 'permissions.id', '=', 'role_has_permissions.permission_id')
                            ->where([
                                ['permissions.name', 'due-report'],
                                ['role_id', $role->id] ])->first();
                        ?>
                        @if($JE_active ||$average_sale_active || $profit_loss_active || $best_seller_active || $warehouse_report_active || $warehouse_stock_report_active || $product_report_active || $daily_sale_active || $monthly_sale_active || $daily_purchase_active || $monthly_purchase_active || $purchase_report_active || $sale_report_active || $payment_report_active || $product_qty_alert_active || $user_report_active || $customer_report_active || $supplier_report_active || $due_report_active)
                            <li><a href="#report" data-nav-key="report" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-document-remove"></i><span>{{trans('file.Reports')}}</span></a>
                                <ul id="report" class="collapse list-unstyled ">
                                    @if($sale_report_active)
                                        <li id="sale-report-menu">
                                            <a href="{{ route('report.sales', ['range' => 'today']) }}">Sales Summary</a>
                                            <ul class="report-sub">
                                                <li id="sale-report-today"><a href="{{ route('report.sales', ['range' => 'today']) }}">Today's Sales</a></li>
                                                <li id="sale-report-week"><a href="{{ route('report.sales', ['range' => 'week']) }}">This Week</a></li>
                                                <li id="sale-report-month"><a href="{{ route('report.sales', ['range' => 'month']) }}">This Month</a></li>
                                                <li id="sale-report-year"><a href="{{ route('report.sales', ['range' => 'year']) }}">This Year</a></li>
                                                <li id="sale-report-custom"><a href="{{ route('report.sales', ['range' => 'custom']) }}">Custom</a></li>
                                                <li id="sale-report-customer"><a href="{{ route('report.customers', ['range' => 'month']) }}">Customer</a></li>
                                            </ul>
                                        </li>
                                    @endif
                                    @if($daily_sale_active)
                                        <li id="daily-sale-report-menu">
                                            <a href="{{url('report/daily_sale/'.date('Y').'/'.date('m'))}}">{{trans('file.Daily Sale')}}</a>
                                            <ul class="report-sub">
                                                <li id="daily-sale-summary"><a href="{{ route('report.dailySummary') }}">Daily Summary</a></li>
                                                <li id="daily-sale-daily"><a href="{{url('report/daily_sale/'.date('Y').'/'.date('m'))}}">Daily</a></li>
                                                <li id="daily-sale-monthly"><a href="{{url('report/monthly_sale/'.date('Y'))}}">Monthly</a></li>
                                                <li id="daily-sale-yearly"><a href="{{ route('report.yearlySale') }}">Yearly</a></li>
                                            </ul>
                                        </li>
                                    @endif
                                    @if($monthly_sale_active)
                                        <li id="monthly-sale-report-menu">
                                            <a href="{{url('report/monthly_sale/'.date('Y'))}}">{{trans('file.Monthly Sale')}}</a>
                                        </li>
                                    @endif
                                    @if($daily_purchase_active)
                                        <li id="daily-purchase-report-menu">
                                            <a href="{{url('report/daily_purchase/'.date('Y').'/'.date('m'))}}">{{trans('file.Daily Purchase')}}</a>
                                        </li>
                                    @endif
                                    @if($monthly_purchase_active)
                                        <li id="monthly-purchase-report-menu">
                                            <a href="{{url('report/monthly_purchase/'.date('Y'))}}">{{trans('file.Monthly Purchase')}}</a>
                                        </li>
                                    @endif
                                    @if(! \App\Services\Restaurant\RestaurantAccess::hidesOrderLog(auth()->user()))
                                    <li id="order-lifecycle-menu">
                                        <a href="{{ route('report.orderLifecycle', ['range' => 'today']) }}">Order Lifecycle</a>
                                        <ul class="report-sub">
                                            <li id="order-lifecycle-today"><a href="{{ route('report.orderLifecycle', ['range' => 'today']) }}">Today</a></li>
                                            <li id="order-lifecycle-week"><a href="{{ route('report.orderLifecycle', ['range' => 'week']) }}">This Week</a></li>
                                            <li id="order-lifecycle-month"><a href="{{ route('report.orderLifecycle', ['range' => 'month']) }}">This Month</a></li>
                                            <li id="order-lifecycle-year"><a href="{{ route('report.orderLifecycle', ['range' => 'year']) }}">This Year</a></li>
                                        </ul>
                                    </li>
                                    @endif
                                    <li id="table-report-menu">
                                        <a href="{{ route('report.tables', ['range' => 'today']) }}">Table Report</a>
                                        <ul class="report-sub">
                                            <li id="table-report-today"><a href="{{ route('report.tables', ['range' => 'today']) }}">Today</a></li>
                                            <li id="table-report-week"><a href="{{ route('report.tables', ['range' => 'week']) }}">This Week</a></li>
                                            <li id="table-report-month"><a href="{{ route('report.tables', ['range' => 'month']) }}">This Month</a></li>
                                            <li id="table-report-year"><a href="{{ route('report.tables', ['range' => 'year']) }}">This Year</a></li>
                                        </ul>
                                    </li>
                                    @if($profit_loss_active)
                                        <li id="profit-loss-report-menu">
                                            {!! Form::open(['route' => 'report.profitLoss', 'method' => 'post', 'id' => 'profitLoss-report-form']) !!}
                                            <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                                            <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />
                                            <a id="profitLoss-link" href="">{{trans('file.Summary Report')}}</a>
                                            {!! Form::close() !!}
                                        </li>
                                    @endif
                                    @if($best_seller_active)
                                        <li id="best-seller-report-menu">
                                            <a href="{{url('report/best_seller')}}">{{trans('file.Best Seller')}}</a>
                                        </li>
                                    @endif
                                    @if($product_report_active)
                                        <li id="product-report-menu">
                                            {!! Form::open(['route' => 'report.product', 'method' => 'get', 'id' => 'product-report-form']) !!}
                                            <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                                            <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />
                                            <input type="hidden" name="warehouse_id" value="0" />
                                            <a id="report-link" href="">{{trans('file.Product Report')}}</a>
                                            {!! Form::close() !!}
                                        </li>
                                    @endif
                                    @if($product_report_active)
                                        <li id="category_active">
                                            <a href="{{route('report.category')}}">Category Report</a>
                                        </li>
                                    @endif
                                    @if($average_sale_active)
                                        <li id="average_sale_active-menu">
                                            <a href="{{url('report/average_sale')}}">{{trans('file.AMC Report')}}</a>
                                        </li>
                                    @endif
                                    @if($payment_report_active)
                                        <li id="payment-report-menu">
                                            <a href="{{ route('report.payments', ['range' => 'day']) }}">{{trans('file.Payment Report')}}</a>
                                            <ul class="report-sub">
                                                <li id="payment-report-day"><a href="{{ route('report.payments', ['range' => 'day']) }}">Day</a></li>
                                                <li id="payment-report-month"><a href="{{ route('report.payments', ['range' => 'month']) }}">Month</a></li>
                                                <li id="payment-report-year"><a href="{{ route('report.payments', ['range' => 'year']) }}">Year</a></li>
                                                <li id="payment-report-customer"><a href="{{ route('report.payments', ['range' => 'customer']) }}">Customer</a></li>
                                            </ul>
                                        </li>
                                    @endif
                                    @if($purchase_report_active)
                                        <li id="purchase-report-menu">
                                            {!! Form::open(['route' => 'report.purchase', 'method' => 'post', 'id' => 'purchase-report-form']) !!}
                                            <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                                            <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />
                                            <input type="hidden" name="warehouse_id" value="0" />
                                            <a id="purchase-report-link" href="">{{trans('file.Purchase Report')}}</a>
                                            {!! Form::close() !!}
                                        </li>
                                    @endif
                                    @if($warehouse_report_active)
                                        <li id="warehouse-report-menu">
                                            <a id="warehouse-report-link" href="">{{trans('file.Warehouse Report')}}</a>
                                        </li>
                                    @endif
                                    @if($warehouse_stock_report_active)
                                        <li id="warehouse-stock-report-menu">
                                            <a href="{{route('report.warehouseStock')}}">{{trans('file.Warehouse Stock Chart')}}</a>
                                        </li>
                                    @endif
                                    @if($product_qty_alert_active)
                                        <li id="qtyAlert-report-menu">
                                            <a href="{{route('report.qtyAlert')}}">{{trans('file.Product Quantity Alert')}}</a>
                                        </li>
                                    @endif
                                    @if($user_report_active)
                                        <li id="user-report-menu">
                                            <a href="{{ route('report.staff', ['range' => 'month']) }}">{{trans('file.User Report')}}</a>
                                        </li>
                                    @endif
                                    @if($customer_report_active)
                                        <li id="customer-report-menu">
                                            <a href="{{ route('report.customers', ['range' => 'month']) }}">{{trans('file.Customer Report')}}</a>
                                        </li>
                                    @endif
                                    @if($supplier_report_active)
                                        <li id="supplier-report-menu">
                                            <a id="supplier-report-link" href="">{{trans('file.Supplier Report')}}</a>
                                        </li>
                                    @endif
                                    @if($due_report_active)
                                        <li id="due-report-menu">
                                            {!! Form::open(['route' => 'report.dueByDate', 'method' => 'post', 'id' => 'due-report-form']) !!}
                                            <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                                            <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />
                                            <a id="due-report-link" href="">{{trans('file.Due Report')}}</a>
                                            {!! Form::close() !!}
                                        </li>
                                        <li id="due-customer-report-menu">
                                            <a href="{{route('due-customer-report')}}">Creditor's Report</a>
                                        </li>
                                    @endif
                                </ul>
                            </li>
                        @endif

                        @if(Auth::user()->canManageHotelSettings())
                        <li><a href="#setting" aria-expanded="false" data-toggle="collapse"> <i class="dripicons-gear"></i><span>{{trans('file.settings')}}</span></a>
                            <ul id="setting" class="collapse list-unstyled ">
                                <?php
                                $send_notification_permission = DB::table('permissions')->where('name', 'send_notification')->first();
                                $send_notification_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $send_notification_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $warehouse_permission = DB::table('permissions')->where('name', 'warehouse')->first();
                                $warehouse_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $warehouse_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $customer_group_permission = DB::table('permissions')->where('name', 'customer_group')->first();
                                $customer_group_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $customer_group_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $brand_permission = DB::table('permissions')->where('name', 'brand')->first();
                                $brand_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $brand_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $unit_permission = DB::table('permissions')->where('name', 'unit')->first();
                                $unit_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $unit_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $currency_permission = DB::table('permissions')->where('name', 'currency')->first();
                                $currency_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $currency_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $tax_permission = DB::table('permissions')->where('name', 'tax')->first();
                                $tax_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $tax_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $general_setting_permission = DB::table('permissions')->where('name', 'general_setting')->first();
                                $general_setting_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $general_setting_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $backup_database_permission = DB::table('permissions')->where('name', 'backup_database')->first();
                                $backup_database_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $backup_database_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $mail_setting_permission = DB::table('permissions')->where('name', 'mail_setting')->first();
                                $mail_setting_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $mail_setting_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $pos_setting_permission = DB::table('permissions')->where('name', 'pos_setting')->first();
                                $pos_setting_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $pos_setting_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $reward_point_setting_permission = DB::table('permissions')->where('name', 'reward_point_setting')->first();
                                $reward_point_setting_permission_active = DB::table('role_has_permissions')->where([
                                    ['permission_id', $reward_point_setting_permission->id],
                                    ['role_id', $role->id]
                                ])->first();

                                $empty_database_permission = DB::table('permissions')->where('name', 'empty_database')->first();
                                $empty_database_permission_active = $empty_database_permission
                                    ? DB::table('role_has_permissions')->where([
                                        ['permission_id', $empty_database_permission->id],
                                        ['role_id', $role->id]
                                    ])->first()
                                    : null;
                                ?>
                                @if(Auth::user()->hasFullAdminAccess())
                                    <li id="role-menu"><a href="{{route('role.index')}}">{{trans('file.Role Permission')}}</a></li>
                                @endif
                                @if($send_notification_permission_active)
                                    <li id="notification-menu">
                                        <a href="" id="send-notification">{{trans('file.Send Notification')}}</a>
                                    </li>
                                @endif
                                @if($warehouse_permission_active)
                                    <li id="warehouse-menu"><a href="{{route('warehouse.index')}}">{{trans('file.Warehouse')}}</a></li>
                                @endif
                                @if($customer_group_permission_active)
                                    <li id="customer-group-menu"><a href="{{route('customer_group.index')}}">{{trans('file.Customer Group')}}</a></li>
                                @endif
                                @if($brand_permission_active)
                                    <li id="brand-menu"><a href="{{route('brand.index')}}">{{trans('file.Brand')}}</a></li>
                                @endif
                                @if($unit_permission_active)
                                    <li id="unit-menu"><a href="{{route('unit.index')}}">{{trans('file.Unit')}}</a></li>
                                @endif
                                @if($currency_permission_active)
                                    <li id="currency-menu"><a href="{{route('currency.index')}}">{{trans('file.Currency')}}</a></li>
                                @endif
                                @if($tax_permission_active)
                                    <li id="tax-menu"><a href="{{route('tax.index')}}">{{trans('file.Tax')}}</a></li>
                                @endif
                                <li id="user-menu"><a href="{{route('user.profile', ['id' => Auth::id()])}}">{{trans('file.User Profile')}}</a></li>
                                @if($backup_database_permission_active)
                                    <li id="backup-database-menu"><a href="#" data-toggle="modal" data-target="#sky-backup-modal">{{trans('file.Backup Database')}}</a></li>
                                @endif
                                @if($empty_database_permission_active)
                                    <li id="empty-database-menu">
                                        <a href="#" data-toggle="modal" data-target="#sky-empty-modal">{{trans('file.Empty Database')}}</a>
                                    </li>
                                @endif
                                @if($general_setting_permission_active)
                                    <li id="general-setting-menu"><a href="{{route('setting.general')}}">{{trans('file.General Setting')}}</a></li>
                                @endif
                                @if($skyCan('activity-logs') || Auth::user()->hasFullAdminAccess())
                                    <li id="activity-logs-menu"><a href="{{route('activity-logs.index')}}">Activity Logs</a></li>
                                @endif
                                @if(($skyCan('env-setting') || Auth::user()->hasFullAdminAccess()) && (!isset($cloudTenant) || $cloudTenant->type !== \App\Cloud\CloudTenantType::CUSTOMER))
                                    <li id="env-setting-menu"><a href="{{route('setting.env')}}">.env Settings</a></li>
                                @endif
                                @if($mail_setting_permission_active)
                                    <li id="mail-setting-menu"><a href="{{route('setting.mail')}}">{{trans('file.Mail Setting')}}</a></li>
                                @endif
                                @if($reward_point_setting_permission_active)
                                    <li id="reward-point-setting-menu"><a href="{{route('setting.rewardPoint')}}">{{trans('file.Reward Point Setting')}}</a></li>
                                @endif
                                @if($pos_setting_permission_active)
                                    <li id="pos-setting-menu"><a href="{{route('setting.pos')}}">POS {{trans('file.settings')}}</a></li>
                                @endif
                            </ul>
                        </li>
                        @endif
                    </ul>
                    @php
                        $__sideMenuOrder = \App\Support\SiteMenu::sideOrder();
                        $__settingsMenuOrder = \App\Support\SiteMenu::settingsOrder();
                        $__settingsLiKeyMap = \App\Support\SiteMenu::settingsLiKeyMap();
                        $__peopleMenuOrder = \App\Support\SiteMenu::peopleOrder();
                        $__peopleLiKeyMap = \App\Support\SiteMenu::peopleLiKeyMap();
                        $__whatsappMenuOrder = \App\Support\SiteMenu::whatsappOrder();
                        $__whatsappLiKeyMap = \App\Support\SiteMenu::whatsappLiKeyMap();
                        $__productMenuOrder = \App\Support\SiteMenu::productOrder();
                        $__productLiKeyMap = \App\Support\SiteMenu::productLiKeyMap();
                    @endphp
                    <script>
                    (function () {
                        var order = @json($__sideMenuOrder);
                        var ul = document.getElementById('side-main-menu');
                        if (!ul || !order || !order.length) return;
                        function keyOf(li) {
                            var a = null;
                            for (var i = 0; i < li.children.length; i++) {
                                if (li.children[i].tagName === 'A') { a = li.children[i]; break; }
                            }
                            if (!a) a = li.querySelector('a');
                            if (!a) return null;
                            if (a.getAttribute('data-nav-key')) return a.getAttribute('data-nav-key');
                            var href = a.getAttribute('href') || '';
                            if (href.charAt(0) === '#') {
                                var anchor = href.slice(1);
                                // collapse target ids differ from Site Content reorder keys
                                if (anchor === 'contracts-module') return 'contracts';
                                if (anchor === 'events-module') return 'events';
                                if (anchor === 'invitations-module') return 'invitations';
                                if (anchor === 'tasks-module') return 'tasks';
                                if (anchor === 'jobs-module') return 'jobs';
                                if (anchor === 'announcements-module') return 'announcements';
                                if (anchor === 'courses-module') return 'courses';
                                if (anchor === 'timesheets-module') return 'timesheets';
                                if (anchor === 'timesheet-admin-module') return 'timesheet-admin';
                                if (anchor === 'staff-permissions') return 'permissions';
                                if (anchor === 'online_invitation') return 'invitations';
                                if (anchor === 'restaurant-orders') return 'orders';
                                // Generic: #foo-module → foo (keeps future modules in sync)
                                if (/-module$/.test(anchor)) return anchor.replace(/-module$/, '');
                                return anchor;
                            }
                            if (/\/admin\/site-content/.test(href)) return 'site-content';
                            if (/\/admin\/guest-reviews/.test(href)) return 'guest-reviews';
                            if (/\/admin\/membership/.test(href)) return 'membership';
                            if (/\/admin\/leaders/.test(href)) return 'leaders';
                            if (/mai\/voice|mai-voice/.test(href)) return 'mai-voice';
                            if (/\/admin\/events/.test(href)) return 'events';
                            if (/\/admin\/contracts/.test(href)) return 'contracts';
                            if (/\/admin\/?$/.test(href) || /\/dashboard\/?$/.test(href)) return 'dashboard';
                            return null;
                        }
                        var kids = Array.prototype.slice.call(ul.children).filter(function (li) {
                            return li.tagName === 'LI';
                        });
                        var map = {};
                        kids.forEach(function (li) {
                            var k = keyOf(li);
                            if (k && !map[k]) map[k] = li;
                        });
                        var used = {};
                        // Apply saved order. Matched items move to the end in sequence.
                        order.forEach(function (k) {
                            if (map[k]) {
                                ul.appendChild(map[k]);
                                used[k] = true;
                            }
                        });
                        ['menu-photos', 'gallery'].forEach(function (k) {
                            if (map[k] && !used[k] && map['site-content']) {
                                map['site-content'].insertAdjacentElement('afterend', map[k]);
                                used[k] = true;
                            }
                        });
                        if (map['coth'] && map['help']) {
                            map['coth'].insertAdjacentElement('afterend', map['help']);
                            used['help'] = true;
                        }
                        if (map['tables'] && map['sale']) {
                            map['sale'].insertAdjacentElement('afterend', map['tables']);
                            used['tables'] = true;
                        }
                        if (map['ready-delivery'] && map['orders']) {
                            map['orders'].insertAdjacentElement('afterend', map['ready-delivery']);
                            used['ready-delivery'] = true;
                        }
                        if (map['calls'] && map['ready-delivery']) {
                            map['ready-delivery'].insertAdjacentElement('afterend', map['calls']);
                            used['calls'] = true;
                        } else if (map['calls'] && map['orders']) {
                            map['orders'].insertAdjacentElement('afterend', map['calls']);
                            used['calls'] = true;
                        }
                        // Unmatched LIs must NOT stay at the top (that floated Contracts above Dashboard).
                        kids.forEach(function (li) {
                            var k = keyOf(li);
                            if (!k || !used[k]) ul.appendChild(li);
                        });
                    })();
                    (function () {
                        var order = @json($__settingsMenuOrder);
                        var liKeyMap = @json($__settingsLiKeyMap);
                        var ul = document.getElementById('setting');
                        if (!ul || !order || !order.length) return;
                        var map = {};
                        Array.prototype.slice.call(ul.children).forEach(function (li) {
                            if (li.tagName !== 'LI') return;
                            var liId = li.getAttribute('id');
                            if (!liId || !liKeyMap[liId]) return;
                            var k = liKeyMap[liId];
                            if (!map[k]) map[k] = li;
                        });
                        order.forEach(function (k) { if (map[k]) ul.appendChild(map[k]); });
                    })();
                    (function () {
                        var order = @json($__peopleMenuOrder);
                        var liKeyMap = @json($__peopleLiKeyMap);
                        var ul = document.getElementById('people');
                        if (!ul || !order || !order.length) return;
                        var map = {};
                        Array.prototype.slice.call(ul.children).forEach(function (li) {
                            if (li.tagName !== 'LI') return;
                            var liId = li.getAttribute('id');
                            if (!liId || !liKeyMap[liId]) return;
                            var k = liKeyMap[liId];
                            if (!map[k]) map[k] = li;
                        });
                        order.forEach(function (k) { if (map[k]) ul.appendChild(map[k]); });
                    })();
                    (function () {
                        var order = @json($__whatsappMenuOrder);
                        var liKeyMap = @json($__whatsappLiKeyMap);
                        var ul = document.getElementById('whatsapp-module');
                        if (!ul || !order || !order.length) return;
                        var map = {};
                        Array.prototype.slice.call(ul.children).forEach(function (li) {
                            if (li.tagName !== 'LI') return;
                            var liId = li.getAttribute('id');
                            if (!liId || !liKeyMap[liId]) return;
                            var k = liKeyMap[liId];
                            if (!map[k]) map[k] = li;
                        });
                        order.forEach(function (k) { if (map[k]) ul.appendChild(map[k]); });
                    })();
                    (function () {
                        var order = @json($__productMenuOrder);
                        var liKeyMap = @json($__productLiKeyMap);
                        var ul = document.getElementById('product');
                        if (!ul || !order || !order.length) return;
                        var map = {};
                        Array.prototype.slice.call(ul.children).forEach(function (li) {
                            if (li.tagName !== 'LI') return;
                            var liId = li.getAttribute('id');
                            if (!liId || !liKeyMap[liId]) return;
                            var k = liKeyMap[liId];
                            if (!map[k]) map[k] = li;
                        });
                        order.forEach(function (k) { if (map[k]) ul.appendChild(map[k]); });
                    })();
                    </script>
                </div>
                <div class="sidebar-user-panel">
                    <div class="sidebar-user-meta">
                        <div class="sidebar-user-avatar">{{ $userInitial }}</div>
                        <div>
                            <div class="sidebar-user-name">{{ Auth::user()->name }}</div>
                            <span class="sidebar-user-role">{{ ucfirst($role->name ?? 'User') }}</span>
                        </div>
                    </div>
                    <a href="{{ route('user.profile', ['id' => Auth::id()]) }}" class="sidebar-user-link">
                        <i class="dripicons-user"></i> My Profile
                    </a>
                    <a href="{{ route('user.profile', ['id' => Auth::id()]) }}#change-password" class="sidebar-user-link">
                        <i class="dripicons-lock"></i> Change password
                    </a>
                    <a href="{{ url('/logout') }}" class="sidebar-user-link logout-link">
                        <i class="dripicons-power"></i> Log out
                    </a>
                </div>
            </div>
          </nav>
          <div class="sidebar-backdrop" id="sidebar-backdrop" aria-hidden="true"></div>
          <div class="account-dock" id="account-dock">
              <div class="account-dock-menu" id="account-dock-menu" hidden>
                  <a href="{{ route('user.profile', ['id' => Auth::id()]) }}">Profile</a>
                  <a href="{{ route('user.profile', ['id' => Auth::id()]) }}#change-password">Change password</a>
                  <a href="{{ url('/logout') }}" class="is-logout">Log out</a>
              </div>
              <div class="account-dock-row">
                  <button type="button" class="account-dock-btn" id="account-dock-btn" aria-expanded="false" aria-controls="account-dock-menu">
                      <span class="account-dock-avatar">{{ $userInitial }}</span>
                      <span class="account-dock-name">{{ Auth::user()->name }}</span>
                  </button>
              </div>
          </div>
          <script>
              (function () {
                  var btn = document.getElementById('account-dock-btn');
                  var menu = document.getElementById('account-dock-menu');
                  if (!btn || !menu) return;
                  btn.addEventListener('click', function (e) {
                      e.stopPropagation();
                      var open = menu.hasAttribute('hidden');
                      if (open) menu.removeAttribute('hidden');
                      else menu.setAttribute('hidden', 'hidden');
                      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
                  });
                  document.addEventListener('click', function (e) {
                      if (!e.target.closest || e.target.closest('#account-dock')) return;
                      menu.setAttribute('hidden', 'hidden');
                      btn.setAttribute('aria-expanded', 'false');
                  });
              })();
          </script>
        <!-- End Side Navbar -->
          <header class="header">
            <nav class="navbar">
              <div class="container-fluid">
                <div class="navbar-holder d-flex align-items-center justify-content-between">
                  <a id="toggle-btn" href="#" class="menu-btn" aria-label="Open menu" aria-expanded="false"><i class="fa fa-bars"> </i></a>
                  <span class="brand-big">
                      <a href="{{ url('/admin') }}"><h1 class="d-inline">{{ $brandTitle }}</h1></a>
                  </span>

                  <ul class="nav-menu list-unstyled d-flex flex-md-row align-items-md-center">
                    <?php
                      $add_permission = DB::table('permissions')->where('name', 'sales-pos')->first();
                      $add_permission_active = $add_permission ? DB::table('role_has_permissions')->where([
                          ['permission_id', $add_permission->id],
                          ['role_id', $role->id]
                      ])->first() : null;
                    ?>
                    @if($add_permission_active)
                    <li class="nav-item"><a class="dropdown-item btn-pos btn-sm" href="{{route('sale.pos')}}"><i class="dripicons-shopping-bag"></i><span> POS</span></a></li>
                    @endif
                    <li class="nav-item"><a id="btnFullscreen" data-toggle="tooltip" title="{{trans('file.Full Screen')}}"><i class="dripicons-expand"></i></a></li>
                    @if(\Auth::user()->role_id <= 2 || \Auth::user()->hasFullAdminAccess())
                      <li class="nav-item"><a href="{{route('cashRegister.index')}}" data-toggle="tooltip" title="{{trans('file.Cash Register List')}}"><i class="dripicons-archive"></i></a></li>
                    @endif
                    @if($product_qty_alert_active)
                      @if(($alert_product + count(\Auth::user()->unreadNotifications)) > 0)
                      <li class="nav-item" id="notification-icon">
                            <a rel="nofollow" data-toggle="tooltip" title="{{__('Notifications')}}" class="nav-link dropdown-item"><i class="dripicons-bell"></i><span class="badge badge-danger notification-number">{{$alert_product + count(\Auth::user()->unreadNotifications)}}</span>
                            </a>
                            <ul class="right-sidebar">
                                <li class="notifications">
                                  <a href="{{route('report.qtyAlert')}}" class="btn btn-link"> {{$alert_product}} product exceeds alert quantity</a>
                                </li>
                                @foreach(\Auth::user()->unreadNotifications as $key => $notification)
                                    <li class="notifications">
                                        @if(!empty($notification->data['link']))
                                            <a href="{{ $notification->data['link'] }}" class="btn btn-link">{{ $notification->data['message'] }}</a>
                                        @else
                                            <a href="#" class="btn btn-link">{{ $notification->data['message'] }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                      </li>
                      @elseif(count(\Auth::user()->unreadNotifications) > 0)
                      <li class="nav-item" id="notification-icon">
                            <a rel="nofollow" data-toggle="tooltip" title="{{__('Notifications')}}" class="nav-link dropdown-item"><i class="dripicons-bell"></i><span class="badge badge-danger notification-number">{{count(\Auth::user()->unreadNotifications)}}</span>
                            </a>
                            <ul class="right-sidebar">
                                @foreach(\Auth::user()->unreadNotifications as $key => $notification)
                                    <li class="notifications">
                                        @if(!empty($notification->data['link']))
                                            <a href="{{ $notification->data['link'] }}" class="btn btn-link">{{ $notification->data['message'] }}</a>
                                        @else
                                            <a href="#" class="btn btn-link">{{ $notification->data['message'] }}</a>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                      </li>
                      @endif
                    @endif
                    <li class="nav-item">
                          <a rel="nofollow" data-toggle="tooltip" class="nav-link dropdown-item"><i class="dripicons-web"></i></a>
                          <ul class="right-sidebar">
                              <li>
                                <a href="{{ url('language_switch/en') }}" class="btn btn-link"> English</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/es') }}" class="btn btn-link"> Español</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/ar') }}" class="btn btn-link"> عربى</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/pt_BR') }}" class="btn btn-link"> Portuguese</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/fr') }}" class="btn btn-link"> Français</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/de') }}" class="btn btn-link"> Deutsche</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/id') }}" class="btn btn-link"> Malay</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/hi') }}" class="btn btn-link"> हिंदी</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/vi') }}" class="btn btn-link"> Tiếng Việt</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/ru') }}" class="btn btn-link"> русский</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/bg') }}" class="btn btn-link"> български</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/tr') }}" class="btn btn-link"> Türk</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/it') }}" class="btn btn-link"> Italiano</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/nl') }}" class="btn btn-link"> Nederlands</a>
                              </li>
                              <li>
                                <a href="{{ url('language_switch/lao') }}" class="btn btn-link"> Lao</a>
                              </li>
                          </ul>
                    </li>
                  </ul>
                </div>
              </div>
            </nav>
          </header>
        <div class="page">

          <!-- notification modal -->
          <div id="notification-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Send Notification')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'notifications.store', 'method' => 'post']) !!}
                          <div class="row">
                              <?php
                                  $lims_user_list = DB::table('users')->where([
                                    ['is_active', true],
                                    ['id', '!=', \Auth::user()->id]
                                  ])->get();
                              ?>
                              <div class="col-md-6 form-group">
                                  <label>{{trans('file.User')}} *</label>
                                  <select name="user_id" class="selectpicker form-control" required data-live-search="true"   title="Select user...">
                                      @foreach($lims_user_list as $user)
                                      <option value="{{$user->id}}">{{$user->name . ' (' . $user->email. ')'}}</option>
                                      @endforeach
                                  </select>
                              </div>
                              <div class="col-md-12 form-group">
                                  <label>{{trans('file.Message')}} *</label>
                                  <textarea rows="5" name="message" class="form-control" required></textarea>
                              </div>
                          </div>
                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end notification modal -->

          <!-- expense modal -->
          <div id="expense-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Add Expense')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'expenses.store', 'method' => 'post']) !!}
                        <?php
                          $lims_expense_category_list = DB::table('expense_categories')->where('is_active', true)->get();
                          $lims_products_category_list = DB::table('categories')->where('is_active', true)->get();
                          if(Auth::user()->role_id > 2)
                            $lims_warehouse_list = DB::table('warehouses')->where([
                              ['is_active', true],
                              ['id', Auth::user()->warehouse_id]
                            ])->get();
                          else
                            $lims_warehouse_list = DB::table('warehouses')->where('is_active', true)->get();
                          $lims_account_list = \App\Account::where('is_active', true)->get();
                          $lims_department_list = \App\Department::where('is_active', true)->get();

                        ?>
                          <div class="row">
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Expense Category')}} *</label>
                                <select name="expense_category_id" class="selectpicker form-control" required data-live-search="true"   title="Select Expense Category...">
                                    @foreach($lims_expense_category_list as $expense_category)
                                    <option value="{{$expense_category->id}}">{{$expense_category->name . ' (' . $expense_category->code. ')'}}</option>
                                    @endforeach
                                </select>
                            </div>
                          <div class="col-md-6 form-group">
                              <label>{{trans('file.Product Category')}} *</label>
                              <select name="category_id" class="selectpicker form-control" required data-live-search="true"   title="Select Products Category...">
                                  @foreach($lims_products_category_list as $expense_category)
                                      <option value="{{$expense_category->id}}">{{$expense_category->name}}</option>
                                  @endforeach
                              </select>
                          </div>
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Warehouse')}} *</label>
                                <select name="warehouse_id" class="selectpicker form-control" required data-live-search="true"   title="Select Warehouse...">
                                    @foreach($lims_warehouse_list as $warehouse)
                                    <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label>{{trans('file.Amount')}} *</label>
                                <input type="number" name="amount" step="any" required class="form-control">
                            </div>
                            <div class="col-md-6 form-group">
                                <label> {{trans('file.Account')}}</label>
                                <select class="form-control selectpicker" name="account_id">
                                @foreach($lims_account_list as $account)
                                    @if($account->is_default)
                                    <option selected value="{{$account->id}}">{{$account->name}} [{{$account->account_no}}]</option>
                                    @else
                                    <option value="{{$account->id}}">{{$account->name}} [{{$account->account_no}}]</option>
                                    @endif
                                @endforeach
                                </select>
                            </div>
                          </div>
                          <div class="form-group">
                              <label>{{trans('file.Note')}}</label>
                              <textarea name="note" rows="3" class="form-control"></textarea>
                          </div>
                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end expense modal -->

      <!-- account modal -->
      <div id="account-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
        <div role="document" class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Add Account')}}</h5>
                    <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                </div>
                <div class="modal-body">
                  <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                    {!! Form::open(['route' => 'accounts.store', 'method' => 'post']) !!}
                      <div class="form-group">
                          <label>{{trans('file.Account No')}} *</label>
                          <input type="text" name="account_no" required class="form-control">
                      </div>

                      <div class="form-group">
                          <label>{{trans('file.name')}} *</label>
                          <input type="text" name="name" required class="form-control">
                      </div>
                      <div class="form-group">
                          <label>{{trans('file.Initial Balance')}}</label>
                          <input type="number" name="initial_balance" step="any" class="form-control">
                      </div>
                      <div class="form-group">
                          <label>{{trans('file.Note')}}</label>
                          <textarea name="note" rows="3" class="form-control"></textarea>
                      </div>
                      <div class="form-group">
                          <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                      </div>
                    {{ Form::close() }}
                </div>
            </div>
        </div>
      </div>
      <!-- end account modal -->

          <!-- account statement modal -->
          <div id="account-statement-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Account Statement')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'accounts.statement', 'method' => 'post']) !!}
                          <div class="row">
                            <div class="col-md-6 form-group">
                                <label> {{trans('file.Account')}}</label>
                                <select class="form-control selectpicker" name="account_id">
                                @foreach($lims_account_list as $account)
                                    <option value="{{$account->id}}">{{$account->name}} [{{$account->account_no}}]</option>
                                @endforeach
                                </select>
                            </div>
                            <div class="col-md-6 form-group">
                                <label> {{trans('file.Type')}}</label>
                                <select class="form-control selectpicker" name="type">
                                    <option value="0">{{trans('file.All')}}</option>
                                    <option value="1">{{trans('file.Debit')}}</option>
                                    <option value="2">{{trans('file.Credit')}}</option>
                                </select>
                            </div>
                            <div class="col-md-12 form-group">
                                <label>{{trans('file.Choose Your Date')}}</label>
                                <div class="input-group">
                                    <input type="text" class="daterangepicker-field form-control" required />
                                    <input type="hidden" name="start_date" />
                                    <input type="hidden" name="end_date" />
                                </div>
                            </div>
                          </div>
                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end account statement modal -->

          <!-- warehouse modal -->
          <div id="warehouse-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Warehouse Report')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'report.warehouse', 'method' => 'post']) !!}
                        <?php
                          $lims_warehouse_list = DB::table('warehouses')->where('is_active', true)->get();
                        ?>
                          <div class="form-group">
                              <label>{{trans('file.Warehouse')}} *</label>
                              <select name="warehouse_id" class="selectpicker form-control" required data-live-search="true" id="warehouse-id"   title="Select warehouse...">
                                  @foreach($lims_warehouse_list as $warehouse)
                                  <option value="{{$warehouse->id}}">{{$warehouse->name}}</option>
                                  @endforeach
                              </select>
                          </div>

                          <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                          <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />

                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end warehouse modal -->

          <!-- user modal -->
          <div id="user-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.User Report')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'report.user', 'method' => 'post']) !!}
                        <?php
                          $lims_user_list = DB::table('users')->where('is_active', true)->get();
                        ?>
                          <div class="form-group">
                              <label>{{trans('file.User')}} *</label>
                              <select name="user_id" class="selectpicker form-control" required data-live-search="true" id="user-id"   title="Select user...">
                                  @foreach($lims_user_list as $user)
                                  <option value="{{$user->id}}">{{$user->name . ' (' . $user->phone. ')'}}</option>
                                  @endforeach
                              </select>
                          </div>

                          <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                          <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />

                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end user modal -->

          <!-- customer modal -->
          <div id="customer-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Customer Report')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'report.customer', 'method' => 'post']) !!}
                        <?php
                          $lims_customer_list = DB::table('customers')->where('is_active', true)->get();
                        ?>
                          <div class="form-group">
                              <label>{{trans('file.customer')}} *</label>
                              <select name="customer_id" class="selectpicker form-control" required data-live-search="true" id="customer-id"   title="Select customer...">
                                  @foreach($lims_customer_list as $customer)
                                  <option value="{{$customer->id}}">{{$customer->name . ' (' . $customer->phone_number. ')'}}</option>
                                  @endforeach
                              </select>
                          </div>

                          <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                          <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />

                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end customer modal -->

          <!-- supplier modal -->
          <div id="supplier-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true" class="modal fade text-left">
            <div role="document" class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 id="exampleModalLabel" class="modal-title">{{trans('file.Supplier Report')}}</h5>
                        <button type="button" data-dismiss="modal" aria-label="Close" class="close"><span aria-hidden="true"><i class="dripicons-cross"></i></span></button>
                    </div>
                    <div class="modal-body">
                      <p class="italic"><small>{{trans('file.The field labels marked with * are required input fields')}}.</small></p>
                        {!! Form::open(['route' => 'report.supplier', 'method' => 'post']) !!}
                        <?php
                          $lims_supplier_list = DB::table('suppliers')->where('is_active', true)->get();
                        ?>
                          <div class="form-group">
                              <label>{{trans('file.Supplier')}} *</label>
                              <select name="supplier_id" class="selectpicker form-control" required data-live-search="true" id="supplier-id"   title="Select Supplier...">
                                  @foreach($lims_supplier_list as $supplier)
                                  <option value="{{$supplier->id}}">{{$supplier->name . ' (' . $supplier->phone_number. ')'}}</option>
                                  @endforeach
                              </select>
                          </div>

                          <input type="hidden" name="start_date" value="{{date('Y-m').'-'.'01'}}" />
                          <input type="hidden" name="end_date" value="{{date('Y-m-d')}}" />

                          <div class="form-group">
                              <button type="submit" class="btn btn-primary">{{trans('file.submit')}}</button>
                          </div>
                        {{ Form::close() }}
                    </div>
                </div>
            </div>
          </div>
          <!-- end supplier modal -->

          <div id="content" class="animate-bottom">
              <div class="container-fluid">
                  <div id="beyond-module-tabs" class="beyond-module-tabs">
                      <div class="beyond-module-tabs-row">
                          <div class="beyond-module-tabs-main">
                              <div id="beyond-module-tabs-label" class="beyond-module-tabs-label"></div>
                              <div id="beyond-module-tabs-nav" class="beyond-module-tabs-nav"></div>
                          </div>
                          @php
                              $momoWalletText = null;
                              $momoWalletRoutes = ['payment.index', 'payout.index', 'payout.request', 'deposit.index', 'deposit.desk', 'momo.payments', 'payment.transactions'];
                              $showMomoWallet = in_array(optional(request()->route())->getName(), $momoWalletRoutes, true);
                              if ($showMomoWallet) {
                                  $cachedWallet = \Illuminate\Support\Facades\Cache::get('skyline.campay.app_balance');
                                  $momoWalletText = is_string($cachedWallet) ? $cachedWallet : '';
                              }
                          @endphp
                          @if(!empty($showMomoWallet))
                              <div class="momo-wallet-corner">
                                  <strong id="momo-wallet-total">{{ $momoWalletText }}</strong>
                              </div>
                              <script>
                                  (function () {
                                      var strong = document.getElementById('momo-wallet-total');
                                      if (!strong) return;
                                      var url = @json(route('deposit.live'));
                                      function tick() {
                                          fetch(url, {headers: {Accept: 'application/json'}, credentials: 'same-origin'})
                                              .then(function (response) { return response.json(); })
                                              .then(function (data) {
                                                  if (data.total) strong.textContent = data.total;
                                                  (data.rows || []).forEach(function (row) {
                                                      var line = document.querySelector('[data-deposit="' + row.id + '"] .pay-pill');
                                                      if (!line) return;
                                                      line.className = 'pay-pill pay-pill-' + row.tone;
                                                      line.textContent = row.status;
                                                  });
                                                  setTimeout(tick, data.pending ? 4000 : 8000);
                                              })
                                              .catch(function () { setTimeout(tick, 10000); });
                                      }
                                      setTimeout(tick, 4000);
                                  })();
                              </script>
                          @endif
                      </div>
                      <div id="beyond-module-tabs-sub" class="beyond-module-tabs-sub"></div>
                  </div>
              </div>
              @include('sale.partials.payment_receipt_prompt')
              @yield('content')
          </div>

          <footer class="main-footer">
            <div class="container-fluid">
              <div class="row">
                <div class="col-sm-12">
                  <p>&copy; {{$general_setting->site_title}} | {{trans('file.Developed')}} {{trans('file.By')}} <span class="external">{{$general_setting->developed_by}}</span> <span class="text-muted">| {{ \App\Support\AppVersion::erp() }}</span></p>
                </div>
              </div>
            </div>
          </footer>
        </div>
        @yield('scripts')
        @include('components.image_paste_script')
        @include('components.whatsapp_phone_script')
        @include('components.activity_click_logger')
        <script type="text/javascript">

          var alert_product = <?php echo json_encode($alert_product) ?>;

          if ($(window).outerWidth() > 1199) {
              $('nav.side-navbar').removeClass('shrink is-open');
              $('#sidebar-backdrop').removeClass('is-visible');
              $('body').removeClass('sidebar-open');
          } else {
              var homePath = (window.location.pathname || '').replace(/\/+$/, '') || '/';
              if (homePath === '/admin' || homePath === '/dashboard') {
                  $('nav.side-navbar').addClass('is-open').removeClass('shrink');
                  $('#sidebar-backdrop').addClass('is-visible');
                  $('body').addClass('sidebar-open');
                  $('#toggle-btn').attr('aria-expanded', 'true');
              } else {
                  $('nav.side-navbar').removeClass('is-open');
                  $('#sidebar-backdrop').removeClass('is-visible');
                  $('body').removeClass('sidebar-open');
              }
          }
          function myFunction() {
              setTimeout(showPage, 150);
          }
          function showPage() {
            var loader = document.getElementById("loader");
            var content = document.getElementById("content");
            if (loader) loader.style.display = "none";
            if (content) content.style.display = "block";
          }
          setTimeout(showPage, 3000);

          if ($('meta[name="csrf-token"]').length) {
              $.ajaxSetup({
                  headers: {
                      'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                  }
              });
          }

          function saveValue(e) {
              if (e && e.id) {
                  localStorage.setItem(e.id, e.value);
              }
          }

          $("div.alert").delay(3000).slideUp(750);

          function confirmDelete() {
              if (confirm("Are you sure want to delete?")) {
                  return true;
              }
              return false;
          }

          $("li#notification-icon").on("click", function (argument) {
              $.get('notifications/mark-as-read', function(data) {
                  $("span.notification-number").text(alert_product);
              });
          });

          $("a#add-expense").click(function(e){
            e.preventDefault();
            $('#expense-modal').modal();
          });

          $("a#send-notification").click(function(e){
            e.preventDefault();
            $('#notification-modal').modal();
          });

          $("a#add-account").click(function(e){
            e.preventDefault();
            $('#account-modal').modal();
          });

          $("a#account-statement").click(function(e){
            e.preventDefault();
            $('#account-statement-modal').modal();
          });

          $("a#profitLoss-link").click(function(e){
            e.preventDefault();
            $("#profitLoss-report-form").submit();
          });

          $("a#report-link").click(function(e){
            e.preventDefault();
            $("#product-report-form").submit();
          });

          $("a#report-link-category").click(function(e){
            e.preventDefault();
            $("#category-report-form").submit();
          });

          $("a#purchase-report-link").click(function(e){
            e.preventDefault();
            $("#purchase-report-form").submit();
          });

          $("a#payment-report-link").click(function(e){
            e.preventDefault();
            $("#payment-report-form").submit();
          });

          $("a#warehouse-report-link").click(function(e){
            e.preventDefault();
            $('#warehouse-modal').modal();
          });

          $("a#user-report-link").click(function(e){
            e.preventDefault();
            $('#user-modal').modal();
          });

          $("a#customer-report-link").click(function(e){
            e.preventDefault();
            $('#customer-modal').modal();
          });

          $("a#supplier-report-link").click(function(e){
            e.preventDefault();
            $('#supplier-modal').modal();
          });

          $("a#due-report-link").click(function(e){
            e.preventDefault();
            $("#due-report-form").submit();
          });

          $(".daterangepicker-field").daterangepicker({
              callback: function(startDate, endDate, period){
                var start_date = startDate.format('YYYY-MM-DD');
                var end_date = endDate.format('YYYY-MM-DD');
                var title = start_date + ' To ' + end_date;
                $(this).val(title);
                $('#account-statement-modal input[name="start_date"]').val(start_date);
                $('#account-statement-modal input[name="end_date"]').val(end_date);
              }
          });

          $('select.selectpicker').each(function () {
              var $el = $(this);
              if ($el.data('selectpicker') || $el.parent().hasClass('bootstrap-select')) {
                  return;
              }
              $el.selectpicker({
                  style: 'btn-link',
              });
          });

          (function () {
              function isCustomerSelect($select) {
                  var name = ($select.attr('name') || '').toLowerCase();
                  var id = ($select.attr('id') || '').toLowerCase();
                  return name.indexOf('customer') !== -1 || id.indexOf('customer') !== -1 || $select.hasClass('customer-type-search');
              }

              if (!$('#customer-type-search-style').length) {
                  $('head').append('<style id="customer-type-search-style">.customer-search-empty .dropdown-menu li:not(.bs-searchbox):not(.no-results){display:none!important;}.customer-search-empty .bs-searchbox input::placeholder{color:#6c757d;}</style>');
              }

              $(document).on('shown.bs.select', 'select.selectpicker', function () {
                  var $select = $(this);
                  if (!isCustomerSelect($select)) {
                      return;
                  }
                  var $input = $select.closest('.bootstrap-select').find('.bs-searchbox input');
                  if ($input.length && !$input.attr('placeholder')) {
                      $input.attr('placeholder', 'Type name or phone to search...');
                  }
              });

              $(document).on('show.bs.select', 'select.selectpicker', function () {
                  var $select = $(this);
                  if (!isCustomerSelect($select)) {
                      return;
                  }
                  var $wrapper = $select.closest('.bootstrap-select');
                  $wrapper.addClass('customer-search-empty');
                  setTimeout(function () {
                      $wrapper.find('.bs-searchbox input').val('').trigger('keyup');
                  }, 0);
              });

              $(document).on('hidden.bs.select', 'select.selectpicker', function () {
                  $(this).closest('.bootstrap-select').removeClass('customer-search-empty');
              });

              $(document).on('keyup input', '.bs-searchbox input', function () {
                  var term = $(this).val().trim();
                  var $wrapper = $(this).closest('.bootstrap-select');
                  var $select = $wrapper.find('select.selectpicker');
                  if (!$select.length || !isCustomerSelect($select)) {
                      return;
                  }
                  if (term.length === 0) {
                      $wrapper.addClass('customer-search-empty');
                  } else {
                      $wrapper.removeClass('customer-search-empty');
                  }
              });
          })();

          function numberWithCommas(x) {
              return x.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
          }

          (function () {
              var tabIconMap = {
                  'category-menu': 'dripicons-tags',
                  'product-list-menu': 'dripicons-view-list',
                  'product-create-menu': 'dripicons-plus',
                  'printBarcode-menu': 'dripicons-print',
                  'adjustment-list-menu': 'dripicons-document',
                  'adjustment-create-menu': 'dripicons-document-edit',
                  'stock-count-menu': 'dripicons-checklist',
                  'purchase-list-menu': 'dripicons-cart',
                  'purchase-create-menu': 'dripicons-plus',
                  'purchase-import-menu': 'dripicons-download',
                  'sale-list-menu': 'dripicons-view-list',
                  'sale-create-menu': 'dripicons-plus',
                  'sale-import-menu': 'dripicons-download',
                  'booking-create-menu': 'dripicons-plus',
                  'booking-index-menu': 'dripicons-view-list',
                  'booking-reminders-menu': 'dripicons-bell',
                  'booking-awaiting-menu': 'dripicons-pencil',
                  'booking-pending-menu': 'dripicons-hourglass',
                  'booking-signed-menu': 'dripicons-checkmark',
                  'booking-goods-received-menu': 'dripicons-archive',
                  'booking-product-menu': 'dripicons-basket',
                  'booking-report-menu': 'dripicons-graph-line',
                  'role-menu': 'dripicons-lock',
                  'warehouse-menu': 'dripicons-home',
                  'biller-list-menu': 'dripicons-user-id',
                  'supplier-list-menu': 'dripicons-user',
                  'customer-list-menu': 'dripicons-view-list',
                  'user-list-menu': 'dripicons-user',
                  'supervisor-list-menu': 'dripicons-user-group',
                  'intern-list-menu': 'fa fa-graduation-cap',
                  'customer-create-menu': 'dripicons-plus',
                  'user-create-menu': 'dripicons-plus',
                  'supervisor-create-menu': 'dripicons-plus',
                  'intern-create-menu': 'dripicons-plus',
                  'biller-create-menu': 'dripicons-plus',
                  'supplier-create-menu': 'dripicons-plus',
                  'customer-group-menu': 'dripicons-user-group',
                  'whatsapp-groups-menu': 'dripicons-user-group',
                  'brand-menu': 'dripicons-star',
                  'unit-menu': 'dripicons-scale',
                  'currency-menu': 'dripicons-wallet',
                  'tax-menu': 'dripicons-percent',
                  'user-menu': 'dripicons-user',
                  'my-transactions-menu': 'dripicons-swap',
                  'my-holiday-menu': 'dripicons-vibrate',
                  'create-sms-menu': 'dripicons-message',
                  'backup-database-menu': 'dripicons-stack',
                  'empty-database-menu': 'dripicons-trash',
                  'general-setting-menu': 'dripicons-gear',
                  'env-setting-menu': 'dripicons-document-edit',
                  'mail-setting-menu': 'dripicons-mail',
                  'reward-point-setting-menu': 'dripicons-star',
                  'messaging-setting-menu': 'dripicons-message',
                  'sms-setting-menu': 'dripicons-message',
                  'pos-setting-menu': 'dripicons-cart',
                  'hrm-setting-menu': 'dripicons-user-group',
                  'notification-menu': 'dripicons-bell',
                  'jobs-applicants-menu': 'dripicons-user',
                  'jobs-list-menu': 'dripicons-briefcase',
                  'jobs-create-menu': 'dripicons-plus',
                  'jobs-create-intern-menu': 'dripicons-user',
                  'jobs-apps-menu': 'dripicons-user-group',
                  'jobs-awaiting-menu': 'dripicons-clock',
                  'jobs-selected-menu': 'dripicons-checkmark',
                  'jobs-rejected-menu': 'dripicons-wrong',
                  'order-lane-restaurant': 'fa fa-cutlery',
                  'order-lane-bar': 'fa fa-glass',
                  'order-lane-online': 'fa fa-globe',
                  'restaurant-tables-menu': 'fa fa-th-large',
                  'call-center-menu': 'fa fa-phone',
                  'payment-index-menu': 'fa fa-clock-o',
                  'payout-index-menu': 'fa fa-paper-plane',
                  'payout-request-menu': 'fa fa-mobile',
                  'desposit-index-menu': 'fa fa-university',
                  'chart-of-account-menu': 'dripicons-graph-bar',
                  'bank-menu': 'dripicons-wallet',
                  'bank-statements-menu': 'dripicons-document',
                  'account-list-menu': 'dripicons-view-list',
                  'account-statement-menu': 'dripicons-document',
                  'money-transfer-menu': 'dripicons-swap',
                  'balance-sheet-menu': 'dripicons-scale',
                  'income-statement-menu': 'dripicons-graph-line'
              };

              var tabLabelIcons = {
                  'restaurant': 'fa fa-cutlery',
                  'bar': 'fa fa-glass',
                  'online orders': 'fa fa-globe',
                  'tables': 'fa fa-th-large',
                  'awaiting payment': 'fa fa-clock-o',
                  'payout': 'fa fa-paper-plane',
                  'payout request': 'fa fa-paper-plane',
                  'deposit': 'fa fa-mobile',
                  'deposits': 'fa fa-university'
              };

              function resolveTabIcon($link, $parentLink, label) {
                  var liId = $link.closest('li').attr('id');
                  if (liId && tabIconMap[liId]) {
                      return tabIconMap[liId];
                  }

                  var named = tabLabelIcons[$.trim(label || '').toLowerCase()];
                  if (named) {
                      return named;
                  }

                  var parentIcon = $parentLink.find('i').first().attr('class') || '';
                  var parts = parentIcon.split(' ');
                  var drip = parts.filter(function (cls) { return cls.indexOf('dripicons-') === 0; });
                  if (drip.length) {
                      return drip[0];
                  }
                  var fa = parts.filter(function (cls) { return cls.indexOf('fa-') === 0; });
                  if (fa.length) {
                      return 'fa ' + fa[0];
                  }

                  return 'dripicons-link';
              }

              function buildModuleTabs() {
                  var $tabsWrap = $('#beyond-module-tabs');
                  if ($('.jb-nav, .an-nav, .qt-nav, .tm-nav, .cm-nav, .ct-nav, .perm-nav, .ts-nav').length) {
                      $tabsWrap.removeClass('is-visible').hide();
                      return;
                  }

                  var onReport = /\/report(\/|$)/.test(window.location.pathname);
                  var $activeItem = $('#side-main-menu ul.collapse li.active').first();
                  if (onReport) {
                      $activeItem = $('#report li.active').first();
                      if (!$activeItem.length) {
                          $activeItem = $('#report > li').first();
                      }
                  }
                  if (!$activeItem.length) {
                      $tabsWrap.removeClass('is-visible');
                      return;
                  }

                  var $submenu = $activeItem.closest('ul.collapse');
                  var $parentLink = $submenu.siblings('a').first();
                  var $parentLi = $submenu.closest('li');
                  var parentLabel = $.trim($parentLink.find('span').first().text()) || $.trim($parentLink.text());
                  var $nav = $('#beyond-module-tabs-nav');
                  var $sub = $('#beyond-module-tabs-sub');

                  $parentLi.children('a').addClass('menu-parent-active').attr('aria-expanded', 'true');
                  $('#beyond-module-tabs-label').text(parentLabel);
                  $nav.empty();
                  $sub.empty().removeClass('is-visible');
                  var seenHref = {};

                  $submenu.find('> li').each(function (index) {
                      var $li = $(this);
                      var $link = $li.children('a').first();
                      if (!$link.length) {
                          $link = $li.find('form a').first();
                      }
                      if (!$link.length) {
                          return;
                      }
                      var href = $.trim($link.attr('href') || '');
                      var $form = $link.closest('form');
                      if (href.indexOf('javascript') === 0) {
                          return;
                      }
                      var key = href && href !== '#' ? href : ('form:' + ($form.attr('id') || '') + ':' + $.trim($link.text()));
                      if (seenHref[key]) {
                          return;
                      }
                      seenHref[key] = true;

                      var $li = $link.closest('li');
                      var $badge = $link.find('.beyond-attention-badge, .badge-count, .badge').first();
                      if (!$badge.length) {
                          $badge = $li.children('.beyond-attention-badge, .badge-count, .badge').first();
                      }
                      var badgeCount = $badge.length ? $.trim($badge.text()) : '';
                      var label = $.trim($link.clone().children('.beyond-attention-badge, .badge-count, .badge').remove().end().text());
                      if (!label) {
                          return;
                      }

                      var tones = ['tone-blue', 'tone-gold', 'tone-purple', 'tone-pink', 'tone-green', 'tone-orange', 'tone-teal', 'tone-red'];
                      var toneClass = tones[index % tones.length];
                      var isActive = $link.closest('li').hasClass('active');
                      var iconClass = resolveTabIcon($link, $parentLink, label);
                      var tabHref = href && href !== '#' ? href : '#';
                      var modalTarget = $link.attr('data-target');
                      var $tab = $('<a>', {
                          'class': 'beyond-module-tab ' + toneClass + (isActive ? ' is-active' : ''),
                          'href': tabHref
                      });
                      if (modalTarget) {
                          $tab.attr('data-toggle', 'modal').attr('data-target', modalTarget);
                          $tab.on('click', function (e) {
                              e.preventDefault();
                              $(modalTarget).modal('show');
                          });
                      }
                      if ($form.length && tabHref === '#') {
                          $tab.on('click', function (e) {
                              e.preventDefault();
                              $form.trigger('submit');
                          });
                      }
                      $tab.append($('<i>', { 'class': iconClass }));
                      $tab.append($('<span>').text(label));
                      if (badgeCount !== '') {
                          var useAttention = $badge.hasClass('beyond-attention-badge') || (parseInt(badgeCount, 10) > 0 && /awaiting (approval|signature)/i.test(label));
                          $tab.append($('<span>', {
                              'class': useAttention ? 'beyond-attention-badge' : 'badge badge-primary badge-count',
                              'text': badgeCount,
                              'title': badgeCount + ' ' + label
                          }));
                      }

                      $nav.append($tab);
                  });

                  var $reportItem = $('#report > li.active').first();
                  if ($reportItem.length) {
                      function rangeOf(search) {
                          var pairs = String(search || '').replace(/^\?/, '').split('&');
                          for (var i = 0; i < pairs.length; i++) {
                              var pair = pairs[i].split('=');
                              if (decodeURIComponent((pair[0] || '').replace(/\+/g, ' ')) === 'range') {
                                  return decodeURIComponent((pair[1] || '').replace(/\+/g, ' '));
                              }
                          }
                          return '';
                      }
                      var herePath = window.location.pathname.replace(/\/+$/, '');
                      var onSales = /\/report\/sales$/.test(herePath);
                      var hereRange = rangeOf(window.location.search);
                      if (onSales && !hereRange) {
                          hereRange = 'today';
                      }
                      $reportItem.find('.report-sub > li > a').each(function () {
                          var $link = $(this);
                          var href = $link.attr('href');
                          if (!href || href === '#') {
                              return;
                          }
                          var label = $.trim($link.text());
                          if (!label) {
                              return;
                          }
                          var linkSearch = '';
                          var linkPath = '';
                          try {
                              var linkNode = document.createElement('a');
                              linkNode.href = href;
                              linkSearch = linkNode.search || '';
                              linkPath = (linkNode.pathname || '').replace(/\/+$/, '');
                          } catch (e) {}
                          var linkRange = rangeOf(linkSearch);
                          var samePath = linkPath === herePath
                              || (linkPath.indexOf('/report/daily_sale') !== -1 && herePath.indexOf('/report/daily_sale') !== -1)
                              || (linkPath.indexOf('/report/monthly_sale') !== -1 && herePath.indexOf('/report/monthly_sale') !== -1);
                          var isActive = linkRange ? (linkRange === hereRange && (linkPath === herePath || linkPath === '')) : samePath;
                          var $tab = $('<a>', {
                              'class': 'beyond-module-tab is-sub' + (isActive ? ' is-active' : ''),
                              'href': href
                          });
                          $tab.append($('<i>', { 'class': 'dripicons-calendar' }));
                          $tab.append($('<span>').text(label));
                          $sub.append($tab);
                      });
                      if ($sub.children().length) {
                          $sub.addClass('is-visible');
                      }
                  }

                  var $peopleItem = $('#people > li.active').first();
                  if ($peopleItem.length) {
                      $peopleItem.find('.people-sub > li > a').each(function () {
                          var $link = $(this);
                          var href = $link.attr('href');
                          if (!href || href === '#') {
                              return;
                          }
                          var label = $.trim($link.text());
                          if (!label) {
                              return;
                          }
                          var isActive = $link.closest('li').hasClass('active');
                          var $tab = $('<a>', {
                              'class': 'beyond-module-tab tone-teal' + (isActive ? ' is-active' : ''),
                              'href': href
                          });
                          $tab.append($('<i>', { 'class': 'dripicons-plus' }));
                          $tab.append($('<span>').text(label));
                          $sub.append($tab);
                      });
                      if ($sub.children().length) {
                          $sub.addClass('is-visible');
                      }
                  }

                  if ($nav.children().length) {
                      $tabsWrap.addClass('is-visible');
                  } else {
                      $tabsWrap.removeClass('is-visible');
                  }
              }

              $('#side-main-menu > li > a[data-toggle="collapse"]').each(function () {
                  $(this).removeAttr('data-toggle').removeAttr('aria-expanded');
              });

              $('#side-main-menu > li > a[href^="#"]').on('click', function (e) {
                  e.preventDefault();
                  var target = $(this).attr('href');
                  var $firstLink = $(target).find('> li > a[href]').filter(function () {
                      var href = $(this).attr('href');
                      return href && href !== '#' && href.indexOf('javascript') !== 0;
                  }).first();

                  if ($firstLink.length) {
                      window.location.href = $firstLink.attr('href');
                  }
              });

              window.beyondBuildModuleTabs = buildModuleTabs;
              function hideForeignModuleTabs() {
                  var here = (window.location.pathname || '');
                  if (here.indexOf('/admin/coth') !== 0) return;
                  var tabs = document.getElementById('beyond-module-tabs');
                  if (!tabs) return;
                  tabs.classList.remove('is-visible');
                  tabs.style.display = 'none';
              }
              (function markSidebarFromLocation() {
                  function pathOf(href) {
                      if (!href) return '';
                      try {
                          var a = document.createElement('a');
                          a.href = href;
                          return (a.pathname || '').replace(/\/+$/, '') || '/';
                      } catch (e) {
                          return '';
                      }
                  }
                  function linkKey(href) {
                      var p = pathOf(href);
                      if (!p) return '';
                      try {
                          var a = document.createElement('a');
                          a.href = href;
                          return p + (a.search || '');
                      } catch (e) {
                          return p;
                      }
                  }
                  function queryParam(search, name) {
                      var query = (search || '').replace(/^\?/, '');
                      if (!query) return '';
                      var parts = query.split('&');
                      for (var i = 0; i < parts.length; i++) {
                          var pair = parts[i].split('=');
                          var key = decodeURIComponent((pair[0] || '').replace(/\+/g, ' '));
                          if (key === name) {
                              return decodeURIComponent((pair[1] || '').replace(/\+/g, ' '));
                          }
                      }
                      return '';
                  }
                  function searchOf(href) {
                      try {
                          var a = document.createElement('a');
                          a.href = href;
                          return a.search || '';
                      } catch (e) {
                          return '';
                      }
                  }
                  var path = (window.location.pathname || '').replace(/\/+$/, '') || '/';
                  var here = path + (window.location.search || '');
                  var hereLane = queryParam(window.location.search, 'lane');
                  var $peopleSub = null;
                  $('#people .people-sub a[href]').each(function () {
                      if (linkKey($(this).attr('href')) === here) {
                          $peopleSub = $(this);
                      }
                  });
                  if ($peopleSub && $peopleSub.length) {
                      $('#side-main-menu li.active').removeClass('active');
                      $peopleSub.closest('li').addClass('active');
                      $peopleSub.closest('#people > li').addClass('active');
                      return;
                  }
                  var $peopleList = null;
                  $('#people > li > a[href]').each(function () {
                      var p = pathOf($(this).attr('href'));
                      if (p && path === p) {
                          $peopleList = $(this);
                      }
                  });
                  if ($peopleList && $peopleList.length) {
                      $('#side-main-menu li.active').removeClass('active');
                      $peopleList.closest('li').addClass('active');
                      return;
                  }
                  if (path.indexOf('/admin/coth') === 0) {
                      $('#side-main-menu li.active').removeClass('active');
                      $('#coth-reservations-menu').addClass('active');
                      return;
                  }
                  if (path === '/calls' || path.slice(-6) === '/calls') {
                      $('#side-main-menu li.active').removeClass('active');
                      $('#call-center-menu').addClass('active');
                      return;
                  }
                  if (path === '/orders/ready') {
                      $('#side-main-menu li.active').removeClass('active');
                      $('#ready-delivery-menu').addClass('active');
                      return;
                  }
                  if (path === '/admin') {
                      $('#side-main-menu li.active').removeClass('active');
                      $('#sidebar-dashboard').addClass('active');
                      return;
                  }
                  if (path.indexOf('/admin/internship/supervisor/submissions') === 0) {
                      var $grade = $('#ip-grade-queue, #ip-admin-queue').first();
                      if ($grade.length) {
                          $grade.addClass('active');
                      }
                      return;
                  }
                  if (path === '/departments' || /\/departments$/.test(path)) {
                      $('#side-main-menu li.active').removeClass('active');
                      $('#hrm-dept-menu').addClass('active');
                      return;
                  }
                  var best = null;
                  var bestScore = -1;
                  $('#side-main-menu ul.collapse > li > a[href]').each(function () {
                      var href = $(this).attr('href') || '';
                      if (!href || href.charAt(0) === '#' || href.indexOf('javascript') === 0) {
                          return;
                      }
                      var p = pathOf(href);
                      if (!p || p === '/admin') {
                          return;
                      }
                      if (path === p || path.indexOf(p + '/') === 0) {
                          var linkLane = queryParam(searchOf(href), 'lane');
                          if (hereLane && linkLane && linkLane !== hereLane) {
                              return;
                          }
                          var score = p.length + (path === p ? 100 : 0) + (hereLane && linkLane === hereLane ? 1000 : 0);
                          if (score > bestScore) {
                              bestScore = score;
                              best = this;
                          }
                      }
                  });
                  if (best) {
                      $(best).closest('li').addClass('active');
                  }
              })();
              buildModuleTabs();
              hideForeignModuleTabs();
              $(document).ready(function () {
                  buildModuleTabs();
                  hideForeignModuleTabs();
              });
          })();
        </script>
        <script>
            window.PEOPLE_PHONE_LOOKUP = @json(auth()->check() ? route('people.phone-lookup') : '');
        </script>
        @if(auth()->check())
            <script src="{{ asset('public/js/phone-holder-lookup.js') }}"></script>
        @endif
      @if(auth()->check() && \App\Services\Restaurant\RestaurantAccess::installed() && \App\Services\Restaurant\RestaurantAccess::canSeeOrders(auth()->user()))
        <style>
            #sky-order-pop { position:fixed; right:18px; bottom:18px; z-index:11000; width:min(400px, calc(100vw - 24px)); background:#0c1830; color:#fff8ea; border-radius:18px; box-shadow:0 18px 50px rgba(0,0,0,.28); padding:16px 16px 14px; }
            #sky-order-pop h2 { margin:0 0 8px; font-size:18px; color:#e1b368; }
            #sky-order-pop p { margin:0 0 6px; }
            #sky-order-pop .sky-order-row { border-top:1px solid rgba(225,179,104,.28); padding:10px 0 4px; }
            #sky-order-pop a, #sky-order-pop button { display:inline-block; margin:6px 8px 0 0; border-radius:999px; padding:8px 14px; font-weight:700; text-decoration:none; border:0; cursor:pointer; }
            #sky-order-pop .go { background:#e1b368; color:#0c1830; }
            #sky-order-pop .stay { background:transparent; color:#fff8ea; border:1px solid #e1b368; }
        </style>
        <audio id="sky-ready-beep" preload="auto" src="{{ url('public/beep/beep-07.mp3') }}"></audio>
        @include('partials.sky_board')
        <div id="sky-order-pop" hidden>
            <h2 id="sky-order-pop-title">Order waiting</h2>
            <div id="sky-order-pop-body"></div>
            <button type="button" class="stay" id="sky-order-pop-close">Dismiss all</button>
        </div>
        @php
            $stationRole = strtolower((string) auth()->user()->roleName());
            $stationAlarm = in_array($stationRole, ['restaurant', 'kitchen', 'bar', 'bartender'], true);
        @endphp
        <script>
            (function () {
                var url = @json(route('restaurant.alerts'));
                var openedUrl = @json(route('restaurant.alerts.opened'));
                var csrf = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
                var stationAlarm = @json($stationAlarm);
                var userId = @json((int) auth()->id());
                var seenKey = 'skyline-order-seen-u' + userId;
                var box = document.getElementById('sky-order-pop');
                var title = document.getElementById('sky-order-pop-title');
                var body = document.getElementById('sky-order-pop-body');
                var closeBtn = document.getElementById('sky-order-pop-close');
                var queue = [];
                if (!box) return;
                function seenMap() { try { return JSON.parse(localStorage.getItem(seenKey) || '{}'); } catch (e) { return {}; } }
                function saveSeen(seen) { try { localStorage.setItem(seenKey, JSON.stringify(seen)); } catch (e) {} }
                function esc(value) {
                    return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) {
                        return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch];
                    });
                }
                var heardReady = {};
                var readyPrimed = false;
                var ringing = false;
                function waitingNow() {
                    return queue.some(function (item) { return item.status === 'awaiting'; });
                }
                function noteReady() {
                    if (waitingNow()) return;
                    var fresh = false;
                    queue.forEach(function (item) {
                        if (item.status !== 'ready') return;
                        if (readyPrimed && !heardReady[item.id]) fresh = true;
                        heardReady[item.id] = true;
                    });
                    readyPrimed = true;
                    if (!fresh) return;
                    var audio = document.getElementById('sky-ready-beep');
                    if (!audio || audio.loop) return;
                    audio.currentTime = 0;
                    audio.play().catch(function () {});
                }
                function syncWaitAlarm() {
                    var audio = document.getElementById('sky-ready-beep');
                    var waiting = stationAlarm && waitingNow();
                    if (!audio) return;
                    if (waiting) {
                        audio.loop = true;
                        var played = audio.play();
                        if (played && played.then) {
                            played.then(function () { ringing = true; }).catch(function () {});
                        } else {
                            ringing = true;
                        }
                    } else if (ringing) {
                        audio.loop = false;
                        audio.pause();
                        audio.currentTime = 0;
                        ringing = false;
                    }
                }
                function render() {
                    if (/\/orders\/ready\/?$/.test(location.pathname)) {
                        noteReady();
                        box.hidden = true;
                        body.innerHTML = '';
                        return;
                    }
                    syncWaitAlarm();
                    noteReady();
                    if (!queue.length) { box.hidden = true; body.innerHTML = ''; return; }
                    var readyCount = queue.filter(function (item) { return item.status === 'ready'; }).length;
                    title.textContent = (readyCount === queue.length ? 'Ready for delivery' : 'Order waiting') + ' · ' + queue.length;
                    body.innerHTML = queue.slice(0, 8).map(function (item) {
                        var where = item.destination || '';
                        if (!where && item.status === 'ready') {
                            where = item.placed_by ? ('Deliver to ' + item.placed_by) : 'Take away';
                        }
                        var word = item.status === 'ready' ? (where || 'Ready for delivery') : 'Waiting';
                        var by = item.status !== 'ready' && item.placed_by ? ('<br>' + esc(item.placed_by)) : '';
                        var dismiss = (item.status === 'awaiting' && stationAlarm) ? '' : '<button type="button" class="stay" data-dismiss-id="' + esc(item.id) + '">Dismiss</button>';
                        return '<div class="sky-order-row"><p><strong>' + esc(word) + '</strong>' +
                            (item.status === 'ready' ? '' : (' · ' + esc(item.lane_label))) +
                            '<br>' + esc(item.ref) + ' · ' + esc(item.name) + ' × ' + esc(item.qty) + by + '</p>' +
                            '<a class="go" href="' + esc(item.href) + '">Open</a>' +
                            dismiss + '</div>';
                    }).join('');
                    box.hidden = false;
                }
                function markOpened(ids) {
                    if (!ids.length) return Promise.resolve();
                    return fetch(openedUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ids: ids})
                    }).catch(function () {});
                }
                body.addEventListener('click', function (e) {
                    var link = e.target.closest('a.go');
                    if (link) {
                        e.preventDefault();
                        var row = link.closest('.sky-order-row');
                        var dismiss = row ? row.querySelector('[data-dismiss-id]') : null;
                        var id = dismiss ? String(dismiss.getAttribute('data-dismiss-id')) : '';
                        var href = link.getAttribute('href');
                        var seen = seenMap();
                        if (id) seen[id] = Date.now();
                        saveSeen(seen);
                        queue = queue.filter(function (item) { return String(item.id) !== id; });
                        render();
                        markOpened(id ? [id] : []).then(function () { window.location = href; });
                        return;
                    }
                    var button = e.target.closest('[data-dismiss-id]');
                    if (!button) return;
                    e.preventDefault();
                    var id = String(button.getAttribute('data-dismiss-id'));
                    var held = false;
                    queue.forEach(function (item) {
                        if (String(item.id) === id && item.status === 'awaiting') held = true;
                    });
                    if (held && stationAlarm) return;
                    var seen = seenMap();
                    seen[id] = Date.now();
                    saveSeen(seen);
                    queue = queue.filter(function (item) { return String(item.id) !== id; });
                    render();
                });
                closeBtn.addEventListener('click', function () {
                    var seen = seenMap();
                    queue.forEach(function (item) {
                        if (!stationAlarm || item.status !== 'awaiting') seen[String(item.id)] = Date.now();
                    });
                    saveSeen(seen);
                    queue = stationAlarm ? queue.filter(function (item) { return item.status === 'awaiting'; }) : [];
                    render();
                });
                var inflight = false;
                var wait = 4000;
                var timer = null;
                function schedule() {
                    clearTimeout(timer);
                    timer = setTimeout(poll, wait);
                }
                function poll() {
                    if (document.getElementById('order-board') || document.hidden || inflight) {
                        schedule();
                        return;
                    }
                    inflight = true;
                    fetch(url, {headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}, credentials:'same-origin', cache:'no-store'})
                        .then(function (res) { return res.ok ? res.json() : {items:[]}; })
                        .then(function (data) {
                            inflight = false;
                            wait = 4000;
                            var seen = seenMap();
                            queue = (data.items || []).filter(function (item) {
                                if (item.status === 'awaiting') return stationAlarm || !seen[String(item.id)];
                                return item.status === 'ready' && !seen[String(item.id)];
                            });
                            render();
                            schedule();
                        }).catch(function () {
                            inflight = false;
                            wait = Math.min(wait * 2, 120000);
                            schedule();
                        });
                }
                document.addEventListener('pointerdown', function () {
                    if (waitingNow()) syncWaitAlarm();
                });
                document.addEventListener('visibilitychange', function () {
                    if (!document.hidden) { wait = 4000; poll(); }
                });
                poll();
            })();
        </script>
      @endif
      @if(auth()->check() && ! auth()->user()->isShopCustomer() && \App\Services\Restaurant\RestaurantAccess::installed())
        @include('restaurant.deliver_blink')
      @endif
      @if(auth()->check())
        @include('calls.overlay')
      @endif
      <script src="{{ asset('public/js/money-format.js') }}?v=3"></script>
      @include('partials.christmas_flowers')
</body>
    </html>
