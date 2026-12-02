<?php

namespace Modules\GeneralSetting\Http\Controllers\Api;

use Illuminate\Routing\Controller;
use Illuminate\Http\Request;
use Modules\MobileConfiguration\Models\MobileCms;

class HomeController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            'message' => 'Welcome to the GeneralSetting API!'
        ]);
    }

    public function getTermsAndConditions(MobileCms $mobileCms)
    {
        $terms = $mobileCms->newQuery()
            ->with('cmsPage')
            ->where('status', true)
            ->whereHas('cmsPage', fn ($page) => $page
                ->where('slug', 'terms-condition')
                ->where('status', true))
            ->orderBy('position')
            ->orderBy('id')
            ->first();

        return response()->json([
            'terms_and_conditions' => $terms?->cmsPage?->description ?? '',
        ]);
    }
}
