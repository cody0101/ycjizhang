<?php

namespace App\Admin\Controllers;

use App\Admin\Repositories\TgGroup;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Http\Controllers\AdminController;

class TgGroupController extends AdminController
{
    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        return Grid::make(new TgGroup(['tguser']), function (Grid $grid) {
            $grid->model()->orderBy('id','desc');
            $grid->column('id')->sortable();
            $grid->column('tg_id','所属用户ID');
            $grid->column('tguser.first_name','所属用户');
            $grid->column('type');
            $grid->column('chat_id');
            $grid->column('username');
            $grid->column('title');
            $grid->column('status')->switch();
            $grid->column('created_at');
            $grid->column('updated_at')->sortable();

            $grid->filter(function (Grid\Filter $filter) {
                // 更改为 panel 布局
                $filter->panel();
                $filter->equal('username', '群用户名')->width('250px');
                $filter->equal('title', '群标题')->width('250px');
                $filter->equal('chat_id', '群id')->width('250px');
            });
            $grid->actions(function (\App\Admin\Actions\TextActions $actions) {
                $actions->disableView();
                $chat_id = $actions->row->chat_id;
                $title = $actions->row->title;
                $actionStr = " <a iframe-extends=true iframe-tab=true target='_blank' href=\"".admin_url('/messagerecord/chatView')."?page=1&chat_id={$chat_id}&title={$title}\"  class=\"text-success\">【{$title}】消息记录</i></a>";
                // append一个操作
                $actions->append($actionStr);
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
        return Show::make($id, new TgGroup(), function (Show $show) {
            $show->field('id');
            $show->field('type');
            $show->field('chat_id');
            $show->field('username');
            $show->field('title');
            $show->field('status');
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
        return Form::make(new TgGroup(), function (Form $form) {
            $form->display('id');
            $form->text('tg_id','所属用户ID');
            $form->text('type');
            $form->text('chat_id');
            $form->text('username');
            $form->text('title');
            $form->text('status');

            $form->display('created_at');
            $form->display('updated_at');
        });
    }
}
