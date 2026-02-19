<?php

namespace Modules\Catalog\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Catalog\App\Models\Product;
use Modules\Catalog\App\Models\Brand;
use Illuminate\Support\Str;

class ProductDemoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $brands = Brand::all();
        $brandIds = $brands->pluck('id')->toArray();
        
        $productNames = [
            'Wireless Bluetooth Headphones',
            'Smart Watch Pro',
            'Laptop Stand Aluminum',
            'USB-C Hub Multiport',
            'Mechanical Keyboard RGB',
            'Wireless Mouse Ergonomic',
            'Phone Case Protective',
            'Screen Protector Tempered Glass',
            'Power Bank 20000mAh',
            'Cable Management Kit',
            'Desk Organizer Set',
            'Monitor Stand Adjustable',
            'Webcam HD 1080p',
            'Microphone USB Condenser',
            'Speaker Bluetooth Portable',
            'Tablet Stand Adjustable',
            'Laptop Cooling Pad',
            'Keyboard Wrist Rest',
            'Mouse Pad Gaming',
            'Headphone Stand Wooden',
            'Desk Lamp LED',
            'USB Flash Drive 128GB',
            'External SSD 1TB',
            'HDMI Cable 4K',
            'Ethernet Cable Cat6',
            'Wireless Charger Stand',
            'Car Phone Mount',
            'Phone Ring Holder',
            'Selfie Stick Extendable',
            'Tripod Mini Portable',
            'Action Camera 4K',
            'Drone Mini Foldable',
            'Smart Home Hub',
            'Security Camera WiFi',
            'Smart Light Bulb',
            'Smart Plug WiFi',
            'Robot Vacuum Cleaner',
            'Air Purifier HEPA',
            'Humidifier Ultrasonic',
            'Electric Kettle Glass',
            'Coffee Maker Drip',
            'Blender Personal',
            'Food Processor 500W',
            'Stand Mixer Kitchen',
            'Air Fryer Digital',
            'Rice Cooker 10-Cup',
            'Slow Cooker 6-Quart',
            'Pressure Cooker Electric',
            'Toaster 4-Slice',
            'Microwave Oven Compact',
            'Dishwasher Portable',
            'Washing Machine Compact',
            'Dryer Machine Electric',
            'Iron Steam',
            'Vacuum Cleaner Cordless',
            'Mop Robot',
            'Water Filter Pitcher',
            'Water Bottle Insulated',
            'Lunch Box Stainless',
            'Yoga Mat Premium',
            'Resistance Bands Set',
        ];

        $descriptions = [
            'High-quality product with premium materials and excellent craftsmanship.',
            'Perfect for everyday use with advanced features and modern design.',
            'Durable construction ensures long-lasting performance and reliability.',
            'Innovative design meets functionality for the best user experience.',
            'Premium quality at an affordable price point.',
            'Engineered for performance and built to last.',
            'Stylish design that complements any modern lifestyle.',
            'Advanced technology packed into a sleek, compact design.',
            'Professional-grade quality for demanding applications.',
            'User-friendly design with intuitive controls and features.',
        ];

        $statuses = ['active', 'active', 'active', 'inactive', 'draft']; // 60% active, 20% inactive, 20% draft
        $types = ['simple', 'simple', 'simple', 'simple', 'simple', 'configurable', 'virtual', 'bundle']; // Mostly simple

        for ($i = 0; $i < 60; $i++) {
            $name = $productNames[$i % count($productNames)] . ' ' . ($i + 1);
            $slug = Str::slug($name);
            
            // Random price between 1000 and 50000 (in smallest unit, e.g., cents)
            $price = rand(1000, 50000);
            
            // Random VAT rate: 10%, 20%, or 21%
            $vatRate = [10, 20, 21][rand(0, 2)];
            
            // Random status
            $status = $statuses[rand(0, count($statuses) - 1)];
            
            // Random type (mostly simple)
            $type = $types[rand(0, count($types) - 1)];
            
            // Random brand or null
            $brandId = !empty($brandIds) ? $brandIds[rand(0, count($brandIds) - 1)] : null;
            
            // Random SKU
            $sku = 'SKU-' . strtoupper(Str::random(8)) . '-' . ($i + 1);
            
            // Description
            $description = $descriptions[rand(0, count($descriptions) - 1)];
            
            Product::create([
                'name' => [
                    'en' => $name,
                    'sr' => $name . ' (Serbian)',
                ],
                'slug' => [
                    'en' => $slug,
                    'sr' => $slug . '-sr',
                ],
                'description' => [
                    'en' => $description,
                    'sr' => $description . ' (Serbian translation)',
                ],
                'sku' => $sku,
                'type' => $type,
                'price' => $price,
                'vat_rate' => $vatRate,
                'status' => $status,
                'brand_id' => $brandId,
                'meta_title' => [
                    'en' => $name . ' - Buy Online',
                    'sr' => $name . ' - Kupi Online',
                ],
                'meta_description' => [
                    'en' => $description . ' Order now with free shipping!',
                    'sr' => $description . ' Naruči sada sa besplatnom dostavom!',
                ],
            ]);
        }

        $this->command->info('Created 60 demo products successfully!');
    }
}
