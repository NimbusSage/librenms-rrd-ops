<?php

namespace NimbusSage\LibrenmsRrdOps\Http\Controllers;

use Illuminate\Contracts\View\View;

final class DashboardController
{
    public function __invoke(): View
    {
        return view('rrd-ops::dashboard', [
            'title' => 'RRD Ops',
        ]);
    }
}
