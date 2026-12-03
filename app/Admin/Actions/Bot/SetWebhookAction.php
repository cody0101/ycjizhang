<?php

namespace App\Admin\Actions\Bot;

use App\Admin\Forms\RechargeForm;
use App\Models\TgBot;
use Dcat\Admin\Traits\LazyWidget;
use Dcat\Admin\Widgets\Modal;
use Dcat\Admin\Grid\RowAction;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use SergiX44\Nutgram\Nutgram;


class SetWebhookAction extends RowAction
{
    use LazyWidget; // 使用异步加载功能


    protected $title = '<button class="btn btn-success">Webhook</button> ';


    public function handle(Request $request)
    {
        $id = $this->getKey();
        $info = TgBot::query()->where('id',$id)->first();
        $bot = new Nutgram($info->bot_token,[
            'api_url'=>env('BASE_BOT_URL'),
            'timeout' => 86400
        ]);

        $domain = 'https://'. $_SERVER['HTTP_HOST'] .'/api/telegram/webhook?bot_id='. $id;

        $res = $bot->setWebhook($domain);
        Log::info(json_encode($res,256));
        if($res){
            return $this->response()
                ->success('设置成功')
                ->refresh();
        }else{
            return $this->response()
                ->error('设置失败');
        }
    }

    /**
     * @return string|void
     */
    public function confirm()
    {
        // return 'Confirm?';
    }

    /**
     * @param Model|Authenticatable|HasPermissions|null $user
     *
     * @return bool
     */
    protected function authorize($user): bool
    {
        return true;
    }

    /**
     * @return array
     */
    protected function parameters()
    {
        return [];
    }
}
