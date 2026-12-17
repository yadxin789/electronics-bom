<?php

namespace ElectronicsBom\Tests\Support;

use Illuminate\Foundation\Auth\User as Authenticatable;

/**
 * 组件层权限测试用的最小用户（包本身不带用户表，宿主才有）。
 */
class TestUser extends Authenticatable
{
    protected $table = 'users';

    protected $guarded = [];

    public $timestamps = false;
}
