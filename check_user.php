<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$u = \App\Models\User::first();
if ($u) {
    echo "User: {$u->email} / {$u->user_type}\n";
} else {
    echo "No user found\n";
}