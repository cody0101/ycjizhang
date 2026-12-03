<?php

namespace App\Admin\Controllers;

use App\Admin\Repositories\TgBotKeyreply;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Http\Controllers\AdminController;

class TgBotKeyreplyController extends AdminController
{
    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        return Grid::make(new TgBotKeyreply(['bot']), function (Grid $grid) {
            $grid->setActionClass(\App\Admin\Actions\TextActions::class);
            $grid->model()->orderBy('id','desc');
            $grid->column('id')->sortable();
            $grid->column('bot.bot_username','机器人');
            $grid->column('key_type')->using(admin_trans('tg-bot-keyreply.options.key_type'));
            $grid->column('monitor_word');
            $grid->column('reply_photo')->image();
            $grid->column('reply_content');
            $grid->column('opt_type')->using(admin_trans('tg-bot-keyreply.options.opt_type'));
            $grid->column('status')->switch('', true);
//            $grid->column('create_by');
//            $grid->column('update_by');
            $grid->column('del_time');
            $grid->column('created_at');
            $grid->column('updated_at')->sortable();

            $grid->filter(function (Grid\Filter $filter) {
                $filter->panel();
                $filter->equal('key_type')->select(admin_trans('tg-bot-keyreply.options.key_type'))->width('250px');
                $filter->equal('opt_type')->select(admin_trans('tg-bot-keyreply.options.opt_type'))->width('250px');
                $filter->equal('status')->select(admin_trans('tg-bot-keyreply.options.status'))->width('180px');

            });
            $grid->actions(function (\App\Admin\Actions\TextActions $actions) {

            });
        });
    }

    /**
     * Make a show builder.
     *
     * @param mixed $id
     *
     * @return Show
     */
    protected function detail($id)
    {
        return Show::make($id, new TgBotKeyreply(), function (Show $show) {
            $show->field('id');
            $show->field('bot_id');
            $show->field('key_type');
            $show->field('monitor_word');
            $show->field('reply_photo');
            $show->field('reply_content');
            $show->field('opt_type');
            $show->field('status');
            $show->field('create_by');
            $show->field('update_by');
            $show->field('created_at');
            $show->field('updated_at');
        });
    }

    /**
     * Make a form builder.
     *
     * @return Form
     */
    protected function form()
    {
        return Form::make(new TgBotKeyreply(), function (Form $form) {
            $form->display('id');
            $form->select('bot_id','机器人')->required()->options('/api/bot/lists')->default(1);
            $form->select('key_type')->options(admin_trans('tg-bot-keyreply.options.key_type'))->default(1);

            $form->text('monitor_word')->help('多个英文逗号隔开')->required();
            $form->image('reply_photo')->uniqueName()->autoUpload();
            $form->textarea('reply_content');
            $form->select('opt_type')->required()->options(admin_trans('tg-bot-keyreply.options.opt_type'))->default(1);
            $form->radio('status')->options(admin_trans('tg-bot-keyreply.options.status'))->default(1);
            $form->number('del_time')->help('删除消息时间（秒），不删除填0')->default(0);
            $form->table('reply_markup', function ($table) {
                $table->text('text','按钮文字')->required();
                $table->text('url','按钮链接')->rules('nullable|url', [
                    'url' => '链接格式错误',
                ]);
                $table->text('callback_data','回调内容')->maxLength(64, '不能超过64个字符');
                $table->text('line','显示行')->type('number')->attribute('min', 1)
                    ->attribute('max', 10)->required();
            })->saving(function ($v) {
                return json_encode($v,256);
            });
            $form->display('tips','内联键盘说明')->value("<b>链接：</b>表示按钮链接，格式:https://t.me/xxx;<br><b>回调内容：</b>表示回调内容,只能是代码中监控的内容，其他内容无效;<br><b>显示行：</b>表示按钮显示在第几行，一行最多5个按钮，最多10行<br><b>！！注意：</b>链接和回调内容只能填一个");
            $form->display('created_at');
            $form->display('updated_at');
        });
    }
}
