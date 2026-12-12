<?php

namespace App\Services\Payment\Drivers;

final class WechatPayGateway extends UnavailableGateway
{
    protected const NAME = 'WeChat Pay';
}
