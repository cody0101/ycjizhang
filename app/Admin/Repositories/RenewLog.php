<?php

namespace App\Admin\Repositories;

use App\Models\RenewLog as Model;
use Dcat\Admin\Repositories\EloquentRepository;

class RenewLog extends EloquentRepository
{
    /**
     * Model.
     *
     * @var string
     */
    protected $eloquentClass = Model::class;
}
