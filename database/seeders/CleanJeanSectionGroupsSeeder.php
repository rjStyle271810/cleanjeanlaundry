<?php

namespace Database\Seeders;

use App\Models\{AcfField, AcfFieldGroup, AcfFieldValue, AcfOptionsPage, Media, Page, Service};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CleanJeanSectionGroupsSeeder extends Seeder
{
    public function run(): void
    {
        // Ensure Site Settings options page exists (or use existing active one)
        $optSlug = AcfOptionsPage::where('is_active', true)->orderBy('sort_order')->value('slug') ?? 'site_settings';

        // Snapshot existing values we want to preserve
        $preserveKeys = [
            'cj_home_hero_slides', 'cj_home_pricing', 'cj_home_testimonials',
            'cj_home_faq', 'cj_default_seo', 'cj_service_more', 'cj_blog_more', 'cj_contact_email',
        ];
        $snap = [];
        foreach ($preserveKeys as $k) {
            $row = AcfFieldValue::where('field_name', $k)->first();
            if ($row) {
                $snap[$k] = $row->value;
            }
        }

        // Clean existing page & global groups so we rebuild cleanly without duplicates or default_values
        $targetKeys = [
            'cj_global_shared', 'cj_page_home', 'cj_page_about_us', 'cj_page_services',
            'cj_page_faq', 'cj_page_blog', 'cj_page_contact_us', 'cj_page_privacy_policy', 'cj_page_thank_you',
        ];
        $oldGroupIds = AcfFieldGroup::withTrashed()->whereIn('key', $targetKeys)->pluck('id')->all();
        if ($oldGroupIds) {
            $oldFieldIds = AcfField::whereIn('field_group_id', $oldGroupIds)->pluck('id')->all();
            if ($oldFieldIds) {
                AcfFieldValue::whereIn('field_id', $oldFieldIds)->delete();
                AcfField::whereIn('id', $oldFieldIds)->delete();
            }
            AcfFieldGroup::withTrashed()->whereIn('id', $oldGroupIds)->forceDelete();
        }

        $this->seedSiteSettingsGroup($optSlug, $snap);
        $this->seedHomePage($snap);
        $this->seedAboutUsPage();
        $this->seedServicesPage();
        $this->seedFaqPage();
        $this->seedBlogPage();
        $this->seedContactPage();
        $this->seedPrivacyPage();
        $this->seedThankYouPage();

        // Guarantee NO field anywhere has a default_value
        AcfField::query()->update(['default_value' => null]);
    }

    private function seedSiteSettingsGroup(string $optSlug, array $snap): void
    {
        $g = AcfFieldGroup::create([
            'key' => 'cj_global_shared',
            'title' => 'Site Settings & Shared Sections',
            'description' => 'Global sections shared across Home, About Us, Services, and Footer.',
            'location_rules' => [[['param' => 'options_page', 'operator' => '==', 'value' => $optSlug]]],
            'is_active' => true,
            'sort_order' => 1,
        ]);

        $o = 1;
        $this->tab($g, 'Counter / Statistics', $o++);
        $this->groupWithValues($g, null, 'option', 0, 'global_counter', 'Counter Section', $o++, [
            ['eyebrow', 'Eyebrow', 'text', 'Our Track Record'],
            ['title', 'Heading', 'text', 'Trusted Laundry & Dry Cleaning Numbers'],
        ]);

        $this->tab($g, 'How It Works', $o++);
        $this->groupWithValues($g, null, 'option', 0, 'global_workprocess', 'How It Works Section', $o++, [
            ['eyebrow', 'Eyebrow', 'text', 'How It Works'],
            ['title', 'Heading', 'text', 'Simple, Fast & Reliable Process'],
            ['content', 'Description', 'textarea', 'Schedule your pickup online or by phone, and we collect, clean, press, and deliver straight to your door.'],
        ]);

        $this->tab($g, 'Why Choose Us', $o++);
        $this->groupWithValues($g, null, 'option', 0, 'global_whychoose', 'Why Choose Us Section', $o++, [
            ['eyebrow', 'Eyebrow', 'text', 'Why Choose Us'],
            ['title', 'Heading', 'text', '20+ Years of Garment Care Excellence'],
            ['content', 'Description', 'textarea', 'Eco-friendly solvents, spotless stain removal, hand-finished pressing, and free local pickup & delivery.'],
        ]);

        $this->tab($g, 'Partners', $o++);
        $this->groupWithValues($g, null, 'option', 0, 'global_partners', 'Partners Section', $o++, [
            ['eyebrow', 'Eyebrow', 'text', 'Our Partners'],
            ['title', 'Heading', 'text', 'Trusted By Local Businesses & Hospitality'],
        ]);

        $this->tab($g, 'Labels & Contact', $o++);
        $this->groupWithValues($g, null, 'option', 0, 'global_contact', 'Labels & Contact Info', $o++, [
            ['cj_service_more', 'Service Button Label', 'text', $snap['cj_service_more'] ?? 'Learn More'],
            ['cj_blog_more', 'Blog Button Label', 'text', $snap['cj_blog_more'] ?? 'View Details'],
            ['cj_contact_email', 'Contact Email', 'email', $snap['cj_contact_email'] ?? 'info@cleanjeanlaundry.ie'],
            ['cj_contact_phone', 'Contact Phone', 'text', '+353 59 863 2979'],
            ['cj_contact_address', 'Contact Address', 'textarea', '45 Leinster Street, Athy, Co. Kildare, R14 X382, Ireland'],
        ]);

        $this->tab($g, 'Default SEO', $o++);
        $seo = isset($snap['cj_default_seo']) ? (json_decode((string) $snap['cj_default_seo'], true) ?: []) : [];
        $this->groupWithValues($g, null, 'option', 0, 'cj_default_seo', 'Default SEO', $o++, [
            ['title', 'Default Meta Title', 'text', $seo['title'] ?? 'Dry Cleaners Kildare & Athy | Clean Jean Laundry'],
            ['description', 'Default Meta Description', 'textarea', $seo['description'] ?? 'Get your laundry sparkling clean with Clean Jean Laundry in Kildare & Athy.'],
            ['image', 'Default OG Image', 'image', (string) ($seo['image'] ?? '')],
            ['twitter_card', 'Twitter Card', 'text', $seo['twitter_card'] ?? 'summary_large_image'],
        ]);
    }

    private function seedHomePage(array $snap): void
    {
        $page = Page::where('slug', 'home')->first();
        if (!$page) return;
        $g = $this->pageGroup($page, 'cj_page_home', 'Home Page Sections', 2);
        $o = 1;

        $this->tab($g, 'Hero Banner', $o++);
        $heroRep = $this->field($g, 'cj_home_hero_slides', 'Hero Banner Slides', 'repeater', $o++);
        $this->sub($g, $heroRep, 'title', 'Slide Title', 'text', 1);
        $this->sub($g, $heroRep, 'content', 'Subtitle / Offer', 'textarea', 2);
        $this->sub($g, $heroRep, 'note', 'Small Note', 'text', 3);
        $this->sub($g, $heroRep, 'image', 'Banner Image', 'image', 4, ['return_format' => 'id']);
        $this->saveVal($heroRep, $page, $snap['cj_home_hero_slides'] ?? '[]');

        $this->tab($g, 'About Introduction', $o++);
        $aboutImg = Media::where('filename', 'like', '%about%')->first();
        $this->groupWithValues($g, $page, Page::class, $page->id, 'home_about', 'About Introduction', $o++, [
            ['eyebrow', 'Eyebrow', 'text', 'About Clean Jean Laundry'],
            ['title', 'Heading', 'text', 'Quality Dry Cleaning Service, Hand-Finished and Elegantly Presented'],
            ['content', 'Content', 'wysiwyg', $page->meta_description ?: 'Holding 20+ years of experience in laundry and ironing services across Kildare and Athy.'],
            ['image', 'Image', 'image', (string) ($aboutImg?->id ?? '')],
        ]);

        $this->tab($g, 'Counter / Statistics', $o++);
        $this->msg($g, 'Shared Section Notice', 'This Counter / Statistics section is managed globally. Go to <strong>Site Settings &rarr; Counter / Statistics</strong> in the sidebar to edit its data.', $o++);

        $this->tab($g, 'Services', $o++);
        $this->msg($g, 'Services Module Notice', 'Trending Services shown on the Home page are managed under <strong>Content Architecture &rarr; Services</strong>.', $o++);

        $this->tab($g, 'How It Works', $o++);
        $this->msg($g, 'Shared Section Notice', 'The How It Works section is managed globally. Go to <strong>Site Settings &rarr; How It Works</strong> in the sidebar to edit.', $o++);

        $this->tab($g, 'Pricing', $o++);
        $priceRep = $this->field($g, 'cj_home_pricing', 'Pricing Items', 'repeater', $o++);
        $this->sub($g, $priceRep, 'title', 'Service / Garment', 'text', 1);
        $this->sub($g, $priceRep, 'price', 'Price', 'text', 2);
        $this->sub($g, $priceRep, 'image', 'Image', 'image', 3, ['return_format' => 'id']);
        $this->saveVal($priceRep, $page, $snap['cj_home_pricing'] ?? '[]');

        $this->tab($g, 'Why Choose Us', $o++);
        $this->msg($g, 'Shared Section Notice', 'The Why Choose Us section is managed globally. Go to <strong>Site Settings &rarr; Why Choose Us</strong> in the sidebar to edit.', $o++);

        $this->tab($g, 'Partners', $o++);
        $this->msg($g, 'Shared Section Notice', 'The Partners section is managed globally. Go to <strong>Site Settings &rarr; Partners</strong> in the sidebar to edit.', $o++);

        $this->tab($g, 'Discount Offer', $o++);
        $this->groupWithValues($g, $page, Page::class, $page->id, 'home_discount', 'Discount Offer', $o++, [
            ['eyebrow', 'Eyebrow', 'text', 'Special Offer'],
            ['title', 'Heading', 'text', 'Up to 15% Off Your First Laundry Order'],
            ['content', 'Content', 'textarea', 'Book your first pickup today and enjoy free collection and delivery across Kildare & Athy.'],
        ]);

        $this->tab($g, 'Testimonials', $o++);
        $testRep = $this->field($g, 'cj_home_testimonials', 'Customer Testimonials', 'repeater', $o++);
        $this->sub($g, $testRep, 'content', 'Quote', 'textarea', 1);
        $this->sub($g, $testRep, 'name', 'Customer Name', 'text', 2);
        $this->sub($g, $testRep, 'rating', 'Rating', 'number', 3);
        $this->saveVal($testRep, $page, $snap['cj_home_testimonials'] ?? '[]');

        $this->tab($g, 'FAQ Preview', $o++);
        $faqVal = isset($snap['cj_home_faq']) ? (json_decode((string) $snap['cj_home_faq'], true) ?: []) : [];
        $this->groupWithValues($g, $page, Page::class, $page->id, 'cj_home_faq', 'Home FAQ Section', $o++, [
            ['eyebrow', 'Eyebrow', 'text', $faqVal['eyebrow'] ?? 'Frequently asked questions:'],
            ['title', 'Heading', 'text', $faqVal['title'] ?? 'Your Laundry Queries, Answered!'],
            ['content', 'Content', 'textarea', $faqVal['content'] ?? ''],
            ['image', 'Image', 'image', (string) ($faqVal['image'] ?? '')],
            ['button', 'Button Link', 'link', $faqVal['button'] ?? ['url' => '/faqs', 'title' => 'View All', 'target' => '_self']],
        ]);
    }

    private function seedAboutUsPage(): void
    {
        $page = Page::where('slug', 'about-us')->first();
        if (!$page) return;
        $g = $this->pageGroup($page, 'cj_page_about_us', 'About Us Page', 3);
        $o = 1;

        $this->tab($g, 'Banner', $o++);
        $this->groupWithValues($g, $page, Page::class, $page->id, 'banner', 'Banner', $o++, [
            ['title', 'Title', 'text', 'About Us'],
            ['content', 'Content', 'wysiwyg', 'Holding 20+ years of experience in laundry and ironing services.'],
        ]);

        $this->tab($g, 'About Introduction', $o++);
        $aboutImg = Media::where('filename', 'like', '%about%')->first();
        $this->groupWithValues($g, $page, Page::class, $page->id, 'about_intro', 'About Introduction', $o++, [
            ['eyebrow', 'Eyebrow', 'text', 'Welcome to Clean Jean Laundry!'],
            ['title', 'Heading', 'text', '20+ Years of Experience in Laundry & Ironing'],
            ['content', 'Content', 'wysiwyg', $page->meta_description ?: 'We perfect our processes to ensure you receive clean clothes with the best possible care.'],
            ['image', 'Image', 'image', (string) ($aboutImg?->id ?? '')],
        ]);

        $this->tab($g, 'Counter / Statistics', $o++);
        $this->msg($g, 'Shared Section Notice', 'The Counter / Statistics section is managed globally. Go to <strong>Site Settings &rarr; Counter / Statistics</strong> in the sidebar to edit.', $o++);

        $this->tab($g, 'Our Values', $o++);
        $this->groupWithValues($g, $page, Page::class, $page->id, 'about_values', 'Our Values', $o++, [
            ['eyebrow', 'Eyebrow', 'text', 'Our Values'],
            ['title', 'Heading', 'text', 'Quality, Sustainability & Customer Care'],
            ['content', 'Content', 'wysiwyg', 'Every garment is inspected, treated with eco-friendly solutions, and hand-finished to perfection.'],
        ]);

        $this->tab($g, 'Services', $o++);
        $this->msg($g, 'Services Module Notice', 'Services shown on this page are managed under <strong>Content Architecture &rarr; Services</strong>.', $o++);
    }

    private function seedServicesPage(): void
    {
        $page = Page::where('slug', 'services')->first();
        if (!$page) return;
        $g = $this->pageGroup($page, 'cj_page_services', 'Services Page', 4);
        $o = 1;

        $this->tab($g, 'Banner', $o++);
        $this->groupWithValues($g, $page, Page::class, $page->id, 'banner', 'Banner', $o++, [
            ['title', 'Title', 'text', 'Explore Our Full Suite of Services'],
            ['content', 'Content', 'wysiwyg', $page->meta_description ?: 'Professional laundry, dry cleaning, ironing, and workwear care.'],
        ]);

        $this->tab($g, 'Services List', $o++);
        $this->msg($g, 'Services Module Notice', 'Individual services listed on this page are managed under <strong>Content Architecture &rarr; Services</strong>.', $o++);

        $this->tab($g, 'How It Works', $o++);
        $this->msg($g, 'Shared Section Notice', 'Managed globally in <strong>Site Settings &rarr; How It Works</strong>.', $o++);

        $this->tab($g, 'Why Choose Us', $o++);
        $this->msg($g, 'Shared Section Notice', 'Managed globally in <strong>Site Settings &rarr; Why Choose Us</strong>.', $o++);

        $this->tab($g, 'Partners', $o++);
        $this->msg($g, 'Shared Section Notice', 'Managed globally in <strong>Site Settings &rarr; Partners</strong>.', $o++);
    }

    private function seedFaqPage(): void
    {
        $page = Page::where('slug', 'faq')->first();
        if (!$page) return;
        $g = $this->pageGroup($page, 'cj_page_faq', 'FAQ Page', 5);
        $o = 1;

        $this->tab($g, 'Banner', $o++);
        $this->groupWithValues($g, $page, Page::class, $page->id, 'banner', 'Banner', $o++, [
            ['title', 'Title', 'text', 'Your Laundry Queries, Answered!'],
            ['content', 'Content', 'wysiwyg', $page->meta_description ?: 'Find answers to our most frequently asked laundry and dry cleaning questions.'],
        ]);

        $this->tab($g, 'Questions & Answers', $o++);
        $this->msg($g, 'FAQs Module Notice', 'FAQ questions and answers shown on this page are managed under <strong>Content Architecture &rarr; FAQs</strong>.', $o++);
    }

    private function seedBlogPage(): void
    {
        $page = Page::where('slug', 'blog')->first();
        if (!$page) return;
        $g = $this->pageGroup($page, 'cj_page_blog', 'Blog Page', 6);
        $o = 1;

        $this->tab($g, 'Banner', $o++);
        $this->groupWithValues($g, $page, Page::class, $page->id, 'banner', 'Banner', $o++, [
            ['title', 'Title', 'text', 'Our Latest Blog'],
            ['content', 'Content', 'wysiwyg', $page->meta_description ?: 'Garment care tips, stain removal guides, and news from Clean Jean Laundry.'],
        ]);

        $this->tab($g, 'Blog Articles', $o++);
        $this->msg($g, 'Blog Module Notice', 'Blog posts listed on this page are managed under <strong>Content Architecture &rarr; Blog</strong>.', $o++);
    }

    private function seedContactPage(): void
    {
        $page = Page::where('slug', 'contact-us')->first();
        if (!$page) return;
        $g = $this->pageGroup($page, 'cj_page_contact_us', 'Contact Us Page', 7);
        $o = 1;

        $this->tab($g, 'Banner', $o++);
        $this->groupWithValues($g, $page, Page::class, $page->id, 'banner', 'Banner', $o++, [
            ['title', 'Title', 'text', 'Get In Touch With Us'],
            ['content', 'Content', 'wysiwyg', $page->meta_description ?: 'Contact Clean Jean Laundry in Athy & Kildare for pickup, delivery, or enquiries.'],
        ]);

        $this->tab($g, 'Contact Details', $o++);
        $this->groupWithValues($g, $page, Page::class, $page->id, 'contact_details', 'Contact Details', $o++, [
            ['phone', 'Phone Number', 'text', '+353 59 863 2979'],
            ['email', 'Email Address', 'email', 'info@cleanjeanlaundry.ie'],
            ['address', 'Address', 'textarea', '45 Leinster Street, Athy, Co. Kildare, R14 X382, Ireland'],
            ['hours', 'Opening Hours', 'text', 'Mon - Sat: 9:00 AM - 6:00 PM'],
        ]);
    }

    private function seedPrivacyPage(): void
    {
        $page = Page::where('slug', 'privacy-policy')->first();
        if (!$page) return;
        $g = $this->pageGroup($page, 'cj_page_privacy_policy', 'Privacy Policy Page', 8);
        $o = 1;

        $this->tab($g, 'Banner', $o++);
        $this->groupWithValues($g, $page, Page::class, $page->id, 'banner', 'Banner', $o++, [
            ['title', 'Title', 'text', 'Privacy Policy'],
            ['content', 'Content', 'wysiwyg', $page->meta_description ?: 'How Clean Jean Laundry collects, uses, and protects your personal information.'],
        ]);
    }

    private function seedThankYouPage(): void
    {
        $page = Page::where('slug', 'thank-you')->first();
        if (!$page) return;
        $g = $this->pageGroup($page, 'cj_page_thank_you', 'Thank You Page', 9);
        $o = 1;

        $this->tab($g, 'Thank You Content', $o++);
        $this->groupWithValues($g, $page, Page::class, $page->id, 'thank_you', 'Thank You Content', $o++, [
            ['eyebrow', 'Eyebrow', 'text', 'Submission Received'],
            ['title', 'Heading', 'text', 'Thank You for Reaching Out!'],
            ['message', 'Message', 'textarea', 'We have received your request and our Clean Jean Laundry team will get back to you shortly.'],
            ['note', 'Additional Note', 'text', 'Need urgent assistance? Call us directly on +353 59 863 2979 or visit our Athy store.'],
            ['image', 'Icon / Image', 'image', ''],
            ['button_label', 'Primary Button Label', 'text', 'Back to Home'],
            ['button_url', 'Primary Button URL', 'text', '/'],
            ['secondary_label', 'Secondary Button Label', 'text', 'Explore Services'],
            ['secondary_url', 'Secondary Button URL', 'text', '/services'],
        ]);
    }

    private function pageGroup(Page $page, string $key, string $title, int $sortOrder): AcfFieldGroup
    {
        return AcfFieldGroup::create([
            'key' => $key,
            'title' => $title,
            'location_rules' => [[
                ['param' => 'post_type', 'operator' => '==', 'value' => 'pages'],
                ['param' => 'page', 'operator' => '==', 'value' => (string) $page->id],
            ]],
            'is_active' => true,
            'sort_order' => $sortOrder,
        ]);
    }

    private function tab(AcfFieldGroup $g, string $label, int $order): AcfField
    {
        return AcfField::create([
            'field_group_id' => $g->id,
            'name' => '',
            'label' => $label,
            'type' => 'tab',
            'sort_order' => $order,
        ]);
    }

    private function msg(AcfFieldGroup $g, string $label, string $message, int $order): AcfField
    {
        return AcfField::create([
            'field_group_id' => $g->id,
            'name' => '',
            'label' => $label,
            'type' => 'message',
            'sort_order' => $order,
            'options' => ['message' => $message],
        ]);
    }

    private function field(AcfFieldGroup $g, string $name, string $label, string $type, int $order, ?array $options = null): AcfField
    {
        return AcfField::create([
            'field_group_id' => $g->id,
            'name' => $name,
            'label' => $label,
            'type' => $type,
            'sort_order' => $order,
            'options' => $options,
        ]);
    }

    private function sub(AcfFieldGroup $g, AcfField $parent, string $name, string $label, string $type, int $order, ?array $options = null): AcfField
    {
        return AcfField::create([
            'field_group_id' => $g->id,
            'parent_id' => $parent->id,
            'name' => $name,
            'label' => $label,
            'type' => $type,
            'sort_order' => $order,
            'options' => $options,
        ]);
    }

    private function groupWithValues(AcfFieldGroup $g, ?object $entity, string $entityType, int $entityId, string $name, string $label, int $order, array $subDefs): void
    {
        $groupField = $this->field($g, $name, $label, 'group', $order);
        $values = [];
        foreach ($subDefs as $i => [$subName, $subLabel, $subType, $subVal]) {
            $opts = $subType === 'image' ? ['return_format' => 'id'] : null;
            $this->sub($g, $groupField, $subName, $subLabel, $subType, $i + 1, $opts);
            $values[$subName] = $subVal;
        }
        AcfFieldValue::updateOrCreate(
            ['entity_type' => $entityType, 'entity_id' => $entityId, 'field_name' => $name],
            ['field_id' => $groupField->id, 'value' => json_encode($values)]
        );
    }

    private function saveVal(AcfField $field, Page $page, string $val): void
    {
        AcfFieldValue::updateOrCreate(
            ['entity_type' => Page::class, 'entity_id' => $page->id, 'field_name' => $field->name],
            ['field_id' => $field->id, 'value' => $val]
        );
    }
}
