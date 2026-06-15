<?php

namespace Database\Seeders;

use App\Models\TemplateBuilder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class TemplateBuilderSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            [
                'template_name' => 'Education / Course Promotion',
                'template_type' => 'education_course',
                'category' => 'marketing',
                'channel' => 'email',
                'heading' => 'Step Into Leadership with IIM Indore',
                'body_content' => 'Hi {{name}}, build stronger management skills with {{course_name}}. This programme is designed for professionals who want structured learning, leadership clarity, and practical business confidence.',
                'cta_button_text' => 'Apply Now',
                'cta_button_link' => '{{cta_link}}',
                'variables' => ['name', 'course_name', 'cta_link'],
            ],
            [
                'template_name' => 'Password Reset',
                'template_type' => 'transactional_email',
                'category' => 'transactional',
                'channel' => 'email',
                'heading' => 'Your password reset request',
                'body_content' => 'Hi {{name}}, we received a request to reset your password. Use the button below to continue. If this was not you, you can ignore this message.',
                'cta_button_text' => 'Log in',
                'cta_button_link' => '{{cta_link}}',
                'variables' => ['name', 'cta_link'],
            ],
            [
                'template_name' => 'Feedback Email',
                'template_type' => 'feedback_email',
                'category' => 'feedback',
                'channel' => 'email',
                'heading' => 'Tell Us What You Think',
                'body_content' => 'Hi {{name}}, your feedback helps {{company}} improve. Please share a quick note about your recent experience so our team can keep improving.',
                'cta_button_text' => 'Share your thoughts',
                'cta_button_link' => '{{cta_link}}',
                'variables' => ['name', 'company', 'cta_link'],
            ],
            [
                'template_name' => 'Real Estate Promotion',
                'template_type' => 'real_estate',
                'category' => 'offer',
                'channel' => 'email',
                'heading' => '3 & 4 BHK Residences Starts at {{price}}*',
                'body_content' => 'Hi {{name}}, explore premium residences in {{location}} with strong connectivity, thoughtful amenities, and limited inventory for serious buyers.',
                'cta_button_text' => 'Learn More',
                'cta_button_link' => '{{cta_link}}',
                'variables' => ['name', 'price', 'location', 'cta_link'],
            ],
            [
                'template_name' => 'SaaS Upgrade Campaign',
                'template_type' => 'saas_upgrade',
                'category' => 'marketing',
                'channel' => 'email',
                'heading' => 'Midnight tonight: Your AI goes away',
                'body_content' => 'Hi {{name}}, your current access for {{company}} is changing soon. Upgrade now to keep advanced AI features, automation, and priority workflows active.',
                'cta_button_text' => 'Upgrade Now',
                'cta_button_link' => '{{cta_link}}',
                'variables' => ['name', 'company', 'cta_link'],
            ],
            [
                'template_name' => 'Restaurant Weekend Offer',
                'template_type' => 'restaurant_marketing',
                'category' => 'offer',
                'channel' => 'whatsapp',
                'heading' => 'Weekend plan ready?',
                'body_content' => 'Hi {{name}}, {{restaurant_name}} has a weekend offer for you: {{offer_details}}. Reserve your table and enjoy a relaxed meal with friends or family.',
                'cta_button_text' => 'Book Table',
                'cta_button_link' => '{{cta_link}}',
                'variables' => ['name', 'restaurant_name', 'offer_details', 'cta_link'],
            ],
            [
                'template_name' => 'Ecommerce Promotion',
                'template_type' => 'ecommerce_promotion',
                'category' => 'offer',
                'channel' => 'email',
                'heading' => 'Special Sale is Live',
                'body_content' => 'Hi {{name}}, our special sale is now live. Explore selected products, limited offers, and fast checkout before the best deals are gone.',
                'cta_button_text' => 'Shop Now',
                'cta_button_link' => '{{cta_link}}',
                'variables' => ['name', 'cta_link'],
            ],
        ];

        foreach ($templates as $template) {
            TemplateBuilder::updateOrCreate(
                ['slug' => Str::slug($template['template_name'])],
                $template + [
                    'slug' => Str::slug($template['template_name']),
                    'status' => 'active',
                    'footer_content' => 'You are receiving this because you interacted with {{company}}.',
                ],
            );
        }
    }
}
