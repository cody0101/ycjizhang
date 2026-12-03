<?php

namespace App\Services;

use App\Constants\TrcToken;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ServerException;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;
use SergiX44\Nutgram\Telegram\Attributes\ParseMode;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardButton;
use SergiX44\Nutgram\Telegram\Types\Keyboard\InlineKeyboardMarkup;

class TrcService
{

    public static function request($address, $start = 0, $limit = 20, $contract = TrcToken::USDT)
    {
        $http = new Client([
            // Base URI is used with relative requests
            'base_uri' => 'https://apilist.tronscan.org',
            // You can set any number of default request options.
            'timeout' => 30,
        ]);
        $headers = [];
        if (ConfigService::getConfig('tron_key')) {
            $headers = [
                'TRON-PRO-API-KEY' => ConfigService::getConfig('tron_key')
            ];
        }

        $params = [
            'start' => $start,
            'limit' => $limit,
            'sort' => '-timestamp',
            'count' => 'true',
            'address' => $contract,
//            'fromAddress'=>$address,
//            'toAddress' => $address,
            'relatedAddress' => $address,
        ];
        $api = '/api/token_trc20/transfers';

        $api .= '?' . http_build_query($params);
        try {
            $response = $http->get($api, $headers);
        } catch (\Throwable $throwable) {
            if ($throwable instanceof ClientException) {
                //4XX  异常
                add_log('ClientException==' . $throwable, '第三方请求4xx异常', 'business_err/err');
                return ['status' => 0, 'msg' => '业务异常'];
            }
            if ($throwable instanceof ServerException) {
                //5XX  异常
                add_log('ServerException==' . $throwable, '第三方请求5xx异常', 'business_err/err');
                return ['status' => 0, 'msg' => '第三方服务器异常'];
            }
            throw new \Exception('HTTP网络异常');
        }
        $body = $response->getBody();

        try {
            $result = json_decode((string)$body, true);
        } catch (\Exception $e) {
            $msg = $e->getMessage();
            //json解析错误
            return ['status' => 0, 'msg' => $msg];
        }

        return ['status' => 1, 'data' => $result];


    }

    public static function zhuanokxc2c(Nutgram $bot, $method, $amount)
    {

        try {
            $res = $bot->sendMessage("正在查询...");
            $method = strtolower($method);
            $c2cRs = self::queryokxc2ctext($method);
            $replytext = $c2cRs['text'];
            $priceArr = $c2cRs['array'];
            $rate = $priceArr[2];
            $cal = round($amount / $rate, 2);
            $replytext .= "\n当前设置：3档｜微调0.00｜费率0%
设置：/usdt

币数 ：{$amount} ÷ {$rate} = <code>{$cal}</code> USDT";
            try {
                $bot->editMessageText($replytext, ['parse_mode' => ParseMode::HTML, 'message_id' => $res->message_id, 'chat_id' => $bot->chatId()]);
            } catch (\Exception $e) {
                Log::error($e);
            }
        } catch (\Exception $e) {
            Log::error($e);
        }

    }

    public static function queryokxc2c(Nutgram $bot, $message, $isEdit = 0)
    {
        try {
            $res = $bot->sendMessage("正在查询...");
            $method = strtolower(trim(str_replace('l', '', $message)));
            $c2cRs = self::queryokxc2ctext($method);
            $replytext = $c2cRs['text'];

            $replytext .= "\n" . self::getquerycommand();
            try {
                $bot->editMessageText($replytext, ['parse_mode' => ParseMode::HTML, 'message_id' => $res->message_id, 'chat_id' => $bot->chatId()]);
            } catch (\Exception $e) {
                Log::error($e);
            }
        } catch (\Exception $e) {
            Log::error($e);
        }

    }

    public static function getquerycommand()
    {
        $text = '命令：
la  所有类型买价
lk  银行卡买价
lz  支付宝买价
lw  微信买价
lmk  银行卡卖价
lmz  支付宝卖价
lmw  微信卖价';
        return $text;
    }


    // 查询欧意c2c价格
    public static function queryokxc2ctext($method)
    {
        #异常处理
        if (str_contains($method, 'm')) {
            $side = 'buy';
            $sideText = '卖出';
        } else {
            $side = 'sell';
            $sideText = '购买';
        }
        if ($method == 'a') {
            $paymentMethod = 'all';
            $queryName = '所有类型';
        } elseif ($method == 'k') {
            $paymentMethod = 'bank';
            $queryName = '银行卡';
        } elseif ($method == 'z') {
            $paymentMethod = 'aliPay';
            $queryName = '支付宝';
        } elseif ($method == 'w') {
            $paymentMethod = 'wxPay';
            $queryName = '微信';
        } elseif ($method == 'mk') {
            $paymentMethod = 'bank';
            $queryName = '银行卡';
        } elseif ($method == 'mz') {
            $paymentMethod = 'aliPay';
            $queryName = '支付宝';
        } elseif ($method == 'mw') {
            $paymentMethod = 'wxPay';
            $queryName = '微信';
        } else {
            return '请输入正确参数:la,lk,lz,lw,lmk,lmz,lmw';
        }
        $now = time();
        $queryparams = "quoteCurrency=CNY&baseCurrency=USDT&side={$side}&paymentMethod={$paymentMethod}&userType=all&showTrade=false&showFollow=false&showAlreadyTraded=false&isAbleFilter=false&receivingAds=false&t={$now}";
        $url = 'https://www.okx.com/v3/c2c/tradingOrders/books?' . $queryparams;

        try {
            $env = env('APP_ENV');
            $init = [
                'timeout' => 30
            ];
            if ($env == 'local') {
                $init['proxy'] = [
                    'http' => 'http://127.0.0.1:33210', // 使用 http 代理
                    'https' => 'http://127.0.0.1:33210', // 使用 https 代理
                ];
            }
            $http = new Client($init);
            $response = $http->get($url);
            $body = $response->getBody();

            if (empty($body)) {
                $returnlist = "查询结果：查询失败\n" . "查询时间：" . now()->toDateTimeString();
            } else {
                $res = json_decode((string)$body, true);
                $array = [];
                if ($res['code'] == 0) {
                    $returnlist = "当前欧易-{$queryName}USDT{$sideText}价\n";
                    $ico = array('0' => '1️⃣', '1' => '2️⃣', '2' => '3️⃣', '3' => '4️⃣', '4' => '5️⃣', '5' => '6️⃣', '6' => '7️⃣', '7' => '8️⃣', '8' => '9️⃣', '9' => '🔟');

                    for ($i = 0; $i < 10; $i++) {

                        $startNum = $side == 'buy' ? '卖' : '买';
                        $num = $i + 1;
                        $returnlist = $returnlist
                            . "{$startNum}{$num}：" . " " . $res['data'][$side][$i]['price'] . "\n";
                        $array[] = $res['data'][$side][$i]['price'];
                    }
                } else {
                    $returnlist = "查询结果：查询失败2\n" . "查询时间：" . now()->toDateTimeString();
                }
            }
            return ['text' => $returnlist, 'array' => $array];

        } catch (\Exception $e) {
            Log::error($e);

            return '请求欧易网络异常';
        }

    }
}
