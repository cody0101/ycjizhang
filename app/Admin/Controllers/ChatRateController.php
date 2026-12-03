<?php

namespace App\Admin\Controllers;

use App\Admin\Repositories\ChatRate;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Http\Controllers\AdminController;

class ChatRateController extends AdminController
{
    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        return Grid::make(new ChatRate(['chat']), function (Grid $grid) {
            $grid->column('id')->sortable();
            $grid->column('chat.username','群用户名');
            $grid->column('chat.title','群标题');
            $grid->column('rate');
            $grid->column('type')->using([1 => '入金费率', 2 => '出金费率', 2 => 'U汇率'])->label([
                1 => 'success',
                2 => 'info',
            ]);//类型:1=入金汇率;2=出金汇率
            $grid->column('created_at');
            $grid->column('updated_at')->sortable();

            $grid->filter(function (Grid\Filter $filter) {
                $filter->panel();
                $filter->equal('chat_id','群组')->select('/api/group/lists')->width('400px');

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
        return Show::make($id, new ChatRate(), function (Show $show) {
            $show->field('id');
            $show->field('chat_id');
            $show->field('rate');
            $show->field('type');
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
        return Form::make(new ChatRate(), function (Form $form) {
            $form->display('id');
            $form->text('chat_id');
            $form->text('rate');
            $form->text('type');

            $form->display('created_at');
            $form->display('updated_at');
        });
    }
}
