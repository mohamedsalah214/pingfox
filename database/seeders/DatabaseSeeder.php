<?php

namespace Database\Seeders;

use App\Enums\MonitorType;
use App\Models\Monitor;
use App\Models\StatusPage;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Demo data for local development: `php artisan db:seed`.
 * Signs in with admin@pingfox.test / password.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@pingfox.test'],
            ['name' => 'Admin', 'password' => 'password'],
        );

        $monitors = collect([
            ['name' => 'Google', 'type' => MonitorType::Http, 'url' => 'https://www.google.com'],
            ['name' => 'GitHub', 'type' => MonitorType::Keyword, 'url' => 'https://github.com', 'keyword' => 'GitHub'],
            ['name' => 'Cloudflare DNS', 'type' => MonitorType::Port, 'host' => '1.1.1.1', 'port' => 53],
            ['name' => 'Google DNS', 'type' => MonitorType::Ping, 'host' => '8.8.8.8'],
        ])->map(fn (array $data) => Monitor::firstOrCreate(['name' => $data['name']], $data));

        $page = StatusPage::firstOrCreate(
            ['slug' => 'demo'],
            ['title' => 'Service status', 'description' => 'A demo status page from Pingfox'],
        );

        $page->monitors()->syncWithoutDetaching($monitors->pluck('id'));
    }
}
