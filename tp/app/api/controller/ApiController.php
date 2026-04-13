<?php

namespace app\api\controller;

use app\api\ApiResponse;
use app\BaseController;

/**
 * API 基础控制器
 */
abstract class ApiController extends BaseController
{
    use ApiResponse;
}
