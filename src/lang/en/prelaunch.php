<?php

declare(strict_types=1);

/**
 * This file is part of simplysmart/polygon.
 *
 * Copyright (c) 2026 Marcin Ulezalka <marcin.ulezalka@simplysmart.pl>
 *
 * Licensed under the Simplysmart Restricted Source License 1.0.
 * See the LICENSE file distributed with this source code.
 */

return [

    'badge' => 'Prelaunch',
    'eyebrow' => 'Launching: December 2026',
    'title_before' => "I'm building your",
    'title_accent' => 'space',
    'lead_strong' => 'One core, endless possibilities.',
    'lead' => 'Combine modules into one coherent whole and build tools that fit your own needs — no clutter, no compromises.',

    'stage_aria' => 'Loading animation and core features',
    'hint' => 'Click the cards around the bolt to see the core features. When the bolt discharges, the sign-up form takes its place.',

    'sign_up_now' => 'Sign up now',

    'steps' => [
        'concept' => 'Concept',
        'design' => 'Design',
        'build' => 'Build',
        'start' => 'Launch',
    ],

    'wait' => [
        'form' => 'Sign-up form',
        'paused' => 'Paused — you’re filling in the form',
        'countdown' => 'The bolt recharges in :seconds s',
    ],

    'form' => [
        'title' => 'Sign up for the launch',
        'subtitle' => 'Get notified when Polygon launches',
        'close' => 'Close the form and return to the animation',
        'email' => 'Email',
        'email_placeholder' => 'you@email.com',
        'apps_legend' => 'Which app is missing from your daily work? (pick any)',
        'privacy_note' => 'One message on launch day. No spam. How we process data:',
        'privacy_link' => 'privacy policy',
        'submit' => 'Notify me',
    ],

    'sent' => [
        'title' => "You're on the list!",
        'subtitle' => "We'll let you know when Polygon launches.",
        'body' => "Thanks for telling me what's missing — your answers help me decide which module comes first.",
    ],

    'error' => "Couldn't sign you up. Please try again shortly.",

    'apps' => [
        'simplyQ' => ['name' => 'SimplyQ', 'description' => 'Team quality monitoring'],
        'smartBoard' => ['name' => 'SmartBoard', 'description' => 'License management system'],
        'simplyTry' => ['name' => 'SimplyTry', 'description' => 'Development environment management'],
        'elearning' => ['name' => 'E-learning', 'description' => 'Training and course platform'],
        'service' => ['name' => 'Device service', 'description' => 'Service management system'],
        'planner' => ['name' => 'Production planner', 'description' => 'Production planning and scheduling'],
    ],

    'features' => [
        'zones' => ['title' => 'System zones', 'description' => 'Separate sign-in, dedicated sessions and advanced permission management.'],
        'sign_in' => ['title' => 'Email + PIN sign-in', 'description' => 'Secure authentication: a modern sign-in with an email code and a PIN.'],
        'dictionaries' => ['title' => 'Global dictionaries', 'description' => 'Built-in databases of countries, languages, currencies and current VAT rates.'],
        'audit' => ['title' => 'Audit trail', 'description' => 'Full change audit: automatic history across every data source — who changed what, and when.'],
        'locale' => ['title' => 'i18n localization', 'description' => 'Precise formatting of text, numbers and dates for the user\'s language.'],
        'standards' => ['title' => 'Standards & documentation', 'description' => 'Consistent code standards checked automatically, up-to-date docs and controlled releases of every package.'],
        'cookies' => ['title' => 'Cookies Consent 2.0', 'description' => 'Cookie consent management compliant with the Consent 2.0 standard — ready to plug analytics tools into.'],
        'wcag' => ['title' => 'WCAG 2.2 accessibility', 'description' => 'Interfaces compliant with WCAG 2.2: proper contrast, keyboard and screen-reader support.'],
        'themes' => ['title' => 'Per-zone themes', 'description' => 'An independent theme system for every zone, with ready views built on the Polygon Design System.'],
    ],

    'footer' => [
        'copyright' => '© 2026 Polygon',
        'built_by' => 'Built by',
        'home_aria' => 'Polygon — home page',
        'simplysmart_aria' => 'Simplysmart — home page',
    ],

    'theme' => [
        'legend' => 'Colour mode',
    ],

    'accessibility' => [
        'title' => 'Accessibility',
        'subtitle' => 'Text size and contrast compliant with WCAG 2.2',
        'close' => 'Close accessibility settings',
        'strip' => 'Changes apply at once and are remembered in this browser',
        'font_size' => 'Text size',
        'contrast' => 'Contrast',
        'contrast_standard' => 'Standard',
        'contrast_standard_description' => 'Light or dark mode colours from the switch next to it',
        'contrast_wcag_description' => 'Text contrast of at least 4.5:1 (AA), no shadows',
        'contrast_wcag_contrast_description' => 'Contrast of at least 7:1 (AAA), light text on black',
        'reset' => 'Restore defaults',
        'done' => 'Done',
    ],

    'consent' => [
        'aria' => 'Cookie consent',
        'text' => 'We use cookies necessary for the site to work. With your consent we will also add analytics and marketing cookies. Details are in our',
        'policy_link' => 'cookie policy',
        'accept' => 'Agree',
        'reject' => 'Necessary only',
        'settings' => 'Settings',
        'open_settings' => 'Cookie settings',
        'dialog_title' => 'Cookie settings',
        'dialog_subtitle' => 'What you agree to on this site',
        'dialog_strip' => 'Necessary ones always work, the others only with your consent',
        'dialog_intro' => 'Choose which cookies you agree to. You can change or withdraw your consent at any time with the “Cookie settings” button in the page footer.',
        'always_on' => 'Always on',
        'browser_note' => 'You can also block or delete cookies in your browser settings — instructions for popular browsers are in our',
        'browser_link' => 'cookie policy',
        'save' => 'Save choice',
        'accept_all' => 'Accept all',
        'reject_all' => 'Reject all',
        'close' => 'Close cookie settings',
        'saved' => 'Cookie settings saved.',
        'categories' => [
            'necessary' => ['label' => 'Necessary', 'description' => 'Session, form abuse protection, remembering your consent choice and display settings. The site does not work without them, so they need no consent.'],
            'analytics' => ['label' => 'Analytics', 'description' => 'Anonymous visit statistics showing what works on the site and what is worth improving.'],
            'marketing' => ['label' => 'Marketing', 'description' => 'Measuring campaign performance and tailoring ads to your interests, also on other sites.'],
        ],
    ],

    'cookies' => [
        'zone' => 'zone',
        'name' => 'Name',
        'purpose_heading' => 'Purpose',
        'lifetime_heading' => 'Lifetime',
        'purpose' => [
            'session' => 'Site session — keeps state between requests (e.g. the message after signing up).',
            'xsrf' => 'Protects forms against CSRF (requests forged on your behalf).',
            'zone_session' => 'Session of the account signed in to an application zone.',
            'trusted_device' => 'Trusted device — lets you skip the e-mail code on your next sign-in, if you ask for it.',
            'consent' => 'Your cookie consent choice.',
            'theme' => 'Chosen colour mode (light, dark, high contrast).',
            'font_size' => 'Chosen text size.',
        ],
        'lifetime' => [
            'session' => 'up to 2 hours of inactivity',
            'xsrf' => 'up to 2 hours of inactivity',
            'zone_session' => 'until the zone session ends',
            'trusted_device' => 'until the device trust ends',
            'consent' => '180 days',
            'theme' => '1 year',
            'font_size' => '1 year',
        ],
    ],

    'legal' => [
        'footer_aria' => 'Legal information',
        'updated' => 'Last updated: :date',
        'back' => 'Home page',
        'external' => '(opens in a new tab)',

        'privacy' => [
            'title' => 'Privacy policy',
            'lead' => 'How we process the personal data of people visiting the Polygon start page and signing up for the launch notification.',
            'controller' => [
                'heading' => 'Data controller',
                'p1' => 'The controller of your personal data is :controller.',
                'p2' => 'For personal data matters, write to :email.',
            ],
            'data' => [
                'heading' => 'What data we process',
                'p1' => 'We process only the data we need:',
                'items' => [
                    '1' => 'the e-mail address given in the launch sign-up form,',
                    '2' => 'the applications ticked in the form as needed in your work,',
                    '3' => 'technical data: IP address, browser type and time of visit, recorded in server logs and in cookies necessary for the site to work.',
                ],
            ],
            'purposes' => [
                'heading' => 'Purposes and legal bases',
                'p1' => 'We process the data for the following purposes:',
                'items' => [
                    '1' => 'sending the Polygon launch notification — based on your consent (Art. 6(1)(a) GDPR), given by signing up in the form,',
                    '2' => 'deciding the order of building modules based on the ticked applications — our legitimate interest (Art. 6(1)(f) GDPR),',
                    '3' => 'keeping the site secure and preventing abuse, e.g. limiting sign-ups from one IP address — our legitimate interest (Art. 6(1)(f) GDPR).',
                ],
            ],
            'retention' => [
                'heading' => 'How long we keep the data',
                'p1' => 'We keep the e-mail address and chosen applications until the launch notification is sent or consent is withdrawn — whichever comes first.',
                'p2' => 'We keep technical data in server logs for no longer than 30 days, unless it is needed to investigate abuse.',
            ],
            'recipients' => [
                'heading' => 'Who receives the data',
                'p1' => 'Data may only go to providers serving us: server hosting and e-mail. They process it on our instructions, under a data processing agreement.',
                'p2' => 'We do not sell data or share it with others for marketing. If a provider processes data outside the European Economic Area, it does so under standard contractual clauses approved by the European Commission.',
            ],
            'rights' => [
                'heading' => 'Your rights',
                'p1' => 'Regarding the processing of your data, you have the right to:',
                'items' => [
                    '1' => 'access your data and get a copy of it,',
                    '2' => 'rectify inaccurate data,',
                    '3' => 'erase your data and restrict its processing,',
                    '4' => 'port your data to another controller,',
                    '5' => 'object to processing based on legitimate interest,',
                    '6' => 'withdraw consent at any time — without affecting the lawfulness of processing before the withdrawal.',
                ],
                'p2' => 'You also have the right to lodge a complaint with the President of the Personal Data Protection Office (ul. Stawki 2, 00-193 Warsaw, Poland) if you believe we process your data unlawfully.',
            ],
            'voluntary' => [
                'heading' => 'Voluntariness and profiling',
                'p1' => 'Giving your e-mail address is voluntary, but without it we cannot send the launch notification. Ticking applications is fully optional.',
                'p2' => 'We make no automated decisions about you and do not profile you based on the data provided.',
            ],
            'cookies' => [
                'heading' => 'Cookies',
                'p1' => 'The rules for using cookies and managing consent are described in the cookie policy.',
            ],
            'changes' => [
                'heading' => 'Policy changes',
                'p1' => 'We may change this policy, e.g. after adding a new site feature or a change in law. The current version is always available on this page, with the date of the last update.',
            ],
        ],

        'cookies' => [
            'title' => 'Cookie policy',
            'lead' => 'Which cookies the Polygon start page uses, why, and how you can manage them.',
            'what' => [
                'heading' => 'What cookies are',
                'p1' => 'Cookies are small text files a site stores in your browser. On later visits the browser sends them back, so the site remembers e.g. your session or chosen settings.',
                'p2' => 'The controller of data collected with cookies is :controller. Read more about data processing in the privacy policy.',
            ],
            'categories' => [
                'heading' => 'Types of cookies',
                'p1' => 'We group cookies into three categories. Necessary ones always work, the others only with your consent.',
            ],
            'list' => [
                'heading' => 'Necessary cookies',
                'p1' => 'The site currently sets only the necessary cookies below. We start analytics and marketing tools only after your consent — when we add them, we will describe their cookies here.',
            ],
            'manage' => [
                'heading' => 'Managing consent',
                'p1' => 'On your first visit the consent bar lets you accept all cookies, limit them to necessary ones or choose categories in the settings. We remember your choice for 180 days.',
                'p2' => 'You can change or withdraw your consent at any time — with the button below or “Cookie settings” in the footer of every page. We pass the consent state to tools following the Google Consent Mode v2 standard.',
            ],
            'browser' => [
                'heading' => 'Browser settings',
                'p1' => 'Regardless of consent on the site, you can manage cookies in your browser settings: block all of them or only third-party cookies, delete stored ones or get notified about every new cookie.',
                'p2' => 'Blocking necessary cookies may make the site harder to use, e.g. sending the sign-up form. Instructions from the makers of popular browsers:',
            ],
            'changes' => [
                'heading' => 'Policy changes',
                'p1' => 'We update the cookie policy whenever the cookies we use change. If the change covers categories that require consent, the consent bar will appear again.',
            ],
        ],
    ],

];
