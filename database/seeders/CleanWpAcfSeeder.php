<?php

namespace Database\Seeders;

use App\Models\AcfField;
use App\Models\AcfFieldGroup;
use App\Models\AcfFieldValue;
use App\Models\AcfOptionsPage;
use App\Models\Page;
use Illuminate\Database\Seeder;

class CleanWpAcfSeeder extends Seeder
{
    public function run(): void
    {
        // Step 1: Cleanly remove all old/cluttered ACF field groups & fields
        AcfFieldValue::whereIn('field_name', ['why_choose_highlights', 'hero_eyebrow', 'hero_cta_primary', 'hero_secondary_button', 'hero_caption', 'testimonials_title', 'home_faq_eyebrow', 'home_faq_title', 'home_faq_content', 'home_faq_button', 'welcome_checks', 'core_value_1', 'core_value_2', 'core_value_3'])->delete();
        AcfField::query()->delete();
        AcfFieldGroup::withTrashed()->forceDelete();

        // Reset acf_options_pages to the exact 3 Options Pages (positions 1, 2, 3)
        AcfOptionsPage::query()->delete();

        AcfOptionsPage::create([
            'title' => 'General Settings',
            'slug' => 'general_settings',
            'menu_title' => 'General Settings',
            'description' => 'Header branding, company information, social links, and default SEO settings.',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        AcfOptionsPage::create([
            'title' => 'SEO Settings',
            'slug' => 'seo_settings',
            'menu_title' => 'SEO Settings',
            'description' => 'Global search engine optimization and metadata configuration.',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        AcfOptionsPage::create([
            'title' => 'Function Settings',
            'slug' => 'function_settings',
            'menu_title' => 'Function Settings',
            'description' => 'Functional site integrations and behavioral toggles.',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        // Step 2: Create clean, focused ACF Field Groups 1 by 1

        // 1. General Settings
        $generalGroup = AcfFieldGroup::create([
            'title' => 'General Settings',
            'key' => 'group_general_settings',
            'description' => 'Global site branding, company details, social links, and default SEO metadata.',
            'position' => 'normal',
            'style' => 'default',
            'is_active' => true,
            'sort_order' => 1,
            'location_rules' => [
                [
                    ['param' => 'options_page', 'operator' => '==', 'value' => 'general_settings'],
                ],
            ],
        ]);

        $gOrder = 1;

        // Tab: Header
        $this->createField($generalGroup->id, null, 'Header', 'tab_header', 'field_gs_tab_header', 'tab', $gOrder++);
        $this->createField($generalGroup->id, null, 'Common Banner', 'common_banner', 'field_gs_common_banner', 'image', $gOrder++, ['options' => ['wrapper' => ['width' => 50]]]);
        $this->createField($generalGroup->id, null, 'Header CTA Button', 'header_cta_button', 'field_gs_header_cta_button', 'link', $gOrder++, ['options' => ['wrapper' => ['width' => 50]]]);
        $this->createField($generalGroup->id, null, 'Header Announcement Bar', 'header_announcement_bar', 'field_gs_header_announcement_bar', 'text', $gOrder++);

        // Tab: Information
        $this->createField($generalGroup->id, null, 'Information', 'tab_information', 'field_gs_tab_information', 'tab', $gOrder++);
        $companyInfo = $this->createField($generalGroup->id, null, 'Company Information', 'company_information', 'field_gs_company_information', 'group', $gOrder++);

        $cOrder = 1;
        // Nested Tab: Info
        $this->createField($generalGroup->id, $companyInfo->id, 'Info', 'tab_company_info', 'field_gs_ci_tab_info', 'tab', $cOrder++);
        $this->createField($generalGroup->id, $companyInfo->id, 'Email Address', 'email_address', 'field_gs_ci_email_address', 'email', $cOrder++);
        $this->createField($generalGroup->id, $companyInfo->id, 'Phone Number', 'phone_number', 'field_gs_ci_phone_number', 'text', $cOrder++);
        $this->createField($generalGroup->id, $companyInfo->id, 'Address', 'address', 'field_gs_ci_address', 'textarea', $cOrder++);
        $this->createField($generalGroup->id, $companyInfo->id, 'Office Address', 'office_address', 'field_gs_ci_office_address', 'textarea', $cOrder++);
        $this->createField($generalGroup->id, $companyInfo->id, 'ABN', 'abn', 'field_gs_ci_abn', 'text', $cOrder++);
        $this->createField($generalGroup->id, $companyInfo->id, 'ACN', 'acn', 'field_gs_ci_acn', 'text', $cOrder++);

        // Nested Tab: Map
        $this->createField($generalGroup->id, $companyInfo->id, 'Map', 'tab_company_map', 'field_gs_ci_tab_map', 'tab', $cOrder++);
        $this->createField($generalGroup->id, $companyInfo->id, 'Google Map Embed', 'google_map_embed', 'field_gs_ci_google_map_embed', 'textarea', $cOrder++);

        // Nested Tab: Footer
        $this->createField($generalGroup->id, $companyInfo->id, 'Footer', 'tab_company_footer', 'field_gs_ci_tab_footer', 'tab', $cOrder++);
        $this->createField($generalGroup->id, $companyInfo->id, 'Footer Tagline', 'footer_tagline', 'field_gs_ci_footer_tagline', 'text', $cOrder++);
        $this->createField($generalGroup->id, $companyInfo->id, 'Footer Intro', 'footer_intro', 'field_gs_ci_footer_intro', 'textarea', $cOrder++);
        $this->createField($generalGroup->id, $companyInfo->id, 'Footer Copyright', 'footer_copyright', 'field_gs_ci_footer_copyright', 'text', $cOrder++);

        // Tab: Social
        $this->createField($generalGroup->id, null, 'Social', 'tab_social', 'field_gs_tab_social', 'tab', $gOrder++);
        $socialFollow = $this->createField($generalGroup->id, null, 'Social Follow', 'social_follow', 'field_gs_social_follow', 'repeater', $gOrder++);

        $this->createField($generalGroup->id, $socialFollow->id, 'Links', 'links', 'field_gs_sf_links', 'url', 1, ['required' => true]);
        $this->createField($generalGroup->id, $socialFollow->id, 'Icon', 'icon', 'field_gs_sf_icon', 'select', 2, [
            'options' => [
                'unique_choices' => true,
                'allow_null' => true,
                'choices' => "facebook : Facebook\ninstagram : Instagram\nyoutube : Youtube\nx_twitter : X Twitter\nlinkedin : LinkedIn\nwhatsapp : WhatsApp\ngoogle_business : Google Business",
            ],
        ]);

        // Tab: Default SEO
        $this->createField($generalGroup->id, null, 'Default SEO', 'tab_default_seo', 'field_gs_tab_default_seo', 'tab', $gOrder++);
        $this->createField($generalGroup->id, null, 'Default Meta Title', 'default_meta_title', 'field_gs_default_meta_title', 'text', $gOrder++);
        $this->createField($generalGroup->id, null, 'Default Meta Description', 'default_meta_description', 'field_gs_default_meta_description', 'textarea', $gOrder++);
        $this->createField($generalGroup->id, null, 'Default OG Image', 'default_og_image', 'field_gs_default_og_image', 'image', $gOrder++);
        $this->createField($generalGroup->id, null, 'Default Twitter Card', 'default_twitter_card', 'field_gs_default_twitter_card', 'select', $gOrder++, [
            'options' => [
                'choices' => "summary_large_image : Summary Large Image\nsummary : Summary",
            ],
        ]);

        // Tab 5: FAQ Section
        $this->createField($generalGroup->id, null, 'FAQ', 'tab_faq_section', 'field_gs_tab_faq_section', 'tab', $gOrder++);
        $this->createField($generalGroup->id, null, 'FAQ Eyebrow', 'faq_eyebrow', 'field_gs_faq_eyebrow', 'text', $gOrder++);
        $this->createField($generalGroup->id, null, 'FAQ Title', 'faq_title', 'field_gs_faq_title', 'text', $gOrder++);
        $this->createField($generalGroup->id, null, 'FAQ Content', 'faq_content', 'field_gs_faq_content', 'textarea', $gOrder++, ['options' => ['rows' => 3]]);
        $this->createField($generalGroup->id, null, 'FAQ Button', 'faq_button', 'field_gs_faq_button', 'link', $gOrder++);

        // Tab 6: Our Process Section
        $this->createField($generalGroup->id, null, 'Our Process', 'tab_process_section', 'field_gs_tab_process_section', 'tab', $gOrder++);
        $this->createField($generalGroup->id, null, 'Process Eyebrow', 'process_eyebrow', 'field_gs_process_eyebrow', 'text', $gOrder++);
        $this->createField($generalGroup->id, null, 'Process Title', 'process_title', 'field_gs_process_title', 'text', $gOrder++);
        $this->createField($generalGroup->id, null, 'Process Button', 'process_button', 'field_gs_process_button', 'link', $gOrder++);
        $processSteps = $this->createField($generalGroup->id, null, 'Process Steps', 'process_steps', 'field_gs_process_steps', 'repeater', $gOrder++, [
            'options' => ['button_label' => 'Add Step'],
        ]);
        $this->createField($generalGroup->id, $processSteps->id, 'Title', 'title', 'field_gs_process_step_title', 'text', 1);
        $this->createField($generalGroup->id, $processSteps->id, 'Content', 'content', 'field_gs_process_step_content', 'textarea', 2, ['options' => ['rows' => 3]]);

        // Tab 7: Why Choose Us Section
        $this->createField($generalGroup->id, null, 'Why Choose Us', 'tab_why_section', 'field_gs_tab_why_section', 'tab', $gOrder++);
        $this->createField($generalGroup->id, null, 'Why Choose Us Eyebrow', 'why_eyebrow', 'field_gs_why_eyebrow', 'text', $gOrder++);
        $this->createField($generalGroup->id, null, 'Why Choose Us Title', 'why_title', 'field_gs_why_title', 'text', $gOrder++);
        $whyHighlights = $this->createField($generalGroup->id, null, 'Why Choose Us Highlights', 'why_highlights', 'field_gs_why_highlights', 'repeater', $gOrder++, [
            'options' => ['button_label' => 'Add Highlight'],
        ]);
        $this->createField($generalGroup->id, $whyHighlights->id, 'Title', 'title', 'field_gs_why_hl_title', 'text', 1);
        $this->createField($generalGroup->id, $whyHighlights->id, 'Description', 'description', 'field_gs_why_hl_desc', 'textarea', 2, ['options' => ['rows' => 2]]);
        $this->createField($generalGroup->id, null, 'Section Image', 'why_image', 'field_gs_why_image', 'image', $gOrder++);

        // Tab 8: Call to Action Section
        $this->createField($generalGroup->id, null, 'Call to Action', 'tab_cta_section', 'field_gs_tab_cta_section', 'tab', $gOrder++);
        $this->createField($generalGroup->id, null, 'CTA Eyebrow', 'cta_eyebrow', 'field_gs_cta_eyebrow', 'text', $gOrder++);
        $this->createField($generalGroup->id, null, 'CTA Title', 'cta_title', 'field_gs_cta_title', 'text', $gOrder++);
        $this->createField($generalGroup->id, null, 'CTA Content', 'cta_content', 'field_gs_cta_content', 'textarea', $gOrder++, ['options' => ['rows' => 3]]);
        $this->createField($generalGroup->id, null, 'CTA Button', 'cta_button', 'field_gs_cta_button', 'link', $gOrder++);

        // Tab 9: Popup Enquiry Sidebar
        $this->createField($generalGroup->id, null, 'Popup', 'tab_popup_section', 'field_gs_tab_popup_section', 'tab', $gOrder++);
        $this->createField($generalGroup->id, null, 'Popup Eyebrow', 'popup_eyebrow', 'field_gs_popup_eyebrow', 'text', $gOrder++);
        $this->createField($generalGroup->id, null, 'Popup Title', 'popup_title', 'field_gs_popup_title', 'text', $gOrder++);
        $this->createField($generalGroup->id, null, 'Popup Description', 'popup_description', 'field_gs_popup_description', 'textarea', $gOrder++, ['options' => ['rows' => 3]]);
        $popupHl = $this->createField($generalGroup->id, null, 'Popup Highlights', 'popup_highlights', 'field_gs_popup_highlights', 'repeater', $gOrder++, [
            'options' => ['button_label' => 'Add Highlight'],
        ]);
        $this->createField($generalGroup->id, $popupHl->id, 'Title', 'title', 'field_gs_popup_hl_title', 'text', 1);
        $this->createField($generalGroup->id, $popupHl->id, 'Description', 'description', 'field_gs_popup_hl_desc', 'text', 2);

        // 2. Home Page Section
        $homeGroup = AcfFieldGroup::create([
            'title' => 'Home Page Section',
            'key' => 'group_home_page_section',
            'description' => 'Hero, Welcome, and Services section fields for the Home page.',
            'position' => 'normal',
            'style' => 'default',
            'is_active' => true,
            'sort_order' => 2,
            'location_rules' => [
                [
                    ['param' => 'page', 'operator' => '==', 'value' => 'home'],
                ],
            ],
        ]);

        $hOrder = 1;
        // Tab 1: Hero
        $this->createField($homeGroup->id, null, 'Hero', 'tab_home_hero', 'field_home_tab_hero', 'tab', $hOrder++);
        $this->createField($homeGroup->id, null, 'Hero Banners Managed in Banners Module', 'hero_banner_notice', 'field_home_hero_banner_notice', 'message', $hOrder++, [
            'instructions' => 'All homepage hero banner slides, titles, highlight text, buttons, and images are managed in the Banners module (Content Architecture -> Banners).',
        ]);

        // Tab 2: Quick Strip
        $this->createField($homeGroup->id, null, 'Quick Strip', 'tab_home_quick_strip', 'field_home_tab_quick_strip', 'tab', $hOrder++);
        $qsRepeater = $this->createField($homeGroup->id, null, 'Quick Strip Items', 'quick_strip_items', 'field_home_quick_strip_items', 'repeater', $hOrder++, [
            'options' => ['button_label' => 'Add Strip Item'],
        ]);
        $this->createField($homeGroup->id, $qsRepeater->id, 'Label', 'label', 'field_home_qs_label', 'text', 1);
        $this->createField($homeGroup->id, $qsRepeater->id, 'URL', 'url', 'field_home_qs_url', 'text', 2);

        // Tab 3: Welcome
        $this->createField($homeGroup->id, null, 'Welcome', 'tab_home_welcome', 'field_home_tab_welcome', 'tab', $hOrder++);
        $this->createField($homeGroup->id, null, 'Welcome Eyebrow', 'home_welcome_eyebrow', 'field_home_welcome_eyebrow', 'text', $hOrder++);
        $this->createField($homeGroup->id, null, 'Welcome Title', 'welcome_title', 'field_home_welcome_title', 'text', $hOrder++);
        $this->createField($homeGroup->id, null, 'Welcome Content', 'welcome_content', 'field_home_welcome_content', 'wysiwyg', $hOrder++, ['options' => ['rows' => 8]]);
        $this->createField($homeGroup->id, null, 'Welcome Image 1', 'welcome_image_1', 'field_home_welcome_image_1', 'image', $hOrder++, ['options' => ['wrapper' => ['width' => 50]]]);
        $this->createField($homeGroup->id, null, 'Welcome Image 2', 'welcome_image_2', 'field_home_welcome_image_2', 'image', $hOrder++, ['options' => ['wrapper' => ['width' => 50]]]);
        $this->createField($homeGroup->id, null, 'Welcome Button', 'welcome_button', 'field_home_welcome_button', 'link', $hOrder++);

        // Tab 4: Services
        $this->createField($homeGroup->id, null, 'Services', 'tab_home_services', 'field_home_tab_services', 'tab', $hOrder++);
        $this->createField($homeGroup->id, null, 'Services Eyebrow', 'home_services_eyebrow', 'field_home_services_eyebrow', 'text', $hOrder++);
        $this->createField($homeGroup->id, null, 'Services Title', 'services_title', 'field_home_services_title', 'text', $hOrder++);
        $this->createField($homeGroup->id, null, 'Services Description', 'services_description', 'field_home_services_description', 'textarea', $hOrder++, ['options' => ['rows' => 3]]);

        // Tab 5: Feature Banner
        $this->createField($homeGroup->id, null, 'Feature Banner', 'tab_home_feature', 'field_home_tab_feature', 'tab', $hOrder++);
        $this->createField($homeGroup->id, null, 'Feature Background Image', 'feature_image', 'field_home_feature_image', 'image', $hOrder++);
        $this->createField($homeGroup->id, null, 'Feature Title', 'feature_title', 'field_home_feature_title', 'text', $hOrder++);
        $this->createField($homeGroup->id, null, 'Feature Description', 'feature_description', 'field_home_feature_description', 'textarea', $hOrder++, ['options' => ['rows' => 3]]);
        $this->createField($homeGroup->id, null, 'Feature Button', 'feature_button', 'field_home_feature_button', 'link', $hOrder++);

        // Tab 6: Service Area
        $this->createField($homeGroup->id, null, 'Service Area', 'tab_home_service_area', 'field_home_tab_service_area', 'tab', $hOrder++);
        $this->createField($homeGroup->id, null, 'Service Area Eyebrow', 'home_service_area_eyebrow', 'field_home_service_area_eyebrow', 'text', $hOrder++);
        $this->createField($homeGroup->id, null, 'Service Area Title', 'service_area_title', 'field_home_service_area_title', 'text', $hOrder++);
        $this->createField($homeGroup->id, null, 'Service Area Description', 'service_area_description', 'field_home_service_area_description', 'textarea', $hOrder++, ['options' => ['rows' => 3]]);
        $this->createField($homeGroup->id, null, 'Service Area Button', 'service_area_button', 'field_home_service_area_button', 'link', $hOrder++);

        // Tab 7: Why Choose Us (Notice only — managed in General Settings)
        $this->createField($homeGroup->id, null, 'Why Choose Us', 'tab_home_why', 'field_home_tab_why', 'tab', $hOrder++);
        $this->createField($homeGroup->id, null, 'Why Choose Us Managed in General Settings', 'why_choose_us_notice', 'field_home_why_notice', 'message', $hOrder++, [
            'instructions' => 'The Why Choose Us section heading, eyebrow, image, and highlights are managed globally in General Settings -> Why Choose Us.',
        ]);

        // Tab 8: FAQ (Notice only — managed in General Settings & FAQs module)
        $this->createField($homeGroup->id, null, 'FAQ', 'tab_home_faq', 'field_home_tab_faq', 'tab', $hOrder++);
        $this->createField($homeGroup->id, null, 'FAQ Section Managed in General Settings', 'home_faq_notice', 'field_home_faq_notice', 'message', $hOrder++, [
            'instructions' => 'The FAQ section heading, description, and button are managed globally in General Settings -> FAQ, and individual Q&As come from the FAQs module (items marked Trending appear on the homepage).',
        ]);

        // 3. Hero Banner Fields
        $bannerGroup = AcfFieldGroup::create([
            'title' => 'Hero Banner Fields',
            'key' => 'group_hero_banner_fields',
            'description' => 'Highlight text, action buttons, and image caption for hero banners.',
            'position' => 'normal',
            'style' => 'default',
            'is_active' => true,
            'sort_order' => 3,
            'location_rules' => [
                [
                    ['param' => 'post_type', 'operator' => '==', 'value' => 'banners'],
                ],
            ],
        ]);

        $this->createField($bannerGroup->id, null, 'Banner Highlight Text', 'highlight_text', 'field_banner_highlight_text', 'text', 1);
        $this->createField($bannerGroup->id, null, 'Banner Primary Button', 'primary_button', 'field_banner_primary_button', 'link', 2, ['options' => ['wrapper' => ['width' => 50]]]);
        $this->createField($bannerGroup->id, null, 'Banner Secondary Button', 'secondary_button', 'field_banner_secondary_button', 'link', 3, ['options' => ['wrapper' => ['width' => 50]]]);
        $this->createField($bannerGroup->id, null, 'Banner Image Caption', 'banner_caption', 'field_banner_image_caption', 'text', 4);

        // 4. Service Details
        $serviceGroup = AcfFieldGroup::create([
            'title' => 'Service Details',
            'key' => 'group_service_details',
            'description' => 'Eyebrow and key highlights for individual services.',
            'position' => 'normal',
            'style' => 'default',
            'is_active' => true,
            'sort_order' => 4,
            'location_rules' => [
                [
                    ['param' => 'post_type', 'operator' => '==', 'value' => 'services'],
                ],
            ],
        ]);

        $this->createField($serviceGroup->id, null, 'Service Eyebrow', 'service_eyebrow', 'field_service_eyebrow', 'text', 1);
        $serviceHighlights = $this->createField($serviceGroup->id, null, 'Service Highlights', 'service_highlights', 'field_service_highlights', 'repeater', 2);
        $this->createField($serviceGroup->id, $serviceHighlights->id, 'Title', 'title', 'field_service_hl_title', 'text', 1);
        $this->createField($serviceGroup->id, $serviceHighlights->id, 'Description', 'description', 'field_service_hl_description', 'textarea', 2);

        // 6. SEO Settings (Options Page: seo_settings)
        $seoSettingsGroup = AcfFieldGroup::create([
            'title' => 'SEO Settings',
            'key' => 'group_seo_settings',
            'description' => 'Search console verification and tracking scripts for head & body.',
            'position' => 'normal',
            'style' => 'default',
            'is_active' => true,
            'sort_order' => 6,
            'location_rules' => [
                [
                    ['param' => 'options_page', 'operator' => '==', 'value' => 'seo_settings'],
                ],
            ],
        ]);

        $this->createField($seoSettingsGroup->id, null, 'Search Console', 'search_console', 'field_seo_search_console', 'textarea', 1, [
            'instructions' => 'Meta tag or verification snippet placed inside the <head> tag on the frontend.',
            'options' => ['rows' => 4],
        ]);
        $this->createField($seoSettingsGroup->id, null, 'Head Script', 'head_script', 'field_seo_head_script', 'textarea', 2, [
            'instructions' => 'Analytics or tracking scripts placed inside the <head> tag on the frontend.',
            'options' => ['rows' => 5],
        ]);
        $this->createField($seoSettingsGroup->id, null, 'Body Script', 'body_script', 'field_seo_body_script', 'textarea', 3, [
            'instructions' => 'Noscript or tracking snippets placed immediately after the opening <body> tag.',
            'options' => ['rows' => 5],
        ]);

        // 7. Function Settings (Options Page: function_settings)
        $functionSettingsGroup = AcfFieldGroup::create([
            'title' => 'Function Settings',
            'key' => 'group_function_settings',
            'description' => 'Custom CSS and JavaScript injected globally on the frontend.',
            'position' => 'normal',
            'style' => 'default',
            'is_active' => true,
            'sort_order' => 7,
            'location_rules' => [
                [
                    ['param' => 'options_page', 'operator' => '==', 'value' => 'function_settings'],
                ],
            ],
        ]);

        $this->createField($functionSettingsGroup->id, null, 'CSS', 'custom_css', 'field_fn_custom_css', 'textarea', 1, [
            'instructions' => 'Custom CSS injected inside <style> at the end of the <head> tag.',
            'options' => ['rows' => 6],
        ]);
        $this->createField($functionSettingsGroup->id, null, 'JavaScript', 'custom_javascript', 'field_fn_custom_javascript', 'textarea', 2, [
            'instructions' => 'Custom JavaScript executed inside DOMContentLoaded at the end of the <body> tag.',
            'options' => ['rows' => 6],
        ]);

        // Step 3: Seed default ACF field values for General Settings & Home Page
        $this->seedDefaultValues();
    }

    private function seedDefaultValues(): void
    {
        $fieldsByName = AcfField::whereNull('parent_id')->get()->keyBy('name');

        $saveValue = function (string $entityType, int $entityId, string $fieldName, mixed $value) use ($fieldsByName): void {
            $field = $fieldsByName->get($fieldName);
            $encoded = is_array($value) ? json_encode($value) : (string) $value;

            $existing = AcfFieldValue::where('entity_type', $entityType)
                ->where('entity_id', $entityId)
                ->where('field_name', $fieldName)
                ->first();

            if ($existing) {
                if ($field && $existing->field_id !== $field->id) {
                    $existing->update(['field_id' => $field->id]);
                }
                if ($existing->value === null || $existing->value === '' || $existing->value === '[]') {
                    $existing->update(['value' => $encoded]);
                }
                return;
            }

            AcfFieldValue::create([
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'field_name' => $fieldName,
                'field_id' => $field?->id,
                'value' => $encoded,
            ]);
        };

        // General Settings (Options Page: entity_type = 'option', entity_id = 0)
        $generalDefaults = [
            'header_cta_button' => ['title' => 'Get in Touch', 'url' => '/contact', 'target' => '_self'],
            'header_announcement_bar' => 'NDIS-friendly accommodation support & trusted home cleaning across Victoria.',
            'company_information' => [
                'email_address' => 'info@sayobrightfuture.com.au',
                'phone_number' => '0402 933 561',
                'address' => 'Caroline Springs, VIC 3336, Australia',
                'office_address' => 'Caroline Springs, VIC 3336, Australia',
                'abn' => '95 688 625 845',
                'acn' => '688 625 845',
                'footer_tagline' => 'Supporting Better Living, Every Day.',
                'footer_intro' => 'Thoughtful accommodation support and professional cleaning services to help create comfortable, welcoming spaces.',
                'footer_copyright' => '© Sayo Bright Future Support. All rights reserved.',
            ],
            'default_meta_title' => 'Sayo Bright Future Support — Accommodation Support & Cleaning Services',
            'default_meta_description' => 'Thoughtful accommodation support and professional cleaning services in Caroline Springs and Greater Melbourne Western Suburbs.',
            'default_twitter_card' => 'summary_large_image',
            'faq_eyebrow' => 'Questions',
            'faq_title' => 'Common questions, clear answers.',
            'faq_content' => 'Practical information about our accommodation support, home cleaning, and service availability.',
            'faq_button' => ['title' => 'View All FAQs', 'url' => '/faqs', 'target' => '_self'],
            'process_eyebrow' => 'Our Process',
            'process_title' => 'A simple, supportive process from start to finish.',
            'process_button' => ['title' => 'See Our Approach', 'url' => '/our-approach', 'target' => '_self'],
            'process_steps' => [
                ['title' => 'Initial Enquiry', 'content' => 'Share your needs, preferred timing, and suburb with our friendly team.'],
                ['title' => 'Tailored Plan', 'content' => 'We match the right support and cleaning schedule to your household or property.'],
                ['title' => 'Reliable Delivery', 'content' => 'Consistent, respectful visits delivered with care and attention to detail.'],
            ],
            'why_eyebrow' => 'Why Choose Us',
            'why_title' => 'Care that feels dependable, respectful, and tailored.',
            'why_highlights' => [
                ['title' => 'Consistent local team', 'description' => 'Familiar, vetted support workers and cleaners across Caroline Springs and Melbourne West.'],
                ['title' => 'Respectful in-home care', 'description' => 'Calm, person-centred support tailored around your daily routines and privacy.'],
                ['title' => 'Flexible scheduling', 'description' => 'Regular weekly visits, short-term assistance, or one-off deep cleans.'],
            ],
            'cta_eyebrow' => 'Get Started',
            'cta_title' => 'Ready for practical support you can rely on?',
            'cta_content' => 'Reach out to discuss accommodation support or home cleaning in Caroline Springs and surrounding suburbs.',
            'cta_button' => ['title' => 'Contact Our Team', 'url' => '/contact', 'target' => '_self'],
            'popup_eyebrow' => 'Get in Touch',
            'popup_title' => "Let's Connect",
            'popup_description' => 'Share a few details about your support or cleaning needs and our team will get back to you shortly.',
            'popup_highlights' => [
                ['title' => 'Quick response', 'description' => 'Prompt, friendly replies from our local team.'],
                ['title' => 'Tailored support', 'description' => 'Personalised care around your daily routine.'],
                ['title' => 'No obligation', 'description' => 'Clear guidance and transparent next steps.'],
            ],
        ];

        foreach ($generalDefaults as $fieldName => $val) {
            $saveValue('option', 0, $fieldName, $val);
        }

        // Home Page (entity_type = Page::class, entity_id = $homePage->id)
        $homePage = Page::where('slug', 'home')->first();
        if ($homePage) {
            $homeDefaults = [
                'quick_strip_items' => [
                    ['label' => 'Accommodation Support', 'url' => '/services'],
                    ['label' => 'Home Cleaning', 'url' => '/services'],
                    ['label' => 'Caroline Springs & surrounds', 'url' => '/contact'],
                ],
                'home_welcome_eyebrow' => 'Welcome',
                'welcome_title' => 'Making everyday living feel <em>easier.</em>',
                'welcome_content' => "<p>Sayo Bright Future Support is based in Caroline Springs and provides accommodation support and dependable cleaning services designed around comfort, dignity, and consistency.</p>\n<ul>\n  <li>Person-centred, respectful support</li>\n  <li>Reliable residential &amp; deep cleaning</li>\n  <li>Clear communication &amp; local care</li>\n</ul>",
                'welcome_image_1' => 'assets/welcome.jpg',
                'welcome_image_2' => 'assets/detail.jpg',
                'welcome_button' => ['title' => 'Learn More About Us', 'url' => '/about', 'target' => '_self'],
                'home_services_eyebrow' => 'Our Services',
                'services_title' => 'Thoughtful services for better everyday living.',
                'services_description' => 'Find out how we can help you or someone you care for live more comfortably and independently.',
                'feature_image' => 'assets/comfort.jpg',
                'feature_title' => 'Creating spaces where comfort comes first.',
                'feature_description' => 'From accommodation-related support to spotless home upkeep, our team focuses on detail, warmth, and reliability.',
                'feature_button' => ['title' => 'Talk to Our Team', 'url' => '/contact', 'target' => '_self'],
                'home_service_area_eyebrow' => 'Service Area',
                'service_area_title' => 'Caroline Springs & Greater Melbourne Western Suburbs',
                'service_area_description' => 'Tell us your suburb or postcode and we will confirm availability and support options in your area.',
                'service_area_button' => ['title' => 'Enquire About Availability', 'url' => '/contact', 'target' => '_self'],
            ];

            foreach ($homeDefaults as $fieldName => $val) {
                $saveValue(Page::class, (int) $homePage->id, $fieldName, $val);
            }
        }

        // Banners (entity_type = SectionPost::class)
        $bannerDefaults = [
            'support-at-home' => [
                'highlight_text' => 'Made Practical.',
                'primary_button' => ['title' => 'Explore Accommodation Support', 'url' => '/services/accommodation-support', 'target' => '_self'],
                'secondary_button' => ['title' => 'Contact Our Team', 'url' => '/contact', 'target' => '_self'],
                'banner_caption' => 'Support that starts with you',
            ],
            'home-cleaning' => [
                'highlight_text' => 'Clean & Fresh.',
                'primary_button' => ['title' => 'Explore Cleaning Services', 'url' => '/services/cleaning', 'target' => '_self'],
                'secondary_button' => ['title' => 'Contact Our Team', 'url' => '/contact', 'target' => '_self'],
                'banner_caption' => 'Care in the details',
            ],
            'comfortable-living' => [
                'highlight_text' => 'Comfort First.',
                'primary_button' => ['title' => 'See How We Work', 'url' => '/our-approach', 'target' => '_self'],
                'secondary_button' => ['title' => 'Contact Our Team', 'url' => '/contact', 'target' => '_self'],
                'banner_caption' => 'Comfort comes first',
            ],
        ];

        foreach ($bannerDefaults as $slug => $fields) {
            $banner = \App\Models\SectionPost::where('kind', 'banners')->where('slug', $slug)->first();
            if ($banner) {
                foreach ($fields as $fieldName => $val) {
                    $saveValue(\App\Models\SectionPost::class, (int) $banner->id, $fieldName, $val);
                }
            }
        }
    }

    private function createField(
        int $groupId,
        ?int $parentId,
        string $label,
        string $name,
        string $key,
        string $type,
        int $sortOrder,
        array $extra = []
    ): AcfField {
        return AcfField::create(array_merge([
            'field_group_id' => $groupId,
            'parent_id' => $parentId,
            'label' => $label,
            'name' => $name,
            'key' => $key,
            'type' => $type,
            'required' => false,
            'sort_order' => $sortOrder,
        ], $extra));
    }
}
