<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'category' => 'networking',
                'name' => 'MikroTik hEX RB750Gr3',
                'slug' => 'mikrotik-hex-rb750gr3',
                'sku' => 'MKT-RB750GR3',
                'brand' => 'MikroTik',
                'description' => 'Router jaringan MikroTik untuk kebutuhan jaringan skala kecil dan menengah.',
                'price' => 850000,
                'stock' => 20,
                'warranty' => 'Garansi sesuai ketentuan supplier',
            ],
            [
                'category' => 'networking',
                'name' => 'TP-Link TL-SG1016D',
                'slug' => 'tp-link-tl-sg1016d',
                'sku' => 'TPL-SG1016D',
                'brand' => 'TP-Link',
                'description' => 'Switch Ethernet 16 port untuk kebutuhan jaringan lokal.',
                'price' => 1200000,
                'stock' => 15,
                'warranty' => 'Garansi sesuai ketentuan supplier',
            ],
            [
                'category' => 'networking',
                'name' => 'Ubiquiti UniFi U6+',
                'slug' => 'ubiquiti-unifi-u6-plus',
                'sku' => 'UBQ-U6PLUS',
                'brand' => 'Ubiquiti',
                'description' => 'Wireless access point untuk jaringan Wi-Fi.',
                'price' => 2100000,
                'stock' => 10,
                'warranty' => 'Garansi sesuai ketentuan supplier',
            ],
            [
                'category' => 'server',
                'name' => 'Dell PowerEdge Server',
                'slug' => 'dell-poweredge-server',
                'sku' => 'DLL-PWR-001',
                'brand' => 'Dell',
                'description' => 'Perangkat server untuk kebutuhan infrastruktur IT.',
                'price' => 25000000,
                'stock' => 5,
                'warranty' => 'Garansi sesuai ketentuan supplier',
            ],
            [
                'category' => 'accessories',
                'name' => 'TP-Link USB to Ethernet Adapter',
                'slug' => 'tp-link-usb-ethernet-adapter',
                'sku' => 'TPL-USBETH-001',
                'brand' => 'TP-Link',
                'description' => 'Adaptor USB untuk konektivitas Ethernet.',
                'price' => 150000,
                'stock' => 30,
                'warranty' => 'Garansi sesuai ketentuan supplier',
            ],
            [
                'category' => 'storage',
                'name' => 'Samsung 870 EVO 500GB',
                'slug' => 'samsung-870-evo-500gb',
                'sku' => 'SAM-870EVO500',
                'brand' => 'Samsung',
                'description' => 'SSD SATA untuk penyimpanan data komputer.',
                'price' => 950000,
                'stock' => 12,
                'warranty' => 'Garansi sesuai ketentuan supplier',
            ],
        ];

        foreach ($products as $data) {
            $category = Category::where(
                'slug',
                $data['category']
            )->firstOrFail();

            unset($data['category']);

            Product::updateOrCreate(
                ['sku' => $data['sku']],
                array_merge($data, [
                    'category_id' => $category->id,
                    'is_active' => true,
                ])
            );
        }
    }
}
