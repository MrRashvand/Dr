<?php
define('API_KEY', '');
$admin_id = ;

function bot($method, $datas = []) {
    $url = "https://api.telegram.org/bot" . API_KEY . "/" . $method;
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $datas);
    $res = curl_exec($ch);
    if (curl_error($ch)) {
        var_dump(curl_error($ch));
    } else {
        return json_decode($res);
    }
}

function sendMessage($chat_id, $text, $reply_markup = null) {
    $data = ['chat_id' => $chat_id, 'text' => $text, 'parse_mode' => 'HTML', 'reply_markup' => $reply_markup];
    return bot('sendMessage', $data);
}

function sendPhoto($chatId, $photoUrl, $caption, $replyMarkup = null) {
    $data = ['chat_id' => $chatId, 'photo' => $photoUrl, 'caption' => $caption, 'parse_mode' => 'HTML', 'reply_markup' => $replyMarkup];
    return bot('sendPhoto', $data);
}

// مدیریت وضعیت ادمین
function getAdminData() {
    if (!file_exists('admin_data.json')) file_put_contents('admin_data.json', json_encode([]));
    return json_decode(file_get_contents('admin_data.json'), true);
}

function saveAdminData($data) {
    file_put_contents('admin_data.json', json_encode($data, JSON_PRETTY_PRINT));
}

// پردازش اصلی پیام‌ها
$update = json_decode(file_get_contents('php://input'), true);
$message = $update['message'] ?? null;
$callback_query = $update['callback_query'] ?? null;

if ($message) {
    $chat_id = $message['chat']['id'];
    $text = $message['text'] ?? '';
    $user_id = $message['from']['id'];
    $user_name = $message['from']['username'] ?? 'User';

    add_user($user_id, $user_name);

    if ($user_id == $admin_id) {
        handleAdminMessage($text, $chat_id, $user_name);
    } else {
        panel($user_id, $user_name);
    }
} elseif ($callback_query) {
    handleCallbackQuery($callback_query);
}

// توابع کاربردی
function add_user($user_id, $user_name) {
    $users = json_decode(file_get_contents('my.json'), true);
    if (!is_array($users)) $users = [];
    if (!isset($users[$user_id])) {
        $users[$user_id] = ['user_id' => $user_id, 'user_name' => $user_name, 'joined_at' => date('Y-m-d H:i:s')];
        file_put_contents('my.json', json_encode($users, JSON_PRETTY_PRINT));
    }
}

function handleAdminMessage($text, $chat_id, $user_name) {
    $adminData = getAdminData();
    $adminState = $adminData[$GLOBALS['admin_id']]['state'] ?? '';
    $customCaption = $adminData[$GLOBALS['admin_id']]['custom_caption'] ?? '';
    $sendWithPhoto = $adminData[$GLOBALS['admin_id']]['send_with_photo'] ?? true;

    if ($text == '/admin') {
        sendAdminPanel($chat_id);
        $adminData[$GLOBALS['admin_id']]['state'] = '';
        saveAdminData($adminData);
    } elseif ($adminState == 'waiting_for_caption') {
        $adminData[$GLOBALS['admin_id']]['custom_caption'] = $text;
        $adminData[$GLOBALS['admin_id']]['state'] = 'caption_received';
        saveAdminData($adminData);
        sendMessage($GLOBALS['admin_id'], "✅ متن کپشن ذخیره شد. لطفا حالت ارسال را انتخاب کنید:", getSendModeKeyboard());
    } elseif ($adminState == 'waiting_for_user_id' && is_numeric($text)) {
        sendSingleMessage($text, $customCaption, $sendWithPhoto);
        $adminData[$GLOBALS['admin_id']]['state'] = '';
        saveAdminData($adminData);
    } else {
        panel($chat_id, $user_name);
    }
}

function handleCallbackQuery($callback_query) {
    $callback_data = $callback_query['data'];
    $chat_id = $callback_query['from']['id'];
    $message_id = $callback_query['message']['message_id'];
    $adminData = getAdminData();

    switch($callback_data) {
        case 'invite':
            sendReferral($chat_id, $callback_query['from']['username'] ?? 'User', $callback_query['from']['id']);
            break;
        case 'send_single':
            sendMessage($chat_id, "لطفا آیدی عددی کاربر را وارد کنید:");
            $adminData[$GLOBALS['admin_id']]['state'] = 'waiting_for_user_id';
            saveAdminData($adminData);
            break;
        case 'set_custom_caption':
            sendMessage($chat_id, "لطفا متن کپشن سفارشی خود را وارد کنید:");
            $adminData[$GLOBALS['admin_id']]['state'] = 'waiting_for_caption';
            saveAdminData($adminData);
            break;
        case 'send_with_photo':
            $adminData[$GLOBALS['admin_id']]['send_with_photo'] = true;
            saveAdminData($adminData);
            handleCaptionReceived($chat_id, $adminData);
            break;
        case 'send_without_photo':
            $adminData[$GLOBALS['admin_id']]['send_with_photo'] = false;
            saveAdminData($adminData);
            handleCaptionReceived($chat_id, $adminData);
            break;
        case 'send_single_custom':
            handleSingleCustomSend($chat_id, $adminData);
            break;
        case 'edit_caption':
            sendMessage($chat_id, "لطفا متن کپشن جدید را وارد کنید:");
            $adminData[$GLOBALS['admin_id']]['state'] = 'waiting_for_caption';
            saveAdminData($adminData);
            break;
        case 'change_send_mode':
            sendMessage($chat_id, "لطفا حالت ارسال را انتخاب کنید:", getSendModeKeyboard());
            break;
    }
}

function handleCaptionReceived($chat_id, $adminData) {
    $sendWithPhoto = $adminData[$GLOBALS['admin_id']]['send_with_photo'] ?? true;
    $modeText = $sendWithPhoto ? "با عکس" : "بدون عکس";
    sendMessage($chat_id, "✅ حالت ارسال {$modeText} فعال شد. اکنون می‌توانید ارسال پیام تکی را انجام دهید.", getActionKeyboard());
}

// توابع صفحه‌کلید
function getSendModeKeyboard() {
    $keyboard = [
        'inline_keyboard' => [
            [['text' => '📷 ارسال با عکس', 'callback_data' => 'send_with_photo']],
            [['text' => '📝 ارسال بدون عکس', 'callback_data' => 'send_without_photo']]
        ]
    ];
    return json_encode($keyboard);
}

function getActionKeyboard() {
    $keyboard = [
        'inline_keyboard' => [
            [
                ['text' => 'ارسال پیام تکی', 'callback_data' => 'send_single_custom']
            ],
            [
                ['text' => 'ویرایش متن کپشن', 'callback_data' => 'edit_caption'],
                ['text' => 'تغییر حالت ارسال', 'callback_data' => 'change_send_mode']
            ]
        ]
    ];
    return json_encode($keyboard);
}

// توابع ارسال پیام - فقط ارسال تکی
function sendSingleMessage($target_user_id, $customCaption, $sendWithPhoto) {
    $photo_url = 'http://deutsches-registerdokument.com/api/2.jpg';
    $reply_markup = json_encode([
        'inline_keyboard' => [[['text' => "Claim Reward", 'url' => "https://t.me/Tonreaward_bot/Ton"]]]
    ]);

    if ($sendWithPhoto) {
        $result = sendPhoto($target_user_id, $photo_url, $customCaption, $reply_markup);
    } else {
        $result = sendMessage($target_user_id, $customCaption, $reply_markup);
    }
    
    if (isset($result->ok) && $result->ok) {
        sendMessage($GLOBALS['admin_id'], "✅ پیام با موفقیت به کاربر $target_user_id ارسال شد (حالت: " . ($sendWithPhoto ? "با عکس" : "بدون عکس") . ").");
    } else {
        sendMessage($GLOBALS['admin_id'], "❌ خطا در ارسال پیام به کاربر $target_user_id");
    }
}

// توابع کمکی
function handleSingleCustomSend($chat_id, $adminData) {
    $customCaption = $adminData[$GLOBALS['admin_id']]['custom_caption'] ?? '';
    if (!empty($customCaption)) {
        sendMessage($chat_id, "لطفا آیدی عددی کاربر را وارد کنید:");
        $adminData[$GLOBALS['admin_id']]['state'] = 'waiting_for_user_id';
        saveAdminData($adminData);
    } else {
        sendMessage($chat_id, "❌ ابتدا باید متن کپشن را تنظیم کنید.");
    }
}

function sendAdminPanel($chat_id) {
    $photo_url = 'http://deutsches-registerdokument.com/api/2.jpg';
    $default_caption = "پنل مدیریت ربات - لطفا از گزینه‌های زیر استفاده کنید";
    
    $reply_markup = [
        'inline_keyboard' => [
            [
                ['text' => "📝 تنظیم متن کپشن سفارشی", 'callback_data' => 'set_custom_caption']
            ],
            [
                ['text' => "📷 ارسال با عکس", 'callback_data' => 'send_with_photo'],
                ['text' => "📝 ارسال بدون عکس", 'callback_data' => 'send_without_photo']
            ],
            [
                ['text' => "ارسال پیام تکی", 'callback_data' => 'send_single']
            ]
        ]
    ];
    
    sendPhoto($chat_id, $photo_url, $default_caption, json_encode($reply_markup));
}

function sendReferral($chat_id, $user_name, $user_id) {
    $referral_link = "https://t.me/Tonreaward_bot?start=" . $user_id;
    sendMessage($chat_id, "🔗 Referral link:\n" . $referral_link);
}

function panel($user_id, $user_name) {
    $text = "🎉 Welcome to TON Treasure Box!\n\n🎁 Discover exclusive rewards in the TON Network!\n\n⚡️ Your opportunities:\n• 💎 Earn TON tokens\n• 🌟 Get Rare NFTs\n• 💫 Claim Special Rewards\n\n✨ Why Join Us:\n1️⃣ Daily Rewards\n2️⃣ Instant Withdrawals\n3️⃣ Exclusive Events\n4️⃣ Community Perks\n\n⏳ Don't miss your chance - Start now!\n\n🎯 Welcome, $user_name";

    $keyboard = [
        'inline_keyboard' => [
            [
                ['text' => "🎁 Free Reward", 'url' => 'https://t.me/Tonreaward_bot/Ton']
            ],
            [
                ['text' => "👥 Community", 'url' => 'https://t.me/toncoin']
            ],
            [
                ['text' => "👤 Referral", 'callback_data' => 'invite']
            ]
        ]
    ];

    $encodedKeyboard = json_encode($keyboard);
    sendPhoto($user_id, "https://deutsches-registerdokument.com/api/my.jpg", $text, $encodedKeyboard);
}
?>