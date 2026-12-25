<?php

namespace App\Ai\Knowledge;

use App\Filament\Pages\AddPurchase;
use App\Filament\Pages\CategoryWiseReport;
use App\Filament\Pages\CurrentMonthReport;
use App\Filament\Pages\CustomerDueReport;
use App\Filament\Pages\CustomerLedgers;
use App\Filament\Pages\DailyReport;
use App\Filament\Pages\Dashboard;
use App\Filament\Pages\LoginHistory;
use App\Filament\Pages\LowStockReport;
use App\Filament\Pages\ManagePurchases;
use App\Filament\Pages\Pos;
use App\Filament\Pages\PrintBarcode;
use App\Filament\Pages\ProductStock;
use App\Filament\Pages\ProfitLossReport;
use App\Filament\Pages\PromotionalSms;
use App\Filament\Pages\PurchasesReport;
use App\Filament\Pages\Returns;
use App\Filament\Pages\Sales;
use App\Filament\Pages\Settings;
use App\Filament\Pages\SmsHistory;
use App\Filament\Pages\SummaryReport;
use App\Filament\Pages\SupplierDueReport;
use App\Filament\Pages\SupplierLedgers;
use App\Filament\Pages\TodayReport;
use App\Filament\Pages\TopCustomersReport;
use App\Filament\Pages\TopProductsAllTimeReport;
use App\Filament\Pages\TopProductsReport;
use App\Filament\Resources\Accounts\AccountResource;
use App\Filament\Resources\Brands\BrandResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Damages\DamageResource;
use App\Filament\Resources\ExpenseCategories\ExpenseCategoryResource;
use App\Filament\Resources\Expenses\ExpenseResource;
use App\Filament\Resources\Owners\OwnerResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Suppliers\SupplierResource;
use App\Filament\Resources\Units\UnitResource;
use App\Filament\Resources\Users\UserResource;

class ShopHelpCatalog
{
    /**
     * @return array<string, string>
     */
    public static function paths(): array
    {
        return [
            'ACCOUNTS_PATH' => self::path(AccountResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/accounts'),
            'OWNERS_PATH' => self::path(OwnerResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/owners'),
            'DASHBOARD_PATH' => self::path(Dashboard::getUrl(panel: 'user', isAbsolute: false), '/user'),
            'POS_PATH' => self::path(Pos::getUrl(panel: 'user', isAbsolute: false), '/user/pos'),
            'SALES_PATH' => self::path(Sales::getUrl(panel: 'user', isAbsolute: false), '/user/sales'),
            'RETURNS_PATH' => self::path(Returns::getUrl(panel: 'user', isAbsolute: false), '/user/returns'),
            'ADD_PURCHASE_PATH' => self::path(AddPurchase::getUrl(panel: 'user', isAbsolute: false), '/user/add-purchase'),
            'MANAGE_PURCHASES_PATH' => self::path(ManagePurchases::getUrl(panel: 'user', isAbsolute: false), '/user/manage-purchases'),
            'STOCK_PATH' => self::path(ProductStock::getUrl(panel: 'user', isAbsolute: false), '/user/stock'),
            'DAMAGES_PATH' => self::path(DamageResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/damages'),
            'UNITS_PATH' => self::path(UnitResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/units'),
            'PRODUCTS_PATH' => self::path(ProductResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/products'),
            'CATEGORIES_PATH' => self::path(CategoryResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/categories'),
            'BRANDS_PATH' => self::path(BrandResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/brands'),
            'PRINT_BARCODE_PATH' => self::path(PrintBarcode::getUrl(panel: 'user', isAbsolute: false), '/user/print-barcode'),
            'CUSTOMERS_PATH' => self::path(CustomerResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/customers'),
            'SUPPLIERS_PATH' => self::path(SupplierResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/suppliers'),
            'CUSTOMER_LEDGER_PATH' => self::path(CustomerLedgers::getUrl(panel: 'user', isAbsolute: false), '/user/customer-ledger'),
            'SUPPLIER_LEDGER_PATH' => self::path(SupplierLedgers::getUrl(panel: 'user', isAbsolute: false), '/user/supplier-ledger'),
            'EXPENSE_CATEGORIES_PATH' => self::path(ExpenseCategoryResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/expense-categories'),
            'EXPENSES_PATH' => self::path(ExpenseResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/expenses'),
            'PROMOTIONAL_SMS_PATH' => self::path(PromotionalSms::getUrl(panel: 'user', isAbsolute: false), '/user/promotional-sms'),
            'SMS_HISTORY_PATH' => self::path(SmsHistory::getUrl(panel: 'user', isAbsolute: false), '/user/sms-history'),
            'PROFIT_LOSS_PATH' => self::path(ProfitLossReport::getUrl(panel: 'user', isAbsolute: false), '/user/profit-loss-report'),
            'TODAY_REPORT_PATH' => self::path(TodayReport::getUrl(panel: 'user', isAbsolute: false), '/user/today-report'),
            'CURRENT_MONTH_REPORT_PATH' => self::path(CurrentMonthReport::getUrl(panel: 'user', isAbsolute: false), '/user/current-month-report'),
            'SUMMARY_REPORT_PATH' => self::path(SummaryReport::getUrl(panel: 'user', isAbsolute: false), '/user/summary-report'),
            'DAILY_REPORT_PATH' => self::path(DailyReport::getUrl(panel: 'user', isAbsolute: false), '/user/daily-report'),
            'CUSTOMER_DUE_REPORT_PATH' => self::path(CustomerDueReport::getUrl(panel: 'user', isAbsolute: false), '/user/customer-due-report'),
            'SUPPLIER_DUE_REPORT_PATH' => self::path(SupplierDueReport::getUrl(panel: 'user', isAbsolute: false), '/user/supplier-due-report'),
            'LOW_STOCK_REPORT_PATH' => self::path(LowStockReport::getUrl(panel: 'user', isAbsolute: false), '/user/low-stock-report'),
            'TOP_CUSTOMERS_REPORT_PATH' => self::path(TopCustomersReport::getUrl(panel: 'user', isAbsolute: false), '/user/top-customers-report'),
            'TOP_PRODUCTS_REPORT_PATH' => self::path(TopProductsReport::getUrl(panel: 'user', isAbsolute: false), '/user/top-products-report'),
            'TOP_PRODUCTS_ALL_TIME_REPORT_PATH' => self::path(TopProductsAllTimeReport::getUrl(panel: 'user', isAbsolute: false), '/user/top-products-all-time-report'),
            'CATEGORY_WISE_REPORT_PATH' => self::path(CategoryWiseReport::getUrl(panel: 'user', isAbsolute: false), '/user/category-wise-report'),
            'PURCHASES_REPORT_PATH' => self::path(PurchasesReport::getUrl(panel: 'user', isAbsolute: false), '/user/purchases-report'),
            'ROLES_PATH' => self::path(RoleResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/shield/roles'),
            'STAFF_PATH' => self::path(UserResource::getUrl('index', panel: 'user', isAbsolute: false), '/user/staff'),
            'LOGIN_HISTORY_PATH' => self::path(LoginHistory::getUrl(panel: 'user', isAbsolute: false), '/user/login-history'),
            'SETTINGS_PATH' => self::path(Settings::getUrl(panel: 'user', isAbsolute: false), '/user/settings'),
        ];
    }

    public static function replacePaths(string $text): string
    {
        $paths = self::paths();

        return str_replace(array_keys($paths), array_values($paths), $text);
    }

    public static function index(): string
    {
        $lines = ['Shop pages:'];

        foreach (self::topics() as $topic) {
            $lines[] = '- '.$topic['name'].' ('.$topic['bangla'].') → '.$topic['group'].' → '.$topic['path'].' | link: ['.$topic['link'].']('.$topic['path'].')';
        }

        return implode("\n", $lines);
    }

    public static function lookup(string $query): string
    {
        $matched = self::match($query);
        $topicKeys = array_map(fn (array $topic): string => $topic['key'], $matched);
        $videos = ShopHelpVideos::match($query, $topicKeys);
        $videoSection = ShopHelpVideos::section($videos, ShopHelpVideos::wantsPlaylist($query));
        $sections = [];

        if ($matched === [] && $videoSection === '') {
            return "No exact page match. Use one of these pages, then call lookupShopHelp again with the page name.\n".self::index();
        }

        if ($matched !== []) {
            $bodies = ShopHelpTopics::bodies();

            foreach ($matched as $topic) {
                $body = $bodies[$topic['key']] ?? '';
                $sections[] = '## '.$topic['name']."\n".self::replacePaths($body);
            }
        }

        if ($videoSection !== '') {
            $sections[] = $videoSection;
        }

        return implode("\n\n", $sections);
    }

    public static function topics(): array
    {
        $paths = self::paths();

        return [
            self::topic('dashboard', 'Dashboard', 'ড্যাশবোর্ড', 'Sidebar', $paths['DASHBOARD_PATH'], 'ড্যাশবোর্ড খুলুন', ['dashboard', 'ড্যাশবোর্ড', 'home']),
            self::topic('pos', 'POS', 'পিওএস', 'Sale & Purchase', $paths['POS_PATH'], 'পিওএস খুলুন', ['pos', 'পিওএস', 'বিক্রি করব', 'sale screen']),
            self::topic('sales', 'Sales', 'বিক্রয়', 'Sale & Purchase', $paths['SALES_PATH'], 'বিক্রয় খুলুন', ['sales', 'বিক্রয়', 'বিক্রয় তালিকা', 'invoice list']),
            self::topic('returns', 'Returns', 'রিটার্ন', 'Sale & Purchase', $paths['RETURNS_PATH'], 'রিটার্ন খুলুন', ['returns', 'রিটার্ন', 'return list']),
            self::topic('add-purchase', 'Add purchase', 'ক্রয় যোগ', 'Sale & Purchase', $paths['ADD_PURCHASE_PATH'], 'ক্রয় যোগ খুলুন', ['add purchase', 'ক্রয় যোগ', 'ক্রয় করব']),
            self::topic('manage-purchases', 'Manage Purchases', 'ক্রয় ব্যবস্থাপনা', 'Sale & Purchase', $paths['MANAGE_PURCHASES_PATH'], 'ক্রয় ব্যবস্থাপনা খুলুন', ['manage purchases', 'ক্রয় ব্যবস্থাপনা', 'purchase list']),
            self::topic('stock', 'Stock', 'স্টক', 'Sale & Purchase', $paths['STOCK_PATH'], 'স্টক খুলুন', ['stock', 'স্টক', 'available stock']),
            self::topic('damages', 'Damages', 'ক্ষতি', 'Sale & Purchase', $paths['DAMAGES_PATH'], 'ক্ষতি খুলুন', ['damages', 'damage', 'ক্ষতি']),
            self::topic('units', 'Units', 'একক', 'Product Information', $paths['UNITS_PATH'], 'একক খুলুন', ['units', 'unit', 'একক', 'subunit', 'সাবইউনিট']),
            self::topic('products', 'Products', 'পণ্য', 'Product Information', $paths['PRODUCTS_PATH'], 'পণ্য খুলুন', ['products', 'product', 'পণ্য']),
            self::topic('categories', 'Categories', 'ক্যাটাগরি', 'Product Information', $paths['CATEGORIES_PATH'], 'ক্যাটাগরি খুলুন', ['categories', 'category', 'ক্যাটাগরি']),
            self::topic('brands', 'Brands', 'ব্র্যান্ড', 'Product Information', $paths['BRANDS_PATH'], 'ব্র্যান্ড খুলুন', ['brands', 'brand', 'ব্র্যান্ড']),
            self::topic('print-barcode', 'Print Barcode', 'বারকোড প্রিন্ট', 'Product Information', $paths['PRINT_BARCODE_PATH'], 'বারকোড প্রিন্ট খুলুন', ['print barcode', 'barcode', 'বারকোড প্রিন্ট', 'বারকোড']),
            self::topic('customers', 'Customers', 'কাস্টমার', 'People', $paths['CUSTOMERS_PATH'], 'কাস্টমার খুলুন', ['customers', 'customer', 'কাস্টমার']),
            self::topic('suppliers', 'Suppliers', 'সাপ্লায়ার', 'People', $paths['SUPPLIERS_PATH'], 'সাপ্লায়ার খুলুন', ['suppliers', 'supplier', 'সাপ্লায়ার']),
            self::topic('customer-ledger', 'Customer ledger', 'কাস্টমার খতিয়ান', 'People', $paths['CUSTOMER_LEDGER_PATH'], 'কাস্টমার খতিয়ান খুলুন', ['customer ledger', 'কাস্টমার খতিয়ান']),
            self::topic('supplier-ledger', 'Supplier ledger', 'সাপ্লায়ার খতিয়ান', 'People', $paths['SUPPLIER_LEDGER_PATH'], 'সাপ্লায়ার খতিয়ান খুলুন', ['supplier ledger', 'সাপ্লায়ার খতিয়ান']),
            self::topic('expense-categories', 'Expense Categories', 'খরচের ক্যাটাগরি', 'Expenses', $paths['EXPENSE_CATEGORIES_PATH'], 'খরচের ক্যাটাগরি খুলুন', ['expense categories', 'expense category', 'খরচের ক্যাটাগরি']),
            self::topic('expenses', 'Expenses', 'খরচ', 'Expenses', $paths['EXPENSES_PATH'], 'খরচ খুলুন', ['expenses', 'expense', 'খরচ']),
            self::topic('promotional-sms', 'Promotional SMS', 'প্রমোশনাল এসএমএস', 'Promotion', $paths['PROMOTIONAL_SMS_PATH'], 'প্রমোশনাল এসএমএস খুলুন', ['promotional sms', 'প্রমোশনাল এসএমএস', 'send sms']),
            self::topic('sms-history', 'SMS history', 'এসএমএস ইতিহাস', 'Promotion', $paths['SMS_HISTORY_PATH'], 'এসএমএস ইতিহাস খুলুন', ['sms history', 'এসএমএস ইতিহাস']),
            self::topic('profit-loss-report', 'Profit & Loss Report', 'লাভ-ক্ষতি রিপোর্ট', 'Reports', $paths['PROFIT_LOSS_PATH'], 'লাভ-ক্ষতি রিপোর্ট খুলুন', ['profit & loss report', 'profit and loss', 'লাভ-ক্ষতি রিপোর্ট', 'লাভ ক্ষতি']),
            self::topic('today-report', 'Today Report', 'আজকের রিপোর্ট', 'Reports', $paths['TODAY_REPORT_PATH'], 'আজকের রিপোর্ট খুলুন', ['today report', 'আজকের রিপোর্ট']),
            self::topic('current-month-report', 'Current Month Report', 'চলতি মাসের রিপোর্ট', 'Reports', $paths['CURRENT_MONTH_REPORT_PATH'], 'চলতি মাসের রিপোর্ট খুলুন', ['current month report', 'চলতি মাসের রিপোর্ট', 'এই মাসের রিপোর্ট']),
            self::topic('summary-report', 'Summary Report', 'সারাংশ রিপোর্ট', 'Reports', $paths['SUMMARY_REPORT_PATH'], 'সারাংশ রিপোর্ট খুলুন', ['summary report', 'সারাংশ রিপোর্ট']),
            self::topic('daily-report', 'Daily Report', 'দৈনিক রিপোর্ট', 'Reports', $paths['DAILY_REPORT_PATH'], 'দৈনিক রিপোর্ট খুলুন', ['daily report', 'দৈনিক রিপোর্ট']),
            self::topic('customer-due-report', 'Customer Due Report', 'কাস্টমার বকেয়া রিপোর্ট', 'Reports', $paths['CUSTOMER_DUE_REPORT_PATH'], 'কাস্টমার বকেয়া রিপোর্ট খুলুন', ['customer due report', 'কাস্টমার বকেয়া রিপোর্ট', 'কাস্টমার বাকি রিপোর্ট']),
            self::topic('supplier-due-report', 'Supplier Due Report', 'সাপ্লায়ার বকেয়া রিপোর্ট', 'Reports', $paths['SUPPLIER_DUE_REPORT_PATH'], 'সাপ্লায়ার বকেয়া রিপোর্ট খুলুন', ['supplier due report', 'সাপ্লায়ার বকেয়া রিপোর্ট', 'সাপ্লায়ার বাকি রিপোর্ট']),
            self::topic('low-stock-report', 'Low Stock Report', 'স্বল্প স্টক রিপোর্ট', 'Reports', $paths['LOW_STOCK_REPORT_PATH'], 'স্বল্প স্টক রিপোর্ট খুলুন', ['low stock report', 'low stock', 'স্বল্প স্টক রিপোর্ট', 'কম স্টক']),
            self::topic('top-customers', 'Top Customers', 'শীর্ষ কাস্টমার', 'Reports', $paths['TOP_CUSTOMERS_REPORT_PATH'], 'শীর্ষ কাস্টমার খুলুন', ['top customers', 'শীর্ষ কাস্টমার']),
            self::topic('top-products', 'Top Products', 'শীর্ষ পণ্য', 'Reports', $paths['TOP_PRODUCTS_REPORT_PATH'], 'শীর্ষ পণ্য খুলুন', ['top products', 'শীর্ষ পণ্য']),
            self::topic('top-products-all-time', 'Top Products (All Time)', 'শীর্ষ পণ্য (সর্বকাল)', 'Reports', $paths['TOP_PRODUCTS_ALL_TIME_REPORT_PATH'], 'শীর্ষ পণ্য (সর্বকাল) খুলুন', ['top products (all time)', 'top products all time', 'শীর্ষ পণ্য (সর্বকাল)', 'সর্বকালের শীর্ষ পণ্য']),
            self::topic('category-wise-report', 'Category-wise Report', 'ক্যাটাগরিভিত্তিক রিপোর্ট', 'Reports', $paths['CATEGORY_WISE_REPORT_PATH'], 'ক্যাটাগরিভিত্তিক রিপোর্ট খুলুন', ['category-wise report', 'category wise report', 'ক্যাটাগরিভিত্তিক রিপোর্ট']),
            self::topic('purchase-report', 'Purchase Report', 'ক্রয় রিপোর্ট', 'Reports', $paths['PURCHASES_REPORT_PATH'], 'ক্রয় রিপোর্ট খুলুন', ['purchase report', 'purchases report', 'ক্রয় রিপোর্ট']),
            self::topic('roles', 'Roles', 'রোল', 'Setting & Customize', $paths['ROLES_PATH'], 'রোল খুলুন', ['roles', 'role', 'রোল']),
            self::topic('staff', 'Staff', 'স্টাফ', 'Setting & Customize', $paths['STAFF_PATH'], 'স্টাফ খুলুন', ['staff', 'স্টাফ']),
            self::topic('login-history', 'Login history', 'লগইন ইতিহাস', 'Setting & Customize', $paths['LOGIN_HISTORY_PATH'], 'লগইন ইতিহাস খুলুন', ['login history', 'লগইন ইতিহাস']),
            self::topic('settings', 'Settings', 'সেটিংস', 'Setting & Customize', $paths['SETTINGS_PATH'], 'সেটিংস খুলুন', ['settings', 'setting', 'সেটিংস']),
            self::topic('accounts', 'Accounts', 'অ্যাকাউন্ট', 'Sidebar', $paths['ACCOUNTS_PATH'], 'অ্যাকাউন্ট খুলুন', ['accounts', 'account', 'অ্যাকাউন্ট', 'add balance', 'withdraw balance']),
            self::topic('owners', 'Owners', 'মালিক', 'Sidebar', $paths['OWNERS_PATH'], 'মালিক খুলুন', ['owners', 'owner', 'মালিক', 'ওনার']),
        ];
    }

    /**
     * @param  list<string>  $aliases
     * @return array{key: string, name: string, bangla: string, group: string, path: string, link: string, aliases: list<string>}
     */
    private static function topic(string $key, string $name, string $bangla, string $group, string $path, string $link, array $aliases): array
    {
        return [
            'key' => $key,
            'name' => $name,
            'bangla' => $bangla,
            'group' => $group,
            'path' => $path,
            'link' => $link,
            'aliases' => array_values(array_unique([...$aliases, $key, $name, $bangla, $path])),
        ];
    }

    /**
     * @return list<array{key: string, name: string, bangla: string, group: string, path: string, link: string, aliases: list<string>}>
     */
    private static function match(string $query): array
    {
        $normalized = mb_strtolower(trim($query));

        if ($normalized === '') {
            return [];
        }

        $scored = [];

        foreach (self::topics() as $topic) {
            $best = '';

            foreach ($topic['aliases'] as $alias) {
                $alias = mb_strtolower($alias);

                if ($alias !== '' && str_contains($normalized, $alias) && mb_strlen($alias) > mb_strlen($best)) {
                    $best = $alias;
                }
            }

            if ($best !== '') {
                $scored[] = ['topic' => $topic, 'alias' => $best];
            }
        }

        $filtered = [];

        foreach ($scored as $candidate) {
            $coveredByLonger = false;

            foreach ($scored as $other) {
                if ($other['topic']['key'] === $candidate['topic']['key']) {
                    continue;
                }

                if (mb_strlen($other['alias']) > mb_strlen($candidate['alias']) && str_contains($other['alias'], $candidate['alias'])) {
                    $coveredByLonger = true;
                    break;
                }
            }

            if (! $coveredByLonger) {
                $filtered[] = $candidate;
            }
        }

        usort($filtered, fn (array $left, array $right): int => mb_strlen($right['alias']) <=> mb_strlen($left['alias']));

        return array_map(
            fn (array $candidate): array => $candidate['topic'],
            array_slice($filtered, 0, 4),
        );
    }

    private static function path(string $url, string $fallback): string
    {
        return parse_url($url, PHP_URL_PATH) ?: $fallback;
    }
}
