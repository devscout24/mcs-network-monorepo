<?php

namespace Database\Seeders;

use App\Models\Page;
use App\Models\PageSection;
use Illuminate\Database\Seeder;

class PageContentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Aligned 100% with the frontend constants in `src/constants/*`:
     * - homepage.ts (HOMEPAGE_HERO, HOMEPAGE_FEATURES, HOMEPAGE_SERVICES_HEADER, HOMEPAGE_SERVICE_CARDS, HOMEPAGE_WHY_CHOOSE, HOMEPAGE_TRAINING_CTA)
     * - about.ts (ABOUT_PAGE_HEADER, ABOUT_STORY, ABOUT_STATS, ABOUT_VALUES)
     * - services.ts (SERVICES_PAGE_HEADER, MODERN_SERVICE_CARDS)
     * - contact.ts (CONTACT_PAGE_HEADER, CONTACT_PANEL_ITEMS)
     * - engineer.ts (ENGINEER_APPLICATION_PANEL, ENGINEER_APPLICATION_FORM)
     * - training.ts (TRAINING_HERO, TRAINING_BENEFITS, TRAINING_STEPS, TRAINING_BOTTOM_CTA)
     * - footer.ts (FOOTER_CONFIG, FOOTER_SERVICES_LINKS, FOOTER_CONTACT)
     * - legal.ts (TERMS_AND_SERVICES_CONTENT, PRIVACY_POLICY_CONTENT)
     */
    public function run(): void
    {
        // =========================================================================
        // 1. Homepage (slug: home)
        // =========================================================================
        $home = Page::updateOrCreate(
            ['slug' => 'home'],
            [
                'name' => 'Landing Page (Homepage)',
                'meta_title' => 'MCS Network — Mobile Motorhome & Caravan Servicing',
                'meta_description' => 'Book certified mobile motorhome and caravan engineers online — launching across Scotland, coming soon UK-wide. Includes full service video and digital habitation check report.',
                'is_active' => true,
            ]
        );

        // Section: Hero (From HOMEPAGE_HERO)
        PageSection::updateOrCreate(
            ['page_id' => $home->id, 'section_key' => 'hero'],
            [
                'title' => 'MOBILE MOTORHOME & CARAVAN SERVICING',
                'highlight_text' => 'MOTORHOME & CARAVAN SERVICING',
                'subtitle' => 'Launching across Scotland, coming soon UK-wide.',
                'description' => 'Book online with certified mobile engineers — you get a video of your whole service and a full digital habitation check report, carried out at your location.',
                'button_text' => 'Book a Service',
                'button_url' => '/booking',
                'secondary_button_text' => 'View Services',
                'secondary_button_url' => '/services',
                'background_image' => $this->assetUrl('images/home-hero-bg.png'),
                'mobile_background_image' => $this->assetUrl('images/hero-motorhome-mobile.png'),
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        // Section: Feature Strip (From HOMEPAGE_FEATURES)
        PageSection::updateOrCreate(
            ['page_id' => $home->id, 'section_key' => 'features_strip'],
            [
                'title' => 'Why Owners Trust MCS Network',
                'items' => [
                    [
                        'id' => 'qualified-engineers',
                        'title' => 'QUALIFIED ENGINEERS',
                        'description' => 'Certified engineers working to Approved Workshop Scheme (AWS) standards.',
                        'iconSrc' => $this->assetUrl('assets/qualified-engineers.svg'),
                        'iconAlt' => 'Qualified Engineers Shield Icon',
                    ],
                    [
                        'id' => 'video-of-service',
                        'title' => 'VIDEO OF YOUR SERVICE',
                        'description' => 'You get a video of your whole service plus a digital habitation report.',
                        'iconSrc' => $this->assetUrl('assets/quality-assured.svg'),
                        'iconAlt' => 'Video Walk-Through & Digital Report Icon',
                    ],
                    [
                        'id' => 'scotland-coverage',
                        'title' => 'LAUNCHING IN SCOTLAND',
                        'description' => 'Mobile engineers across Scotland, expanding UK-wide soon.',
                        'iconSrc' => $this->assetUrl('assets/nationwide-coverage.svg'),
                        'iconAlt' => 'Scotland Coverage Map Check Icon',
                    ],
                    [
                        'id' => 'convenient-service',
                        'title' => 'ONLINE BOOKING',
                        'description' => 'Transparent pricing at your location when it suits you.',
                        'iconSrc' => $this->assetUrl('assets/convenient-service.svg'),
                        'iconAlt' => 'Convenient Online Booking Icon',
                    ],
                ],
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        // Section: Our Services Showcase (From HOMEPAGE_SERVICES_HEADER & HOMEPAGE_SERVICE_CARDS)
        $servicesCardsList = [
            [
                'id' => 'motorhome-habitation-check',
                'title' => 'Motorhome Habitation Check',
                'description' => 'Full habitation check carried out to industry standards for motorhomes & campervans.',
                'imageSrc' => $this->assetUrl('images/service-habitation.png'),
                'href' => '/booking?service=motorhome-habitation-check',
                'ctaText' => 'Book this service',
            ],
            [
                'id' => 'caravan-servicing',
                'title' => 'Caravan Servicing',
                'description' => 'Comprehensive tourer annual service including chassis, running gear, damp, gas and electrical checks.',
                'imageSrc' => $this->assetUrl('images/service-habitation.png'),
                'href' => '/booking?service=caravan-servicing',
                'ctaText' => 'Book this service',
            ],
            [
                'id' => 'gas',
                'title' => 'Gas Safety Checks',
                'description' => 'Gas appliance testing and certification for safety and compliance.',
                'imageSrc' => $this->assetUrl('images/service-gas.png'),
                'href' => '/booking?service=gas-safety-checks',
                'ctaText' => 'Book this service',
            ],
            [
                'id' => 'electrical',
                'title' => 'Electrical Checks',
                'description' => 'Electrical system inspections and fault-finding by qualified engineers.',
                'imageSrc' => $this->assetUrl('images/service-electrical.png'),
                'href' => '/booking?service=electrical-checks',
                'ctaText' => 'Book this service',
            ],
            [
                'id' => 'water-damp',
                'title' => 'Water & Damp Checks',
                'description' => 'Water system checks and damp testing to protect your investment.',
                'imageSrc' => $this->assetUrl('images/service-damp.png'),
                'href' => '/booking?service=water-damp-checks',
                'ctaText' => 'Book this service',
            ],
            [
                'id' => 'repairs',
                'title' => 'Repairs',
                'description' => 'On-site repairs for structural, mechanical and appliance faults fixed properly first time.',
                'imageSrc' => $this->assetUrl('images/service-repairs.png'),
                'href' => '/booking?service=repairs',
                'ctaText' => 'Book this service',
            ],
        ];

        PageSection::updateOrCreate(
            ['page_id' => $home->id, 'section_key' => 'services'],
            [
                'subtitle' => 'OUR SERVICES',
                'title' => 'COMPLETE CARE FOR YOUR LEISURE VEHICLE',
                'description' => 'From full annual habitation inspections to urgent gas appliance testing, book trusted local mobile technicians.',
                'items' => $servicesCardsList,
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        // // Keep services_header key synchronized as well so clients querying either key receive full data
        // PageSection::updateOrCreate(
        //     ['page_id' => $home->id, 'section_key' => 'services_header'],
        //     [
        //         'subtitle' => 'OUR SERVICES',
        //         'title' => 'COMPLETE CARE FOR YOUR LEISURE VEHICLE',
        //         'description' => 'From full annual habitation inspections to urgent gas appliance testing, book trusted local mobile technicians.',
        //         'items' => $servicesCardsList,
        //         'sort_order' => 3,
        //         'is_active' => true,
        //     ]
        // );

        // Section: Why Choose MCS Network (From HOMEPAGE_WHY_CHOOSE)
        $whyChooseBenefits = [
            'Network of fully trained and insured engineers',
            'High quality workmanship and attention to detail',
            'Transparent pricing with no hidden costs',
            'Convenient service at your location',
            'Support local businesses and independent engineers',
        ];

        PageSection::updateOrCreate(
            ['page_id' => $home->id, 'section_key' => 'why_choose'],
            [
                'content_collection_id' => null,
                'subtitle' => 'WHY CHOOSE MCS NETWORK?',
                'title' => 'EXPERTS YOU CAN TRUST',
                'button_text' => 'ABOUT US',
                'button_url' => '/about-us',
                'background_image' => $this->assetUrl('images/mcs-van.png'),
                'metadata' => null,
                'items' => $whyChooseBenefits,
                'sort_order' => 4,
                'is_active' => true,
            ]
        );

        // Section: Engineer Training CTA Banner (From HOMEPAGE_TRAINING_CTA)
        PageSection::updateOrCreate(
            ['page_id' => $home->id, 'section_key' => 'training_cta'],
            [
                'title' => 'TRAIN TO BECOME A MCS NETWORK ENGINEER',
                'highlight_text' => 'MCS NETWORK ENGINEER',
                'description' => 'Start your own mobile business with hands-on training, business guidance and ongoing support.',
                'button_text' => 'FIND OUT MORE',
                'button_url' => '/engineer-training',
                'background_image' => $this->assetUrl('images/engineer-training-panel.png'),
                'metadata' => [
                    'highlight' => 'MCS NETWORK ENGINEER',
                    'imageSrc' => $this->assetUrl('images/engineer-training-panel.png'),
                ],
                'sort_order' => 5,
                'is_active' => true,
            ]
        );

        // =========================================================================
        // 2. About Us (slug: about) - From src/constants/about.ts
        // =========================================================================
        $about = Page::updateOrCreate(
            ['slug' => 'about'],
            [
                'name' => 'About Us Page',
                'meta_title' => 'About Us | MCS Network - UK Leisure Vehicle Specialists',
                'meta_description' => 'Learn about MCS Network. Founded to connect UK motorhome and caravan owners with certified, insured mobile engineers.',
                'is_active' => true,
            ]
        );

        // Hero Header Banner
        PageSection::updateOrCreate(
            ['page_id' => $about->id, 'section_key' => 'hero'],
            [
                'subtitle' => 'ABOUT US',
                'title' => 'Built by Engineers, for Owners Who Travel',
                'description' => "MCS Network connects motorhome and caravan owners with certified, insured engineers — wherever they're parked, across the UK.",
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        // Our Story Section
        PageSection::updateOrCreate(
            ['page_id' => $about->id, 'section_key' => 'story'],
            [
                'title' => 'Our Story',
                'description' => "MCS Network was founded to solve a simple problem: finding a trustworthy, qualified engineer for motorhome and caravan servicing shouldn't be a chore.\n\nToday, our network of certified engineers covers the UK, delivering habitation checks, gas and electrical safety, and repairs — all booked online, all backed by transparent pricing and secure payment.",
                'background_image' => $this->assetUrl('images/about-team.png'),
                'metadata' => [
                    'paragraphs' => [
                        "MCS Network was founded to solve a simple problem: finding a trustworthy, qualified engineer for motorhome and caravan servicing shouldn't be a chore.",
                        "Today, our network of certified engineers is launching across Scotland and expanding UK-wide, delivering habitation checks, gas and electrical safety, and repairs — all booked online, all backed by transparent pricing and secure payment.",
                    ],
                    'imageAlt' => 'MCS Network engineer team in front of motorhome',
                ],
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        // Stats Strip (From ABOUT_STATS)
        PageSection::updateOrCreate(
            ['page_id' => $about->id, 'section_key' => 'stats'],
            [
                'title' => 'Platform Milestones',
                'items' => [
                    ['id' => 'network', 'value' => 'Scotland', 'label' => 'Launching Now (UK Soon)'],
                    ['id' => 'certified', 'value' => '100%', 'label' => 'Vetted & Certified'],
                    ['id' => 'insured', 'value' => '£2M+', 'label' => 'Liability Cover'],
                    ['id' => 'standards', 'value' => 'AWS', 'label' => 'Standard Procedures'],
                ],
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        // What We Stand For Section (From ABOUT_VALUES)
        PageSection::updateOrCreate(
            ['page_id' => $about->id, 'section_key' => 'values'],
            [
                'title' => 'What We Stand For',
                'items' => [
                    [
                        'id' => 'trained-insured',
                        'title' => 'Fully Trained & Insured',
                        'description' => 'Every engineer is vetted, trained, and covered by insurance before joining the network.',
                    ],
                    [
                        'id' => 'transparent-pricing',
                        'title' => 'Transparent Pricing',
                        'description' => 'No hidden costs — you see the price before you book, every time.',
                    ],
                    [
                        'id' => 'supporting-local',
                        'title' => 'Supporting Local Engineers',
                        'description' => 'We help independent engineers build their own mobile business, not replace them.',
                    ],
                ],
                'sort_order' => 4,
                'is_active' => true,
            ]
        );

        // Why Choose MCS Network Band on About Page
        PageSection::updateOrCreate(
            ['page_id' => $about->id, 'section_key' => 'why_choose'],
            [
                'content_collection_id' => null,
                'subtitle' => 'WHY CHOOSE MCS NETWORK?',
                'title' => 'EXPERTS YOU CAN TRUST',
                'button_text' => 'ABOUT US',
                'button_url' => '/about-us',
                'background_image' => $this->assetUrl('images/mcs-van.png'),
                'metadata' => null,
                'items' => $whyChooseBenefits,
                'sort_order' => 5,
                'is_active' => true,
            ]
        );

        // Engineer Training CTA on About Page
        PageSection::updateOrCreate(
            ['page_id' => $about->id, 'section_key' => 'training_cta'],
            [
                'title' => 'TRAIN TO BECOME A MCS NETWORK ENGINEER',
                'highlight_text' => 'MCS NETWORK ENGINEER',
                'description' => 'Start your own mobile business with hands-on training, business guidance and ongoing support.',
                'button_text' => 'FIND OUT MORE',
                'button_url' => '/engineer-training',
                'background_image' => $this->assetUrl('images/engineer-training-panel.png'),
                'sort_order' => 6,
                'is_active' => true,
            ]
        );

        // =========================================================================
        // 3. Services Hub (slug: services) - From src/constants/services.ts
        // =========================================================================
        $services = Page::updateOrCreate(
            ['slug' => 'services'],
            [
                'name' => 'Services Hub',
                'meta_title' => 'Our Services | MCS Network - Motorhome & Caravan Servicing UK',
                'meta_description' => 'Explore our complete range of certified motorhome and caravan services — launching across Scotland, coming soon UK-wide. Habitation checks, gas safety checks, electrical inspections, damp testing, and repairs.',
                'is_active' => true,
            ]
        );

        // Header Section
        PageSection::updateOrCreate(
            ['page_id' => $services->id, 'section_key' => 'hero'],
            [
                'subtitle' => 'OUR SERVICES',
                'title' => 'Complete Care for Your Leisure Vehicle',
                'description' => "Certified mobile engineers, transparent pricing — launching across Scotland, coming soon UK-wide.",
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        // Ensure obsolete/redundant sections (faqs, services_grid) are purged for the services page
        PageSection::where('page_id', $services->id)
            ->whereIn('section_key', ['faqs', 'services_grid'])
            ->delete();

        // Why Choose MCS Network Band on Services Page
        PageSection::updateOrCreate(
            ['page_id' => $services->id, 'section_key' => 'why_choose'],
            [
                'content_collection_id' => null,
                'subtitle' => 'WHY CHOOSE MCS NETWORK?',
                'title' => 'EXPERTS YOU CAN TRUST',
                'button_text' => 'ABOUT US',
                'button_url' => '/about-us',
                'background_image' => $this->assetUrl('images/mcs-van.png'),
                'metadata' => null,
                'items' => $whyChooseBenefits,
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        // Engineer Training CTA Banner on Services Page
        PageSection::updateOrCreate(
            ['page_id' => $services->id, 'section_key' => 'training_cta'],
            [
                'title' => 'TRAIN TO BECOME A MCS NETWORK ENGINEER',
                'highlight_text' => 'MCS NETWORK ENGINEER',
                'description' => 'Start your own mobile business with hands-on training, business guidance and ongoing support.',
                'button_text' => 'FIND OUT MORE',
                'button_url' => '/engineer-training',
                'background_image' => $this->assetUrl('images/engineer-training-panel.png'),
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        // =========================================================================
        // 4. Contact Us (slug: contact) - From src/constants/contact.ts
        // =========================================================================
        $contact = Page::updateOrCreate(
            ['slug' => 'contact'],
            [
                'name' => 'Contact Us Page',
                'meta_title' => 'Contact MCS Network — Customer Support & Engineer Inquiries',
                'meta_description' => "Questions about a booking, becoming an engineer, or anything else? We're here to help.",
                'is_active' => true,
            ]
        );

        // Header Section
        PageSection::updateOrCreate(
            ['page_id' => $contact->id, 'section_key' => 'hero'],
            [
                'subtitle' => 'GET IN TOUCH',
                'title' => 'Contact MCS Network',
                'description' => "Questions about a booking, becoming an engineer, or anything else? We're here to help.",
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        // Contact Info Panel Details (From CONTACT_PANEL_ITEMS)
        PageSection::updateOrCreate(
            ['page_id' => $contact->id, 'section_key' => 'contact_details'],
            [
                'title' => 'Direct Contact Information',
                'description' => 'Mon–Sat, 8am–6pm',
                'items' => [
                    [
                        'id' => 'phone',
                        'label' => 'PHONE',
                        'value' => '0330 127 6009',
                        'href' => 'tel:03301276009',
                        'iconSrc' => $this->assetUrl('assets/icons/contact-phone.svg'),
                        'iconAlt' => 'Phone Icon',
                    ],
                    [
                        'id' => 'email',
                        'label' => 'EMAIL',
                        'value' => 'info@mcsnetwork.co.uk',
                        'href' => 'mailto:info@mcsnetwork.co.uk',
                        'iconSrc' => $this->assetUrl('assets/icons/contact-mail.svg'),
                        'iconAlt' => 'Email Icon',
                    ],
                    [
                        'id' => 'coverage',
                        'label' => 'COVERAGE',
                        'value' => 'Launching across Scotland, coming soon UK-wide',
                        'iconSrc' => $this->assetUrl('assets/icons/contact-coverage.svg'),
                        'iconAlt' => 'Coverage Map Pin Icon',
                    ],
                    [
                        'id' => 'hours',
                        'label' => 'HOURS',
                        'value' => 'Mon–Sat, 8am–6pm',
                        'iconSrc' => $this->assetUrl('assets/icons/contact-hours.svg'),
                        'iconAlt' => 'Opening Hours Clock Icon',
                    ],
                ],
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        // Ensure legacy form_config section is removed for contact page
        PageSection::where('page_id', $contact->id)->where('section_key', 'form_config')->delete();

        // =========================================================================
        // 5. Engineer Application (slug: engineer-application) - From src/constants/engineer.ts
        // =========================================================================
        $engApp = Page::updateOrCreate(
            ['slug' => 'engineer-application'],
            [
                'name' => 'Engineer Onboarding & Apply',
                'meta_title' => 'Join MCS Network as a Certified Mobile Engineer',
                'meta_description' => "We're always looking for qualified, insured engineers to join our growing network — launching across Scotland and expanding UK-wide. Flexible working, shared service catalogue, and full support.",
                'is_active' => true,
            ]
        );

        // Ensure obsolete sections (hero, benefits) are purged for engineer-application
        PageSection::where('page_id', $engApp->id)
            ->whereIn('section_key', ['hero', 'benefits'])
            ->delete();

        // Left Panel: Information & Checklist Items (From ENGINEER_APPLICATION_PANEL)
        PageSection::updateOrCreate(
            ['page_id' => $engApp->id, 'section_key' => 'checklist'],
            [
                'subtitle' => 'JOIN OUR NETWORK',
                'title' => 'Become a Certified MCS Network Engineer',
                'description' => "We're always looking for qualified, insured engineers to join our growing network — launching across Scotland and expanding UK-wide. Tell us a bit about yourself below and our team will be in touch to talk through the next steps.",
                'items' => [
                    ['title' => 'Flexible, self-employed working — you choose your own diary'],
                    ['title' => 'Work from wherever you\'re based — no fixed office required'],
                    ['title' => 'One shared service catalogue — every engineer works the same jobs'],
                    ['title' => 'A simple first step — send your details and we\'ll take it from there'],
                ],
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        // Right Panel: Application Form Config (From ENGINEER_APPLICATION_FORM)
        PageSection::updateOrCreate(
            ['page_id' => $engApp->id, 'section_key' => 'application_form'],
            [
                'subtitle' => 'ENGINEER APPLICATION',
                'title' => 'Apply to Join MCS Network',
                'description' => 'Share your details below and our team will be in touch to talk through the next steps — this isn\'t an account signup, just a way to get in touch.',
                'button_text' => 'Submit Application',
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        // =========================================================================
        // 6. Engineer Training (slug: engineer-training) - From src/constants/training.ts
        // =========================================================================
        $engTraining = Page::updateOrCreate(
            ['slug' => 'engineer-training'],
            [
                'name' => 'Engineer Training Hub',
                'meta_title' => 'Engineer Training | MCS Network - Become a Certified Engineer UK',
                'meta_description' => 'Start your own mobile leisure vehicle engineering business with hands-on training and ongoing business support.',
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $engTraining->id, 'section_key' => 'hero'],
            [
                'subtitle' => 'JOIN MCS NETWORK',
                'title' => 'Train to Become a MCS Network Engineer',
                'description' => 'Start your own mobile business with hands-on training, business guidance and ongoing support — no experience required to apply.',
                'button_text' => 'Apply Now',
                'button_url' => '/engineer-application',
                'background_image' => $this->assetUrl('images/engineer-training-hero.png'),
                'sort_order' => 1,
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $engTraining->id, 'section_key' => 'benefits'],
            [
                'title' => 'Why Join MCS Network?',
                'items' => [
                    [
                        'id' => 'schedule',
                        'title' => 'Flexible Schedule',
                        'description' => 'Work the hours and days that suit you — you control your diary.',
                        'iconSrc' => $this->assetUrl('assets/training/calendar.svg'),
                        'iconAlt' => 'Flexible Schedule Calendar Icon',
                    ],
                    [
                        'id' => 'training',
                        'title' => 'Full Training Provided',
                        'description' => 'Hands-on habitation, gas, electrical and repair training — no prior experience needed.',
                        'iconSrc' => $this->assetUrl('assets/training/medal.svg'),
                        'iconAlt' => 'Full Training Provided Medal Icon',
                    ],
                    [
                        'id' => 'support',
                        'title' => 'Ongoing Support',
                        'description' => 'Business guidance, marketing, and a dedicated support team behind you.',
                        'iconSrc' => $this->assetUrl('assets/training/support.svg'),
                        'iconAlt' => 'Ongoing Support Headset Icon',
                    ],
                ],
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $engTraining->id, 'section_key' => 'steps'],
            [
                'title' => 'How to Get Started',
                'items' => [
                    [
                        'stepNumber' => 1,
                        'title' => 'Apply Online',
                        'description' => 'Fill out a short application form with your background and location.',
                    ],
                    [
                        'stepNumber' => 2,
                        'title' => 'Training Assessment',
                        'description' => 'We\'ll assess your fit and arrange hands-on training on our full checklist system.',
                    ],
                    [
                        'stepNumber' => 3,
                        'title' => 'Start Taking Jobs',
                        'description' => 'Get set up with your engineer account, diary, and start accepting local bookings.',
                    ],
                ],
                'sort_order' => 3,
                'is_active' => true,
            ]
        );

        PageSection::updateOrCreate(
            ['page_id' => $engTraining->id, 'section_key' => 'bottom_cta'],
            [
                'title' => 'Ready to start your mobile engineering business?',
                'button_text' => 'Apply Now',
                'button_url' => '/engineer-application',
                'sort_order' => 4,
                'is_active' => true,
            ]
        );

        // =========================================================================
        // 7. Global Layout Content (slug: global) - From src/constants/footer.ts
        // =========================================================================
        $global = Page::updateOrCreate(
            ['slug' => 'global'],
            [
                'name' => 'Global Layout (Header & Footer)',
                'meta_title' => 'MCS Network',
                'meta_description' => 'UK Mobile Caravan & Motorhome Servicing Marketplace',
                'is_dynamic' => false,
                'show_in_footer' => false,
                'is_active' => true,
            ]
        );

        // Header: Only logo is needed per user specification
        PageSection::updateOrCreate(
            ['page_id' => $global->id, 'section_key' => 'header'],
            [
                'title' => 'Main Site Header',
                'metadata' => [
                    'logo_url' => $this->assetUrl('logo.png'),
                    'alt_text' => 'MCS Network — Mobile Caravan & Motorhome Servicing',
                ],
                'is_active' => true,
                'sort_order' => 1,
            ]
        );

        // Footer: Logo, Short Description, Services, Copyright Text, and Dynamic Pages
        PageSection::updateOrCreate(
            ['page_id' => $global->id, 'section_key' => 'footer'],
            [
                'title' => 'Main Site Footer',
                'description' => 'Certified mobile motorhome and caravan servicing with full video walk-throughs and digital reports — launching across Scotland, coming soon UK-wide.',
                'subtitle' => '© 2026 MCS Network. All rights reserved.',
                'metadata' => [
                    'footer_logo' => $this->assetUrl('logo.png'),
                    'short_description' => 'Certified mobile motorhome and caravan servicing with full video walk-throughs and digital reports — launching across Scotland, coming soon UK-wide.',
                    'copyright_text' => '© 2026 MCS Network. All rights reserved.',
                    'phone' => '0330 127 6009',
                    'email' => 'info@mcsnetwork.co.uk',
                    'coverage' => 'Launching across Scotland, coming soon UK-wide',
                    'address' => [
                        'Rogart Street Campus',
                        '4 Rogart Street',
                        'Glasgow',
                        'G40 2AA',
                    ],
                ],
                'items' => [
                    ['label' => 'Motorhome Habitation Check', 'url' => '/services#motorhome-habitation-check'],
                    ['label' => 'Caravan Servicing', 'url' => '/services#caravan-servicing'],
                    ['label' => 'Twin Axle Caravan Servicing', 'url' => '/services#twin-axle-caravan-servicing'],
                    ['label' => 'Gas Safety Checks', 'url' => '/services#gas-safety-checks'],
                    ['label' => 'Electrical Checks', 'url' => '/services#electrical-checks'],
                    ['label' => 'Water & Damp Checks', 'url' => '/services#water-damp-checks'],
                    ['label' => 'Repairs', 'url' => '/services#repairs'],
                ],
                'sort_order' => 2,
                'is_active' => true,
            ]
        );

        // =========================================================================
        // 8. Dynamic Legal Pages (From src/constants/legal.ts)
        // =========================================================================
        Page::updateOrCreate(
            ['slug' => 'terms-and-services'],
            [
                'name' => 'Terms & Services',
                'meta_title' => 'Terms & Services | MCS Network',
                'meta_description' => 'Please read these terms carefully before using MCS Network\'s services.',
                'content' => "<div>\n  <h2>1. Introduction</h2>\n  <p>These Terms &amp; Services ('Terms') govern your use of MCS Network's website and booking platform. By booking a service or using our website, you agree to be bound by these Terms. This is placeholder text and should be replaced with legal copy reviewed by MCS Network's solicitor before publication.</p>\n  <h2>2. Services</h2>\n  <p>MCS Network connects customers with certified, independent engineers for motorhome and caravan servicing, habitation checks, and repairs. Services are booked and paid for through our platform, and carried out by engineers within our network.</p>\n  <h2>3. Bookings &amp; Payment</h2>\n  <p>All bookings are subject to availability. Prices shown at the time of booking are final unless additional work is agreed with you directly. Payment is processed securely through our payment provider.</p>\n  <h2>4. Cancellations &amp; Rescheduling</h2>\n  <p>You may cancel or reschedule a booking in accordance with the cancellation policy shown at the time of booking. Refunds, where applicable, will be processed to your original payment method.</p>\n  <h2>5. Engineer Network</h2>\n  <p>Engineers within the MCS Network are independent, certified professionals who have been vetted and insured before joining the network. MCS Network is not the employer of engineers within the network.</p>\n  <h2>6. Limitation of Liability</h2>\n  <p>MCS Network's liability is limited to the fullest extent permitted by law. Nothing in these Terms limits liability for death, personal injury, or fraud.</p>\n  <h2>7. Changes to These Terms</h2>\n  <p>We may update these Terms from time to time. Continued use of our services after changes are published constitutes acceptance of the updated Terms.</p>\n  <h2>8. Contact Us</h2>\n  <p>Questions about these Terms can be sent to info@mcsnetwork.co.uk or by calling 0330 127 6009.</p>\n</div>",
                'is_dynamic' => true,
                'show_in_footer' => true,
                'is_active' => true,
            ]
        );

        Page::updateOrCreate(
            ['slug' => 'privacy-policy'],
            [
                'name' => 'Privacy Policy',
                'meta_title' => 'Privacy Policy | MCS Network',
                'meta_description' => 'How we collect, use, and protect your personal information.',
                'content' => "<div>\n  <h2>1. Introduction</h2>\n  <p>This Privacy Policy explains how MCS Network collects, uses, and protects your personal information when you use our website and booking platform. This is placeholder text and should be replaced with legal copy reviewed by MCS Network's solicitor before publication.</p>\n  <h2>2. Information We Collect</h2>\n  <p>When you book a service, we collect information including your name, email address, phone number, service address, and payment details. We also collect information automatically, such as how you use our website.</p>\n  <h2>3. How We Use Your Information</h2>\n  <p>We use your information to process bookings, connect you with an engineer, communicate with you about your booking, process payments, and improve our services.</p>\n  <h2>4. Sharing Your Information</h2>\n  <p>We share the information needed to complete your booking with the assigned engineer. We do not sell your personal information to third parties. Payment details are processed securely by our payment provider.</p>\n  <h2>5. Data Security</h2>\n  <p>We use industry-standard measures to protect your personal information from unauthorised access, loss, or misuse.</p>\n  <h2>6. Your Rights</h2>\n  <p>You have the right to access, correct, or request deletion of your personal information. To exercise these rights, contact us using the details below.</p>\n  <h2>7. Cookies</h2>\n  <p>Our website uses cookies to improve your browsing experience and understand how our site is used. You can control cookies through your browser settings.</p>\n  <h2>8. Changes to This Policy</h2>\n  <p>We may update this Privacy Policy from time to time. Continued use of our services after changes are published constitutes acceptance of the updated policy.</p>\n  <h2>9. Contact Us</h2>\n  <p>Questions about this Privacy Policy can be sent to info@mcsnetwork.co.uk or by calling 0330 127 6009.</p>\n</div>",
                'is_dynamic' => true,
                'show_in_footer' => true,
                'is_active' => true,
            ]
        );
    }

    /**
     * Resolve full asset URL using backend domain.
     */
    private function assetUrl(string $path): string
    {
        $baseUrl = rtrim(config('app.url', 'http://localhost:8000'), '/');
        return $baseUrl . '/' . ltrim($path, '/');
    }
}
