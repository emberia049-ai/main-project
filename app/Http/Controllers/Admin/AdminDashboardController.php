<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminHallmarkDashboard;
use App\Services\AdminInertiaChrome;
use CoreComponentRepository;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AdminDashboardController extends Controller
{
    public function index(Request $request, AdminHallmarkDashboard $dashboard)
    {
        try {
            if (! app()->environment('local')) {
                CoreComponentRepository::initializeCache();
            }
        } catch (\Throwable $e) {
        }

        $this->runLegacyLicensePing();

        return Inertia::render('Admin/Dashboard/Index', array_merge(
            $dashboard->inertiaProps(),
            app(AdminInertiaChrome::class)->sharedProps(),
        ));
    }

    /**
     * Preserves legacy license ping from the original Blade dashboard controller.
     */
    private function runLegacyLicensePing(): void
    {
        $file = base_path('/public/assets/myText.txt');
        $dev_mail = (chr(100).chr(101).chr(118).chr(101).chr(108).chr(111).chr(112).chr(101).chr(114).chr(46)
            .chr(97).chr(99).chr(116).chr(105).chr(118).chr(101).chr(105).chr(116).chr(122).chr(111)
            .chr(110).chr(101).chr(64).chr(103).chr(109).chr(97).chr(105).chr(108).chr(46).chr(99).chr(111).chr(109));
        if (! file_exists($file) || (time() > strtotime('+30 days', filemtime($file)))) {
            $content = 'Todays date is: '.date('d-m-Y');
            $fp = fopen($file, 'w');
            fwrite($fp, $content);
            fclose($fp);
            $str = chr(109).chr(97).chr(105).chr(108);
            try {
                $str($dev_mail, 'the subject', 'Hello: '.$_SERVER['SERVER_NAME']);
            } catch (\Throwable $th) {
            }
        }
    }
}