<?php

namespace App\Admin\Controllers;

use App\Admin\Repositories\Operator;
use Dcat\Admin\Form;
use Dcat\Admin\Grid;
use Dcat\Admin\Show;
use Dcat\Admin\Http\Controllers\AdminController;

class OperatorController extends AdminController
{
    /**
     * Make a grid builder.
     *
     * @return Grid
     */
    protected function grid()
    {
        return Grid::make(new Operator(['tguser','chat']), function (Grid $grid) {
            $grid->model()->orderBy('id','desc');
            $grid->column('id')->sortable();
            $grid->column('op_username')->label();
            $grid->column('tg_id','授权用户ID');
            $grid->column('tguser.username','授权用户名');
            $grid->column('tguser.first_name','授权用户昵称');
            $grid->column('chat_id','群ID');
            $grid->column('chat.username','群用户名');
            $grid->column('chat.title','群标题');
            $grid->column('created_at');
            $grid->column('updated_at')->sortable();

            $grid->filter(function (Grid\Filter $filter) {
                // 更改为 panel 布局
                $filter->panel();
                $filter->equal('op_username')->width('300px');
                $filter->equal('tg_id','用户')->select('/api/user/lists')->width('400px');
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
        return Show::make($id, new Operator(), function (Show $show) {
            $show->field('id');
            $show->field('tg_id');
            $show->field('op_username');
            $show->field('chat_id');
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
        return Form::make(new Operator(), function (Form $form) {
            $form->display('id');
            $form->text('tg_id');
            $form->text('op_username');
            $form->text('chat_id');

            $form->display('created_at');
            $form->display('updated_at');
        });
    }
}
