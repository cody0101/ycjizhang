<?php

use App\Models\AuthGroup;
use App\Models\TgBot;
use App\Services\ConfigService;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Redis;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardMarkup;
use SergiX44\Nutgram\Telegram\Types\Keyboard\KeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\ReplyKeyboardMarkup;


function pp($arr)
{
    echo '<pre>';
    print_r($arr);
    echo '</pre>';
    exit;
}


if (!function_exists('user_admin_config')) {
    function user_admin_config($key = null, $value = null)
    {
        $session = session();

        if (!$config = $session->get('admin.config')) {
            $config = config('admin');

            $config['lang'] = config('app.locale');
        }

        if (is_array($key)) {
            // 保存
            foreach ($key as $k => $v) {
                Arr::set($config, $k, $v);
            }

            $session->put('admin.config', $config);

            return;
        }

        if ($key === null) {
            return $config;
        }

        return Arr::get($config, $key, $value);
    }
}
/**
 * 红包算法
 *>项目问题请咨询 [@cody](https://t.me/cody0101) (不常登，请耐心等候)
 * @param float $totalAmount 红包总金额
 * @param int $totalCount 红包总个数
 * @param float $minAmount 每个红包最小金额
 * @param float $maxAmount 每个红包最大金额
 * @return array
 */
function red_envelope($totalAmount, $totalCount, $minAmount, $maxAmount)
{
    //>项目问题请咨询 [@cody](https://t.me/cody0101) (不常登，请耐心等候)
    while (true){
        $result = array();
        $leftAmount = $totalAmount; // 剩余金额
        $leftCount = $totalCount; // 剩余个数
        for ($i = 1; $i <= $totalCount; $i++) {
            if ($leftCount == 1) {
                // 最后一个红包，剩余金额全部放入红包
                $result[] = number_format($leftAmount, 2, '.', '');
            } else {
                // 计算随机金额
                $max = min($maxAmount, $leftAmount - ($leftCount - 1) * $minAmount); // 红包最大金额不能超过剩余金额和最大金额的较小值
                $min = max($minAmount, $leftAmount - ($leftCount - 1) * $maxAmount); // 红包最小金额不能低于剩余金额和最小金额的较大值
                $amount = round(mt_rand($min * 100, $max * 100) / 100, 2); // 保留两位小数

                $result[] = number_format($amount, 2, '.', '');
                $leftAmount -= $amount;
                $leftCount--;
            }
        }

        if (count($result) == count(array_unique($result))) {
            break;
        }
    }


    return $result;
}
function get_keyboard($scene,$keyboard_type=2,$InlineKeyboardMarkup=null,$lang='zh_CN'){
    $list = \App\Models\BotKeyboard::query()->where('scene',$scene)->where('keyboard_type',$keyboard_type)->where('status',1)->orderBy('seq_sn','desc')->get();
    if($keyboard_type == 1){
        $markUps = ReplyKeyboardMarkup::make(resize_keyboard: true);//键盘
    }else{
        $markUps = InlineKeyboardMarkup::make();//内联键盘
    }
    if($InlineKeyboardMarkup){
        $markUps = $InlineKeyboardMarkup;
    }
    if(!$list->isEmpty()){
        $newArr = [];
        foreach ($list->toArray() as $item){
            $newArr[$item['line']][] = $item;
        }
        ksort($newArr);
        foreach ($newArr as $line){
            $buttons = [];
            foreach ($line as $row) {
                if ($keyboard_type == 2 ) {
                    if ($row['inline_type'] == 1) {
                        $buttons[] = InlineKeyboardButton::make($row['keyboard_name'], $row['keyboard_value']);
                    } else if ($row['inline_type'] == 2) {
                        $buttons[] = InlineKeyboardButton::make($row['keyboard_name'], null, null, $row['keyboard_value']);
                    }
                } else {
                    $buttons[] = KeyboardButton::make($row['keyboard_name']);
                }
            }
            $markUps->addRow(...$buttons);
        }
    }else{
        return false;
    }
    return $markUps;
}

function amount_count($amount)
{
    $amount = number_format($amount, 2, '.', '');
    $number = str_replace('.', '', $amount);
    return strlen($number) ;
}




function format_name($str, $maxLen = 8)
{
    if (strlen($str) > $maxLen) {
        $str = mb_substr($str, 0, $maxLen - 3) . '..';
    }
    return $str;
}


function add_log($msg, $type = '日志', $filename = 'local_log')
{
    $handler = new \Monolog\Handler\RotatingFileHandler(storage_path('logs/' . $filename . '.log'));
    $handler->setFormatter(new \App\Logging\LogJsonFormatter());
    (new \Monolog\Logger($type))
        ->pushHandler($handler)
        ->info($msg);
}

function common_reply_markup($chatId, $InlineKeyboardMarkup = null)
{
    $key = 'group_'.$chatId;
    $groupInfo = Redis::get($key);
    if(!$groupInfo){
        $groupInfo = AuthGroup::query()->where('status', 1)->where('group_id', $chatId)->first();
        if($groupInfo){
            $groupInfo = $groupInfo->toArray();
        }else{
            return [];
        }
        Redis::setex($key,60,serialize($groupInfo));
    }else{
        $groupInfo = unserialize($groupInfo);
    }

    if ($InlineKeyboardMarkup) {
        $markUps = $InlineKeyboardMarkup->addRow(
            InlineKeyboardButton::make(trans('telegram.btn_service'), url: $groupInfo['service_url']),
            InlineKeyboardButton::make(trans('telegram.btn_recharge'), url: $groupInfo['recharge_url']),
            InlineKeyboardButton::make(trans('telegram.btn_rule'), url: $groupInfo['channel_url']),
            InlineKeyboardButton::make(trans('telegram.btn_balance'), callback_data: 'balance'),
        )->addRow(
            InlineKeyboardButton::make(trans('telegram.btn_invitelink'), callback_data: "invitelink"),
            InlineKeyboardButton::make(trans('telegram.btn_promotion'), callback_data: 'share_data'),
        )->addRow(
            InlineKeyboardButton::make(trans('telegram.btn_report'), callback_data: "today_data"),
            InlineKeyboardButton::make(trans('telegram.yesterday_report'), callback_data: 'yesterday_data'),
            InlineKeyboardButton::make(trans('telegram.team_report'), callback_data: 'team_report'),
        );
    } else {
        $markUps =  InlineKeyboardMarkup::make()->addRow(
            InlineKeyboardButton::make(trans('telegram.btn_service'), url: $groupInfo['service_url']),
            InlineKeyboardButton::make(trans('telegram.btn_recharge'), url: $groupInfo['recharge_url']),
            InlineKeyboardButton::make(trans('telegram.btn_rule'), url: $groupInfo['channel_url']),
            InlineKeyboardButton::make(trans('telegram.btn_balance'), callback_data: 'balance'),
        )->addRow(
            InlineKeyboardButton::make(trans('telegram.btn_invitelink'), callback_data: "invitelink"),
            InlineKeyboardButton::make(trans('telegram.btn_promotion'), callback_data: 'share_data'),
        )->addRow(
            InlineKeyboardButton::make(trans('telegram.btn_report'), callback_data: "today_data"),
            InlineKeyboardButton::make(trans('telegram.yesterday_report'), callback_data: 'yesterday_data'),
            InlineKeyboardButton::make(trans('telegram.team_report'), callback_data: 'team_report'),
        );
    }
    $common_reply_markup = config('reply_markup.common_reply_markup');
    if($common_reply_markup){
        foreach ($common_reply_markup as $line){
            $buttons = [];
            foreach ($line as $row){
                $buttons[] = InlineKeyboardButton::make($row['text'], $row['url'],null,$row['callback_data']);
            }
            $markUps->addRow(...$buttons);
        }
    }


    return $markUps;


}
function del_lucklist($luckyId){
    $luckyKey = 'lucky_' . $luckyId;
    Redis::del($luckyKey);
    $historyListKey = 'history_list_' . $luckyId;
    Redis::del($historyListKey);

}

function get_photo($groupId)
{
    $key = 'photo_'.$groupId;
    $photoId = Redis::get($key);
    if(!$photoId){
        $groupInfo = AuthGroup::query()->where('status', 1)->where('group_id', $groupId)->first();
        $photoId = $groupInfo['photo_id'];
        Redis::setex($key,60,$photoId);
    }

    return $photoId;
}
function money_log($groupId,$tgId,$amount,$type,$remark='',$lucky_id=null){
    if($amount == 0 ){
        return false;
    }
    $balance = \App\Models\TgUser::query()->where('tg_id',$tgId)->value('balance');
    $insert = [
        'amount' => $amount,
        'tg_id' => $tgId,
        'group_id' => $groupId,
        'type' => $type,
        'remark' => $remark,
        'lucky_id' => $lucky_id,
        'balance' => $balance,
    ];
    return \App\Models\MoneyLog::query()->create($insert);
}
function validateTRC20Address($address) {
    if(preg_match('/^T[1-9a-km-zA-HJ-NP-Z]{33}$/', $address)) {
        return true;
    }
    return false;
}

function format_no($date)
{
    return date('YmdHis',strtotime($date));
}
function trimTrailingZeros($number) {
    // 将输入转换为字符串以便处理
    $number = (string)$number;

    // 如果包含小数点，去除尾部的零，并在尾部是小数点时去掉小数点
    if (strpos($number, '.') !== false) {
        $number = rtrim($number, '0'); // 去除小数点后面的零
        $number = rtrim($number, '.'); // 如果小数点后没有数字了，去除小数点
    }

    return $number;
}
function getBotToken(){
    $token = Redis::get('bot_token');
    if(!$token){
        $botInfo = TgBot::query()->where('id', 1)->first();
        $token = $botInfo->bot_token;
        Redis::setex('bot_token',60,$token);
    }
    return $token;

}
