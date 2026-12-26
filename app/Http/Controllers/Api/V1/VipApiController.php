<?php

namespace App\Http\Controllers\Api\V1;

use App\Contracts\VipRepository;
use App\Http\Controllers\Controller;
use App\Http\Resources\VipPlanResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class VipApiController extends Controller
{
    public function plans(VipRepository $vip): AnonymousResourceCollection
    {
        return VipPlanResource::collection($vip->plans())
            ->additional(['meta' => ['demo' => true, 'quarterly_discount' => $vip->quarterlyDiscount()]]);
    }
}
