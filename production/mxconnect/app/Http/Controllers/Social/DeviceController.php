<?php

namespace App\Http\Controllers\Social;

use App\Models\Social\AccountDevice;
use App\Services\Social\DeviceActivityService;
use Illuminate\Http\Request;

/** Lot N2 : la page indique le mode (site / application installée / application Android) et le type de réseau si le navigateur le donne. */
class DeviceController extends SocialController
{
    public function beacon(Request $request, DeviceActivityService $svc)
    {
        $data = $request->validate([
            'mode' => ['nullable', 'in:' . implode(',', array_keys(AccountDevice::MODES))],
            'net' => ['nullable', 'in:' . implode(',', array_keys(AccountDevice::NETWORKS))],
            'eff' => ['nullable', 'in:slow-2g,2g,3g,4g'],
        ]);
        $svc->touch($this->viewer(), $request, array_filter($data));
        $request->session()->put('mx_dev_at', time());

        return response()->noContent();
    }
}
