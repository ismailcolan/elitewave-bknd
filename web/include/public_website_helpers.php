<?php

function public_website_ensure_tables($conn)
{
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS website_faq (
        faq_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
        question VARCHAR(500) NOT NULL DEFAULT '',
        answer TEXT NOT NULL,
        category VARCHAR(80) NOT NULL DEFAULT 'general',
        sort_order INT NOT NULL DEFAULT 0,
        status TINYINT NOT NULL DEFAULT 0,
        created_at DATETIME NULL,
        updated_at DATETIME NULL,
        PRIMARY KEY (faq_id),
        KEY idx_website_faq_sort (status, sort_order)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS website_content (
        content_key VARCHAR(80) NOT NULL,
        content_value LONGTEXT NULL,
        updated_at DATETIME NULL,
        updated_by INT NOT NULL DEFAULT 0,
        PRIMARY KEY (content_key)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $countQ = mysqli_query($conn, 'SELECT COUNT(*) AS c FROM website_faq');
    $count = ($countQ && ($row = mysqli_fetch_assoc($countQ))) ? (int) $row['c'] : 0;
    if ($count === 0) {
        public_website_seed_default_faq($conn);
        public_website_seed_default_content($conn);
    }
}

function public_website_seed_default_faq($conn)
{
    $now = date('Y-m-d H:i:s');
    $rows = array(
        array(
            'How do I book a shipment with EliteWave360?',
            'Use Get a Quote on our website or speak to our team. Share origin, destination, cargo weight, dimensions and preferred mode (road, rail or air). We confirm service options and pricing before booking.',
            'booking',
            10,
        ),
        array(
            'How can I track my consignment?',
            'Open Track Shipment on elitewave360.in and enter your 12-digit tracking number from the LR / GCN. You will see live status, checkpoints and last confirmed location.',
            'tracking',
            20,
        ),
        array(
            'What is the difference between FTL and PTL?',
            'FTL (Full Truck Load) uses a dedicated vehicle for your cargo. PTL (Part Truck Load) shares truck space with other shipments on the same lane — ideal for smaller loads at lower cost.',
            'services',
            30,
        ),
        array(
            'Which documents are required for booking?',
            'Typically you need an invoice or packing list, GST details for the billing party, and delivery address with PIN code. Special cargo may need permits — our team will guide you at booking.',
            'booking',
            40,
        ),
        array(
            'Do you provide rail and air freight?',
            'Yes. We coordinate road FTL/PTL, rail container movements and air cargo for time-critical shipments. Vehicle and train options are listed on our Road, Rail and Air transport pages.',
            'services',
            50,
        ),
        array(
            'How are freight charges calculated?',
            'Rates depend on mode, lane, weight, dimensions, vehicle type and urgency. Where selling rates are configured for your route, we share an estimate; otherwise we prepare a quotation.',
            'pricing',
            60,
        ),
        array(
            'What areas do you serve?',
            'We operate across India with branches and warehouse hubs in major industrial cities. Contact us with your origin and destination PIN codes and we will confirm service availability.',
            'coverage',
            70,
        ),
        array(
            'Who do I contact for support?',
            'Call our operations desk numbers on the Contact page or email info@elitewave360.in. For shipment-specific queries, share your tracking number so we can assist faster.',
            'support',
            80,
        ),
    );

    foreach ($rows as $row) {
        $q = mysqli_real_escape_string($conn, $row[0]);
        $a = mysqli_real_escape_string($conn, $row[1]);
        $cat = mysqli_real_escape_string($conn, $row[2]);
        $sort = (int) $row[3];
        mysqli_query($conn, "INSERT INTO website_faq (question, answer, category, sort_order, status, created_at, updated_at)
            VALUES ('$q', '$a', '$cat', '$sort', 0, '$now', '$now')");
    }
}

function public_website_seed_default_content($conn)
{
    $defaults = array(
        'company_story' => 'EliteWave360 Logistics grew from Chennai into a nationwide freight partner for manufacturers, exporters and distributors. We combine road FTL and PTL, rail and air options with careful planning, safe handling and live tracking so your cargo reaches on time.',
        'company_story_short' => 'Nationwide road, rail and air freight from Chennai — planned moves, safe handling, live tracking.',
        'mission' => 'To provide safe, timely, and cost-effective logistics solutions with dependable service for every customer.',
        'vision' => 'To be a trusted leader in logistics and transportation through innovation, efficiency and integrity.',
        'founded_year' => '2010',
    );
    $now = date('Y-m-d H:i:s');
    foreach ($defaults as $key => $value) {
        $k = mysqli_real_escape_string($conn, $key);
        $v = mysqli_real_escape_string($conn, $value);
        mysqli_query($conn, "INSERT IGNORE INTO website_content (content_key, content_value, updated_at, updated_by)
            VALUES ('$k', '$v', '$now', 0)");
    }
}

function public_website_content_map($conn)
{
    public_website_ensure_tables($conn);
    $map = array();
    $q = mysqli_query($conn, 'SELECT content_key, content_value FROM website_content');
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $map[(string) $row['content_key']] = (string) ($row['content_value'] ?? '');
        }
    }
    return $map;
}

function public_website_content_get($conn, $key, $default = '')
{
    $key = trim((string) $key);
    if ($key === '') {
        return $default;
    }
    public_website_ensure_tables($conn);
    $esc = mysqli_real_escape_string($conn, $key);
    $q = mysqli_query($conn, "SELECT content_value FROM website_content WHERE content_key='$esc' LIMIT 1");
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        return (string) ($row['content_value'] ?? $default);
    }
    return $default;
}

function public_website_content_set($conn, $key, $value, $userId = 0)
{
    $key = trim((string) $key);
    if ($key === '') {
        return false;
    }
    public_website_ensure_tables($conn);
    $escKey = mysqli_real_escape_string($conn, $key);
    $escVal = mysqli_real_escape_string($conn, (string) $value);
    $uid = (int) $userId;
    $now = date('Y-m-d H:i:s');
    mysqli_query($conn, "INSERT INTO website_content (content_key, content_value, updated_at, updated_by)
        VALUES ('$escKey', '$escVal', '$now', '$uid')
        ON DUPLICATE KEY UPDATE content_value='$escVal', updated_at='$now', updated_by='$uid'");
    return true;
}

function public_website_faq_list($conn, $publicOnly = true)
{
    public_website_ensure_tables($conn);
    $where = $publicOnly ? 'WHERE status=0' : '';
    $rows = array();
    $q = mysqli_query($conn, "SELECT faq_id, question, answer, category, sort_order, status
        FROM website_faq $where
        ORDER BY sort_order ASC, faq_id ASC");
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $rows[] = array(
                'id' => (int) $row['faq_id'],
                'question' => (string) $row['question'],
                'answer' => (string) $row['answer'],
                'category' => (string) $row['category'],
                'sort_order' => (int) $row['sort_order'],
                'status' => (int) $row['status'],
            );
        }
    }
    return $rows;
}

function public_website_company_profile($conn)
{
    $content = public_website_content_map($conn);
    $company = array();
    $q = mysqli_query($conn, 'SELECT company_name, address1, address2, city, state, pincode, mobile_no, email, website
        FROM company WHERE status=0 LIMIT 1');
    if ($q && ($row = mysqli_fetch_assoc($q))) {
        $company = $row;
    }
    return array(
        'story' => $content['company_story'] ?? '',
        'story_short' => $content['company_story_short'] ?? '',
        'mission' => $content['mission'] ?? '',
        'vision' => $content['vision'] ?? '',
        'founded_year' => $content['founded_year'] ?? '',
        'company_name' => (string) ($company['company_name'] ?? 'EliteWave360 Logistics'),
        'phone' => (string) ($company['mobile_no'] ?? ''),
        'email' => (string) ($company['email'] ?? ''),
        'website' => (string) ($company['website'] ?? ''),
    );
}

function public_website_payload($conn, $sections = null)
{
    public_website_ensure_tables($conn);
    $all = array('faq', 'profile');
    if (!is_array($sections) || count($sections) === 0) {
        $sections = $all;
    }
    $sections = array_values(array_intersect($all, array_map('strtolower', $sections)));
    $out = array('ok' => true, 'generated_at' => date('c'));
    if (in_array('faq', $sections, true)) {
        $out['faq'] = public_website_faq_list($conn, true);
    }
    if (in_array('profile', $sections, true)) {
        $out['profile'] = public_website_company_profile($conn);
    }
    return $out;
}

function public_website_verify_token()
{
    $expected = getenv('CHAT_INTERNAL_TOKEN');
    if ($expected === false || $expected === '') {
        $expected = 'ew360-chat-internal-7f3a9c2e';
    }
    $given = $_SERVER['HTTP_X_CHAT_TOKEN'] ?? '';
    return is_string($given) && hash_equals($expected, $given);
}