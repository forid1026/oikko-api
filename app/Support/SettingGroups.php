<?php

namespace App\Support;

/**
 * The editable settings pages. Each field uses the same definition as the admin forms (see resources/views/admin/fields).
 * Defaults are the values the Nuxt site had in app/data/*.ts.
 */
class SettingGroups
{
    public static function all(): array
    {
        return [
            'site' => [
                'title'  => 'Site settings',
                'icon'   => 'gear',
                'intro'  => 'Name, contact details and links used across the website.',
                'fields' => [
                    ['name' => 'name', 'label' => 'Site name', 'type' => 'text', 'section' => 'General', 'default' => 'ঐক্য', 'rules' => ['required', 'string', 'max:100']],
                    ['name' => 'name_en', 'label' => 'Site name (English)', 'type' => 'text', 'section' => 'General', 'default' => 'Oikko'],
                    ['name' => 'tagline', 'label' => 'Tagline', 'type' => 'text', 'section' => 'General', 'default' => '২০১৫ থেকে মানবতার পাশে'],
                    ['name' => 'description', 'label' => 'Short description', 'type' => 'textarea', 'section' => 'General', 'hint' => 'Used for the home page meta description and the footer.', 'default' => 'ঐক্য একটি অলাভজনক স্বেচ্ছাসেবী সংগঠন। ২০১৫ সাল থেকে আমরা সারা বাংলাদেশে সুবিধাবঞ্চিত মানুষের পাশে আছি।'],
                    ['name' => 'founded_year', 'label' => 'Founded year', 'type' => 'number', 'section' => 'General', 'default' => 2015],
                    ['name' => 'registration', 'label' => 'Registration number', 'type' => 'text', 'section' => 'General', 'hint' => 'Empty = not shown on the website.', 'default' => ''],
                    ['name' => 'url', 'label' => 'Website address', 'type' => 'url', 'section' => 'General', 'default' => 'https://oikko-awo.com'],

                    ['name' => 'address', 'label' => 'Address', 'type' => 'text', 'section' => 'Contact', 'default' => 'তেঁতুলিয়া, পঞ্চগড়, বাংলাদেশ'],
                    ['name' => 'email', 'label' => 'Email', 'type' => 'email', 'section' => 'Contact', 'default' => 'oikko.awo@gmail.com', 'hint' => 'Website forms are also emailed here when MAIL_* is set in .env.'],
                    ['name' => 'phone_display', 'label' => 'Phone (as shown)', 'type' => 'text', 'section' => 'Contact', 'default' => '০১৭৩৮-৭৩৩৭৪৫'],
                    ['name' => 'phone_href', 'label' => 'Phone (for calling)', 'type' => 'text', 'section' => 'Contact', 'default' => '+8801738733745', 'hint' => 'English digits with country code, e.g. +8801XXXXXXXXX.'],

                    ['name' => 'facebook_page', 'label' => 'Facebook page', 'type' => 'url', 'section' => 'Links', 'default' => 'https://www.facebook.com/oikko.awo'],
                    ['name' => 'facebook_group', 'label' => 'Facebook group', 'type' => 'url', 'section' => 'Links', 'default' => 'https://www.facebook.com/groups/oikko.awo/'],
                    ['name' => 'maps_link', 'label' => 'Google Maps link', 'type' => 'url', 'section' => 'Links', 'default' => 'https://maps.app.goo.gl/CsD2N77kZBs8Wsvy9'],
                    ['name' => 'maps_embed', 'label' => 'Google Maps embed URL', 'type' => 'url', 'section' => 'Links', 'default' => 'https://maps.google.com/maps?q=26.4990448,88.4583334&hl=bn&z=16&output=embed'],

                    ['name' => 'logo', 'label' => 'Logo', 'type' => 'image', 'col' => 'side', 'section' => 'Images', 'folder' => 'settings'],
                    ['name' => 'og_image', 'label' => 'Default share image', 'type' => 'image', 'col' => 'side', 'section' => 'Images', 'folder' => 'settings', 'hint' => '1200 × 630, shown when a page is shared on Facebook.'],

                    ['name' => 'stats_people', 'label' => 'People helped', 'type' => 'number', 'col' => 'side', 'section' => 'Numbers on the home page', 'default' => 3000],
                    ['name' => 'stats_members', 'label' => 'Members', 'type' => 'number', 'col' => 'side', 'section' => 'Numbers on the home page', 'default' => 100],

                    ['name' => 'video_youtube_id', 'label' => 'YouTube video ID', 'type' => 'text', 'col' => 'side', 'section' => 'Home page video', 'default' => '', 'hint' => 'From youtube.com/watch?v=<b>abcDEF12345</b>. Empty = the video section is hidden.'],
                    ['name' => 'video_title', 'label' => 'Video title', 'type' => 'text', 'col' => 'side', 'section' => 'Home page video', 'default' => 'আমাদের কাজ ভিডিওতে'],
                ],
            ],

            'founder' => [
                'title'  => 'Founder',
                'icon'   => 'user-tie',
                'intro'  => 'The founder\'s message on the home page and the letter on /about.',
                'fields' => [
                    ['name' => 'name', 'label' => 'Name', 'type' => 'text', 'section' => 'Founder', 'default' => 'হাবিবুর রহমান হিমু'],
                    ['name' => 'name_en', 'label' => 'Name (English)', 'type' => 'text', 'section' => 'Founder', 'default' => 'Habibur Rahman Hemu'],
                    ['name' => 'role', 'label' => 'Role', 'type' => 'text', 'section' => 'Founder', 'default' => 'প্রতিষ্ঠাতা, ঐক্য'],
                    ['name' => 'pull_quote', 'label' => 'Big quote on /about', 'type' => 'textarea', 'section' => 'Quotes', 'default' => '', 'hint' => 'Empty = "coming soon" is shown.'],
                    ['name' => 'short_quote', 'label' => 'Short message on the home page', 'type' => 'textarea', 'section' => 'Quotes', 'default' => '', 'hint' => '1–2 lines. Empty = the band is hidden.'],
                    ['name' => 'sections', 'label' => 'Letter sections', 'type' => 'pairs', 'section' => 'Letter', 'add' => 'Add section',
                        'fields' => [
                            ['name' => 'title', 'label' => 'Heading', 'type' => 'text'],
                            ['name' => 'body', 'label' => 'Text', 'type' => 'textarea', 'hint' => 'Leave an empty line between paragraphs.'],
                        ],
                        'default' => [
                            ['title' => 'কীভাবে শুরু হলো', 'body' => ''],
                            ['title' => 'ভাবনাটি যেভাবে এল', 'body' => ''],
                            ['title' => 'আমাদের স্বপ্ন', 'body' => ''],
                        ]],
                    ['name' => 'photo', 'label' => 'Photo', 'type' => 'image', 'col' => 'side', 'section' => 'Photo', 'folder' => 'team'],
                    ['name' => 'photo_alt', 'label' => 'Photo alt text', 'type' => 'text', 'col' => 'side', 'section' => 'Photo', 'default' => 'ঐক্যের প্রতিষ্ঠাতা হাবিবুর রহমান হিমু'],
                ],
            ],

            'donation' => [
                'title'  => 'Donation info',
                'icon'   => 'hand-holding-heart',
                'intro'  => 'Bank details and texts on the /donate page. Mobile banking numbers are under "Payment numbers".',
                'fields' => [
                    ['name' => 'bank', 'label' => 'Bank transfer details', 'type' => 'pairs', 'section' => 'Bank transfer', 'add' => 'Add row',
                        'hint' => 'Double-check every number before saving: a wrong number sends a donor\'s money to someone else.',
                        'fields' => [
                            ['name' => 'label', 'label' => 'Label', 'type' => 'text'],
                            ['name' => 'value', 'label' => 'Shown value', 'type' => 'text'],
                            ['name' => 'copy_value', 'label' => 'Copied value (optional)', 'type' => 'text', 'hint' => 'English digits for banking apps. Empty = the shown value.'],
                        ],
                        'default' => [
                            ['label' => 'ব্যাংকের নাম', 'value' => 'অগ্রনী ব্যাংক পিএলসি', 'copy_value' => ''],
                            ['label' => 'শাখা', 'value' => 'শানবাহানহাট শাখা, তেতুলিয়া, পঞ্চগড়', 'copy_value' => ''],
                            ['label' => 'অ্যাকাউন্টের নাম', 'value' => 'ঐক্য (OIKKO)', 'copy_value' => 'OIKKO'],
                            ['label' => 'অ্যাকাউন্ট নম্বর', 'value' => '০২০০০১০১৭১৭৩৫', 'copy_value' => '0200010171735'],
                            ['label' => 'রাউটিং নম্বর', 'value' => '[রাউটিং নম্বর এখানে]', 'copy_value' => ''],
                        ]],
                    ['name' => 'confirmation_steps', 'label' => 'How to confirm a donation', 'type' => 'list', 'section' => 'Texts', 'add' => 'Add step',
                        'default' => [
                            'আপনার পছন্দের মাধ্যমে দান পাঠান।',
                            'ট্রানজেকশন আইডি ও আপনার নাম লিখে রাখুন। নাম প্রকাশে আপত্তি থাকলে সেটাও জানান।',
                            'ইমেইলে বা ফেসবুক পেজে আমাদের জানান। আমরা প্রাপ্তি নিশ্চিত করব।',
                        ]],
                    ['name' => 'warning_text', 'label' => 'Warning', 'type' => 'textarea', 'section' => 'Texts', 'default' => 'অনুগ্রহ করে শুধু এই পেজে দেওয়া নম্বরেই দান করুন। সন্দেহ হলে আমাদের সাথে যোগাযোগ করুন।'],
                    ['name' => 'transparency_text', 'label' => 'Transparency note', 'type' => 'textarea', 'section' => 'Texts', 'default' => 'দানের হিসাব আমরা নিয়মিত প্রকাশ করতে চাই। কোন দান কোন কাজে লেগেছে, তা ফেসবুক পেজ ও এই সাইটে জানানো হবে।'],
                    ['name' => 'quick_amounts', 'label' => 'Quick amounts (Tk)', 'type' => 'list', 'col' => 'side', 'section' => 'Quick donate', 'add' => 'Add amount', 'default' => ['100', '500', '1000', '5000'], 'item_rules' => ['nullable', 'integer', 'min:1']],
                ],
            ],
        ];
    }

    public static function exists(string $group): bool
    {
        return array_key_exists($group, static::all());
    }

    public static function get(string $group): array
    {
        return static::all()[$group] ?? abort(404);
    }

    public static function fields(string $group): array
    {
        return static::get($group)['fields'];
    }
}
