<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_seos', function (Blueprint $table) {
            $table->id();
            $table->string('page_key', 64)->unique();
            $table->string('label', 120);
            $table->string('path', 255);
            $table->string('meta_title', 255)->nullable();
            $table->string('meta_description', 500)->nullable();
            $table->string('h1', 255)->nullable();
            $table->string('h2', 255)->nullable();
            $table->text('crawl_description')->nullable();
            $table->timestamps();
        });

        $now = now();
        $rows = [
            [
                'page_key' => 'about',
                'label' => 'About',
                'path' => '/about',
                'meta_title' => 'About Dhirago | Luxury Indian Menswear Brand from Udaipur',
                'meta_description' => 'About Dhirago Fashion — a luxury Indian menswear brand from Udaipur making premium men\'s shirts with traditional textiles, hand embroidery, and timeless craft.',
                'h1' => 'About Dhirago — Luxury Indian Menswear Brand',
                'h2' => 'Our story and craft philosophy',
                'crawl_description' => 'Dhirago (Dhirago Fashion Private Limited) is a luxury Indian menswear brand based in Udaipur. We craft premium men\'s shirts that celebrate simplicity, comfort, and well-considered details—shaped in stillness and refined through time.',
            ],
            [
                'page_key' => 'handwork',
                'label' => 'Handwork',
                'path' => '/handwork',
                'meta_title' => 'Hand Embroidery & Craft | Dhirago',
                'meta_description' => 'Explore Dhirago hand embroidery—Sashiko, Kantha, and Tangaliya-inspired detailing crafted by skilled artisans.',
                'h1' => null,
                'h2' => 'The handwork behind every garment',
                'crawl_description' => 'From khakha pinning to adda embroidery, discover how Dhirago handwork is made with patience and precision.',
            ],
            [
                'page_key' => 'timeless',
                'label' => 'Timeless',
                'path' => '/timeless',
                'meta_title' => 'Timeless Design | Dhirago',
                'meta_description' => 'Explore Dhirago’s timeless perspective—beauty that deepens with wear, age, and lived-in character.',
                'h1' => 'Timeless Design at Dhirago',
                'h2' => 'Beauty that grows with time',
                'crawl_description' => 'A reflection on character, patina, and garments made to gather meaning as they are worn and kept.',
            ],
            [
                'page_key' => 'contact',
                'label' => 'Contact',
                'path' => '/contact',
                'meta_title' => 'Contact Dhirago Menswear | Customer Support India',
                'meta_description' => 'Contact Dhirago menswear for orders, product questions, and support. Email contact@dhirago.com or WhatsApp for help with premium men\'s shirts.',
                'h1' => null,
                'h2' => 'Get in touch with Dhirago',
                'crawl_description' => 'Reach the Dhirago Fashion team for product details, orders, shipping, and care guidance for premium men\'s shirts in India.',
            ],
            [
                'page_key' => 'faq',
                'label' => 'FAQ',
                'path' => '/faq',
                'meta_title' => 'FAQ | Dhirago Menswear',
                'meta_description' => 'Frequently asked questions about Dhirago shirts, sizing, shipping, returns, and product care.',
                'h1' => null,
                'h2' => 'Helpful answers for shopping with Dhirago',
                'crawl_description' => 'Find answers on sizing, shipping, returns, fabrics, and caring for your Dhirago garments.',
            ],
            [
                'page_key' => 'privacy',
                'label' => 'Privacy Policy',
                'path' => '/privacy',
                'meta_title' => 'Privacy Policy | Dhirago',
                'meta_description' => 'Read how Dhirago collects, uses, and protects your personal information when you shop with us.',
                'h1' => null,
                'h2' => 'How we protect your data',
                'crawl_description' => 'Our privacy policy explains personal data use, cookies, and your rights when using dhirago.com.',
            ],
            [
                'page_key' => 'shipping',
                'label' => 'Shipping & Returns',
                'path' => '/shipping-and-return',
                'meta_title' => 'Shipping & Returns | Dhirago',
                'meta_description' => 'Learn about Dhirago shipping timelines, delivery, exchanges, and return guidelines for orders in India.',
                'h1' => null,
                'h2' => 'Delivery and return guidelines',
                'crawl_description' => 'Shipping timelines, delivery expectations, and how to return or exchange Dhirago orders.',
            ],
            [
                'page_key' => 'terms',
                'label' => 'Terms & Conditions',
                'path' => '/terms-conditions',
                'meta_title' => 'Terms & Conditions | Dhirago',
                'meta_description' => 'Terms and conditions for shopping on Dhirago—orders, payments, usage of the website, and policies.',
                'h1' => null,
                'h2' => 'Website and purchase terms',
                'crawl_description' => 'The terms that apply when browsing and purchasing from Dhirago online.',
            ],
            [
                'page_key' => 'linen',
                'label' => 'Linen',
                'path' => '/linen',
                'meta_title' => 'Linen Menswear | Dhirago',
                'meta_description' => 'Discover Dhirago linen menswear—natural fabrics, refined construction, and lasting comfort.',
                'h1' => null,
                'h2' => 'Natural linen, thoughtfully made',
                'crawl_description' => 'Dhirago linen pieces prioritise comfort, breathability, and enduring craft.',
            ],
            [
                'page_key' => 'essence',
                'label' => 'Essence',
                'path' => '/essence',
                'meta_title' => 'The Essence of Dhirago',
                'meta_description' => 'The essence of Dhirago—slow living, traditional textiles, and menswear refined through craft and time.',
                'h1' => null,
                'h2' => 'What Dhirago stands for',
                'crawl_description' => 'A quieter approach to luxury menswear rooted in material honesty and handmade detail.',
            ],
            [
                'page_key' => 'productCare',
                'label' => 'Product Care',
                'path' => '/product-care',
                'meta_title' => 'Product Care Guide | Dhirago',
                'meta_description' => 'Care guides for Dhirago cotton, linen, silk, modal, and lycra garments—wash, dry, iron, and avoid tips.',
                'h1' => 'Product Care Guide',
                'h2' => 'How to care for your Dhirago garments',
                'crawl_description' => 'Fabric-specific washing, drying, ironing, and care advice to help your pieces last.',
            ],
            [
                'page_key' => 'betterMaterials',
                'label' => 'Better Materials',
                'path' => '/pages/better-materials',
                'meta_title' => 'Better Materials | Dhirago',
                'meta_description' => 'Learn about Dhirago’s better materials—linen, kala cotton, and fabrics chosen for comfort and longevity.',
                'h1' => null,
                'h2' => 'Materials that shape every garment',
                'crawl_description' => 'True craftsmanship starts with the material—chosen with care for wearer and world.',
            ],
            [
                'page_key' => 'home',
                'label' => 'Home',
                'path' => '/',
                'meta_title' => 'Dhirago | Luxury Indian Menswear',
                'meta_description' => 'Discover Dhirago, a luxury Indian menswear brand offering premium shirts, jackets, and handcrafted garments with natural fabrics and timeless design.',
                'h1' => null,
                'h2' => null,
                'crawl_description' => 'Dhirago Fashion is a luxury Indian menswear brand from Udaipur. We craft premium shirts, jackets, and timeless garments with natural fabrics, hand embroidery, block printing, and thoughtful design.',
            ],
        ];

        foreach ($rows as &$row) {
            $row['created_at'] = $now;
            $row['updated_at'] = $now;
        }
        unset($row);

        DB::table('page_seos')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('page_seos');
    }
};
