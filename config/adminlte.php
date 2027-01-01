<?php

use App\Menu\SubmenuGateFilter;
use ColorlibHQ\AdminLte\Menu\Filters\ActiveFilter;
use ColorlibHQ\AdminLte\Menu\Filters\HrefFilter;
use ColorlibHQ\AdminLte\Menu\Filters\SearchFilter;

return [

    /*
    |--------------------------------------------------------------------------
    | Title
    |--------------------------------------------------------------------------
    |
    | The default page title, and an optional prefix/postfix applied to every
    | page title set with @section('title', ...).
    |
    */

    'title' => 'TowerFarma',
    'title_prefix' => '',
    'title_postfix' => '',

    /*
    |--------------------------------------------------------------------------
    | Favicon
    |--------------------------------------------------------------------------
    */

    'use_ico_only' => false,
    'use_full_favicon' => false,

    /*
    |--------------------------------------------------------------------------
    | Google Fonts
    |--------------------------------------------------------------------------
    |
    | AdminLTE 4 uses Source Sans 3. Set to false to self-host or skip.
    |
    */

    'google_fonts' => [
        'allowed' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Logo
    |--------------------------------------------------------------------------
    |
    | The brand logo shown in the sidebar. `logo` accepts HTML and is
    | rendered UNESCAPED ({!! !!}) — only ever put trusted, hardcoded
    | markup here, never user-supplied or database-driven content.
    |
    */

    'logo' => '<b>Tower</b>Farma',
    'logo_img' => 'favicon.svg',
    'logo_img_class' => 'brand-image shadow',
    'logo_img_alt' => 'Apotek Tower Farma',

    /*
    |--------------------------------------------------------------------------
    | Authentication logo
    |--------------------------------------------------------------------------
    */

    'auth_logo' => [
        'enabled' => true,
        'img' => [
            'path' => 'favicon.svg',
            'alt' => 'Apotek Tower Farma',
            'class' => '',
            'width' => 50,
            'height' => 50,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | User menu (topbar dropdown)
    |--------------------------------------------------------------------------
    |
    | `usermenu_profile_url` is passed through `url()`, so set it to a path or
    | an absolute URL — not a route name. `adminlte:scaffold` prefixes its
    | routes with `admin`, so use 'admin/profile' once the profile section is
    | scaffolded. `false` hides the "Profile" button and lets "Sign out" fill
    | the footer.
    |
    */

    'usermenu_enabled' => true,
    'usermenu_header' => false,
    'usermenu_header_class' => 'text-bg-primary',
    'usermenu_image' => false,
    'usermenu_desc' => false,
    'usermenu_profile_url' => 'settings/profile',

    /*
    |--------------------------------------------------------------------------
    | Layout
    |--------------------------------------------------------------------------
    |
    | Body-level layout switches. These map directly to AdminLTE 4 body classes.
    |
    */

    'layout_topnav' => null,
    'layout_boxed' => null,
    'layout_fixed_sidebar' => true,   // .layout-fixed
    'layout_fixed_navbar' => true,    // .fixed-header
    'layout_fixed_footer' => null,    // .fixed-footer
    'layout_dark_mode' => null,       // null = respect system / user toggle
    'layout_rtl' => false,            // Enable right-to-left layout

    /*
    |--------------------------------------------------------------------------
    | Footer & Preloader
    |--------------------------------------------------------------------------
    |
    | `footer_left` / `footer_right` accept HTML and are rendered UNESCAPED
    | ({!! !!}) — only ever put trusted, hardcoded markup here, never
    | user-supplied or database-driven content.
    |
    */

    'footer_left' => '<strong>TowerFarma</strong> &middot; Apotek Tower Farma',
    'footer_right' => '',
    'preloader' => false,
    'control_sidebar' => false,
    'control_sidebar_theme' => 'dark',

    // Documentation URL used by the navbar "Documentation" link and the sidebar
    // "View documentation" CTA (false to hide the CTA). Defaults to the in-app
    // docs viewer served at /docs (see the `docs` keys below).
    'sidebar_docs_url' => false,

    // Bundled demo/showcase pages (Dashboard v2/v3, Widgets, UI, Forms, Tables,
    // Layout Options, Theme Generate, auth variants, error pages). Set false to
    // skip registering their routes in production.
    'demo' => false,
    'demo_middleware' => ['web', 'auth'],

    // File manager (`adminlte:scaffold file-manager`). Files go to the public
    // disk, so anyone with a file's URL can open it. Uploads must match
    // `extensions` by name and by content (keep script-capable types such as
    // svg, html and php out) and can only go into folders that already exist.
    // `permission` restricts uploads and deletes to users who hold it (the
    // RBAC scaffold's hasPermission(), otherwise a Gate ability); null lets
    // every signed-in user write. Set `read_only` on a public demo.
    'file_manager' => [
        'read_only' => env('ADMINLTE_FILE_MANAGER_READ_ONLY', false),
        'permission' => null,
        'extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'txt', 'csv', 'docx', 'xlsx', 'pptx', 'zip'],
        'max_kb' => 10240,
    ],

    // In-app documentation viewer: renders this package's docs/*.md files at
    // /docs and /docs/{page}. Set 'docs' => false to disable the route.
    'docs' => false,

    // Kosong: tanpa ini navbar menampilkan pesan dan notifikasi contoh.
    'navbar_messages' => [],
    'navbar_notifications' => [],
    'navbar_notifications_count' => 0,
    'docs_middleware' => ['web'],

    // Activity log (`adminlte:scaffold activity-log`). ActivityLogger never stores
    // property keys that look like credentials (password, *token*, *secret*,
    // api_key, private_key, recovery_codes) or that are in the subject model's
    // $hidden list. Add any other keys that must never be logged here.
    'activity_log' => [
        'redact' => [],
    ],

    'sidebar_breakpoint' => 'lg',     // sidebar-expand-{breakpoint}
    'sidebar_mini' => true,           // .sidebar-mini
    'sidebar_collapse' => false,      // start collapsed
    'sidebar_collapse_auto_size' => false,
    'sidebar_scrollbar_theme' => 'os-theme-light',
    'sidebar_scrollbar_auto_hide' => 'leave',

    /*
    |--------------------------------------------------------------------------
    | Color theme
    |--------------------------------------------------------------------------
    |
    | The sidebar uses data-bs-theme="dark" by default (dark sidebar on a
    | light page, matching the AdminLTE 4 demos). Set to 'light' for a light
    | sidebar.
    |
    | The four *_color keys repaint the chrome without touching SCSS: each one
    | is injected into the layout <head> as a CSS custom-property override
    | (see ColorlibHQ\AdminLte\Support\ThemeColors). Leave a key null to keep
    | the stock AdminLTE colour. `primary_color` also recolours links and the
    | primary button variants. Values must be hex — '#rgb' or '#rrggbb';
    | anything else is ignored. The /demo/theme-generator page previews these
    | live and writes the snippet for you.
    |
    */

    'sidebar_theme' => 'dark',  // 'dark' | 'light'

    'primary_color' => null,    // brand colour: links, .btn-primary, --bs-primary
    'sidebar_color' => null,    // .app-sidebar background
    'navbar_color' => null,     // .app-header background
    'footer_color' => null,     // .app-footer background

    /*
    |--------------------------------------------------------------------------
    | Custom body / element classes
    |--------------------------------------------------------------------------
    */

    'classes_body' => '',
    'classes_brand' => '',
    'classes_brand_text' => 'fw-light',
    'classes_content_wrapper' => '',
    'classes_content_header' => '',
    'classes_content' => '',
    'classes_sidebar' => 'bg-body-secondary shadow',
    'classes_sidebar_nav' => '',
    'classes_topnav' => 'navbar-expand bg-body',
    'classes_topnav_nav' => 'navbar',
    'classes_topnav_container' => 'container-fluid',

    /*
    |--------------------------------------------------------------------------
    | Color mode toggle
    |--------------------------------------------------------------------------
    |
    | Shows the Light/Dark/Auto dropdown in the topbar (AdminLTE 4 feature).
    |
    */

    'color_mode_toggle' => true,

    /*
    |--------------------------------------------------------------------------
    | Menu
    |--------------------------------------------------------------------------
    |
    | The sidebar (and optional top-nav) menu. Each item is an array. Supported
    | keys:
    |
    |   'header'      => 'SECTION LABEL'            // a section header
    |   'text'        => 'Dashboard'               // link label (required for links)
    |   'route'       => 'dashboard'               // named route  -> url
    |   'url'         => 'admin/users'             // raw url (relative or absolute)
    |   'icon'        => 'bi bi-speedometer'       // Bootstrap Icons class
    |   'icon_color'  => 'primary'                 // optional text-{color}
    |   'label'       => 5                         // badge value
    |   'label_color' => 'primary'                 // badge color
    |   'active'      => ['admin/users*']          // url patterns that mark active
    |   'target'      => '_blank'                  // anchor target
    |   'can'         => 'view-users'              // gate/permission to show item
    |   'submenu'     => [ ...child items... ]     // nested items (treeview)
    |
    */

    'menu' => [
        ['text' => 'Dashboard', 'url' => 'dashboard', 'icon' => 'bi bi-speedometer2'],
        // 'can' berisi nama form di msformlist; menu induk tampil jika salah satu submenunya boleh dilihat.
        ['text' => 'Master Data', 'icon' => 'bi bi-database', 'submenu' => [
            ['text' => 'Karyawan', 'url' => 'employees', 'icon' => 'bi bi-person-vcard', 'can' => 'FormMasterKaryawan', 'active' => ['employees*']],
            ['text' => 'Master General', 'url' => 'master-general', 'icon' => 'bi bi-list-ul', 'can' => 'FormMasterGeneral', 'active' => ['master-general*']],
            ['text' => 'Master Cabang', 'url' => 'master-cabang', 'icon' => 'bi bi-shop', 'can' => 'FormMasterCabang', 'active' => ['master-cabang*']],
        ]],
        ['text' => 'Inventory', 'icon' => 'bi bi-box-seam', 'submenu' => [
            ['text' => 'Master', 'icon' => 'bi bi-folder', 'submenu' => [
                ['text' => 'Master Item', 'url' => 'master-item', 'icon' => 'bi bi-capsule', 'can' => 'FormMasterItem', 'active' => ['master-item*']],
                ['text' => 'Master Gudang', 'url' => 'master-gudang', 'icon' => 'bi bi-house-gear', 'can' => 'FormMasterGudang', 'active' => ['master-gudang*']],
            ]],
            ['text' => 'Stok', 'url' => 'stok', 'icon' => 'bi bi-boxes', 'can' => 'FormStok', 'active' => ['stok*']],
            ['text' => 'HPP', 'url' => 'hpp', 'icon' => 'bi bi-cash-coin', 'can' => 'FormHpp', 'active' => ['hpp*']],
        ]],
        ['text' => 'Pembelian', 'icon' => 'bi bi-cart3', 'submenu' => [
            ['text' => 'Master', 'icon' => 'bi bi-folder', 'submenu' => [
                ['text' => 'Master Supplier', 'url' => 'master-supplier', 'icon' => 'bi bi-truck', 'can' => 'FormMasterSupplier', 'active' => ['master-supplier*']],
                ['text' => 'Master Pabrik', 'url' => 'master-pabrik', 'icon' => 'bi bi-building', 'can' => 'FormMasterPabrik', 'active' => ['master-pabrik*']],
            ]],
            ['text' => 'Pembelian', 'url' => 'pembelian', 'icon' => 'bi bi-receipt', 'can' => 'FormPembelian', 'active' => ['pembelian*']],
            ['text' => 'Pembayaran', 'url' => 'pembayaran', 'icon' => 'bi bi-wallet2', 'can' => 'FormPembayaran', 'active' => ['pembayaran*']],
        ]],
        ['text' => 'Akunting', 'icon' => 'bi bi-calculator', 'submenu' => [
            ['text' => 'Master', 'icon' => 'bi bi-folder', 'submenu' => [
                ['text' => 'Master COA', 'url' => 'master-coa', 'icon' => 'bi bi-journal-text', 'can' => 'FormMasterCOA', 'active' => ['master-coa*']],
                ['text' => 'Master Bank', 'url' => 'master-bank', 'icon' => 'bi bi-bank', 'can' => 'FormMasterBank', 'active' => ['master-bank*']],
            ]],
            ['text' => 'Jurnal', 'url' => 'jurnal', 'icon' => 'bi bi-journal-bookmark', 'can' => 'FormJurnal', 'active' => ['jurnal*']],
            ['text' => 'Period Status', 'url' => 'period-status', 'icon' => 'bi bi-calendar-check', 'can' => 'FormPeriodStatus', 'active' => ['period-status*']],
        ]],
        ['text' => 'Administrasi', 'icon' => 'bi bi-gear', 'submenu' => [
            ['text' => 'Pengguna', 'url' => 'users', 'icon' => 'bi bi-people', 'can' => 'FormMasterUser', 'active' => ['users*']],
            ['text' => 'Role', 'url' => 'roles', 'icon' => 'bi bi-shield-lock', 'can' => 'FormMasterRole'],
            ['text' => 'Master Role Right', 'url' => 'master-role-right', 'icon' => 'bi bi-person-lock', 'can' => 'FormMasterRoleRight', 'active' => ['master-role-right*']],
            ['text' => 'Master Form List', 'url' => 'master-form-list', 'icon' => 'bi bi-window-stack', 'can' => 'FormMasterFormList', 'active' => ['master-form-list*']],
        ]],
        ['text' => 'Akun', 'icon' => 'bi bi-person-circle', 'submenu' => [
            ['text' => 'Profil', 'url' => 'settings/profile', 'icon' => 'bi bi-person'],
            ['text' => 'Keamanan', 'url' => 'settings/security', 'icon' => 'bi bi-key'],
        ]],
    ],

    /*
    |--------------------------------------------------------------------------
    | Menu filters
    |--------------------------------------------------------------------------
    |
    | Filters transform each menu item before rendering. Add your own classes
    | here (must implement ColorlibHQ\AdminLte\Menu\Filters\FilterInterface).
    | The defaults handle gates, active state, hrefs, and search items.
    |
    */

    'filters' => [
        SubmenuGateFilter::class,
        HrefFilter::class,
        ActiveFilter::class,
        SearchFilter::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Plugins
    |--------------------------------------------------------------------------
    |
    | Optional JavaScript libraries integrated with AdminLTE 4. Disable plugins
    | you don't use to avoid loading unnecessary assets.
    |
    */

    'plugins' => [
        'flatpickr' => [
            'enabled' => false,
            'css' => 'vendor/flatpickr/flatpickr.min.css',
            'js' => 'vendor/flatpickr/flatpickr.min.js',
        ],
        'tom_select' => [
            'enabled' => false,
            'css' => 'vendor/tom-select/tom-select.bootstrap5.min.css',
            'js' => 'vendor/tom-select/tom-select.complete.min.js',
        ],
        'tabulator' => [
            'enabled' => false,
            'css' => 'vendor/tabulator-tables/tabulator.min.css',
            'js' => 'vendor/tabulator-tables/tabulator.min.js',
        ],
        'quill' => [
            'enabled' => false,
            'css' => 'vendor/quill/quill.snow.css',
            'js' => 'vendor/quill/quill.min.js',
        ],
        'chartjs' => [
            'enabled' => false,
            // Chart.js (MIT), then the AdminLTE preset: theme, dark mode,
            // <x-adminlte-chart> rendering and the AdminLteCharts helpers.
            'js' => [
                'vendor/chartjs/chart.umd.min.js',
                'vendor/adminlte/js/charts.js',
            ],
        ],
        'jsvectormap' => [
            'enabled' => false,
            'css' => 'vendor/jsvectormap/jsvectormap.min.css',
            // The library first, then the world map data (registers the 'world' map).
            'js' => [
                'vendor/jsvectormap/jsvectormap.min.js',
                'vendor/jsvectormap/maps/world.js',
            ],
        ],
        'fullcalendar' => [
            'enabled' => false,
            'css' => 'vendor/fullcalendar/index.global.min.css',
            'js' => 'vendor/fullcalendar/index.global.min.js',
        ],
        'sortablejs' => [
            'enabled' => false,
            'js' => 'vendor/sortablejs/sortablejs.min.js',
        ],
    ],

];
