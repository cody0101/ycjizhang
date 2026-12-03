<?php

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Route;
use Dcat\Admin\Admin;

Admin::routes();

Route::group([
    'prefix'        => config('admin.route.prefix'),
    'namespace'     => config('admin.route.namespace'),
    'middleware'    => config('admin.route.middleware'),
], function (Router $router) {
    $router->prefix('api')->group(function ($router) {
        $router->get('messagerecord', 'Api\MessageRecordController@lists');
        $router->get('user/lists', 'Api\UserController@lists');
        $router->get('group/lists', 'Api\TgGroupController@lists');
    });

    $router->get('/dashboard', 'HomeController@index');
    $router->get('auth/captcha', 'AuthController@captcha');
    $router->get('auth/login', 'AuthController@getLogin');
    $router->post('auth/login', 'AuthController@postLogin');
    $router->resource('users', 'UserController');

    $router->resource('tgusers', 'TgUserController');
    $router->resource('configs', 'ConfigController');
    $router->resource('rechargerecord', 'RechargeRecordController');
    $router->resource('botkeyboard', 'BotKeyboardController');
    $router->resource('tgbot', 'TgBotController');
    $router->resource('tggroup', 'TgGroupController');
    $router->resource('tgbotad', 'TgBotAdController');
    $router->resource('tgbotkeyreply', 'TgBotKeyreplyController');
    $router->resource('chatrate', 'ChatRateController');
    $router->resource('book', 'BookController');
    $router->resource('operator', 'OperatorController');
    $router->resource('renewlog', 'RenewLogController');
    $router->get('/messagerecord/chatView', 'MessageRecordController@chatView');
    $router->resource('messagerecord', 'MessageRecordController');




});
