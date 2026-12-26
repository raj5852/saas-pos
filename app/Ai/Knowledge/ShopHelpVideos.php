<?php

namespace App\Ai\Knowledge;

class ShopHelpVideos
{
    public const PLAYLIST_ID = 'PLHJ39EM4tonc';

    public const PLAYLIST_URL = 'https://www.youtube.com/playlist?list=PLHJ39EM4tonc';

    /**
     * @return list<array{index: int, video_id: string, url: string, title: string, description: string, topics: list<string>, aliases: list<string>}>
     */
    public static function all(): array
    {
        return [
            self::video(1, 'x6m6Ewo2THA', 'দোকানের হিসাব-নিকাশ এখন এক সফটওয়্যারে! | Smart POS & Stock Management Software', 'StoraBD POS ও স্টক ম্যানেজমেন্ট সফটওয়্যারের একটি ওভারভিউ। এতে লাইট/ডার্ক মোড ও বাংলা/ইংলিশ ভাষা পরিবর্তন, নতুন প্রোডাক্ট ও সাপ্লায়ার যুক্ত করা, পারচেস ও স্টক আপডেট, POS থেকে নগদ ও বাকিতে সেলস, ডিসকাউন্ট, কাস্টমার লেজার, পেমেন্ট কালেকশন এবং A4/POS প্রিন্টার ইনভয়েস প্রিন্টের প্রাথমিক ধারণা দেওয়া হয়েছে।', ['dashboard'], ['overview', 'ওভারভিউ', 'storabd', 'smart pos', 'সফটওয়্যার পরিচিতি', 'language', 'ভাষা পরিবর্তন', 'dark mode', 'লাইট মোড']),
            self::video(2, 'X_Av3_QX0ws', 'এক ক্লিকে কাস্টমারকে SMS পাঠান | POS Sales, Custom SMS & Promotional SMS Tutorial (ESolution BD)', 'POS থেকে প্রোডাক্ট বিক্রির সময় এক ক্লিকে কাস্টমারকে SMS পাঠানো, SMS History দেখা, ব্র্যান্ড/কোম্পানির নাম অনুযায়ী বাংলা বা ইংরেজিতে Order SMS কাস্টমাইজ করা এবং একসাথে একাধিক কাস্টমারকে Promotional SMS পাঠানোর নিয়ম দেখানো হয়েছে।', ['promotional-sms', 'sms-history', 'settings', 'pos'], ['sms', 'এসএমএস', 'promotional sms', 'প্রমোশনাল এসএমএস', 'order sms', 'অর্ডার এসএমএস', 'sms history', 'এসএমএস ইতিহাস']),
            self::video(3, 'lONFmLDS4eU', 'POS Software-এ IMEI / Serial Number Enable করে Purchase ও Sales করার নিয়ম!', 'মোবাইল বা ইলেকট্রনিক্স পণ্যের জন্য সেটিংস থেকে IMEI/Serial Number ফিচার চালু করা, পারচেসের সময় একাধিক IMEI যুক্ত করা, স্টকে যাচাই করা, POS থেকে IMEI দিয়ে সেলস করা এবং সেলস এডিট, রিটার্ন ও ডিলিটের পর স্টক ব্যাক করার প্রক্রিয়া দেখানো হয়েছে।', ['settings', 'add-purchase', 'stock', 'pos', 'sales', 'returns'], ['imei', 'serial', 'সিরিয়াল', 'has imei']),
            self::video(4, 'r1mJzt6KkVQ', 'POS Software-এ Purchase তৈরি, Invoice দেখা ও Purchase Edit করার নিয়ম', 'সাপ্লায়ারের কাছ থেকে নতুন পারচেস তৈরি (ডজন, বক্স বা পিস হিসেবে), ব্যাংক/ক্যাশ থেকে আংশিক পেমেন্ট ও ডিউ রাখা, ইনভয়েস দেখা, বকেয়া পরিশোধ (Add Payment), বিদ্যমান পারচেস এডিট করে অতিরিক্ত পেমেন্ট কনফার্ম করা এবং স্টক আপডেট যাচাইয়ের নিয়ম দেখানো হয়েছে।', ['add-purchase', 'manage-purchases'], ['purchase', 'পারচেস', 'ক্রয়', 'add purchase', 'ক্রয় যোগ', 'purchase edit', 'ক্রয় এডিট', 'manage purchases', 'ক্রয় ব্যবস্থাপনা']),
            self::video(5, 'thrlIm6DNCM', 'এক ক্লিকে সাপ্লায়ারের বাকি পরিশোধ, অ্যাডভান্স ও লেজার দেখার নিয়ম', 'সাপ্লায়ারের তালিকা ও Opening Payable যুক্ত করা, Manage Wallet-এর মাধ্যমে এক ক্লিকে বাকি পরিশোধ, অগ্রিম (Advance) জমা দিয়ে পারচেস থেকে অ্যাডজাস্ট করা, লেজার হিস্টরি দেখা এবং সাপ্লায়ারের তথ্য এডিট করার নিয়ম দেখানো হয়েছে।', ['suppliers', 'supplier-ledger'], ['supplier wallet', 'সাপ্লায়ার ওয়ালেট', 'সাপ্লায়ার বাকি', 'opening payable', 'সাপ্লায়ার অগ্রিম', 'manage wallet supplier']),
            self::video(6, '0DOmSg2a6rI', 'POS Software Bangla | কিভাবে কাস্টমারের কাছে প্রোডাক্ট সেল, ডিসকাউন্ট ও বাকি (Due) ম্যানেজ করবেন', 'POS থেকে বারকোড স্ক্যান বা সার্চে সেলস শুরু, কেজি/ডজন/পিস অনুযায়ী পরিমাণ বদলানো, ফ্ল্যাট ও % ডিসকাউন্ট, নোট যোগ, ক্যাশ ও বিকাশ মার্চেন্টে স্প্লিট পেমেন্ট, বাকিতে সেলস, ডিউ কালেকশন, চালান/ইনভয়েস প্রিন্ট এবং অর্ডার এডিট, রিটার্ন ও ডিলিট দেখানো হয়েছে।', ['pos', 'sales'], ['pos', 'পিওএস', 'সেল', 'বিক্রি', 'discount', 'ডিসকাউন্ট', 'বাকি সেল', 'due collection', 'চালান', 'sale edit']),
            self::video(7, 'vYwCGqV1GiU', 'কাস্টমারের বাকির হিসাব ও ওয়ালেট ম্যানেজমেন্ট এক ক্লিকে | POS Customer Ledger Tutorial', 'কাস্টমার লিস্ট ও মোট বাকি দেখা, Opening Receivable সহ নতুন কাস্টমার তৈরি, Manage Wallet দিয়ে ক্যাশ বা বিকাশে ডিউ পরিশোধ, অগ্রিম পেমেন্ট জমা রাখা, পরবর্তী POS সেলসে ওয়ালেট ব্যালেন্স ব্যবহার এবং লেজার হিস্টরি দেখার গাইড দেওয়া হয়েছে।', ['customers', 'customer-ledger'], ['customer wallet', 'কাস্টমার ওয়ালেট', 'কাস্টমার বাকি', 'opening receivable', 'কাস্টমার অগ্রিম', 'manage wallet']),
            self::video(8, '9Zs8QsCDHyg', 'সফটওয়্যার থেকে সহজে বারকোড প্রিন্ট করুন (A4 ও স্টিকার) | POS Barcode Print Tutorial', 'প্রোডাক্ট কোডকে বারকোড হিসেবে ব্যবহার করে A4 পেপার অথবা স্টিকার প্রিন্টারের জন্য বারকোড প্রিন্ট সেটআপ, একাধিক প্রোডাক্ট ও পরিমাণ নির্ধারণ, প্রাইস/নাম/বারকোড কাস্টমাইজেশন এবং লাইভ প্রিভিউসহ প্রিন্ট করার নিয়ম দেখানো হয়েছে।', ['print-barcode'], ['barcode', 'বারকোড', 'print barcode', 'বারকোড প্রিন্ট', 'স্টিকার']),
            self::video(9, 'exs60exF9yU', 'Multi-Unit, Category & Brand Setup Guide (Bangla)', 'পিস, হালি (৪ পিস) ও ডজন (১২ পিস)-এর মতো মাল্টি-ইউনিট কনভার্সন তৈরি, প্রোডাক্টে মেইন ও সাব-ইউনিট এবং মূল্য সেটআপ, পারচেস/সেলসে ইউনিট ব্যবহার এবং ক্যাটাগরি ও ব্র্যান্ড তৈরির নিয়ম দেখানো হয়েছে।', ['units', 'products', 'categories', 'brands'], ['unit', 'একক', 'subunit', 'সাবইউনিট', 'multi unit', 'মাল্টি ইউনিট', 'category', 'ক্যাটাগরি', 'brand', 'ব্র্যান্ড', 'ডজন', 'হালি']),
            self::video(10, 'Xyv2gVdpfvU', 'Business Expense & Account Balance Guide (Bangla)', 'বাসাভাড়া, বেতন বা বিদ্যুৎ বিলের মতো আলাদা খরচ ট্র্যাক করার জন্য Expense Category তৈরি, Owner যুক্ত করে অ্যাকাউন্টে ব্যালেন্স যোগ, ক্যাশ কাউন্টার থেকে খরচ এন্ট্রি, হিস্টরি যাচাই এবং Summary Report ও Dashboard-এ প্রফিটের প্রভাব দেখানো হয়েছে।', ['expenses', 'expense-categories', 'accounts'], ['expense', 'খরচ', 'expense category', 'খরচের ক্যাটাগরি', 'বাসাভাড়া']),
            self::video(11, 'hec9DuKnWjA', 'প্রোডাক্ট রিটার্ন, টাকা ফেরত ও স্টক আপডেট ম্যানেজমেন্ট | POS Tutorial', 'বিক্রির পর আংশিক বা পূর্ণ প্রোডাক্ট রিটার্ন প্রসেস, প্রয়োজনে কাস্টমারকে টাকা ফেরত ও অ্যাকাউন্ট আপডেট, ভুল রিটার্ন ডিলিট করার ফলে ডিউ-এর প্রভাব, ডিউ থাকা অবস্থায় রিটার্ন এবং স্বয়ংক্রিয়ভাবে স্টক ব্যাক হওয়ার বিষয়টি দেখানো হয়েছে।', ['returns', 'sales'], ['return', 'রিটার্ন', 'টাকা ফেরত', 'refund']),
            self::video(12, 'g7y3pCIAp1E', 'সফটওয়্যারে ড্যামেজ প্রোডাক্ট এন্ট্রি ও স্টক আপডেট | POS Damage Management', 'দোকান বা গুদামে নষ্ট হওয়া প্রোডাক্টের পরিমাণ (পিস বা ডজন) উল্লেখ করে Damage সেকশনে এন্ট্রি করা এবং Stock সেকশনে সার্চ করে মোট ড্যামেজ, পারচেস ও অ্যাভেইলেবল স্টক যাচাই করার নিয়ম দেখানো হয়েছে।', ['damages', 'stock'], ['damage', 'damages', 'ক্ষতি', 'ড্যামেজ']),
            self::video(13, 'Bjjyj7a_Q_A', 'স্টক মনিটরিং, সার্চ ফিল্টার ও সিরিয়াল/IMEI চেক | POS Stock Guide', 'লাইভ স্টক মনিটরিংয়ে পারচেস, সোল্ড, ড্যামেজ, রিটার্ন, অ্যাভেইলেবল স্টক এবং সেল ও পারচেস ভ্যালু দেখা, প্রোডাক্ট নাম বা কোড দিয়ে ফিল্টার করা এবং ক্যাটাগরি/ব্র্যান্ডের পাশাপাশি IMEI বা সিরিয়াল নম্বর চেক করার নিয়ম দেখানো হয়েছে।', ['stock'], ['stock', 'স্টক', 'available stock', 'স্টক মনিটরিং']),
            self::video(14, 'Bb_xDif_ljA', 'কাস্টমার লেজার দেখার ২টি সহজ উপায় | POS Customer Ledger Guide', 'কাস্টমারের লেজার ও লেনদেনের হিস্টরি দেখার দুটি উপায়—Customers তালিকা থেকে Action বাটনের মাধ্যমে Ledger দেখা এবং Customer Ledger মেনু থেকে কাস্টমার সিলেক্ট করে ফিল্টার করার পদ্ধতি দেখানো হয়েছে।', ['customer-ledger', 'customers'], ['customer ledger', 'কাস্টমার খতিয়ান', 'কাস্টমার লেজার']),
            self::video(15, '2T2k5dpuXto', 'সাপ্লায়ার লেজার দেখার ২টি সহজ উপায় | POS Supplier Ledger Guide', 'সাপ্লায়ারের সাথে নগদ ও বাকির লেনদেনের রিপোর্ট বা লেজার দেখার দুটি উপায়—Suppliers তালিকা থেকে Action বাটনের মাধ্যমে Ledger দেখা এবং Supplier Ledger মেনু থেকে সাপ্লায়ার সিলেক্ট করে ফিল্টার করার নিয়ম দেখানো হয়েছে।', ['supplier-ledger', 'suppliers'], ['supplier ledger', 'সাপ্লায়ার খতিয়ান', 'সাপ্লায়ার লেজার']),
            self::video(16, 'OzSEk002BB4', 'পেমেন্ট অ্যাকাউন্ট তৈরি, ব্যালেন্স ও হিস্টরি ম্যানেজমেন্ট | POS Account Guide', 'ক্যাশ, বিকাশ, নগদ বা কার্ডের মতো পেমেন্ট অ্যাকাউন্ট তৈরি ও Opening Balance সেট করা, সেল/পারচেসে ব্যবহার, Enable/Disable করা, ব্যালেন্স যোগ/উত্তোলনের ধারণা, Transaction History দেখা এবং অ্যাকাউন্টের নাম এডিট করার নিয়ম দেখানো হয়েছে।', ['accounts'], ['accounts', 'account', 'অ্যাকাউন্ট', 'add balance', 'withdraw', 'opening balance']),
            self::video(17, 'OKUjhCTSQLI', 'মাল্টিপল ওনার, ইনভেস্টমেন্ট ও উইথড্র ম্যানেজমেন্ট | POS Owner Guide', 'একাধিক মালিক বা পার্টনার থাকলে নতুন Owner যুক্ত করা, কে কত টাকা ইনভেস্ট ও উইথড্র করছেন এবং বর্তমান ব্যালেন্স কত তা দেখা, অ্যাকাউন্টে ব্যালেন্স যোগ/উত্তোলন এবং Owner Transaction History যাচাই করার নিয়ম দেখানো হয়েছে।', ['owners'], ['owner', 'owners', 'মালিক', 'ওনার', 'investment', 'ইনভেস্ট', 'withdraw balance']),
            self::video(18, 'pDIWKgeCQYM', 'স্টাফ একাউন্ট ও রোল পারমিশন সেটআপ | POS Role-Based Access Tutorial', 'সেলসম্যান বা কর্মচারীকে শুধু POS সেলসের অনুমতি দিয়ে বাকি হিসাব ও রিপোর্ট লুকিয়ে রাখার জন্য Roles তৈরি, Staff Account খোলা এবং লগআউট করে স্টাফ অ্যাকাউন্টে লগইন করে সীমাবদ্ধ অ্যাক্সেস যাচাইয়ের প্রক্রিয়া দেখানো হয়েছে।', ['roles', 'staff'], ['role', 'roles', 'রোল', 'staff', 'স্টাফ', 'permission', 'পারমিশন']),
            self::video(19, 'ssISSnIzKJE', 'সফটওয়্যারে পাসওয়ার্ড পরিবর্তন করার নিয়ম | POS Change Password Tutorial', 'Profile মেনু থেকে Current Password, New Password এবং Confirm New Password দিয়ে Save Changes-এর মাধ্যমে POS সফটওয়্যারের অ্যাকাউন্ট পাসওয়ার্ড পরিবর্তনের ধাপগুলো দেখানো হয়েছে।', [], ['password', 'পাসওয়ার্ড', 'change password', 'প্রোফাইল']),
            self::video(20, 'b6RYAsN45_c', 'ইনভয়েস ডিজাইন সেটআপ: A4 বনাম POS (80mm) প্রিন্টার | POS Tutorial', 'Settings থেকে Invoice Design অপশনে গিয়ে A4 সাইজ অথবা POS Printer (80mm) নির্বাচন করে সংরক্ষণ করা এবং পুরোনো বা নতুন সেলসের ইনভয়েস প্রিভিউ ও প্রিন্ট করার নিয়ম দেখানো হয়েছে।', ['settings'], ['invoice design', 'ইনভয়েস ডিজাইন', 'pos printer', '80mm', 'a4 invoice']),
            self::video(21, '5kpeVRrMZ1Y', 'ড্যাশবোর্ড, প্রফিট-লস রিপোর্ট ও সেটিংস ওভারভিউ | POS Reports Guide', 'ড্যাশবোর্ড ওভারভিউ, Profit & Loss, Today/Current Month/Summary/Daily রিপোর্ট, কাস্টমার ও সাপ্লায়ার ডিউ, Low Stock Threshold, Top Customer/Product, Category-wise রিপোর্ট, Purchase ও Login History এবং শপের লোগো/নাম/SMS সেটিংস পরিবর্তনের গাইড দেওয়া হয়েছে।', ['dashboard', 'profit-loss-report', 'today-report', 'current-month-report', 'summary-report', 'daily-report', 'customer-due-report', 'supplier-due-report', 'low-stock-report', 'top-customers', 'top-products', 'top-products-all-time', 'category-wise-report', 'purchase-report', 'login-history', 'settings'], ['report', 'রিপোর্ট', 'dashboard', 'ড্যাশবোর্ড', 'profit', 'লাভ', 'settings', 'সেটিংস', 'low stock', 'login history']),
            self::video(22, 'cRUb2Tf2Y3Q', 'পিসি ও মোবাইলে POS অ্যাপ ইনস্টল করার নিয়ম | PWA Install Guide', 'লগইন স্ক্রিনের ইনস্টল আইকন ব্যবহার করে পিসি/ডেস্কটপে এবং মোবাইল ব্রাউজারের থ্রি-ডট (⋮) মেনু থেকে PWA হিসেবে POS সফটওয়্যার অ্যাপ আকারে ইনস্টল করার নিয়ম দেখানো হয়েছে।', [], ['pwa', 'install', 'ইনস্টল', 'অ্যাপ ইনস্টল', 'মোবাইলে ইনস্টল']),
        ];
    }

    /**
     * @param  list<string>  $topicKeys
     * @return list<array{index: int, video_id: string, url: string, title: string, description: string, topics: list<string>, aliases: list<string>}>
     */
    public static function match(string $query, array $topicKeys = []): array
    {
        $normalized = mb_strtolower(trim($query));

        if ($normalized === '' && $topicKeys === []) {
            return [];
        }

        $scored = [];
        $aliasMatched = false;

        foreach (self::all() as $video) {
            $best = 0;

            foreach ($video['aliases'] as $alias) {
                $alias = mb_strtolower($alias);

                if ($alias !== '' && $normalized !== '' && str_contains($normalized, $alias)) {
                    $best = max($best, 100 + mb_strlen($alias));
                }
            }

            if ($best > 0) {
                $aliasMatched = true;
                $scored[] = ['video' => $video, 'score' => $best];
            }
        }

        if (! $aliasMatched) {
            foreach (self::all() as $video) {
                if (array_intersect($video['topics'], $topicKeys) !== []) {
                    $scored[] = ['video' => $video, 'score' => 10];
                }
            }
        }

        usort($scored, function (array $left, array $right): int {
            return $right['score'] <=> $left['score']
                ?: $left['video']['index'] <=> $right['video']['index'];
        });

        return array_map(
            fn (array $candidate): array => $candidate['video'],
            array_slice($scored, 0, 2),
        );
    }

    public static function wantsPlaylist(string $query): bool
    {
        $normalized = mb_strtolower(trim($query));

        foreach (['playlist', 'সব ভিডিও', 'সব টিউটোরিয়াল', 'all videos', 'tutorial playlist', 'প্লেলিস্ট'] as $alias) {
            if (str_contains($normalized, mb_strtolower($alias))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{index: int, video_id: string, url: string, title: string, description: string, topics: list<string>, aliases: list<string>}>  $videos
     */
    public static function section(array $videos, bool $includePlaylist = false): string
    {
        if ($videos === [] && ! $includePlaylist) {
            return '';
        }

        $lines = ['## Matching videos'];

        foreach ($videos as $video) {
            $lines[] = '- Title: '.$video['title'];
            $lines[] = '  Description: '.$video['description'];
            $lines[] = '  Link: ['.$video['title'].']('.$video['url'].')';
        }

        if ($includePlaylist) {
            $lines[] = '- Playlist: [সব টিউটোরিয়াল]('.self::PLAYLIST_URL.')';
        }

        return implode("\n", $lines);
    }

    /**
     * @param  list<string>  $topics
     * @param  list<string>  $aliases
     * @return array{index: int, video_id: string, url: string, title: string, description: string, topics: list<string>, aliases: list<string>}
     */
    private static function video(int $index, string $videoId, string $title, string $description, array $topics, array $aliases): array
    {
        return [
            'index' => $index,
            'video_id' => $videoId,
            'url' => 'https://www.youtube.com/watch?v='.$videoId,
            'title' => $title,
            'description' => $description,
            'topics' => $topics,
            'aliases' => $aliases,
        ];
    }
}
