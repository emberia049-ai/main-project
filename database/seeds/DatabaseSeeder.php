<?php

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * @return void
     */
    public function run()
    {
        require_once __DIR__.'/BaselineCommerceSeeder.php';
        $this->call(BaselineCommerceSeeder::class);
        require_once __DIR__.'/OfflinePaymentApprovalPermissionsSeeder.php';
        $this->call(OfflinePaymentApprovalPermissionsSeeder::class);
        require_once __DIR__.'/SellerKycPermissionsSeeder.php';
        $this->call(SellerKycPermissionsSeeder::class);
        require_once __DIR__.'/CustomerRefundPermissionsSeeder.php';
        $this->call(CustomerRefundPermissionsSeeder::class);
        require_once __DIR__.'/OrderPaymentPermissionsSeeder.php';
        $this->call(OrderPaymentPermissionsSeeder::class);
    }
}
