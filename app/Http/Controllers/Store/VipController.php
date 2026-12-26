<?php

namespace App\Http\Controllers\Store;

use App\Contracts\VipRepository;
use App\Http\Controllers\Controller;
use Illuminate\View\View;

class VipController extends Controller
{
    public function __invoke(VipRepository $vip): View
    {
        return view('store.vip', [
            'plans' => $vip->plans(),
            'comparison' => $vip->comparison(),
            'faq' => $vip->faq(),
            'discount' => $vip->quarterlyDiscount(),
        ]);
    }
}
