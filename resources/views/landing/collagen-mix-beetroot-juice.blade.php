{{-- resources/views/landing/collagen-mix-beetroot-juice.blade.php --}}
@php
    /*
    |--------------------------------------------------------------------------
    | IMAGE SLOT SYSTEM
    |--------------------------------------------------------------------------
    | Every image on this page is a "slot". Upload a file with the exact slot
    | name (jpg / png / webp — webp is picked first) into:
    |
    |       public/images/collagen-mix/
    |
    | and it appears automatically (cache-busted, no code change).
    |
    | PREVIEW MODE — open the page with  ?slots=1  (or run on a local env) to
    | see a dashed placeholder for every missing slot (file name + size + tip)
    | and a checklist panel at the top. Real visitors NEVER see placeholders:
    | in production a missing authenticity image simply hides that block, and
    | an Original-vs-Fake comparison is shown only when BOTH sides exist.
    |
    | Registry format:  'slot-name' => [width, height, label, tip, fit]
    |   fit = 'cover' (photos, default) | 'contain' (screenshots — never cropped)
    |
    | IMPORTANT: authenticity images must be REAL photos / REAL screenshots of
    | the manufacturer's verification website. Never use mock-ups.
    */
    $assetDir = 'images/collagen-mix';
    $exts     = ['webp', 'jpg', 'jpeg', 'png'];

    $S = [
        // ── 1. Packaging: Original vs Fake ──────────────────────────────
        'pack-finish-original' => [1200, 900,  'আসল প্যাকেট — ম্যাট ফিনিশ (ক্লোজ-আপ)', 'ল্যান্ডস্কেপ ক্রপ। আসল ও নকল একই আলো ও একই অ্যাঙ্গেলে তুলুন, যেন চকচকে ভাবটা (গ্লেয়ার) তুলনা করা যায়।'],
        'pack-finish-fake'     => [1200, 900,  'নকল প্যাকেট — গ্লসি ফিনিশ (ক্লোজ-আপ)', 'ল্যান্ডস্কেপ ক্রপ। আসলটির মতো একই আলো ও একই অ্যাঙ্গেলে।'],
        'pack-front-original'  => [1080, 1350, 'আসল প্যাকেট — সামনের দিক', 'পোর্ট্রেট মোবাইল ছবি (৪:৫)। পরিষ্কার সাদা/হালকা ব্যাকগ্রাউন্ড, প্যাকেট মাঝখানে।'],
        'pack-front-fake'      => [1080, 1350, 'নকল প্যাকেট — সামনের দিক', 'পোর্ট্রেট মোবাইল ছবি (৪:৫)। আসলটির মতো একই ব্যাকগ্রাউন্ড ও দূরত্বে।'],
        'pack-back-original'   => [1080, 1350, 'আসল প্যাকেট — পেছনের দিক (QR সহ)', 'পোর্ট্রেট মোবাইল ছবি (৪:৫)। QR কোড ও লেবেল স্পষ্ট দেখা যায় এমন।'],
        'pack-back-fake'       => [1080, 1350, 'নকল প্যাকেট — পেছনের দিক', 'পোর্ট্রেট মোবাইল ছবি (৪:৫)। আসলটির মতো একই অ্যাঙ্গেলে।'],

        // ── 2. Verification steps ───────────────────────────────────────
        'step1-qr'       => [1200, 800,  'ধাপ ১: প্যাকেটের পেছনের QR কোড', 'ল্যান্ডস্কেপ ক্রপ (৩:২)। QR কোড পরিষ্কার ও মাঝখানে।'],
        'step1-site'     => [1080, 1920, 'ধাপ ১: স্ক্যানের পর অফিসিয়াল ওয়েবসাইট', 'মোবাইল স্ক্রিনশট (৯:১৬)। ব্রাউজারের URL বার সহ — যেন বোঝা যায় এটি অফিসিয়াল সাইট।', 'contain'],
        'step2-code'     => [1200, 800,  'ধাপ ২: প্যাকেটের উপরের ৮ ডিজিট কোড', 'ল্যান্ডস্কেপ ক্রপ (৩:২)। কোড স্পষ্ট পড়া যায় এমন ক্লোজ-আপ।'],
        'step2-input'    => [1080, 1920, 'ধাপ ২: কোড লিখে “যাচাই করুন” বাটন', 'মোবাইল স্ক্রিনশট (৯:১৬)। কোড বসানো ঘর ও “যাচাই করুন” বাটন দেখা যায় এমন।', 'contain'],
        'result-compare' => [1600, 1200, 'ধাপ ৩: যাচাইয়ের ফলাফল — আসল বনাম নকল', 'একটি ছবিতে পাশাপাশি দুটি মোবাইল স্ক্রিনশট (৪:৩)। বামে “আপনার প্রোডাক্টটি অরিজিনাল”, ডানে “নকল পণ্য”। সাদা/হালকা ব্যাকগ্রাউন্ড, দুটির মাঝে ফাঁকা জায়গা।', 'contain'],

        // ── 3. Powder in water ──────────────────────────────────────────
        'mix-original'    => [1080, 1080, 'আসল পাউডার — পানিতে মেশানোর পর', 'স্কয়ার ছবি (১:১)। একই গ্লাস, একই পরিমাণ পানি, একই আলোতে।'],
        'mix-fake'        => [1080, 1080, 'নকল পাউডার — পানিতে মেশানোর পর', 'স্কয়ার ছবি (১:১)। আসলটির মতো একই গ্লাস, পানি ও আলোতে।'],
        'powder-original' => [1080, 1080, 'আসল পাউডারের রং — শুকনো (ঐচ্ছিক)', 'স্কয়ার ছবি (১:১)। চামচ বা প্লেটে শুকনো পাউডার।'],
        'powder-fake'     => [1080, 1080, 'নকল পাউডারের রং — শুকনো (ঐচ্ছিক)', 'স্কয়ার ছবি (১:১)। আসলটির মতো একই আলো ও পাত্রে।'],

        // ── 4. Product / ingredients ────────────────────────────────────
        'ingredients-label' => [1200, 900, 'উপাদান ও নিউট্রিশন লেবেলের ছবি', 'ল্যান্ডস্কেপ ক্রপ (৪:৩)। প্যাকেটের আসল লেবেল, লেখা স্পষ্ট পড়া যায় এমন।'],

        // ── 5. Existing slots (unchanged behaviour, gallery fallback) ───
        'hero'         => [1600, 1200, 'হিরো গ্যালারির অতিরিক্ত প্রথম স্লাইড (ঐচ্ছিক)', 'ল্যান্ডস্কেপ (৪:৩)।'],
        'showcase'     => [1000, 1000, 'কোলাজেন + বিটরুট ব্যানারের কার্ড', 'স্কয়ার (১:১)।'],
        'video-poster' => [1600, 900,  'ভিডিওর পোস্টার', 'ল্যান্ডস্কেপ (১৬:৯)।'],
        'usage'        => [1000, 800,  'কীভাবে খাবেন — পাশের ছবি', 'ল্যান্ডস্কেপ (৫:৪)।'],
        'og'           => [1200, 630,  'সোশ্যাল শেয়ার ইমেজ (WhatsApp / Facebook)', 'ল্যান্ডস্কেপ (১.৯:১)।'],
    ];

    $preview = app()->environment('local') || request()->has('slots');

    $slotUrl = function (string $name) use ($assetDir, $exts): ?string {
        foreach ($exts as $ext) {
            $path = public_path("{$assetDir}/{$name}.{$ext}");
            if (is_file($path)) {
                return asset("{$assetDir}/{$name}.{$ext}") . '?v=' . filemtime($path);
            }
        }

        return null;
    };
    $has = fn (string $name): bool => $slotUrl($name) !== null;

    /** Plain <img> (used by hero / showcase / usage / video, with gallery fallback). */
    $img = function (string $name, string $alt, ?string $fallback = null) use ($S, $slotUrl): string {
        $src = $slotUrl($name) ?? $fallback;
        if (! $src) {
            return '';
        }

        return '<img src="' . e($src) . '" alt="' . e($alt) . '" width="' . $S[$name][0] . '" height="' . $S[$name][1] . '" loading="lazy" decoding="async">';
    };

    /** Authenticity image: zoomable, real file, or (preview only) a dashed placeholder. */
    $shot = function (string $name) use ($S, $slotUrl, $assetDir, $preview): string {
        [$w, $h, $label, $tip] = $S[$name];
        $fit      = $S[$name][4] ?? 'cover';
        $portrait = $h > $w * 1.2 ? ' portrait' : '';
        $ratio    = 'aspect-ratio:' . $w . '/' . $h;
        $src      = $slotUrl($name);

        if ($src) {
            return '<div class="shot' . $portrait . ' fit-' . $fit . '" style="' . $ratio . '"><img class="zoomable" src="' . e($src) . '" alt="' . e($label) . '" width="' . $w . '" height="' . $h . '" loading="lazy" decoding="async" role="button" tabindex="0"></div>';
        }
        if (! $preview) {
            return '';
        }

        return '<div class="shot ph' . $portrait . '" style="' . $ratio . '"><b>📷 ' . e($label) . '</b><span>ফাইল: public/' . $assetDir . '/' . $name . '.jpg</span><span>সাইজ: ' . $w . ' × ' . $h . ' px</span><span>' . e($tip) . '</span></div>';
    };

    /** Original-vs-Fake pair. Production: rendered only when BOTH images exist. */
    $cmp = function (string $title, string $desc, string $okKey, string $badKey, string $okCap, string $badCap) use ($shot, $has, $preview): string {
        if (! $preview && ! ($has($okKey) && $has($badKey))) {
            return '';
        }

        return '<div class="cmp-block reveal">'
            . '<h3 class="cmp-title">' . e($title) . '</h3>'
            . ($desc !== '' ? '<p class="cmp-desc">' . e($desc) . '</p>' : '')
            . '<div class="cmp">'
            . '<figure class="cmp-side good"><span class="cmp-tag good">✅ আসল</span>' . $shot($okKey) . '<figcaption>' . e($okCap) . '</figcaption></figure>'
            . '<figure class="cmp-side bad"><span class="cmp-tag bad">❌ নকল</span>' . $shot($badKey) . '<figcaption>' . e($badCap) . '</figcaption></figure>'
            . '</div></div>';
    };

    $bn    = fn ($v) => strtr((string) $v, ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯']);
    $money = fn ($v) => '৳' . $bn(number_format((float) $v, 0));

    /* ── Store settings ── */
    $theme = \App\Models\Setting::get('store_theme', 'indigo');
    $themeMap = [
        'indigo' => ['50'=>'#EEF2FF','100'=>'#E0E7FF','500'=>'#6366F1','600'=>'#4F46E5','700'=>'#4338CA','800'=>'#3730A3'],
        'blue'   => ['50'=>'#EFF6FF','100'=>'#DBEAFE','500'=>'#3B82F6','600'=>'#2563EB','700'=>'#1D4ED8','800'=>'#1E40AF'],
        'orange' => ['50'=>'#FFF7ED','100'=>'#FFEDD5','500'=>'#F97316','600'=>'#EA580C','700'=>'#C2410C','800'=>'#9A3412'],
        'green'  => ['50'=>'#ECFDF5','100'=>'#D1FAE5','500'=>'#10B981','600'=>'#059669','700'=>'#047857','800'=>'#065F46'],
        'red'    => ['50'=>'#FFF1F2','100'=>'#FFE4E6','500'=>'#F43F5E','600'=>'#E11D48','700'=>'#BE123C','800'=>'#9F1239'],
    ];
    $c = $themeMap[$theme] ?? $themeMap['indigo'];

    $storeName        = \App\Models\Setting::get('store_name', 'ShopBD');
    $storeLogoPath    = \App\Models\Setting::get('store_logo');
    $storeLogo        = $storeLogoPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeLogoPath) : null;
    $storeFaviconPath = \App\Models\Setting::get('store_favicon');
    $storeFavicon     = $storeFaviconPath ? \Illuminate\Support\Facades\Storage::disk('public')->url($storeFaviconPath) : null;

    $whatsapp        = \App\Models\Setting::get('whatsapp');
    $whatsappDisplay = $whatsapp ? trim($whatsapp) : null;
    $whatsappDigits  = $whatsapp ? preg_replace('/[^0-9]/', '', $whatsapp) : null;
    if ($whatsappDigits && preg_match('/^01\d{9}$/', $whatsappDigits)) {
        $whatsappDigits = '88' . $whatsappDigits;
    }

    /*
     | Manufacturer's OFFICIAL verification website.
     | Admin → Settings key: collagen_verify_url  (full https:// URL).
     | Empty / invalid → the "official website" buttons are hidden automatically.
     | Customers are always sent to the manufacturer's own system — this store
     | never produces a verification result itself.
     */
    $verifyUrl = trim((string) \App\Models\Setting::get('collagen_verify_url', ''));
    if (! preg_match('~^https?://~i', $verifyUrl) || ! filter_var($verifyUrl, FILTER_VALIDATE_URL)) {
        $verifyUrl = '';
    }

    /*
     | Campaign video. Admin → Settings key: collagen_video_id
     | Accepts a YouTube ID or a full YouTube URL. Leave the setting empty to hide the section.
     */
    $rawVideo = trim((string) \App\Models\Setting::get('collagen_video_id', '1RReeU_4NeQ'));
    if (preg_match('~(?:youtu\.be/|v=|/embed/|/shorts/)([A-Za-z0-9_-]{11})~', $rawVideo, $vm)) {
        $videoId = $vm[1];
    } elseif (preg_match('/^[A-Za-z0-9_-]{11}$/', $rawVideo)) {
        $videoId = $rawVideo;
    } else {
        $videoId = '';
    }

    /* ── Price is LIVE from the product row — update it in Admin → Products ── */
    $price    = $product->effective_price;
    $original = $product->discount_price ? $product->base_price : null;
    $off      = ($original && $original > $price) ? round((($original - $price) / $original) * 100) : 0;
    $productFreeShipping = (bool) $product->is_free_shipping;

    /* ── Dynamic checkout field flags (from CollagenLandingController) ── */
    $fieldEmailVisible    = $fieldEmailVisible    ?? true;
    $fieldEmailRequired   = $fieldEmailRequired   ?? false;
    $fieldPhoneVisible    = $fieldPhoneVisible    ?? true;
    $fieldPhoneRequired   = $fieldPhoneRequired   ?? true;
    $fieldAddressVisible  = $fieldAddressVisible  ?? true;
    $fieldAddressRequired = $fieldAddressRequired ?? true;
    $fieldCityVisible     = $fieldCityVisible     ?? true;
    $fieldCityRequired    = $fieldCityRequired    ?? true;
    $fieldPostalVisible   = $fieldPostalVisible   ?? true;
    $fieldPostalRequired  = $fieldPostalRequired  ?? false;
    $fieldNotesVisible    = $fieldNotesVisible    ?? true;
    $fieldZoneVisible     = $fieldZoneVisible     ?? true;
    $fieldZoneRequired    = $fieldZoneRequired    ?? true;

    /* ── Images ── */
    $galleryImages = array_values($images ?? []);
    $heroSlides    = array_values(array_filter(array_merge([$slotUrl('hero')], $galleryImages)));
    $showcaseImg   = $img('showcase', $product->name, $galleryImages[0] ?? null);
    $usageImg      = $img('usage', 'কীভাবে খাবেন', $galleryImages[1] ?? ($galleryImages[0] ?? null));
    $videoPoster   = $img('video-poster', $product->name, $galleryImages[0] ?? null);

    $ogImage = $slotUrl('og') ?? ($galleryImages[0] ?? ($product->getFirstMediaUrl('images') ?: null));
    if ($ogImage && ! \Illuminate\Support\Str::startsWith($ogImage, ['http://', 'https://'])) {
        $ogImage = url($ogImage);
    }

    /* ── Dynamic reviews: shown ONLY when real (admin-uploaded) reviews exist ── */
    $hasSocialProof = collect($socialProof ?? [])->isNotEmpty();

    /* ══════════════ EDIT HERE: page content ══════════════ */

    // Authenticity: Original-vs-Fake packaging pairs
    $cmpFinish = $cmp('প্যাকেটের ফিনিশিং', 'আসল প্যাকেট ম্যাট (কম চকচকে), নকল প্যাকেট তুলনামূলক গ্লসি (বেশি চকচকে) হয়।', 'pack-finish-original', 'pack-finish-fake', 'ম্যাট ফিনিশ — আলো পড়লেও চকচকে ভাব কম', 'গ্লসি ফিনিশ — আলো পড়লে চকচক করে');
    $cmpFront  = $cmp('সামনের দিক', 'আসল ও নকল প্যাকেটের সামনের অংশ পাশাপাশি দেখে নিন।', 'pack-front-original', 'pack-front-fake', 'আসল প্যাকেট — সামনে', 'নকল প্যাকেট — সামনে');
    $cmpBack   = $cmp('পেছনের দিক (QR ও লেবেল)', 'পেছনের QR কোড ও লেবেল মিলিয়ে দেখুন।', 'pack-back-original', 'pack-back-fake', 'আসল প্যাকেট — পেছনে', 'নকল প্যাকেট — পেছনে');
    $hasPackCmp = ($cmpFinish . $cmpFront . $cmpBack) !== '';

    // Authenticity: powder pairs
    $cmpMix    = $cmp('পানিতে মেশানোর পর', 'একই পরিমাণ পানিতে মেশালে রঙের পার্থক্য চোখে পড়ে।', 'mix-original', 'mix-fake', 'ঘন, গাঢ় — কোলাজেনের স্বাভাবিক রং', 'সাধারণত হলদে বা ইটের গুঁড়ার মতো রং');
    $cmpPowder = $has('powder-original') && $has('powder-fake') || $preview
        ? $cmp('শুকনো পাউডারের রং', '', 'powder-original', 'powder-fake', 'আসল পাউডার', 'নকল পাউডার')
        : '';
    $hasPowderCmp = ($cmpMix . $cmpPowder) !== '';

    // 3 verification steps: [number, title, text, [image slots]]
    $steps = [
        ['১', 'প্যাকেটের পেছনের QR কোড স্ক্যান করুন', 'ফোনের ক্যামেরা বা যেকোনো QR স্ক্যানার দিয়ে প্যাকেটের পেছনের QR কোড স্ক্যান করুন। এটি আপনাকে প্রস্তুতকারকের অফিসিয়াল ভেরিফিকেশন ওয়েবসাইটে নিয়ে যাবে।', ['step1-qr', 'step1-site']],
        ['২', '৮ ডিজিটের ভেরিফিকেশন নম্বর দিন', 'প্যাকেটের উপরের দিকে থাকা ৮ ডিজিটের ভেরিফিকেশন নম্বরটি ঘরে লিখে “যাচাই করুন” বাটনে ক্লিক করুন।', ['step2-code', 'step2-input']],
        ['৩', 'ফলাফল দেখে নিশ্চিত হোন', 'পণ্য আসল হলে লেখা আসবে “আপনার প্রোডাক্টটি অরিজিনাল”। নকল বা অকার্যকর কোড হলে “নকল পণ্য” বার্তা দেখাবে।', ['result-compare']],
    ];

    $oneTimeRules = [
        'পণ্য হাতে পাওয়ার পর নিজে QR স্ক্যান করে প্রথমবার যাচাই করুন।',
        'যাচাইয়ের আগে প্যাকেটের কোড অন্য কাউকে ব্যবহার করতে দেবেন না।',
        'কোড “আগে ব্যবহৃত” দেখালে সঙ্গে সঙ্গে নকল ধরে নেবেন না — প্যাকেটের ছবিসহ আমাদের জানান।',
    ];

    $quickCheck = [
        ['প্যাকেট ফিনিশিং',  'ম্যাট (কম চকচকে)',                       'তুলনামূলক গ্লসি (চকচকে)'],
        ['পানিতে মেশালে',    'ঘন, গাঢ় — কোলাজেনের স্বাভাবিক রং',     'সাধারণত হলদে বা ইটের গুঁড়ার মতো'],
        ['কোড যাচাই',        '“আপনার প্রোডাক্টটি অরিজিনাল”',            '“নকল পণ্য” বার্তা'],
    ];

    $trustBar = [
        ['🔍', 'QR কোডে যাচাইযোগ্য'],
        ['🔢', 'প্রতি পণ্যে ইউনিক ৮ ডিজিট কোড'],
        ['💵', 'ক্যাশ অন ডেলিভারি'],
        ['🚚', 'সারাদেশে হোম ডেলিভারি'],
    ];

    $benefits = [
        ['⚖️', 'ওজন নিয়ন্ত্রণের রুটিনে সহায়ক', 'সুষম খাবার ও নিয়মিত ব্যায়ামের সাথে প্রতিদিনের রুটিনে যোগ করুন।'],
        ['✨', 'ত্বকের যত্নে কোলাজেন সাপোর্ট', 'কোলাজেন ত্বকের স্বাভাবিক গঠনের যত্নে সহায়ক রুটিনের অংশ হতে পারে।'],
        ['🥤', 'বিটরুটের পুষ্টিগুণ', 'বিটরুট নির্যাসের স্বাভাবিক পুষ্টি আপনার দৈনিক পানীয়তে।'],
        ['☕', 'সহজ দৈনিক ব্যবহার', 'মাত্র ৩০ সেকেন্ডে তৈরি করুন, ঝামেলাহীন রুটিন।'],
    ];

    $showcaseItems = [
        ['প্রিমিয়াম মানের উপাদান',        'উপাদান তালিকা প্যাকেটের লেবেলে দেখুন'],
        ['সহজে তৈরি ও ব্যবহারযোগ্য',       'মাত্র ৩০ সেকেন্ডেই প্রস্তুত'],
        ['ব্যস্ত জীবনের উপযোগী',            'প্রতিদিনের রুটিনে সহজে মানিয়ে যায়'],
        ['ইউনিক কোডে যাচাইযোগ্য',          'QR ও ৮ ডিজিট কোড দিয়ে আসল-নকল নিজেই দেখুন'],
    ];

    $audience = ['👩 প্রাপ্তবয়স্ক নারী', '👨 প্রাপ্তবয়স্ক পুরুষ', '🏋️ ফিটনেস সচেতন ব্যক্তি', '✨ ত্বকের যত্নে সচেতন'];

    $usageTips = [
        'চিনি ও অতিরিক্ত মিষ্টি জাতীয় খাবার পরিহার করুন',
        'তেল ও চর্বিযুক্ত খাবার এড়িয়ে চলুন',
        'প্রতিদিন হালকা ব্যায়াম করুন',
        'পর্যাপ্ত পানি পান করুন',
        'নিয়মিত ও পর্যাপ্ত ঘুম নিশ্চিত করুন',
    ];

    $faqs = [
        ['পণ্যটি অরিজিনাল কিনা কীভাবে যাচাই করব?', 'প্যাকেটের পেছনের QR কোড স্ক্যান করে অফিসিয়াল ওয়েবসাইটে যান, তারপর প্যাকেটের উপরের ৮ ডিজিট কোড দিয়ে “যাচাই করুন” চাপুন। ফলাফল আসল না নকল তা সেখানেই দেখাবে।'],
        ['৮ ডিজিটের কোড কি একাধিকবার ব্যবহার করা যায়?', 'না, প্রতিটি কোড একবারই যাচাই করা যায়। তাই পণ্য হাতে পেয়ে প্রথমবার নিজে যাচাই করুন এবং যাচাইয়ের আগে কোডটি অন্য কাউকে ব্যবহার করতে দেবেন না।'],
        ['কোড “আগে ব্যবহৃত” দেখালে কী করব?', 'সঙ্গে সঙ্গে নকল ধরে নেবেন না। প্যাকেটের সামনে-পেছনের ছবি ও কোডের স্ক্রিনশটসহ আমাদের হোয়াটসঅ্যাপে জানান, আমরা বিষয়টি দেখব।'],
        ['নকল পণ্য পেলে কী করব?', 'পণ্যটি ব্যবহার করবেন না। প্যাকেটের ছবি ও যাচাইয়ের ফলাফলের স্ক্রিনশটসহ আমাদের সাথে যোগাযোগ করুন।'],
        ['কোলাজেন মিক্স বিটরুট জুস কিভাবে খেতে হয়?', 'সকালে নাস্তা করার ৩০ মিনিট আগে ২০০ মি.লি কুসুম গরম পানিতে ১ চা চামচ পাউডার মিশিয়ে পান করুন।'],
        ['ফলাফল পেতে কতদিন ব্যবহার করতে হবে?', 'ফলাফল ব্যক্তিভেদে ভিন্ন হতে পারে। নিয়মিত ব্যবহারের পাশাপাশি সুষম খাবার, ব্যায়াম, পর্যাপ্ত ঘুম ও পানি পানের অভ্যাস থাকলে সাপ্লিমেন্টের সেরা সহায়তা পাওয়া যায়।'],
        ['এটি কি নারী ও পুরুষ উভয়েই ব্যবহার করতে পারবেন?', 'হ্যাঁ, এটি প্রাপ্তবয়স্ক নারী ও পুরুষ উভয়ের জন্য। শিশুদের জন্য নয়। কোনো শারীরিক সমস্যা থাকলে বা ওষুধ চললে ব্যবহারের আগে চিকিৎসকের পরামর্শ নিন।'],
        ['পণ্য হাতে পেয়ে টাকা দেওয়া যাবে? ডেলিভারি চার্জ কত?', 'হ্যাঁ, ক্যাশ অন ডেলিভারি — কোনো অগ্রিম পেমেন্ট নেই। ডেলিভারি চার্জ আপনার এলাকা অনুযায়ী অর্ডার ফর্মে দেখানো হয়।'],
    ];

    /* ── Checkout fields: required ones in the main grid, optional ones in the collapsible block ── */
    $field = function (string $name, string $label, string $type, string $ph, bool $required, bool $wide = false, string $attrs = '') {
        $mark = $required ? '<i class="req">*</i>' : '<span class="opt">(ঐচ্ছিক)</span>';
        $req  = $required ? ' required' : '';
        $control = $type === 'textarea'
            ? '<textarea id="f-' . $name . '" name="' . $name . '" rows="3" placeholder="' . e($ph) . '"' . $req . ' ' . $attrs . '></textarea>'
            : '<input id="f-' . $name . '" type="' . $type . '" name="' . $name . '" placeholder="' . e($ph) . '"' . $req . ' ' . $attrs . '>';

        return '<div class="field-group' . ($wide ? ' wide' : '') . '"><label class="field-label" for="f-' . $name . '">' . $label . ' ' . $mark . '</label>' . $control . '</div>';
    };

    $mainFields = '';
    $moreFields = '';
    $place = function (bool $required, string $html) use (&$mainFields, &$moreFields) {
        if ($required) {
            $mainFields .= $html;
        } else {
            $moreFields .= $html;
        }
    };
    $phoneInMain = $fieldPhoneVisible && $fieldPhoneRequired;

    $place(true, $field('name', 'আপনার নাম', 'text', 'যেমন: রহিম উদ্দিন', true, ! $phoneInMain, 'autocomplete="name"'));
    if ($fieldPhoneVisible)   $place($fieldPhoneRequired,   $field('phone', 'মোবাইল নম্বর', 'tel', '01XXXXXXXXX', $fieldPhoneRequired, false, 'inputmode="tel" autocomplete="tel" pattern="[0-9+ ]{10,15}"'));
    if ($fieldAddressVisible) $place($fieldAddressRequired, $field('address', 'বিস্তারিত ঠিকানা', 'textarea', 'বাড়ি নং, রোড, এলাকা...উপজেলা, জেলা', $fieldAddressRequired, true, 'autocomplete="street-address"'));
    if ($fieldCityVisible)    $place($fieldCityRequired,    $field('city', 'জেলা', 'text', 'যেমনঃ ঢাকা', $fieldCityRequired, false, 'autocomplete="address-level2"'));
    if ($fieldPostalVisible)  $place($fieldPostalRequired,  $field('thana', 'থানা', 'text', 'যেমনঃ ধানমন্ডি', $fieldPostalRequired));
    if ($fieldEmailVisible)   $place($fieldEmailRequired,   $field('email', 'ইমেইল', 'email', 'you@example.com', $fieldEmailRequired, true, 'autocomplete="email"'));
    if ($fieldNotesVisible)   $moreFields .= $field('notes', 'বিশেষ নির্দেশনা', 'textarea', 'কোনো বিশেষ নির্দেশনা থাকলে লিখুন...', false, true);
@endphp
<!DOCTYPE html>
<html lang="bn">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>কোলাজেন মিক্স বিটরুট জুস — QR কোডে যাচাইযোগ্য অরিজিনাল ওয়েলনেস সাপ্লিমেন্ট</title>
<meta name="description" content="বাজারে নকলের ভিড়ে আসল কোলাজেন মিক্স বিটরুট জুস চিনুন। QR কোড ও ৮ ডিজিট কোড দিয়ে নিজেই যাচাই করুন। ক্যাশ অন ডেলিভারি।">
<meta property="og:title" content="কোলাজেন মিক্স বিটরুট জুস — নিজেই যাচাই করুন, আসল কি না">
<meta property="og:description" content="QR কোড ও ইউনিক ৮ ডিজিট কোডে যাচাইযোগ্য কোলাজেন মিক্স বিটরুট জুস — মাত্র {{ $money($price) }}">
<meta property="og:type" content="product">
<meta property="og:url" content="{{ url()->current() }}">
<meta property="og:site_name" content="{{ $storeName }}">
@if($ogImage)
<meta property="og:image" content="{{ $ogImage }}">
<meta property="og:image:secure_url" content="{{ $ogImage }}">
<meta property="og:image:alt" content="{{ $product->name }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="কোলাজেন মিক্স বিটরুট জুস — নিজেই যাচাই করুন, আসল কি না">
<meta name="twitter:image" content="{{ $ogImage }}">
@endif
<meta name="robots" content="index, follow">
<link rel="icon" href="{{ $storeFavicon ?: '/favicon.ico' }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Bengali:wght@400;500;600;700;800&family=Noto+Serif+Bengali:wght@400;600;700&display=swap" rel="stylesheet">
<noscript><style>.reveal { opacity: 1 !important; transform: none !important; }</style></noscript>

<script>
!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?
n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;
n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;
t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,
document,'script','https://connect.facebook.net/en_US/fbevents.js');
fbq('init', '{{ \App\Models\Setting::get('facebook_pixel_id') }}');
fbq('track', 'PageView');
fbq('track', 'ViewContent', {
    content_ids: ['{{ $product->id }}'],
    content_type: 'product',
    value: {{ $price }},
    currency: 'BDT'
}, { eventID: '{{ $viewContentEventId }}' });
</script>

{{-- TikTok Pixel: does nothing until a Pixel ID is saved in Admin → Settings --}}
<x-tiktok-pixel />
<script>
if (typeof ttqTrack === 'function') {
    ttqTrack('ViewContent', { content_ids: ['{{ $product->id }}'], content_type: 'product', value: {{ $price }}, currency: 'BDT' }, '{{ $viewContentEventId }}');
}
</script>

<style>
:root {
  --p-50: {{ $c['50'] }}; --p-100: {{ $c['100'] }}; --p-500: {{ $c['500'] }};
  --p-600: {{ $c['600'] }}; --p-700: {{ $c['700'] }}; --p-800: {{ $c['800'] }};
  --gold: #c9a227; --gold-light: #fdf6e3;
  --good: #047857; --good-bg: #ecfdf5; --good-line: #a7f3d0;
  --bad: #b91c1c;  --bad-bg: #fef2f2;  --bad-line: #fecaca;
  --warn-bg: #fffbeb; --warn-line: #fde68a; --warn: #92400e;
  --ink: #1a1a1a; --muted: #666666; --line: #e5e7eb; --bg-alt: #f9f9fa;
  --radius: 6px; --radius-lg: 10px;
  --font-display: 'Noto Serif Bengali', serif;
  --font-body: 'Noto Sans Bengali', sans-serif;
  --section-pad: clamp(48px, 8vw, 88px);
  --ease: cubic-bezier(0.16, 1, 0.3, 1);
  --shadow-sm: 0 4px 6px -1px rgba(0,0,0,0.05);
  --shadow-md: 0 10px 30px rgba(0,0,0,0.08);
}
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
html { scroll-behavior: smooth; -webkit-text-size-adjust: 100%; }
body {
  background: #fff; color: var(--ink); font-family: var(--font-body);
  line-height: 1.7; overflow-x: hidden; -webkit-font-smoothing: antialiased;
}
img { max-width: 100%; display: block; }
a { color: inherit; text-decoration: none; }
button, input, select, textarea { font-family: inherit; }
:focus-visible { outline: 3px solid var(--p-600); outline-offset: 2px; }
section[id] { scroll-margin-top: 112px; }
.container { max-width: 1140px; margin: 0 auto; padding: 0 14px; }
@media (min-width: 640px) { .container { padding: 0 20px; } }
.container.narrow { max-width: 780px; }
.container.tight { max-width: 760px; }
.container.mid { max-width: 900px; }
.container.wide { max-width: 980px; }

/* ── Reveal ── */
.reveal { opacity: 0; transform: translateY(24px); transition: opacity .8s var(--ease), transform .8s var(--ease); }
.reveal.visible { opacity: 1; transform: translateY(0); }

/* ── Buttons ── */
.btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; font-weight: 800; padding: .95rem 1.6rem; border-radius: var(--radius); font-size: .95rem; border: 2px solid transparent; cursor: pointer; transition: all .25s var(--ease); text-align: center; line-height: 1.3; }
.btn-primary { background: var(--p-600); color: #fff; box-shadow: 0 6px 18px rgba(0,0,0,.12); }
.btn-primary:hover { background: var(--p-700); transform: translateY(-2px); }
.btn-ghost { background: #fff; color: var(--p-700); border-color: var(--p-100); }
.btn-ghost:hover { border-color: var(--p-600); }
.btn-verify { background: var(--good); color: #fff; }
.btn-verify:hover { background: #065f46; transform: translateY(-2px); }
.btn-row { display: flex; flex-wrap: wrap; gap: .7rem; justify-content: center; }

/* ── Topbar + Nav ── */
.topbar { background: var(--p-800); color: #fff; text-align: center; font-size: .78rem; font-weight: 600; padding: .55rem 1rem; }
.nav-wrapper { position: sticky; top: 0; z-index: 200; background: #fff; border-bottom: 1px solid var(--line); transition: all .3s var(--ease); }
.nav-wrapper.scrolled { box-shadow: var(--shadow-sm); }
.nav { max-width: 1140px; margin: 0 auto; padding: 10px 20px; display: flex; align-items: center; justify-content: space-between; gap: .75rem; }
.nav-logo { display: flex; align-items: center; gap: 10px; }
.nav-logo img { height: 30px; max-width: 130px; width: auto; object-fit: contain; }
.nav-logo-text { font-family: var(--font-display); font-weight: 700; font-size: 1.05rem; color: var(--p-700); }
.wa-btn { display: inline-flex; align-items: center; gap: .4rem; font-size: .8rem; font-weight: 700; color: #fff; background: #25D366; padding: .55rem .9rem; border-radius: var(--radius); flex-shrink: 0; }
.wa-btn svg { width: 14px; height: 14px; fill: #fff; flex-shrink: 0; }
@media (max-width: 480px) { .wa-btn span { display: none; } .wa-btn { padding: .6rem; } }
.subnav { max-width: 1140px; margin: 0 auto; padding: 0 20px 10px; display: flex; gap: .5rem; overflow-x: auto; scrollbar-width: none; }
.subnav::-webkit-scrollbar { display: none; }
.subnav a { flex-shrink: 0; font-size: .8rem; font-weight: 700; color: var(--p-800); background: var(--p-50); border: 1px solid var(--p-100); padding: .35rem .85rem; border-radius: 100px; white-space: nowrap; }
.subnav a.key { background: var(--good-bg); border-color: var(--good-line); color: var(--good); }

/* ── Hero ── */
.hero {
  padding: 48px 0 36px; text-align: center;
  background: radial-gradient(circle at 70% 15%, var(--p-50), transparent 45%),
              radial-gradient(circle at 10% 85%, #f0f4ff, transparent 40%);
  position: relative;
}
.hero-headline {
  font-family: var(--font-display); font-size: clamp(1.7rem, 5vw, 2.9rem);
  font-weight: 700; line-height: 1.25; color: var(--ink);
  max-width: 720px; margin: 0 auto 16px;
  opacity: 0; animation: fadeUp .9s .15s var(--ease) forwards;
}
.hero-sub {
  font-size: clamp(.92rem, 2vw, 1.05rem); color: var(--muted);
  max-width: 560px; margin: 0 auto 18px;
  opacity: 0; animation: fadeUp .9s .3s var(--ease) forwards;
}
.hero-badge { display: inline-flex; align-items: center; gap: .5rem; background: var(--good-bg); border: 1px solid var(--good-line); color: var(--good); font-weight: 700; font-size: .85rem; padding: .5rem 1rem; border-radius: 100px; margin-bottom: 24px; }
@keyframes fadeUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

/* ── Gallery carousel ── */
.gallery-carousel { position: relative; max-width: 720px; margin: 0 auto 24px; }
.gallery-track {
  display: flex; overflow-x: auto; scroll-snap-type: x mandatory;
  border-radius: var(--radius-lg); border: 1px solid var(--line); box-shadow: var(--shadow-md);
  scrollbar-width: none; -ms-overflow-style: none;
}
.gallery-track::-webkit-scrollbar { display: none; }
.gallery-slide { flex: 0 0 100%; scroll-snap-align: start; aspect-ratio: 4/3; background: var(--bg-alt); }
.gallery-slide img { width: 100%; height: 100%; object-fit: cover; }
.badge-discount { position: absolute; top: 14px; left: 14px; background: var(--p-600); color: #fff; font-size: .78rem; font-weight: 800; padding: .4rem .8rem; border-radius: 30px; box-shadow: var(--shadow-sm); z-index: 3; }
.gallery-nav {
  position: absolute; top: 50%; transform: translateY(-50%);
  width: 34px; height: 34px; border-radius: 50%; border: none; cursor: pointer;
  background: rgba(255,255,255,.92); color: var(--p-700); font-size: 1.3rem; font-weight: 800;
  display: flex; align-items: center; justify-content: center; box-shadow: var(--shadow-sm); z-index: 3;
}
.gallery-nav.prev { left: 10px; }
.gallery-nav.next { right: 10px; }
.gallery-nav:hover { background: #fff; }
.gallery-dots { display: flex; justify-content: center; gap: 6px; margin-top: 12px; }
.gallery-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--line); cursor: pointer; transition: all .2s; border: none; padding: 0; }
.gallery-dot.active { background: var(--p-600); width: 20px; border-radius: 4px; }

.price-badges { display: flex; align-items: center; justify-content: center; gap: 14px; flex-wrap: wrap; margin-bottom: 22px; }
.price-badge { display: flex; flex-direction: column; align-items: center; padding: 14px 26px; border-radius: var(--radius-lg); border: 1.5px solid var(--p-100); background: var(--p-50); }
.badge-label { font-size: .74rem; font-weight: 700; color: var(--muted); margin-bottom: 2px; }
.badge-amount { font-family: var(--font-display); font-size: 1.9rem; font-weight: 700; color: var(--p-600); line-height: 1; }
.badge-amount.old { font-size: 1.1rem; color: #9ca3af; text-decoration: line-through; font-family: var(--font-body); }

/* ── Trust bar ── */
.trust-bar { background: var(--p-600); }
.trust-bar-inner { max-width: 1140px; margin: 0 auto; padding: 18px 20px; display: grid; grid-template-columns: repeat(2,1fr); gap: 12px; }
.trust-bar-item { display: flex; align-items: center; gap: .6rem; color: #fff; font-size: .84rem; font-weight: 700; line-height: 1.35; }
.trust-bar-item span:first-child { font-size: 1.3rem; }
@media (min-width: 820px) { .trust-bar-inner { grid-template-columns: repeat(4,1fr); } }

/* ── Section commons ── */
.section { padding: var(--section-pad) 0; }
.section-alt { background: var(--bg-alt); }
.section-head { text-align: center; max-width: 660px; margin: 0 auto 36px; }
.section-label { display: inline-flex; align-items: center; gap: 10px; font-size: .82rem; font-weight: 700; color: var(--p-600); margin-bottom: 12px; }
.section-label::before { content: ''; width: 24px; height: 2px; background: var(--p-600); }
.section-head .section-label { justify-content: center; }
.section-title { font-family: var(--font-display); font-size: clamp(1.5rem, 3.5vw, 2.2rem); font-weight: 700; line-height: 1.3; margin-bottom: 10px; }
.section-sub { font-size: .95rem; color: var(--muted); }

/* ── Image slots ── */
.shot { position: relative; width: 100%; border-radius: 6px; overflow: hidden; background: var(--bg-alt); border: 1px solid var(--line); }
.shot img { width: 100%; height: 100%; }
.shot.fit-cover img { object-fit: cover; }
.shot.fit-contain { background: #fff; }
.shot.fit-contain img { object-fit: contain; }
.shot img.zoomable { cursor: zoom-in; }
.shot.portrait { max-width: min(100%, 340px); margin-inline: auto; }
.cmp-side .shot.portrait { max-width: none; }
.shot.ph { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: .3rem; padding: 14px; text-align: center; border: 2px dashed #f59e0b; background: #fffbeb; color: #78350f; font-size: .74rem; line-height: 1.45; }
.shot.ph b { font-size: .84rem; }
.shot.ph span:nth-of-type(2) { font-weight: 700; }

/* ── Original vs Fake pairs ── */
.cmp-block { margin-top: 36px; }
.cmp-block:first-of-type { margin-top: 0; }
.cmp-title { font-family: var(--font-display); font-size: 1.15rem; font-weight: 700; text-align: center; margin-bottom: 4px; }
.cmp-desc { text-align: center; font-size: .88rem; color: var(--muted); max-width: 520px; margin: 0 auto 14px; }
.cmp { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; max-width: 760px; margin: 0 auto; }
.cmp-side { display: flex; flex-direction: column; gap: 6px; border-radius: 8px; padding: 4px; }
.cmp-side.good { background: var(--good-bg); border: 1.5px solid var(--good-line); }
.cmp-side.bad  { background: var(--bad-bg);  border: 1.5px solid var(--bad-line); }
.cmp-tag { align-self: flex-start; font-size: .78rem; font-weight: 800; padding: .2rem .65rem; border-radius: 100px; background: #fff; }
.cmp-tag.good { color: var(--good); }
.cmp-tag.bad { color: var(--bad); }
.cmp-side figcaption { font-size: .78rem; font-weight: 600; line-height: 1.5; padding: 0 4px 4px; }
.cmp-side.good figcaption { color: var(--good); }
.cmp-side.bad figcaption { color: var(--bad); }
@media (min-width: 640px) { .cmp { gap: 18px; } .cmp-side { padding: 12px; } .cmp-side figcaption { font-size: .86rem; } }

/* ── Quick-check table ── */
.qc-wrap { max-width: 760px; margin: 36px auto 0; border: 1px solid var(--line); border-radius: var(--radius-lg); overflow: hidden; background: #fff; }
.qc { width: 100%; border-collapse: collapse; font-size: .84rem; }
.qc th, .qc td { padding: .8rem .85rem; text-align: left; vertical-align: top; border-bottom: 1px solid var(--line); }
.qc tr:last-child td { border-bottom: none; }
.qc thead th { font-weight: 800; font-size: .8rem; }
.qc thead th.good { background: var(--good-bg); color: var(--good); }
.qc thead th.bad { background: var(--bad-bg); color: var(--bad); }
.qc tbody th { font-weight: 700; color: #374151; width: 28%; background: var(--bg-alt); }
.qc td.good { color: var(--good); font-weight: 600; }
.qc td.bad { color: var(--bad); font-weight: 600; }

/* ── Notes ── */
.note { max-width: 760px; margin: 20px auto 0; display: flex; gap: .7rem; padding: 1rem 1.1rem; border-radius: 6px; background: var(--warn-bg); border: 1px solid var(--warn-line); color: var(--warn); font-size: .86rem; line-height: 1.7; }
.note .ico { font-size: 1.15rem; flex-shrink: 0; }
.note.info { background: var(--p-50); border-color: var(--p-100); color: var(--p-800); }

/* ── Verification steps ── */
.steps { max-width: 860px; margin: 0 auto; display: flex; flex-direction: column; gap: 22px; }
.step { position: relative; display: block; }
.step-num { position: relative; z-index: 2; width: 34px; height: 34px; margin: 0 0 -17px 14px; border-radius: 6px; background: var(--p-600); color: #fff; font-family: var(--font-display); font-weight: 700; font-size: 1rem; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 0 3px var(--bg-alt); }
.step:not(:last-child)::before { content: none; }
.steps { gap: 0; }
.step-arrow { height: 64px; margin: 6px 0 18px; display: flex; justify-content: center; list-style: none; }
.step-arrow svg { width: 120px; height: 100%; overflow: visible; }
.step-arrow.rtl svg { transform: scaleX(-1); }
.step-arrow .flow { fill: none; stroke: var(--p-600); stroke-width: 3.5; stroke-linecap: round; stroke-dasharray: 7 7; animation: arrowFlow .9s linear infinite; }
.step-arrow .head { fill: var(--p-600); stroke: var(--p-600); stroke-width: 2; stroke-linejoin: round; animation: arrowBob 1s ease-in-out infinite; }
@keyframes arrowFlow { to { stroke-dashoffset: -14; } }
@keyframes arrowBob { 0%, 100% { transform: translateY(0); } 50% { transform: translateY(4px); } }
.step-body { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 30px 8px 10px; min-width: 0; }
.step-title, .step-text { padding-inline: 6px; }
@media (min-width: 640px) { .steps .step-body { padding: 32px 22px 22px; } }
.step-title { font-family: var(--font-display); font-size: 1.05rem; font-weight: 700; margin-bottom: 6px; }
.step-text { font-size: .9rem; color: #4b5563; margin-bottom: 14px; }
.step-media { display: grid; grid-template-columns: 1fr; gap: 12px; align-items: start; }
.step-media.one { max-width: 560px; margin-inline: auto; }
@media (min-width: 640px) { .step-media.two { grid-template-columns: 1fr 1fr; } }
.result-pills { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 12px; }
.result-pill { padding: .65rem .8rem; border-radius: 6px; font-size: .8rem; font-weight: 700; text-align: center; line-height: 1.45; }
.result-pill.good { background: var(--good-bg); color: var(--good); border: 1px solid var(--good-line); }
.result-pill.bad { background: var(--bad-bg); color: var(--bad); border: 1px solid var(--bad-line); }

/* ── One-time code card ── */
.onetime { max-width: 860px; margin: 30px auto 0; background: var(--warn-bg); border: 1.5px solid var(--warn-line); border-radius: var(--radius-lg); padding: 22px; }
.onetime h3 { font-family: var(--font-display); font-size: 1.05rem; color: var(--warn); margin-bottom: 6px; }
.onetime > p { font-size: .88rem; color: #78350f; margin-bottom: 12px; }
.onetime ul { list-style: none; display: grid; gap: .5rem; }
.onetime li { display: flex; gap: .55rem; font-size: .86rem; color: #78350f; }
.onetime li::before { content: '•'; font-weight: 800; flex-shrink: 0; }
.onetime .btn { margin-top: 16px; }
.verify-cta { margin-top: 30px; text-align: center; }
.verify-cta p { font-size: .84rem; color: var(--muted); margin-top: .7rem; }

/* ── Verify-before-use banner ── */
.final-cta { background: linear-gradient(135deg, #1a1a1a 0%, {{ $c['800'] }} 100%); border-radius: var(--radius-lg); padding: 40px 24px; text-align: center; display: flex; flex-direction: column; align-items: center; gap: 14px; }
.final-cta h2 { font-family: var(--font-display); color: #fff; font-size: clamp(1.3rem, 3.2vw, 1.8rem); line-height: 1.35; }
.final-cta p { color: rgba(255,255,255,.7); font-size: .92rem; max-width: 480px; }
.final-cta .btn-ghost { background: transparent; color: #fff; border-color: rgba(255,255,255,.35); }
.final-cta .btn-ghost:hover { border-color: #fff; }

/* ── Benefits ── */
.benefits-grid { display: grid; grid-template-columns: 1fr; gap: 18px; }
.benefit-card { padding: 26px 22px; background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); transition: all .3s var(--ease); }
.benefit-card:hover { transform: translateY(-4px); box-shadow: var(--shadow-md); border-color: var(--p-100); }
.benefit-icon { font-size: 1.9rem; margin-bottom: 12px; }
.benefit-title { font-weight: 700; font-size: 1rem; margin-bottom: 6px; }
.benefit-desc { font-size: .88rem; color: var(--muted); line-height: 1.65; }
.disclaimer { text-align: center; font-size: .78rem; color: #9ca3af; margin-top: 18px; }
@media (min-width: 640px) { .benefits-grid { grid-template-columns: repeat(2,1fr); } }
@media (min-width: 980px) { .benefits-grid { grid-template-columns: repeat(4,1fr); } }

/* ── Showcase banner ── */
.showcase-banner { background: linear-gradient(135deg, #1a1a1a 0%, {{ $c['800'] }} 60%, #1a1a1a 100%); position: relative; overflow: hidden; }
.showcase-inner { max-width: 1140px; margin: 0 auto; padding: 48px 14px; display: grid; grid-template-columns: 1fr; gap: 40px; align-items: center; position: relative; z-index: 1; }
.showcase-eyebrow { display: inline-flex; align-items: center; gap: 8px; font-size: .76rem; font-weight: 700; color: #fff; margin-bottom: 16px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2); padding: 5px 14px; border-radius: 20px; }
.showcase-heading { font-family: var(--font-display); font-size: clamp(1.5rem, 3.5vw, 2.2rem); font-weight: 700; line-height: 1.3; margin-bottom: 14px; color: #fff; }
.showcase-heading span { color: var(--p-500); }
.showcase-desc { font-size: .92rem; color: rgba(255,255,255,.65); line-height: 1.75; margin-bottom: 22px; }
.showcase-list { display: flex; flex-direction: column; gap: 12px; }
.showcase-item { display: flex; align-items: flex-start; gap: 12px; }
.showcase-item-icon { width: 36px; height: 36px; flex-shrink: 0; background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.2); border-radius: 6px; display: flex; align-items: center; justify-content: center; font-size: 1rem; color: #fff; }
.showcase-item-text strong { display: block; color: #fff; font-size: .88rem; margin-bottom: 1px; }
.showcase-item-text span { color: rgba(255,255,255,.55); font-size: .8rem; }
.showcase-visual { display: flex; justify-content: center; }
.showcase-card { width: 100%; max-width: 440px; border-radius: var(--radius-lg); overflow: hidden; box-shadow: 0 24px 60px rgba(0,0,0,.4); background: #fff; transform: rotate(-2deg); transition: transform .4s var(--ease); }
.showcase-card:hover { transform: rotate(0deg) scale(1.02); }
.showcase-card img { width: 100%; height: auto; aspect-ratio: 1/1; object-fit: cover; object-position: center top; }
@media (min-width: 900px) {
  .showcase-inner.has-img { grid-template-columns: 1fr 1fr; gap: 56px; }
  .showcase-card { max-width: 520px; }
}

/* ── Ingredients ── */
.ingredients-box { max-width: 640px; margin: 0 auto; }

/* ── Video (loads only on click) ── */
.video-wrap { position: relative; border-radius: var(--radius-lg); overflow: hidden; box-shadow: var(--shadow-md); aspect-ratio: 16/9; background: linear-gradient(135deg, #1a1a1a, {{ $c['800'] }}); }
.video-wrap > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; z-index: 0; }
.video-wrap::before { content: ''; position: absolute; inset: 0; background: rgba(0,0,0,.28); z-index: 1; }
.video-wrap iframe { position: absolute; inset: 0; width: 100%; height: 100%; border: 0; z-index: 3; }
.video-play { position: absolute; z-index: 2; inset: 0; margin: auto; width: 76px; height: 76px; border-radius: 50%; border: 0; background: var(--p-600); color: #fff; cursor: pointer; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 0 10px rgba(255,255,255,.28); transition: transform .2s var(--ease); }
.video-play:hover { transform: scale(1.06); }
.video-play svg { width: 30px; height: 30px; margin-left: 4px; }

/* ── Who can use ── */
.why-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .7rem; }
.why-item { border: 1px solid var(--line); border-radius: 6px; padding: .95rem; text-align: center; background: #fff; font-size: .84rem; font-weight: 700; color: var(--p-800); }
@media (min-width: 768px) { .why-grid { grid-template-columns: repeat(4,1fr); } }

/* ── Usage ── */
.usage-grid { display: grid; grid-template-columns: 1fr; gap: 24px; align-items: center; }
.usage-img { border-radius: var(--radius-lg); overflow: hidden; aspect-ratio: 5/4; border: 1px solid var(--line); box-shadow: var(--shadow-md); background: var(--bg-alt); }
.usage-img img { width: 100%; height: 100%; object-fit: cover; }
.usage-card { border: 1px solid var(--p-100); background: var(--p-50); border-radius: var(--radius-lg); padding: 1.6rem; }
.usage-card h3 { font-family: var(--font-display); font-size: 1.05rem; font-weight: 700; margin: 0 0 .8rem; color: var(--p-800); }
.usage-card p { font-size: .92rem; color: #374151; margin: 0 0 .8rem; line-height: 1.75; }
.usage-card h3.second { margin-top: 1.3rem; }
.usage-list { list-style: none; padding: 0; margin: 0; display: grid; gap: .55rem; }
.usage-list li { display: flex; gap: .55rem; font-size: .88rem; color: #374151; }
.usage-list li::before { content: '✓'; color: var(--p-600); font-weight: 800; flex-shrink: 0; }
@media (min-width: 860px) { .usage-grid.has-img { grid-template-columns: 1fr 1fr; gap: 40px; } }

/* ── FAQ ── */
.faq-list { display: flex; flex-direction: column; gap: 10px; max-width: 800px; margin: 0 auto; }
.faq-item { border: 1px solid var(--line); border-radius: var(--radius-lg); background: #fff; overflow: hidden; transition: box-shadow .3s var(--ease); }
.faq-item[open] { box-shadow: var(--shadow-md); border-color: var(--p-100); }
.faq-question { list-style: none; cursor: pointer; padding: 18px 22px; display: flex; align-items: center; justify-content: space-between; gap: 14px; font-size: .92rem; font-weight: 600; color: var(--ink); }
.faq-question::-webkit-details-marker { display: none; }
.faq-icon { width: 26px; height: 26px; background: var(--bg-alt); border-radius: 50%; display: flex; align-items: center; justify-content: center; flex-shrink: 0; transition: all .3s var(--ease); color: var(--p-600); font-size: 1.05rem; font-weight: 700; }
.faq-item[open] .faq-icon { background: var(--p-600); color: #fff; transform: rotate(45deg); }
.faq-answer-inner { padding: 0 22px 18px; font-size: .88rem; color: var(--muted); line-height: 1.75; }

/* ── Offer strip ── */
.offer-strip { max-width: 560px; margin: 0 auto 28px; display: flex; align-items: center; justify-content: center; flex-wrap: wrap; gap: .5rem 1.2rem; padding: 1rem 1.3rem; border: 1.5px solid var(--p-100); background: var(--p-50); border-radius: var(--radius-lg); text-align: center; }
.offer-strip .name { width: 100%; font-weight: 700; font-size: .92rem; }
.offer-strip .now { font-family: var(--font-display); font-size: 1.7rem; font-weight: 700; color: var(--p-600); line-height: 1; }
.offer-strip .was { color: #9ca3af; text-decoration: line-through; font-size: 1rem; }
.offer-strip .save { background: var(--p-600); color: #fff; font-size: .78rem; font-weight: 800; padding: .3rem .75rem; border-radius: 100px; }

/* ── Order form ── */
.order-container { background: #fff; border: 1px solid var(--line); border-radius: var(--radius-lg); padding: 24px 16px; box-shadow: var(--shadow-md); }
.order-grid { display: grid; grid-template-columns: 1fr; gap: 20px; }
.order-col { background: var(--bg-alt); border: 1px solid var(--line); border-radius: 6px; padding: 20px; }
.order-col h3 { font-family: var(--font-display); font-size: .95rem; font-weight: 700; color: var(--p-700); margin: 0 0 1rem; padding-bottom: .65rem; border-bottom: 1px solid var(--line); }
form#orderForm { display: flex; flex-direction: column; gap: 0; }
.fields { display: grid; gap: 16px; grid-template-columns: 1fr; }
@media (min-width: 560px) { .fields { grid-template-columns: 1fr 1fr; } }
.field-group.wide { grid-column: 1 / -1; }
label.field-label, .field-label { font-size: .82rem; font-weight: 700; color: #374151; display: block; margin-bottom: .4rem; }
.req { color: var(--p-600); font-style: normal; margin-left: .1rem; }
.opt { font-weight: 400; color: #9ca3af; font-style: normal; font-size: .78rem; margin-left: .2rem; }
input, textarea, select {
  padding: .82rem 1rem; border: 1.5px solid var(--line); border-radius: var(--radius);
  font-size: .95rem; width: 100%; font-family: inherit; background: #fff;
}
input:focus, textarea:focus, select:focus { outline: none; border-color: var(--p-500); box-shadow: 0 0 0 3px var(--p-50); }
textarea { resize: vertical; min-height: 68px; }
.phone-note { font-size: .78rem; color: #B45309; font-weight: 600; margin-top: .6rem; }

.zone-box { margin-top: 18px; }
.zone-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .5rem; margin-top: .4rem; }
.zone-pill { position: relative; display: block; cursor: pointer; }
.zone-pill input { position: absolute; inset: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; margin: 0; padding: 0; border: 0; }
.zone-b { display: block; border: 1.5px solid var(--line); border-radius: 6px; padding: .65rem .75rem; font-size: .8rem; background: #fff; transition: all .2s; }
.zone-pill input:checked + .zone-b { border-color: var(--p-600); background: var(--p-50); }
.zone-pill input:focus-visible + .zone-b { outline: 3px solid var(--p-600); outline-offset: 2px; }
.zone-b .zn { display: block; font-weight: 700; color: #374151; }
.zone-b .zc { display: block; font-size: .72rem; color: var(--muted); margin-top: .1rem; }
.zone-b .zc.free { color: var(--p-600); font-weight: 700; }

.more { margin-top: 18px; }
.more summary { cursor: pointer; font-weight: 700; font-size: .88rem; color: var(--p-700); margin-bottom: 14px; }

.qty-box { display: flex; align-items: center; justify-content: space-between; background: #fff; border: 1.5px solid var(--line); border-radius: var(--radius); padding: .65rem .9rem; }
.qty-box > span { font-weight: 700; font-size: .9rem; color: #374151; }
.qty-controls { display: flex; align-items: center; gap: .8rem; }
.qty-controls button { width: 32px; height: 32px; border-radius: 6px; border: none; background: var(--p-600); color: #fff; font-size: 1.1rem; font-weight: 800; cursor: pointer; line-height: 1; }
.qty-controls input { width: 44px; text-align: center; padding: .4rem; border: none; background: transparent; font-weight: 700; margin: 0; }

.total-lines { display: flex; flex-direction: column; gap: .45rem; font-size: .88rem; margin-top: 1rem; }
.total-lines .row2 { display: flex; justify-content: space-between; color: var(--muted); }
.total-lines .row2.grand { border-top: 1px dashed var(--p-100); margin-top: .3rem; padding-top: .65rem; font-weight: 800; color: var(--p-800); font-size: 1.05rem; }
.total-lines .amount { color: var(--p-700); font-weight: 800; }

button[type=submit] { width: 100%; padding: 1.05rem; background: var(--p-600); color: #fff; border: none; border-radius: var(--radius); font-weight: 800; font-size: 1rem; cursor: pointer; margin-top: 1rem; transition: all .3s var(--ease); }
button[type=submit]:hover { background: var(--p-700); }
button[type=submit]:disabled { opacity: .6; cursor: wait; }
.cod-note { text-align: center; font-size: .8rem; color: var(--muted); margin-top: .6rem; }
.error { color: #dc2626; font-size: .85rem; font-weight: 600; margin-top: .6rem; }
.conflict { background: var(--p-50); border: 1px solid var(--p-100); border-radius: 6px; padding: .85rem; margin-top: .4rem; color: #374151; font-weight: 400; }
.conflict p { font-size: .85rem; margin-bottom: .6rem; }
.conflict div { display: flex; gap: .5rem; flex-wrap: wrap; }
.conflict button { flex: 1; min-width: 140px; background: var(--p-600); color: #fff; border: 1.5px solid var(--p-600); border-radius: 8px; padding: .6rem .8rem; font-weight: 700; font-size: .8rem; cursor: pointer; }
.conflict button.alt { background: #fff; color: #374151; border-color: var(--line); }

.trust-strip { display: flex; justify-content: space-around; flex-wrap: wrap; gap: .5rem 1rem; margin-top: 1.4rem; padding: 1.1rem; background: var(--bg-alt); border: 1px solid var(--line); border-radius: 6px; }
.trust-strip .item { text-align: center; font-size: .78rem; font-weight: 700; color: var(--p-800); }
.trust-strip .emoji { font-size: 1.35rem; display: block; }

@media (min-width: 900px) {
  .order-container { padding: 40px; }
  .order-grid { grid-template-columns: 1.1fr .9fr; }
  .zone-grid { grid-template-columns: repeat(3,1fr); }
}

/* ── Footer ── */
.foot { background: #1a1a1a; color: #aaa; padding: 40px 20px 26px; }
.foot-inner { max-width: 1140px; margin: 0 auto; }
.foot-brand { font-family: var(--font-display); color: #fff; font-size: 1.15rem; font-weight: 700; margin-bottom: 8px; }
.foot-links { display: flex; flex-wrap: wrap; gap: 16px; font-size: .82rem; margin: 14px 0; }
.foot-links a:hover { color: #fff; }
.foot-bottom { border-top: 1px solid rgba(255,255,255,.1); margin-top: 20px; padding-top: 16px; font-size: .76rem; color: #8a8a8a; display: flex; justify-content: space-between; flex-wrap: wrap; gap: 8px; }

/* ── Lightbox (click-to-zoom) ── */
.lightbox { position: fixed; inset: 0; z-index: 500; background: rgba(0,0,0,.88); display: none; align-items: center; justify-content: center; padding: 16px; }
.lightbox.on { display: flex; }
.lightbox img { max-width: 96vw; max-height: 90vh; width: auto; height: auto; object-fit: contain; border-radius: 8px; background: #fff; }
.lb-close { position: absolute; top: 12px; right: 12px; width: 44px; height: 44px; border-radius: 50%; border: none; background: #fff; color: #111; font-size: 1.6rem; line-height: 1; cursor: pointer; }

/* ── Preview-mode panel (only with ?slots=1 or local env) ── */
.slot-panel { background: #fffbeb; border-bottom: 2px solid #f59e0b; padding: 10px 20px; font-size: .8rem; color: #78350f; }
.slot-panel summary { cursor: pointer; font-weight: 800; }
.slot-panel table { width: 100%; max-width: 1140px; margin: 10px auto 0; border-collapse: collapse; }
.slot-panel th, .slot-panel td { text-align: left; padding: 4px 8px; border-bottom: 1px solid #fde68a; vertical-align: top; }
.slot-panel code { font-size: .76rem; }

/* ── Sticky order pill — floating, centered, rounded ── */
.sticky-cta-bar {
  position: fixed; left: 50%; bottom: 18px; transform: translateX(-50%) translateY(20px);
  z-index: 300; width: max-content; max-width: calc(100% - 32px);
  background: rgba(255,255,255,.97); backdrop-filter: blur(14px);
  border: 1px solid var(--line); border-radius: 100px;
  box-shadow: 0 10px 30px rgba(0,0,0,.14);
  padding: .5rem .5rem .5rem 1.1rem;
  display: flex; align-items: center; gap: .85rem;
  opacity: 0; visibility: hidden; pointer-events: none;
  transition: opacity .25s var(--ease), transform .25s var(--ease), visibility .25s;
}
.sticky-cta-bar.on { opacity: 1; visibility: visible; pointer-events: auto; transform: translateX(-50%) translateY(0); }
.sticky-cta-bar .info { flex: 0 1 auto; min-width: 0; }
.sticky-cta-bar .info .p { font-weight: 800; color: var(--p-600); font-size: .98rem; line-height: 1.1; white-space: nowrap; }
.sticky-cta-bar .info .l { font-size: .66rem; color: #6b7280; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; max-width: 140px; }
.sticky-cta-bar button {
  flex-shrink: 0; background: var(--p-600); color: #fff; border: none;
  border-radius: 100px; padding: .75rem 1.4rem; font-weight: 800; font-size: .88rem;
  white-space: nowrap; cursor: pointer; transition: background .2s, transform .2s;
}
.sticky-cta-bar button:hover { background: var(--p-700); transform: translateY(-1px); }
@media (max-width: 380px) {
  .sticky-cta-bar { padding: .45rem .45rem .45rem .9rem; gap: .6rem; }
  .sticky-cta-bar .info .l { max-width: 90px; }
  .sticky-cta-bar button { padding: .7rem 1.1rem; font-size: .82rem; }
}

/* ── WhatsApp floating button ── */
.wa-float {
  position: fixed; bottom: 90px; right: 16px; z-index: 290;
  display: flex; align-items: center; gap: 8px;
  background: #25d366; color: #fff; padding: 11px 16px; border-radius: 50px;
  box-shadow: 0 6px 20px rgba(37,211,102,.4); font-weight: 700; font-size: .84rem;
  transition: all .3s var(--ease); animation: wa-bounce 3s ease-in-out infinite;
}
.wa-float svg { width: 20px; height: 20px; fill: #fff; flex-shrink: 0; }
.wa-float:hover { transform: scale(1.05) translateY(-2px); }
@keyframes wa-bounce { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-4px); } }
@media (max-width: 480px) { .wa-float-text { display: none; } .wa-float { bottom: 84px; padding: 11px; } }

@media (min-width: 900px) {
  .sticky-cta-bar { padding: .8rem 1.5rem; }
}

@media (prefers-reduced-motion: reduce) {
  html { scroll-behavior: auto; }
  .reveal { opacity: 1; transform: none; transition: none; }
  .hero-headline, .hero-sub { opacity: 1; animation: none; }
  .wa-float { animation: none; }
  .step-arrow .flow, .step-arrow .head { animation: none; }
  .sticky-cta-bar, .showcase-card, .benefit-card { transition: none; }
}
</style>
</head>
<body>

<svg width="0" height="0" style="position:absolute" aria-hidden="true" focusable="false">
  <symbol id="wa-icon" viewBox="0 0 24 24">
    <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
  </symbol>
  <symbol id="i-play" viewBox="0 0 24 24"><path d="M6 3.5v17l14-8.5z" fill="currentColor"/></symbol>
  <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></symbol>
</svg>

<div class="topbar">🔍 QR কোডে যাচাইযোগ্য &nbsp;•&nbsp; 💵 ক্যাশ অন ডেলিভারি &nbsp;•&nbsp; 🚚 সারাদেশে হোম ডেলিভারি</div>

@if($preview)
<details class="slot-panel">
  <summary>🛠 ইমেজ স্লট চেকলিস্ট (শুধু প্রিভিউ মোডে দেখা যায়) — ফোল্ডার: public/{{ $assetDir }}/</summary>
  <table>
    <thead><tr><th>অবস্থা</th><th>ফাইলের নাম (jpg / png / webp)</th><th>সাইজ (px)</th><th>কী ছবি</th></tr></thead>
    <tbody>
    @foreach($S as $slotName => $meta)
      <tr>
        <td>{{ $has($slotName) ? '✅' : '⬜' }}</td>
        <td><code>{{ $slotName }}</code></td>
        <td>{{ $meta[0] }} × {{ $meta[1] }}</td>
        <td>{{ $meta[2] }}</td>
      </tr>
    @endforeach
    </tbody>
  </table>
</details>
@endif

<div class="nav-wrapper" id="navbar">
  <nav class="nav">
    <a href="/" class="nav-logo">
      @if($storeLogo)
        <img src="{{ $storeLogo }}" alt="{{ $storeName }}">
      @else
        <span class="nav-logo-text">{{ $storeName }}</span>
      @endif
    </a>
    @if($whatsappDigits)
    <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="wa-btn" aria-label="WhatsApp: {{ $whatsappDisplay }}">
      <svg aria-hidden="true"><use href="#wa-icon"/></svg>
      <span>হোয়াটসঅ্যাপে কথা বলুন</span>
    </a>
    @endif
  </nav>
  <div class="subnav" role="navigation" aria-label="পেজের অংশ">
    <a href="#fake-vs-original" class="key">আসল-নকল চিনুন</a>
    <a href="#verify" class="key">যাচাই করার নিয়ম</a>
    <a href="#powder">পানিতে মেশানো</a>
    <a href="#usage">ব্যবহার বিধি</a>
    <a href="#faq">জিজ্ঞাসা</a>
    <a href="#order">অর্ডার</a>
  </div>
</div>

{{-- ══ 1. HERO ══ --}}
<section class="hero">
  <div class="container">
    <h1 class="hero-headline">ভেতর থেকে সুন্দর, ভেতর থেকে হালকা — কোলাজেন মিক্স বিটরুট জুস</h1>
    <p class="hero-sub">কোলাজেন ও বিটরুটের পুষ্টি এক গ্লাসে, প্রতিদিনের ওয়েলনেস রুটিনের জন্য। বাজারে নকল পণ্যের ভিড় — তাই পণ্য হাতে পেয়ে নিজেই যাচাই করে নিন আসল কি না।</p>
    <div class="hero-badge">✅ QR কোড ও ৮ ডিজিট কোডে নিজেই যাচাই করুন</div>

    <div class="gallery-carousel" id="galleryCarousel">
      <div class="gallery-track" id="galleryTrack" tabindex="0" aria-label="{{ $product->name }} — ছবি">
        @forelse($heroSlides as $i => $src)
          <div class="gallery-slide"><img src="{{ $src }}" alt="{{ $product->name }}" width="1600" height="1200" @if($i === 0) fetchpriority="high" @else loading="lazy" @endif decoding="async"></div>
        @empty
          <div class="gallery-slide"></div>
        @endforelse
      </div>
      @if($off > 0)
        <span class="badge-discount">{{ $bn($off) }}% ছাড়</span>
      @endif
      @if(count($heroSlides) > 1)
        <button type="button" class="gallery-nav prev" data-gallery="-1" aria-label="আগের ছবি">‹</button>
        <button type="button" class="gallery-nav next" data-gallery="1" aria-label="পরের ছবি">›</button>
        <div class="gallery-dots" id="galleryDots">
          @foreach($heroSlides as $i => $src)
            <button type="button" class="gallery-dot {{ $i === 0 ? 'active' : '' }}" data-dot="{{ $i }}" aria-label="ছবি {{ $bn($i + 1) }}"></button>
          @endforeach
        </div>
      @endif
    </div>

    <div class="price-badges">
      <div class="price-badge">
        <div class="badge-label">এখনকার দাম</div>
        <div class="badge-amount">{{ $money($price) }}</div>
      </div>
      @if($original && $original > $price)
      <div class="price-badge">
        <div class="badge-label">আগের দাম</div>
        <div class="badge-amount old">{{ $money($original) }}</div>
      </div>
      @endif
    </div>

    <div class="btn-row">
      <button type="button" class="btn btn-primary" data-order>
        এখনই অর্ডার করুন
        <svg width="16" height="16" aria-hidden="true"><use href="#i-arrow"/></svg>
      </button>
      <a href="#fake-vs-original" class="btn btn-ghost">আসল-নকল চেনার উপায় দেখুন</a>
    </div>
  </div>
</section>

{{-- ══ TRUST BAR ══ --}}
<div class="trust-bar">
  <div class="trust-bar-inner">
    @foreach($trustBar as [$ico, $txt])
      <div class="trust-bar-item"><span aria-hidden="true">{{ $ico }}</span><span>{{ $txt }}</span></div>
    @endforeach
  </div>
</div>

{{-- ══ 2. FAKE vs ORIGINAL — PACKAGING (main step) ══ --}}
<section class="section" id="fake-vs-original">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label">আসল-নকল চিনুন</div>
      <h2 class="section-title">বাজারে অনেক নকল পণ্য! আপনার হাতের পণ্যটি আসল তো?</h2>
      <p class="section-sub">শুধু আমাদের কথায় বিশ্বাস নয় — আসল ও নকল প্যাকেট পাশাপাশি দেখে নিন, তারপর নিজেই যাচাই করুন।</p>
    </div>

    {!! $cmpFinish !!}
    {!! $cmpFront !!}
    {!! $cmpBack !!}

    <div class="qc-wrap reveal">
      <table class="qc">
        <thead>
          <tr><th></th><th class="good">✅ আসল</th><th class="bad">❌ নকল</th></tr>
        </thead>
        <tbody>
          @foreach($quickCheck as [$what, $ok, $bad])
            <tr><th scope="row">{{ $what }}</th><td class="good">{{ $ok }}</td><td class="bad">{{ $bad }}</td></tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div class="note reveal">
      <span class="ico" aria-hidden="true">⚠️</span>
      <div>ফিনিশিং ও রং দেখে বোঝা কেবল প্রাথমিক ধারণা। <strong>চূড়ান্ত নিশ্চয়তা পেতে নিচের QR কোড ও ৮ ডিজিট কোডে যাচাই করুন।</strong></div>
    </div>
  </div>
</section>

{{-- ══ 3. SELF-VERIFICATION: QR + 8-DIGIT CODE ══ --}}
<section class="section section-alt" id="verify">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label">নিজেই যাচাই করুন</div>
      <h2 class="section-title">মাত্র ৩ ধাপে নিশ্চিত হোন — আপনার পণ্য অরিজিনাল</h2>
      <p class="section-sub">যাচাই হয় প্রস্তুতকারকের অফিসিয়াল ওয়েবসাইটে — আমাদের সাইটে নয়। তাই ফলাফল আপনি নিজের চোখেই দেখতে পাবেন।</p>
    </div>

    <ol class="steps" style="list-style:none">
      @foreach($steps as [$num, $title, $text, $slots])
        @php
            $stepShots = collect($slots)->map(fn ($k) => $shot($k))->filter(fn ($h) => $h !== '')->values();
        @endphp
        <li class="step reveal">
          <div class="step-num" aria-hidden="true">{{ $num }}</div>
          <div class="step-body">
            <h3 class="step-title">{{ $title }}</h3>
            <p class="step-text">{{ $text }}</p>
            @if($stepShots->isNotEmpty())
              <div class="step-media {{ $stepShots->count() > 1 ? 'two' : 'one' }}">
                @foreach($stepShots as $html){!! $html !!}@endforeach
              </div>
            @endif
            @if($loop->last)
              <div class="result-pills">
                <div class="result-pill good">✅ আসল হলে: “আপনার প্রোডাক্টটি অরিজিনাল”</div>
                <div class="result-pill bad">❌ নকল হলে: “নকল পণ্য” বার্তা</div>
              </div>
            @endif
          </div>
        </li>
        @unless($loop->last)
          <li class="step-arrow reveal {{ $loop->odd ? 'ltr' : 'rtl' }}" aria-hidden="true">
            <svg viewBox="0 0 120 64" focusable="false">
              <path class="flow" d="M40 2 C40 32, 80 24, 80 48"/>
              <path class="head" d="M71 49 L80 61 L89 49 Z"/>
            </svg>
          </li>
        @endunless
      @endforeach
    </ol>

    <div class="onetime reveal">
      <h3>🔐 কোডটি একবারই ব্যবহার করা যায়</h3>
      <p>প্রতিটি পণ্যের জন্য আলাদা ওয়ান-টাইম ভেরিফিকেশন কোড দেওয়া থাকে। আগে যাচাই করা কোড আবার ব্যবহার করা সম্ভব নয়।</p>
      <ul>
        @foreach($oneTimeRules as $rule)
          <li>{{ $rule }}</li>
        @endforeach
      </ul>
      @if($whatsappDigits)
        <a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="btn btn-primary wa-help">💬 সমস্যা হলে হোয়াটসঅ্যাপে জানান</a>
      @endif
    </div>

    <div class="verify-cta reveal">
      @if($verifyUrl !== '')
        <a href="{{ $verifyUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-verify" data-verify>🔍 অফিসিয়াল ওয়েবসাইটে যাচাই করুন</a>
        <p>নতুন ট্যাবে প্রস্তুতকারকের অফিসিয়াল ভেরিফিকেশন পেজ খুলবে।</p>
      @else
        <p>পণ্য হাতে পেয়ে প্যাকেটের পেছনের QR কোড স্ক্যান করলেই অফিসিয়াল ভেরিফিকেশন পেজ খুলবে।</p>
      @endif
    </div>
  </div>
</section>

{{-- ══ 4. POWDER IN WATER ══ --}}
@if($hasPowderCmp)
<section class="section" id="powder">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label">পানিতে মিশিয়ে দেখুন</div>
      <h2 class="section-title">পাউডারের রং ও মিশ্রণেও থাকে পার্থক্য</h2>
      <p class="section-sub">আসল কোলাজেন পানিতে মিশলে সাধারণত ঘন, গাঢ় স্বাভাবিক রং ধারণ করে। নকলটি সাধারণত হলদে বা ইটের গুঁড়ার মতো রং দেখায়।</p>
    </div>

    {!! $cmpMix !!}
    {!! $cmpPowder !!}

    <div class="note reveal">
      <span class="ico" aria-hidden="true">ℹ️</span>
      <div>এটি আমাদের পর্যবেক্ষণে পাওয়া সাধারণ পার্থক্য — পানির পরিমাণ ও আলোর ওপর রং কিছুটা বদলাতে পারে। রং একা চূড়ান্ত প্রমাণ নয়; <strong>QR ও ৮ ডিজিট কোড যাচাই-ই আসল পদ্ধতি।</strong></div>
    </div>
  </div>
</section>
@endif

{{-- ══ 5. VERIFY-BEFORE-USE BANNER ══ --}}
<section class="section" style="padding-top:0">
  <div class="container tight">
    <div class="final-cta reveal">
      <h2>আপনার নিশ্চয়তা, আপনার নিজের হাতে</h2>
      <p>অরিজিনাল পণ্য কিনুন। নিজে যাচাই করুন। তারপর নিশ্চিন্তে ব্যবহার করুন।</p>
      <div class="btn-row">
        <button type="button" class="btn btn-primary" data-order>অর্ডার করুন</button>
        <a href="#verify" class="btn btn-ghost">যাচাইয়ের নিয়ম দেখুন</a>
      </div>
    </div>
  </div>
</section>

{{-- ══ 6. PRODUCT INTRODUCTION (SHOWCASE) ══ --}}
<section class="showcase-banner">
  <div class="showcase-inner {{ $showcaseImg !== '' ? 'has-img' : '' }}">
    <div class="reveal">
      <div class="showcase-eyebrow">পণ্যটি কী?</div>
      <h2 class="showcase-heading">কোলাজেন + বিটরুট — <span>একসাথে প্রতিদিনের ওয়েলনেস রুটিনে</span></h2>
      <p class="showcase-desc">প্রতিটি প্যাকেটে রয়েছে কোলাজেন ও বিটরুট নির্যাসের মিশ্রণ, যা পানিতে মিশিয়ে সহজে পান করা যায় এবং আপনার প্রতিদিনের রুটিনে যোগ করে বাড়তি যত্ন।</p>
      <div class="showcase-list">
        @foreach($showcaseItems as [$strong, $span])
          <div class="showcase-item">
            <div class="showcase-item-icon" aria-hidden="true">✔</div>
            <div class="showcase-item-text"><strong>{{ $strong }}</strong><span>{{ $span }}</span></div>
          </div>
        @endforeach
      </div>
    </div>
    @if($showcaseImg !== '')
    <div class="showcase-visual reveal">
      <div class="showcase-card">{!! $showcaseImg !!}</div>
    </div>
    @endif
  </div>
</section>

{{-- ══ 7. INGREDIENTS (real label photo) ══ --}}
@php $ingredientsShot = $shot('ingredients-label'); @endphp
@if($ingredientsShot !== '')
<section class="section" id="ingredients">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label">উপাদান</div>
      <h2 class="section-title">কী দিয়ে তৈরি?</h2>
      <p class="section-sub">প্যাকেটের আসল লেবেল — ছবিতে ক্লিক করে বড় করে দেখুন।</p>
    </div>
    <div class="ingredients-box reveal">{!! $ingredientsShot !!}</div>
  </div>
</section>
@endif

{{-- ══ 8. BENEFITS ══ --}}
<section class="section section-alt">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label">কেন এই জুস</div>
      <h2 class="section-title">প্রতিদিনের রুটিনে কেন রাখবেন?</h2>
      <p class="section-sub">শুধু একটি পানীয় নয় — আপনার সুস্থ জীবনযাপনের পাশে একটি সহজ অভ্যাস।</p>
    </div>
    <div class="benefits-grid reveal">
      @foreach($benefits as [$icon, $title, $desc])
        <div class="benefit-card">
          <div class="benefit-icon" aria-hidden="true">{{ $icon }}</div>
          <div class="benefit-title">{{ $title }}</div>
          <div class="benefit-desc">{{ $desc }}</div>
        </div>
      @endforeach
    </div>
    <p class="disclaimer">ফলাফল ব্যক্তিভেদে ভিন্ন হতে পারে। এটি কোনো ওষুধ নয়, একটি খাদ্য সম্পূরক।</p>

    <div class="section-head reveal" style="margin-top:44px;margin-bottom:20px">
      <h3 class="section-title" style="font-size:1.2rem">কারা ব্যবহার করতে পারবেন</h3>
    </div>
    <div class="why-grid reveal">
      @foreach($audience as $who)
        <div class="why-item">{{ $who }}</div>
      @endforeach
    </div>
  </div>
</section>

{{-- ══ 9. HOW TO USE + LIFESTYLE ══ --}}
<section class="section" id="usage">
  <div class="container {{ $usageImg !== '' ? 'wide' : 'tight' }}">
    <div class="section-head reveal">
      <div class="section-label">ব্যবহার বিধি</div>
      <h2 class="section-title">কীভাবে খাবেন</h2>
    </div>
    <div class="usage-grid {{ $usageImg !== '' ? 'has-img' : '' }} reveal">
      @if($usageImg !== '')
        <div class="usage-img">{!! $usageImg !!}</div>
      @endif
      <div class="usage-card">
        <h3>📋 প্রতিদিনের রুটিন</h3>
        <p>সকালে নাস্তা করার ৩০ মিনিট আগে ২০০ মি.লি কুসুম গরম পানিতে ১ চা চামচ কোলাজেন বিটরুট জুস পাউডার ভালোভাবে মিশিয়ে পান করুন।</p>
        <h3 class="second">✅ সেরা সহায়তার জন্য</h3>
        <ul class="usage-list">
          @foreach($usageTips as $tip)
            <li>{{ $tip }}</li>
          @endforeach
        </ul>
      </div>
    </div>
  </div>
</section>

{{-- ══ 10. VIDEO (click-to-load, ID from Settings: collagen_video_id) ══ --}}
@if($videoId !== '')
<section class="section section-alt">
  <div class="container narrow">
    <div class="section-head reveal">
      <div class="section-label">ভিডিওতে দেখুন</div>
      <h2 class="section-title">বাস্তবে দেখুন</h2>
      <p class="section-sub">প্যাকেট, পাউডার ও ব্যবহারবিধি সংক্ষিপ্ত ভিডিওতে দেখে নিন।</p>
    </div>
    <div class="video-wrap reveal" id="video">
      {!! $videoPoster !!}
      <button type="button" class="video-play" aria-label="ভিডিও চালু করুন"><svg aria-hidden="true"><use href="#i-play"/></svg></button>
    </div>
  </div>
</section>
@endif

{{-- ══ 11. REVIEWS: real (admin-uploaded) only — no invented testimonials ══ --}}
@if($hasSocialProof)
  @include('landing.partials.social-proof', ['items' => $socialProof])
@endif

{{-- ══ 12. FAQ ══ --}}
<section class="section" id="faq">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label">সাধারণ জিজ্ঞাসা</div>
      <h2 class="section-title">আপনার প্রশ্নের উত্তর</h2>
    </div>
    <div class="faq-list reveal">
      @foreach($faqs as $i => [$q, $a])
        <details class="faq-item" name="faq" @if($i === 0) open @endif>
          <summary class="faq-question">{{ $q }}<span class="faq-icon" aria-hidden="true">+</span></summary>
          <div class="faq-answer-inner">{{ $a }}</div>
        </details>
      @endforeach
    </div>
  </div>
</section>

{{-- ══ 13. PRICE & ORDER FORM ══ --}}
<section class="section section-alt" id="order">
  <div class="container">
    <div class="section-head reveal">
      <div class="section-label">অর্ডার করুন</div>
      <h2 class="section-title">অরিজিনাল পণ্য নিজে যাচাই করে নিশ্চিন্তে অর্ডার করুন</h2>
      <p class="section-sub">নিচের ফর্মটি পূরণ করুন — আমাদের প্রতিনিধি কল করে অর্ডার নিশ্চিত করবেন।</p>
    </div>

    <div class="offer-strip reveal">
      <div class="name">{{ $product->name }}</div>
      <div class="now">{{ $money($price) }}</div>
      @if($original && $original > $price)
        <div class="was">{{ $money($original) }}</div>
        <div class="save">{{ $bn($off) }}% ছাড় • সাশ্রয় {{ $money($original - $price) }}</div>
      @endif
    </div>

    <div class="order-container reveal">
      <form id="orderForm" novalidate>
        {{-- Honeypot --}}
        <div style="position:absolute; left:-9999px;" aria-hidden="true">
          <input type="text" name="hp_website" tabindex="-1" autocomplete="off">
        </div>

        <div class="order-grid">
          <div class="order-col">
            <h3>ব্যক্তিগত ও ডেলিভারি তথ্য</h3>

            <div class="fields">{!! $mainFields !!}</div>
            @if($fieldPhoneVisible)<p class="phone-note">📞 আপনার অর্ডার নিশ্চিত করতে আমরা কল করব। সঠিক নম্বর দিন।</p>@endif

            @if($fieldZoneVisible && $zones->isNotEmpty())
            <div class="zone-box">
              <span class="field-label" id="zoneLabel">ডেলিভারি এলাকা @if($fieldZoneRequired)<i class="req">*</i>@else<span class="opt">(ঐচ্ছিক)</span>@endif</span>
              <div class="zone-grid" role="radiogroup" aria-labelledby="zoneLabel">
                @foreach($zones as $i => $zone)
                  <label class="zone-pill">
                    <input type="radio" name="shipping_zone_id" value="{{ $zone->id }}" data-base="{{ $zone->base_charge }}" data-perkg="{{ $zone->per_kg_charge }}" data-freeabove="{{ $zone->free_above ?? '' }}" {{ $i === 0 ? 'checked' : '' }}>
                    <span class="zone-b">
                      <span class="zn">{{ $zone->name }}</span>
                      @if($productFreeShipping)
                        <span class="zc free">ফ্রি ডেলিভারি</span>
                      @else
                        <span class="zc">{{ $money($zone->base_charge + $zone->per_kg_charge) }}</span>
                      @endif
                    </span>
                  </label>
                @endforeach
              </div>
            </div>
            @endif

            @if($moreFields !== '')
            <details class="more">
              <summary>আরও তথ্য দিতে চান? (ঐচ্ছিক)</summary>
              <div class="fields">{!! $moreFields !!}</div>
            </details>
            @endif
          </div>

          <div class="order-col">
            <h3>অর্ডার সামারি</h3>

            <div class="qty-box">
              <span id="qtyLabel">পরিমাণ</span>
              <div class="qty-controls" role="group" aria-labelledby="qtyLabel">
                <button type="button" data-qty="-1" aria-label="পরিমাণ কমান">−</button>
                <input type="number" name="quantity" id="qtyInput" value="1" min="1" max="20" readonly aria-live="polite">
                <button type="button" data-qty="1" aria-label="পরিমাণ বাড়ান">+</button>
              </div>
            </div>

            <div class="total-lines">
              <div class="row2"><span>সাব-টোটাল</span><span class="amount" id="subtotalAmount">{{ $money($price) }}</span></div>
              <div class="row2"><span>ডেলিভারি চার্জ</span><span class="amount" id="shippingAmount">{{ $productFreeShipping ? 'ফ্রি' : '—' }}</span></div>
              <div class="row2 grand"><span>সর্বমোট</span><span class="amount" id="totalAmount">{{ $money($price) }}</span></div>
            </div>

            <div class="error" id="errorMsg" style="display:none" role="alert"></div>
            <button type="submit" id="submitBtn">অর্ডার কনফার্ম করুন</button>
            <p class="cod-note">✅ কোনো অগ্রিম পেমেন্ট নয় — পণ্য হাতে পেয়ে টাকা দিন</p>
          </div>
        </div>
      </form>

      <div class="trust-strip">
        <div class="item"><span class="emoji" aria-hidden="true">🔍</span>নিজে যাচাই করুন</div>
        <div class="item"><span class="emoji" aria-hidden="true">🔒</span>নিরাপদ অর্ডার</div>
        <div class="item"><span class="emoji" aria-hidden="true">📦</span>দ্রুত ডেলিভারি</div>
      </div>
    </div>
  </div>
</section>

{{-- ══ FOOTER ══ --}}
<footer class="foot">
  <div class="foot-inner">
    <div class="foot-brand">{{ $storeName }}</div>
    <div class="foot-links">
      @if($whatsappDigits)<a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener">💬 হোয়াটসঅ্যাপ</a>@endif
      <a href="#verify">🔍 আসল যাচাইয়ের নিয়ম</a>
      <a href="#order" data-order>✦ এখনই অর্ডার করুন</a>
    </div>
    <div class="foot-bottom">
      <span>© {{ date('Y') }} {{ $storeName }} — সকল স্বত্ব সংরক্ষিত</span>
    </div>
  </div>
</footer>

{{-- ══ STICKY ORDER BAR ══ --}}
<div class="sticky-cta-bar" id="stickyBar">
  <div class="info">
    <div class="p">{{ $money($price) }}</div>
    <div class="l">কোলাজেন মিক্স বিটরুট জুস</div>
  </div>
  <button type="button" data-order>অর্ডার করুন</button>
</div>

{{-- ══ WHATSAPP FLOAT ══ --}}
@if($whatsappDigits)
<a href="https://wa.me/{{ $whatsappDigits }}" target="_blank" rel="noopener" class="wa-float" aria-label="WhatsApp: {{ $whatsappDisplay }}">
  <svg aria-hidden="true"><use href="#wa-icon"/></svg>
  <span class="wa-float-text">হোয়াটসঅ্যাপে জিজ্ঞেস করুন</span>
</a>
@endif

{{-- ══ LIGHTBOX (click-to-zoom for authenticity images) ══ --}}
<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="ছবি বড় করে দেখুন" tabindex="-1">
  <button type="button" class="lb-close" id="lbClose" aria-label="বন্ধ করুন">×</button>
  <img id="lbImg" src="" alt="">
</div>

<script>
const unitPrice = {{ $price }};
const productFreeShipping = @json($productFreeShipping);
const videoId = @json($videoId);
const csrf = '{{ csrf_token() }}';

const $  = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));
const bn = n => Math.round(n).toLocaleString('bn-BD');
const money = n => '৳' + bn(n);
const smooth = window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth';

// RFC 4122 v4 — the server validates event_id with the `uuid` rule, so the fallback must be a real UUID too
const newEventId = () => {
    if (self.crypto && crypto.randomUUID) return crypto.randomUUID();
    const b = new Uint8Array(16);
    if (self.crypto && crypto.getRandomValues) crypto.getRandomValues(b);
    else for (let i = 0; i < 16; i++) b[i] = Math.floor(Math.random() * 256);
    b[6] = (b[6] & 0x0f) | 0x40;
    b[8] = (b[8] & 0x3f) | 0x80;
    const h = Array.from(b, x => x.toString(16).padStart(2, '0')).join('');
    return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
};
const tt = (...a) => { if (typeof ttqTrack === 'function') ttqTrack(...a); };
const postJson = (url, body) => fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' },
    body: JSON.stringify(body)
});
const trackData = () => ({ content_ids: ['{{ $product->id }}'], content_type: 'product', value: unitPrice, currency: 'BDT' });

// ── Navbar shadow on scroll ──
const navbar = $('#navbar');
window.addEventListener('scroll', () => navbar.classList.toggle('scrolled', window.scrollY > 40), { passive: true });

// ── Reveal on scroll (content stays visible if IntersectionObserver is unavailable) ──
const reveals = $$('.reveal');
if ('IntersectionObserver' in window) {
    const revealObs = new IntersectionObserver(entries => {
        entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); revealObs.unobserve(e.target); } });
    }, { threshold: 0.1, rootMargin: '0px 0px -40px 0px' });
    reveals.forEach(el => revealObs.observe(el));
} else {
    reveals.forEach(el => el.classList.add('visible'));
}

// ── Sticky bar: hidden while the order form itself is on screen ──
const stickyBar = $('#stickyBar');
const orderSection = $('#order');
function checkSticky() {
    const r = orderSection.getBoundingClientRect();
    const nearForm = r.top < window.innerHeight * 0.6 && r.bottom > 0;
    stickyBar.classList.toggle('on', window.scrollY > 200 && !nearForm);
}
window.addEventListener('scroll', checkSticky, { passive: true });
checkSticky();

// ── Gallery carousel ──
const galleryTrack = $('#galleryTrack');
if (galleryTrack) {
    const dots = $$('.gallery-dot');
    galleryTrack.addEventListener('scroll', () => {
        const idx = Math.round(galleryTrack.scrollLeft / galleryTrack.clientWidth);
        dots.forEach((d, i) => d.classList.toggle('active', i === idx));
    }, { passive: true });
    $$('[data-gallery]').forEach(b => b.addEventListener('click', () => {
        galleryTrack.scrollBy({ left: Number(b.dataset.gallery) * galleryTrack.clientWidth, behavior: smooth });
    }));
    dots.forEach((d, i) => d.addEventListener('click', () => {
        galleryTrack.scrollTo({ left: i * galleryTrack.clientWidth, behavior: smooth });
    }));
    galleryTrack.addEventListener('keydown', e => {
        if (e.key === 'ArrowRight') galleryTrack.scrollBy({ left: galleryTrack.clientWidth, behavior: smooth });
        if (e.key === 'ArrowLeft') galleryTrack.scrollBy({ left: -galleryTrack.clientWidth, behavior: smooth });
    });
}

// ── Lightbox: click (or Enter / Space) on any authenticity image to enlarge ──
const lightbox = $('#lightbox');
const lbImg = $('#lbImg');
let lbOpener = null;
function openLightbox(img) {
    lbOpener = img;
    lbImg.src = img.currentSrc || img.src;
    lbImg.alt = img.alt || '';
    lightbox.classList.add('on');
    document.body.style.overflow = 'hidden';
    $('#lbClose').focus();
}
function closeLightbox() {
    lightbox.classList.remove('on');
    lbImg.removeAttribute('src');
    document.body.style.overflow = '';
    if (lbOpener) { lbOpener.focus({ preventScroll: true }); lbOpener = null; }
}
document.addEventListener('click', e => {
    const img = e.target.closest('img.zoomable');
    if (img) openLightbox(img);
});
document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && lightbox.classList.contains('on')) { closeLightbox(); return; }
    if ((e.key === 'Enter' || e.key === ' ') && e.target.matches && e.target.matches('img.zoomable')) {
        e.preventDefault();
        openLightbox(e.target);
    }
});
lightbox.addEventListener('click', e => { if (e.target === lightbox || e.target.id === 'lbClose') closeLightbox(); });

// ── Video: the iframe is created only on click ──
const videoBox = $('#video');
const videoBtn = videoBox && $('.video-play', videoBox);
if (videoBtn && videoId) {
    videoBtn.addEventListener('click', () => {
        const f = document.createElement('iframe');
        f.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(videoId) + '?autoplay=1&rel=0';
        f.title = 'কোলাজেন মিক্স বিটরুট জুস';
        f.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen';
        f.allowFullscreen = true;
        videoBox.replaceChildren(f);
    });
}

// ── AddToCart: browser pixel + CAPI mirror, one shared event id ──
let addToCartFired = false;
function fireAddToCart() {
    if (addToCartFired) return;
    addToCartFired = true;
    const eventId = newEventId();
    if (typeof fbq !== 'undefined') fbq('track', 'AddToCart', trackData(), { eventID: eventId });
    tt('AddToCart', trackData(), eventId);
    postJson('{{ route('collagen.add-to-cart') }}', { event_id: eventId }).catch(() => {});
}

function scrollToOrder(e) {
    if (e && e.preventDefault) e.preventDefault();
    orderSection.scrollIntoView({ behavior: smooth });
    setTimeout(() => $('input[name=name]')?.focus({ preventScroll: true }), 450);
    fireAddToCart();
}
$$('[data-order]').forEach(el => el.addEventListener('click', scrollToOrder));

// ── InitiateCheckout: first keystroke in the order form ──
let initiateCheckoutFired = false;
function fireInitiateCheckout() {
    if (initiateCheckoutFired) return;
    initiateCheckoutFired = true;
    const eventId = newEventId();
    if (typeof fbq !== 'undefined') fbq('track', 'InitiateCheckout', trackData(), { eventID: eventId });
    tt('InitiateCheckout', trackData(), eventId);
    postJson('{{ route('collagen.initiate-checkout') }}', { event_id: eventId }).catch(() => {});
}
$('#orderForm').addEventListener('input', fireInitiateCheckout, { once: true });

// ── Contact / verify click events ──
$$('.wa-btn, .wa-float, .wa-help').forEach(el => el.addEventListener('click', () => {
    tt('Contact', { content_name: 'WhatsApp — Collagen' });
    if (typeof fbq !== 'undefined') fbq('track', 'Contact', { content_name: 'WhatsApp — কোলাজেন মিক্স বিটরুট জুস' });
}));
$$('[data-verify]').forEach(el => el.addEventListener('click', () => {
    if (typeof fbq !== 'undefined') fbq('trackCustom', 'VerifyClick', { content_name: 'Official verification website' });
}));

// ── Price / shipping ──
const qtyInput = $('#qtyInput');
function getSelectedZone() {
    const c = $('input[name=shipping_zone_id]:checked');
    if (!c) return { base: 0, perkg: 0, freeAbove: null };
    return {
        base: parseFloat(c.dataset.base) || 0,
        perkg: parseFloat(c.dataset.perkg) || 0,
        freeAbove: c.dataset.freeabove !== '' ? parseFloat(c.dataset.freeabove) : null,
    };
}
function recalc() {
    const qty = parseInt(qtyInput.value, 10) || 1;
    const subtotal = unitPrice * qty;
    const zone = getSelectedZone();

    let shipping = 0;
    if (!productFreeShipping) {
        shipping = zone.base + zone.perkg; // weight fixed at 1kg, same as the controller
        if (zone.freeAbove !== null && subtotal >= zone.freeAbove) shipping = 0;
    }

    $('#subtotalAmount').textContent = money(subtotal);
    $('#shippingAmount').textContent = shipping === 0 ? 'ফ্রি' : money(shipping);
    $('#totalAmount').textContent = money(subtotal + shipping);
}
$$('[data-qty]').forEach(b => b.addEventListener('click', () => {
    const next = (parseInt(qtyInput.value, 10) || 1) + Number(b.dataset.qty);
    qtyInput.value = Math.min(20, Math.max(1, next)); // server allows 1–20
    recalc();
}));
$$('input[name=shipping_zone_id]').forEach(i => i.addEventListener('change', recalc));
recalc();

// ── Incomplete-order autosave (debounced; needs name + phone) ──
let autosaveTimer = null;
function sendAutosave() {
    const form = $('#orderForm');
    const name  = form.querySelector('[name=name]')?.value?.trim();
    const phone = form.querySelector('[name=phone]')?.value?.trim();
    if (!name || !phone) return;
    postJson('{{ route('collagen.autosave') }}', Object.fromEntries(new FormData(form))).catch(() => {});
}
$('#orderForm').addEventListener('input', () => { clearTimeout(autosaveTimer); autosaveTimer = setTimeout(sendAutosave, 1500); });

// ── Submit ──
let currentEventId = null; // reused across a conflict-retry so Meta still dedupes correctly
const submitBtn = $('#submitBtn');
const errorMsg = $('#errorMsg');
const submitLabel = submitBtn.textContent;

function resetSubmit() {
    submitBtn.disabled = false;
    submitBtn.textContent = submitLabel;
}

async function submitOrder(customerChoice) {
    submitBtn.disabled = true;
    submitBtn.textContent = 'অপেক্ষা করুন...';
    errorMsg.replaceChildren();
    errorMsg.style.display = 'none';

    if (!currentEventId) currentEventId = newEventId();

    const payload = Object.fromEntries(new FormData($('#orderForm')));
    payload.event_id = currentEventId;
    if (customerChoice) payload.customer_choice = customerChoice;

    try {
        const res = await postJson('{{ route('collagen.order') }}', payload);

        if (res.status === 409) {
            const data = await res.json();
            showCustomerConflict(data.masked_email);
            return;
        }
        if (!res.ok) {
            const err = await res.json().catch(() => ({}));
            const firstError = err.errors ? Object.values(err.errors).flat()[0] : null;
            throw new Error(firstError || err.message || 'অর্ডার সম্পন্ন করা যায়নি, আবার চেষ্টা করুন।');
        }

        const data = await res.json();
        // Purchase is NOT fired from the browser. It is sent server-side (CAPI)
        // only when an admin confirms the order.
        window.location = data.redirect;
    } catch (err) {
        errorMsg.textContent = err.message || 'অর্ডার সম্পন্ন করা যায়নি, আবার চেষ্টা করুন।';
        errorMsg.style.display = 'block';
        resetSubmit();
    }
}

function showCustomerConflict(maskedEmail) {
    resetSubmit();
    const box = document.createElement('div');
    box.className = 'conflict';
    const p = document.createElement('p');
    p.append('আপনার নম্বরের সাথে ');
    const strong = document.createElement('strong');
    strong.textContent = maskedEmail; // textContent, never innerHTML: the value comes from the server
    p.append(strong, ' ইমেইলের একটি অ্যাকাউন্ট যুক্ত আছে। কীভাবে এগিয়ে যেতে চান?');
    const row = document.createElement('div');
    [['email', 'ঐ অ্যাকাউন্ট দিয়ে চালিয়ে যান', ''], ['new', 'নতুন অ্যাকাউন্ট তৈরি করুন', 'alt']].forEach(([choice, label, cls]) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = cls;
        b.textContent = label;
        b.addEventListener('click', () => submitOrder(choice));
        row.append(b);
    });
    box.append(p, row);
    errorMsg.replaceChildren(box);
    errorMsg.style.display = 'block';
}

$('#orderForm').addEventListener('submit', e => { e.preventDefault(); submitOrder(null); });
</script>

{{-- Visitor activity tracking (same component the main shop layout uses) --}}
<x-visitor-tracker />
@include('landing.partials.repeat-order-popup')
</body>
</html>
