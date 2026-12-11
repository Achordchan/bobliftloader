<?php
declare(strict_types=1);
require_once __DIR__ . '/content-limits.php';
require_once __DIR__ . '/content-business.php';

/**
 * The words and pictures of the home and Support pages. The defaults below are the site as written; in WordPress the
 * "网站内容" screens save only what an editor changed (options bl_content_home / bl_content_support), and those changes are
 * laid over the defaults here. The standalone preview has no database and always shows the defaults.
 *
 * Text conventions shared with the admin screens:
 *  - headings: a new line is a line break, *words* in stars take the section's accent (blue or outline);
 *  - rich text: a new line is a line break, and simple links / bold / italics are allowed;
 *  - an empty image means the theme's own photograph.
 */

function bl_home_defaults(): array
{
    return [
        'seo' => [
            'title' => 'Small size. Serious capability.',
            'description' => 'Explore BOB-LIFT skid steer loaders and mini dumpers. A dedicated loader equipment business website of Xuzhou BOB-LIFT Construction Machinery Co., Ltd.',
            'image' => '',
        ],
        'hero' => [
            'eyebrow' => 'LOADER EQUIPMENT. OPEN POSSIBILITIES.',
            'title' => "SMALL SIZE.\nSERIOUS\nCAPABILITY.",
            'button' => 'Explore the range',
            'link' => 'Talk to our team',
            'image' => '',
            'image_mobile' => '',
            'alt' => 'Illustration: a BOB-LIFT BL-T360-H tracked stand-on mini skid steer loader in a stone quarry at dusk, based on product photography',
        ],
        // The second hero slide; the switch above the picture names both slides after the family cards below.
        'hero_dumper' => [
            'eyebrow' => 'MINI DUMPERS. ON TRACKS OR WHEELS.',
            'title' => "MORE LOAD.\nFEWER\nTRIPS.",
            'button' => 'Explore mini dumpers',
            'link' => 'Talk to our team',
            'image' => '',
            'image_mobile' => '',
            'alt' => 'Illustrative stone-quarry scene at dusk based on BOB-LIFT FY30 mini dumper product photography',
        ],
        'families' => [
            'loader' => [
                'label' => 'Skid steer loaders',
                'title' => "SMALL FOOTPRINT.\nBIG POTENTIAL.",
                'description' => 'For the jobs that call for more than one kind of capability. Explore a compact approach to loading, ground preparation and everyday site work.',
                'image' => '',
                'alt' => 'Studio view of a BOB-LIFT tracked mini skid steer loader, based on BL-T1000-H product photography',
            ],
            'dumper' => [
                'label' => 'Mini dumpers',
                'title' => "LESS BACK & FORTH.\nMORE FORWARD.",
                'description' => 'Move soil, gravel and site materials where they need to go. Discover a dedicated range of mini dumpers for the everyday work between A and B.',
                'image' => '',
                'alt' => 'Studio view of a yellow BOB-LIFT site mini dumper, based on FY30 product photography',
            ],
        ],
        'range' => [
            'eyebrow' => '01 / THE EQUIPMENT',
            'title' => 'THE RANGE.',
            'description' => "Two families. {models} models.\nBuilt for the space you actually have.",
            'assist' => 'Different jobs. Different requirements.',
            'assist_link' => 'Let’s find your fit',
        ],
        'applications' => [
            'eyebrow' => '02 / MACHINES BY JOB',
            'title' => "MATCH THE MACHINE\n*TO THE JOB.*",
            'description' => "Start with the job on your site. \nEach row shows the machines that fit it and one key figure for that job.",
            'link' => 'See all applications',
        ],
        // Terms and the four doors into the Support page. The four terms are read from the Support page, not kept here.
        'support' => [
            'eyebrow' => '03 / BUYING & SUPPORT',
            'title' => "BUY DIRECT.\n*STAY SUPPORTED.*",
            'description' => "Order straight from the factory that builds the machine,\nwith one team from your first message to your last spare part.",
            'cards' => [
                ['title' => 'How buying works', 'text' => 'Five steps from your first message to shipment.', 'url' => '/support/#buying'],
                ['title' => 'Parts & service', 'text' => 'Send the model and serial number. We guide you remotely and ship the parts you need.', 'url' => '/support/#after-delivery'],
                ['title' => 'Downloads', 'text' => 'Catalogues, specification sheets and machine videos.', 'url' => '/support/#downloads'],
                ['title' => 'Common questions', 'text' => 'Answers about choosing a machine, shipping and spare parts.', 'url' => '/support/#faq'],
            ],
        ],
        'approach' => [
            'eyebrow' => '04 / THE FACTORY',
            'title' => "WHERE OUR LOADERS\nARE *BUILT.*",
            'text' => 'BOB-LIFT mini skid steer loaders are welded, painted and assembled at our factory in Xuzhou, China. Every loader is run and checked before it is packed for export.',
            'link' => 'About BOB-LIFT',
            'image' => '',
            'alt' => 'A BOB-LIFT technician assembling a tracked loader at the factory in Xuzhou',
            'caption' => 'Loader assembly · BOB-LIFT factory, Xuzhou',
            'facts' => [
                ['value' => 'Xuzhou', 'unit' => 'China', 'label' => 'Factory location'],
                ['value' => '37,000', 'unit' => 'm²', 'label' => 'Factory area'],
                ['value' => '200+', 'unit' => '', 'label' => 'Countries and regions served'],
            ],
            'steps' => [
                ['title' => 'Welded by hand. Painted in your colour.', 'text' => 'Frames are cut and welded by hand. Each frame is painted in the colour on your order. <a href="' . bl_escape(bl_url('/products/skid-steer-loaders/') . '#how-they-are-made') . '">See how loaders are made</a>'],
                ['title' => 'Checked before it ships.', 'text' => 'We check the tank and pipework, then run the engine. We operate every movement, drive the machine and look for oil leaks.'],
                ['title' => 'Visit our factory.', 'text' => 'Send us your dates to visit our factory in Xuzhou, Jiangsu. <a href="' . bl_escape(bl_url('/contact/') . '#enquiry') . '">Plan a visit</a>'],
            ],
        ],
        // A dated promotion above the company stories (a trade show); it shows only with a title and inside its dates.
        'event' => [
            'eyebrow' => '', 'title' => '', 'text' => '',
            'facts' => [],
            'button' => '', 'url' => '', 'image' => '', 'alt' => '',
            'starts' => '', 'ends' => '',
        ],
        'journal' => [
            'eyebrow' => 'FROM THE COMPANY',
            'title' => 'INSIDE BOB-LIFT.',
            'link' => 'All company stories',
        ],
        'contact' => [
            'eyebrow' => 'YOUR NEXT PROJECT STARTS HERE',
            'title' => "LET’S GET\nTO *WORK.*",
            'text' => "A question. A project. A new partnership.\nTell us what you have in mind.",
            'signoff' => 'REAL PEOPLE. PRACTICAL CONVERSATIONS.',
        ],
    ];
}

function bl_support_defaults(): array
{
    return [
        'seo' => [
            'title' => 'Buying, Warranty & Support',
            'description' => 'How buying from BOB-LIFT works: {minimum_order_words}-unit orders, T/T payment, {lead_time} working days to ship, a {warranty_months}-month whole-machine warranty, spare parts, downloads and answers to common questions.',
            'image' => '',
        ],
        'hero' => [
            'eyebrow' => 'SUPPORT / BUYING & AFTER DELIVERY',
            'title' => "FROM ORDER\nTO DELIVERY.\n*AND AFTER.*",
            'text' => 'How an order works, what the warranty covers, and where to find parts, documents and answers. One team handles all of it, from the first message to the last spare part.',
            'link' => 'How buying works',
            'image' => '',
            'alt' => 'A BOB-LIFT technician fitting the hydraulics on a tracked loader at the factory in Xuzhou',
            'caption' => 'The team that builds the machines also answers for them after delivery',
        ],
        // The keys are fixed: product pages quote these four terms by name. Terms confirmed by BOB-LIFT on 2026-09-25.
        'terms' => [
            'moq' => ['label' => 'Minimum order', 'value' => '1', 'unit' => 'unit'],
            'payment' => ['label' => 'Payment', 'value' => 'T/T', 'unit' => ''],
            'lead' => ['label' => 'Ready to ship', 'value' => '8–30', 'unit' => 'working days'],
            'warranty' => ['label' => 'Whole-machine warranty', 'value' => '12', 'unit' => 'months'],
        ],
        'buying' => [
            'eyebrow' => '01 / HOW BUYING WORKS',
            'title' => "FIVE STEPS\n*TO YOUR SITE.*",
            'intro' => 'You deal directly with the company that builds the machine, from the first message to the container door.',
            'steps' => [
                ['title' => 'Tell us the job', 'text' => 'The narrowest opening on your site, the heaviest load and the ground you will work on. A few photos of the route help.', 'link_label' => 'What to send us', 'link_url' => bl_url('/applications/') . '#before-you-enquire'],
                ['title' => 'Quote & configuration', 'text' => 'We suggest a model and confirm its engine, running gear, colour and attachments, then quote on the trade terms you need.', 'link_label' => '', 'link_url' => ''],
                ['title' => 'Place the order', 'text' => '{minimum_order_sentence} {minimum_order_noun} {minimum_order_verb} enough to order. Payment is by T/T bank transfer.', 'link_label' => '', 'link_url' => ''],
                ['title' => 'Built to order', 'text' => 'Your machine is built at our Xuzhou factory, typically in {lead_time_words} working days. Quantity and configuration decide the date, which we confirm with your order.', 'link_label' => '', 'link_url' => ''],
                ['title' => 'Shipping', 'text' => 'We quote FOB, CIF, EXW, DDP, FCA or DAP, and ship by container.', 'link_label' => 'Machines per container', 'link_url' => '#containers'],
            ],
        ],
        'containers' => [
            'title' => 'MACHINES PER CONTAINER.',
            'text' => 'Approximate figures, worked out from each model’s published dimensions for open-seat versions, with loader buckets taken off and packed alongside. We confirm the loading plan with your order.',
            // Machines per 20GP and 40HQ container, estimated from each model's published dimensions against standard interiors.
            'loading' => [
                'bl-t360-h-mini-skid-steer-loader' => [6, 14], 'bl-t460-h-mini-skid-steer-loader' => [6, 14],
                'bl-s390-c-mini-skid-steer-loader' => [6, 12], 'bl-t390-c-mini-skid-steer-loader' => [6, 12],
                'bl-t1000-h-mini-skid-steer-loader' => [5, 11], 'bl-t750-h-mini-skid-steer-loader' => [4, 10],
                'bl-s490-c-mini-skid-steer-loader' => [4, 10], 'bl-t490-c-mini-skid-steer-loader' => [4, 10],
                '500kg-tracked-mini-dumper' => [6, 12], 'tracked-mini-mixer-truck' => [6, 12],
                '1-ton-mini-dumper' => [2, 4], '1-5-ton-mini-dumper' => [2, 4], '2-ton-mini-dumper-with-bucket' => [1, 3],
                '2-ton-mini-dumper' => [1, 2], '3-ton-mini-dumper' => [1, 2], '3-ton-mini-dumper-with-bucket' => [1, 2],
                '4-ton-mini-dumper' => [1, 2], '5-ton-mini-dumper' => [1, 2],
            ],
            'note' => 'With a roof or cab, the FY20-4 to FY50 and FJZ30 dumpers stand 2.65–2.75 m tall, above a container door. Ask how they ship.',
        ],
        'after' => [
            'eyebrow' => '02 / AFTER DELIVERY',
            'title' => "COVERED FOR\n*{warranty_months_upper} MONTHS.*",
            'intro' => 'The team that built your machine stays on the other end of the line, for questions, faults and parts.',
            'warranty_eyebrow' => 'WARRANTY',
            'warranty_title' => 'The whole machine.',
            'warranty_text' => 'Every BOB-LIFT loader and dumper carries a {warranty_months}-month warranty that covers the whole machine.',
            'service_eyebrow' => 'IF SOMETHING GOES WRONG',
            'service_steps' => [
                ['title' => 'Send us the details', 'text' => 'The model, the serial number and a photo or short video of the problem.'],
                ['title' => 'Remote guidance', 'text' => 'Our team talks you through the diagnosis and the fix over WhatsApp, video or email.'],
                ['title' => 'Parts on the way', 'text' => 'We ship the replacement parts to you.'],
            ],
            'parts_image' => '',
            'parts_alt' => 'Hydraulic hose fittings at a loader’s lift arm pivot',
            'parts_eyebrow' => 'SPARE PARTS',
            'parts_title' => 'Original wear parts.',
            'parts_text' => 'We keep a list of original wear parts you can choose from. Order any of these parts from us at any time, quoting your model and serial number.',
            'button' => 'Parts & service request',
            'whatsapp_label' => 'Send us a video on WhatsApp',
            'whatsapp_number' => '8615852499415',
            'whatsapp_message' => 'Hello BOB-LIFT, I need help with my machine. Model: , serial number: .',
        ],
        'downloads' => [
            'eyebrow' => '03 / DOWNLOADS',
            'title' => "KEEP IT\n*ON FILE.*",
            'intro' => 'The documents buyers ask for most, in one place. Ask the team for anything that isn’t here.',
            'catalogue_title' => 'Product catalogue',
            'catalogue_text' => 'The range in print, with specification tables and the attachments.',
            'sheets_title' => 'Specification sheets',
            'sheets_text' => 'Open any model and save its specification sheet as a PDF, straight from the page.',
            'videos_title' => 'Machine videos',
        ],
        'faq' => [
            'eyebrow' => '04 / QUESTIONS',
            'title' => "ASKED &\n*ANSWERED.*",
            'intro' => 'Not answered here? Ask the team that builds the machines.',
            'link' => 'Ask a question',
            // Questions the sections above don't already answer, in page order; consecutive items share a group heading.
            'items' => bl_support_default_faq(),
        ],
    ];
}

function bl_support_default_faq(): array
{
    $loaders = bl_url('/products/skid-steer-loaders/');
    $items = [];
    $groups = [
        'Choosing a machine' => [
            ['What is a mini skid steer loader?', 'A compact loader that steers by running its left and right tracks or wheels at different speeds, so it turns on the spot. A quick-attach plate lets the same machine dig, lift, break, sweep or clear snow.', 'See the jobs it does', $loaders . '#loader-jobs'],
            ['Which loader fits through my gate or doorway?', 'Set your narrowest opening on the width chart of the loaders page. It shows which models pass through, with and without the bucket fitted.', 'Check your opening', $loaders . '#about-the-range'],
            ['Should I choose tracks or tires?', 'Rubber tracks suit soft ground, lawns and slopes. Rubber tires suit concrete, asphalt and paving.'],
            ['Can I choose the engine?', 'Several loaders offer more than one engine brand. Each model lists its choices under Engine options on its specification sheet.'],
            ['Can the loader be painted in our colour?', 'Yes. Loaders are painted to order, so tell us the colour when you ask for a quote.'],
            ['Which attachments can I use?', 'Our loaders take a range of attachments, from pallet forks and augers to sweepers and breakers. We confirm which suit your model when we quote the machine.', 'See the attachments', $loaders . '#attachments'],
        ],
        'Shipping & paperwork' => [
            ['Can we visit the factory before ordering?', 'Yes. Tell us your dates and we will arrange a visit to our factory in Xuzhou, Jiangsu.', 'Plan a visit', bl_url('/contact/') . '#enquiry'],
        ],
        'Parts & service' => [
            ['Can I order parts for a machine I already have?', 'Yes. Send the model and serial number with a photo of the part, and we will confirm it before shipping.', 'Ask about parts', bl_url('/contact/') . '?topic=service#enquiry'],
        ],
    ];
    foreach ($groups as $group => $questions) foreach ($questions as $q) $items[] = ['group' => $group, 'q' => $q[0], 'a' => $q[1], 'link_label' => $q[2] ?? '', 'link_url' => $q[3] ?? ''];
    return $items;
}

/**
 * The skid steer loader family page: the jobs a mini loader is bought for and the attachments it takes. A job names its
 * tools by their names in the attachments list, separated by commas.
 */
function bl_loaders_defaults(): array
{
    $tool = static fn(string $slug, string $name, string $use, string $group): array => ['group' => $group, 'name' => $name, 'use' => $use, 'image' => bl_asset('images/attachments/' . $slug . '.webp')];
    return [
        // The buying guide and questions on the family page (templates/partials/range-guide.php): written in WordPress, so the
        // lists start empty and the section stays out of the page until they are filled.
        'buying' => [
            'eyebrow' => 'BUYING GUIDE',
            'title' => "HOW TO CHOOSE\n*YOUR MINI SKID STEER.*",
            'intro' => '',
            'link' => 'Ask which model suits your job',
            'points_label' => 'What to check first',
            'points' => [],
            'faq_label' => 'Common questions',
            'faq' => [],
        ],
        'jobs' => [
            'eyebrow' => 'WHERE IT WORKS',
            'items' => [
                ['title' => 'Renovation and indoor work', 'text' => 'Inside buildings, basements and car parks: break out floors, clear rubble and move materials where a full-size loader can’t go.', 'tools' => 'Hydraulic breaker, 4-in-1 bucket, Grapple bucket'],
                ['title' => 'Gardens and landscaping', 'text' => 'Rubber tracks spread the weight on lawns and soft soil. Dig planting holes, level beds, turn soil and gather cuttings.', 'tools' => 'Auger, Leveller, Rotary tiller, Hydraulic grapple'],
                ['title' => 'Farms, greenhouses and barns', 'text' => 'Narrow enough for greenhouse aisles and livestock sheds: clean out, move feed and carry bales.', 'tools' => '4-in-1 bucket, Pallet forks, Hydraulic grapple'],
                ['title' => 'Streets and public spaces', 'text' => 'Works on footpaths, lanes and housing estates without closing the road: patch repairs, drain clearing and snow.', 'tools' => 'Hydraulic breaker, Sweeper, Snow blower'],
                ['title' => 'Yards and warehouses', 'text' => 'Moves pallets and clears scrap and offcuts in narrow aisles and busy yards.', 'tools' => 'Pallet forks, Grapple bucket, Sweeper'],
                ['title' => 'Alongside bigger machines', 'text' => 'Takes the corners, indoor and finishing work on small sites: footings, trenches, backfill and clean-up.', 'tools' => 'Backhoe, Trencher, Trench filler'],
            ],
        ],
        'attachments' => [
            'title' => "ONE LOADER.\n*MANY JOBS.*",
            'text' => 'Our loaders take their tools through a quick-attach plate and auxiliary hydraulic lines, so the bucket comes off and a fork, auger or sweeper goes on in minutes. Attachments are quoted with your loader and matched to its hydraulics.',
            'link' => 'Ask which suit your model',
            'note' => 'Hydraulic flow differs from model to model, so not every attachment suits every loader. We confirm the match when we quote your machine.',
            // Images cut from BOB-LIFT's supplier attachment sheet; replace with photography when it is supplied.
            'items' => [
                $tool('four-in-one-bucket', '4-in-1 bucket', 'Dig, grab, level and doze', 'Dig & trench'),
                $tool('direct-excavation', 'Backhoe', 'Small excavations and pits', 'Dig & trench'),
                $tool('auger', 'Auger', 'Holes for posts and planting', 'Dig & trench'),
                $tool('trencher', 'Trencher', 'Narrow trenches for cables and pipes', 'Dig & trench'),
                $tool('trench-filler', 'Trench filler', 'Backfill trenches after the pipe is in', 'Dig & trench'),
                $tool('pallet-fork', 'Pallet forks', 'Pallets, bagged cement, bales', 'Lift & carry'),
                $tool('hydraulic-grapple', 'Hydraulic grapple', 'Straw, branches and loose debris', 'Lift & carry'),
                $tool('crab-bucket', 'Grapple bucket', 'Rubble, logs and awkward loads', 'Lift & carry'),
                $tool('lifting-device', 'Lifting jib', 'Lift and place with a chain or sling', 'Lift & carry'),
                $tool('pulling-device', 'Tow hitch', 'Move trailers around the site', 'Lift & carry'),
                $tool('breaker', 'Hydraulic breaker', 'Concrete, paving and frozen ground', 'Break & clear'),
                $tool('ripper', 'Ripper', 'Loosen compacted soil and roots', 'Break & clear'),
                $tool('mulcher', 'Mulcher', 'Clear scrub and small trees', 'Break & clear'),
                $tool('brush-cutter', 'Brush cutter', 'Cut back overgrown ground', 'Break & clear'),
                $tool('log-splitter', 'Log splitter', 'Split firewood on the spot', 'Break & clear'),
                $tool('leveler', 'Leveller', 'Grade and spread loose material', 'Ground & lawn'),
                $tool('rotary-tiller', 'Rotary tiller', 'Turn soil for beds and planting', 'Ground & lawn'),
                $tool('soil-conditioner', 'Soil conditioner', 'Prepare a seed bed in one pass', 'Ground & lawn'),
                $tool('lawn-aerator', 'Lawn aerator', 'Spike-aerate established turf. Needs an extra hydraulic circuit, fitted when you order the loader.', 'Ground & lawn'),
                $tool('lawn-mower', 'Lawn mower', 'Mow large areas of grass', 'Ground & lawn'),
                $tool('sweeper', 'Sweeper', 'Yards, roads and light snow', 'Sweep, snow & mix'),
                $tool('snow-blower', 'Snow blower', 'Clear paths and drives', 'Sweep, snow & mix'),
                $tool('mixer', 'Concrete mixer', 'Mix small batches on site', 'Sweep, snow & mix'),
                $tool('mixing-bucket', 'Mixing bucket', 'Mix and pour in one attachment', 'Sweep, snow & mix'),
            ],
        ],
        'product' => bl_product_page_defaults('loader'),
    ];
}

/**
 * The parts every product page of a family shares (inc/product-page.php reads them): the attachments a loader page shows
 * when its own list is empty, the factory and inspection block, and the questions asked about every model of the family.
 * Edited in WordPress under 网站内容 → 滑移装载机 / 迷你翻斗车 → 产品页通用模块.
 */
function bl_product_page_defaults(string $family): array
{
    $support = bl_url('/support/');
    $faq = static fn(string $q, string $a, string $label = '', string $url = ''): array => ['q' => $q, 'a' => $a, 'link_label' => $label, 'link_url' => $url];
    $photo = static fn(string $file, string $alt, string $caption): array => ['image' => bl_asset('images/about/' . $file . '-900.webp'), 'alt' => $alt, 'caption' => $caption];
    if ($family === 'loader') return [
        'attachments' => '4-in-1 bucket, Pallet forks, Auger, Hydraulic breaker, Trencher, Sweeper',
        'factory' => [
            'title' => "MADE AND CHECKED\n*IN OUR FACTORY.*",
            'text' => 'Every loader is welded, painted and assembled in our own workshops in Xuzhou, Jiangsu, then run and checked before it is packed for export.',
            'link' => 'See how our loaders are made',
            'images' => [
                $photo('weld', 'Welder at work on a loader frame at the BOB-LIFT factory in Xuzhou', 'Frames welded on the fabrication floor'),
                $photo('assembly', 'Technicians assembling a tracked loader frame on the BOB-LIFT assembly floor', 'Assembled one station at a time'),
                $photo('ready', 'Finished mini skid steer loaders in customer-ordered colours at the BOB-LIFT factory', 'Painted to order and ready to ship'),
            ],
            'checks' => [
                ['title' => 'Build check on the line', 'text' => 'On the assembly line, a team leader and an inspector check panels, welds and every part against the build list, and mark each hydraulic fitting once it is tightened to torque.'],
                ['title' => 'Fluids, hoses, tracks and electrics', 'text' => 'We check engine oil, fuel and hydraulic oil levels, hose routing and guards, track tension, and every connector, light, gauge and hour meter.'],
                ['title' => 'Run test and sign-off', 'text' => 'We start the machine, travel and lift to confirm smooth controls and no leaks, check colour, attachments and options against the order, record the serial number, and the inspector and factory manager sign the report.'],
            ],
        ],
        'faq' => [
            $faq('Which attachments suit this loader?', 'Most attachments mount on the quick-attach plate and run from the auxiliary hydraulic lines. Hydraulic flow differs from model to model, so we confirm which attachments suit this loader when we quote it.', 'See all attachments', bl_url('/products/skid-steer-loaders/#attachments')),
            $faq('Can I choose the engine and the colour?', 'Where the specification lists more than one engine under Engine options, you choose one when you order. Loaders are painted to order, so tell us the colour you want.'),
            $faq('How is the loader shipped?', 'By sea in a 20GP or 40HQ container, with the bucket taken off and packed alongside. We confirm the loading plan with your order.', 'Container loading for every model', $support . '#containers'),
            $faq('What happens if something goes wrong?', 'Send us the model, the serial number and a photo or short video. Our team guides the fix remotely and ships the parts you need under the whole-machine warranty.', 'Warranty and parts', $support . '#after-delivery'),
        ],
    ];
    return [
        'attachments' => '',
        'factory' => [
            'title' => "CHECKED\n*BEFORE IT SHIPS.*",
            'text' => 'Every dumper is run and checked before it is packed for export.',
            'link' => 'About BOB-LIFT',
            'images' => [],
            'checks' => [
                ['title' => 'Build check on the line', 'text' => 'On the assembly line, a team leader and an inspector check panels, welds and every part against the build list, and mark each hydraulic fitting once it is tightened to torque.'],
                ['title' => 'Fluids, hoses, tracks and electrics', 'text' => 'We check engine oil, fuel and hydraulic oil levels, hose routing and guards, track tension, and every connector, light, gauge and hour meter.'],
                ['title' => 'Run test and sign-off', 'text' => 'We start the machine, travel and tip the hopper or turn the mixing drum to confirm smooth controls and no leaks, check colour and options against the order, record the serial number, and the inspector and factory manager sign the report.'],
            ],
            // The wheeled site dumpers are tested to their own list; empty means they show the checks above like the tracked models.
            'checks_wheeled' => [],
            // Photographs for the wheeled site dumpers only; empty means they show the photographs above like the tracked models.
            'images_wheeled' => [],
        ],
        'faq' => [
            $faq('Two-wheel or four-wheel drive?', 'For loose ground and ramps, the FY20-4, FY30, FY40, FY50 and FJZ30 drive all four wheels. Tell us about your site and we confirm the drive of the model we quote.'),
            $faq('Can I have a roof or a cab?', 'Wheeled models come open or with a roof or cab. The specification lists the dimensions with roof / cab, and that height decides how the dumper ships.'),
            $faq('How is the dumper shipped?', 'By sea in a 20GP or 40HQ container. Taller wheeled models with a roof or cab stand above a container door, so ask us how yours will ship.', 'Container loading for every model', $support . '#containers'),
            $faq('What happens if something goes wrong?', 'Send us the model, the serial number and a photo or short video. Our team guides the fix remotely and ships the parts you need under the whole-machine warranty.', 'Warranty and parts', $support . '#after-delivery'),
        ],
    ];
}

/**
 * The mini dumper family page: the range introduction and its configuration options, the jobs the dumpers are bought for
 * (each naming the models that suit it, by model name), and the note under the comparison table.
 */
function bl_dumpers_defaults(): array
{
    return [
        // The buying guide and questions on the family page (templates/partials/range-guide.php): written in WordPress, so the
        // lists start empty and the section stays out of the page until they are filled.
        'buying' => [
            'eyebrow' => 'BUYING GUIDE',
            'title' => "HOW TO CHOOSE\n*YOUR MINI DUMPER.*",
            'intro' => '',
            'link' => 'Ask which model suits your job',
            'points_label' => 'What to check first',
            'points' => [],
            'faq_label' => 'Common questions',
            'faq' => [],
        ],
        'about' => [
            'eyebrow' => 'ABOUT THE DUMPERS',
            'title' => "FROM THE GARDEN\nPATH TO THE SITE.",
            'intro' => 'Mini dumpers carry soil, gravel, concrete and site waste over ground a truck can’t reach. The range runs from compact tracked dumpers that fit narrow paths to wheeled site dumpers for heavier loads.',
            // Beside the rated-load chart; the variables are worked out from the published specifications.
            'chart_text' => '{model_count} rated models from {lightest_load} to {heaviest_load}.',
            'chart_bucket' => 'Hopper capacity runs from {bucket_min} m³ to {bucket_max} m³.',
            'chart_mixer' => 'The {mixer_model} is a mixer with a {drum_capacity} drum instead of a hopper and has no rated load, so it is not on this chart.',
            'options' => [
                ['big' => 'WHEELS / TRACKS', 'title' => 'Running gear.', 'text' => 'Wheeled site dumpers for firm ground and heavier loads; tracked models for soft ground and narrow access.'],
                ['big' => '4×2 / 4×4', 'title' => 'Drive.', 'text' => 'The FC10, FY15 and FY20-2 drive two wheels; the FY20-4, FY30, FY40, FY50 and FJZ30 drive all four. Each spec sheet lists its drive.'],
                ['big' => 'OPEN / ROOF / CAB', 'title' => 'Operator cover.', 'text' => 'Wheeled models come open or with a roof or cab. Each spec sheet lists the height with roof / cab.'],
                ['big' => 'TIP / LOAD / MIX', 'title' => 'Hopper, bucket or drum.', 'text' => 'The FC10 tips mechanically as standard, with hydraulic tipping as an option; the FY models and the FJZ30 tip hydraulically. A swivel hopper for side tipping is an extra-cost option on every wheeled model. The FJZ30 adds a front bucket, and the tracked mixer carries a drum to mix concrete on site.'],
            ],
        ],
        'jobs' => [
            'eyebrow' => 'WHERE THEY WORK',
            'title' => "ONE LOAD AT A TIME.\n*ALL DAY LONG.*",
            'text' => 'Homeowners, farmers, builders and contractors buy our dumpers for the same reason: material has to get from where it is delivered to where it is needed. Start with the job, then check the models that suit it.',
            'items' => [
                ['title' => 'Gardens and homesteads', 'text' => 'Soil, gravel, mulch and firewood along garden paths and round the back of the house. The tracked dumper is under 0.9 m wide.', 'models' => 'BL-T500-HD, FC10'],
                ['title' => 'Farms and orchards', 'text' => 'Feed, manure and bagged fertiliser between sheds and fields, on farm tracks and yards.', 'models' => 'FC10, FY15, FY20-2'],
                ['title' => 'Building sites', 'text' => 'Sand, gravel, bricks and spoil between the stockpile and the work face, where a truck can’t follow.', 'models' => 'FY20-4, FY30, FY40'],
                ['title' => 'Concrete and small pours', 'text' => 'Mix a small batch in the tracked mixer’s 200 L drum and drive it to the pour, or carry it in a tipping hopper.', 'models' => 'BL-T200-HJ, BL-T500-HD'],
                ['title' => 'Loading without a loader', 'text' => 'With a front bucket on the machine, loading doesn’t wait for a second machine on site.', 'models' => 'FJZ30'],
                ['title' => 'Contractors and heavier loads', 'text' => 'Road, drainage and landscaping contractors moving four to five tonnes a trip on 4×4 site dumpers.', 'models' => 'FY40, FY50'],
            ],
        ],
        // The steps carry photographs from the media library, so none ship with the theme; with no steps the section is left out.
        'making' => [
            'eyebrow' => 'HOW OUR DUMPERS ARE MADE',
            'title' => "FROM STEEL\nTO *SHIPMENT.*",
            'intro' => 'The main steps in making a tracked mini dumper, from steel parts to machines ready to load.',
            'steps' => [],
        ],
        'compare' => [
            'note' => 'Wheeled dumper figures from the BOB-LIFT mini dumper brochure; tracked models from the BOB-LIFT technical sheets. Confirm the final configuration with our team before ordering.',
        ],
        // The key under the comparison: how the wheeled and tracked model names are built (purchasing, 2026-10-09).
        'names' => [
            'eyebrow' => 'HOW TO READ A MODEL NAME',
            'title' => "THE NAME\nTELLS YOU HOW.",
            'intro' => 'A wheeled dumper’s name says how it tips and how much it carries. The two tracked models are named differently.',
            'wheeled_label' => 'Wheeled site dumpers',
            'wheeled' => [
                ['code' => 'FC', 'text' => 'Basic front-tip dumper, tipping mechanically as standard'],
                ['code' => 'FY', 'text' => 'Hydraulic tipping'],
                ['code' => 'FJZ', 'text' => 'Articulated frame with a self-loading front bucket'],
                ['code' => '30', 'text' => 'Rated load in hundreds of kilograms, so the FY30 carries 3,000 kg'],
                ['code' => '-2 / -4', 'text' => 'On the FY20 only: -2 is two-wheel drive (4×2), -4 is four-wheel drive (4×4)'],
            ],
            'tracked_label' => 'Tracked dumpers',
            'tracked' => [
                ['code' => 'BL', 'text' => 'BOB-LIFT'],
                ['code' => 'T', 'text' => 'Tracked'],
                ['code' => '500 / 200', 'text' => 'The BL-T500-HD rated load in kilograms, and the BL-T200-HJ mixing drum in litres'],
                ['code' => 'HD / HJ', 'text' => 'HD is Dumping, a tipping hopper; HJ is Jiao, which means mixer'],
            ],
        ],
        'product' => bl_product_page_defaults('dumper'),
    ];
}

/**
 * The Applications list page and its scenario pages. Predefined jobs start from the records in inc/content.php
 * (also read by the home page tiles, the contact form and site search); each job's URL is fixed, its words are not.
 */
function bl_applications_defaults(): array
{
    global $bl_application_base;
    $jobs = [];
    foreach ($bl_application_base as $index => $app) {
        $checks = [];
        foreach ($app['checks'] as $check) $checks[] = ['title' => $check['title'], 'text' => $check['text'], 'measure' => $check['measure'], 'link_label' => $check['link'][1] ?? '', 'link_url' => $check['link'][0] ?? ''];
        $jobs[bl_application_slug($app)] = ['title' => $app['title'], 'subtitle' => $app['subtitle'], 'description' => $app['description'], 'image' => '', 'alt' => $app['alt'], 'models' => implode(', ', $app['models'] ?? []), 'checks' => $checks, 'hidden' => '0', 'order' => (string) ($index + 1), 'product' => $app['product'], 'focus' => $app['focus']];
    }
    return [
        'seo' => [
            'title' => 'Compact Equipment Applications',
            'description' => 'Find BOB-LIFT equipment for landscaping, site preparation and material transport. Explore application requirements and relevant product families.',
            'image' => '',
        ],
        'hero' => [
            'line1' => 'YOUR WORK.',
            'line2' => 'OUR STARTING',
            'line3' => 'POINT.',
            'text' => 'Every job has one number that decides the machine. Start with the job, and we will point you to the models that suit it.',
            'link' => 'Before you enquire',
        ],
        'send' => [
            'eyebrow' => 'BEFORE YOU ENQUIRE',
            'title' => "TELL US ABOUT\n*THE SITE.*",
            'text' => 'With these four answers, our team can suggest a model and configuration in its first reply instead of starting with questions.',
            'items' => [
                ['title' => 'The narrowest opening', 'text' => 'Gate, side passage, doorway or ramp: the tightest point between the road and the work, in millimetres.'],
                ['title' => 'The heaviest load', 'text' => 'What you will move and roughly how much at a time, per bucket or per trip.'],
                ['title' => 'The ground', 'text' => 'Lawn, soil, gravel, paving or concrete, and the steepest slope the machine will climb.'],
                ['title' => 'Photos of the route', 'text' => 'A few pictures of the way in and the work area answer most of our questions before we ask them.'],
            ],
        ],
        'jobs' => $jobs,
    ];
}

require_once __DIR__ . '/content-state.php';
require_once __DIR__ . '/site-content.php';

/** Apply migrated content; explicit empty descriptions and checklists remain empty. */
function bl_apply_application_content(array $applications, ?array $content = null): array
{
    $jobs = ($content ?? bl_editable('applications'))['jobs'];
    $known = array_fill_keys(array_map('bl_application_slug', $applications), true);
    foreach ($jobs as $slug => $job) {
        if (!isset($known[$slug]) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', (string) $slug)) {
            $applications[] = array_replace(bl_application_empty(), $job, ['slug' => $slug]);
        }
    }
    foreach ($applications as &$app) {
        $slug = bl_application_slug($app);
        $app['slug'] = $slug;
        $job = $jobs[$slug] ?? null;
        if (!is_array($job)) continue;
        foreach (['title', 'alt', 'image'] as $key) if (($job[$key] ?? '') !== '') $app[$key] = $job[$key];
        foreach (['product', 'focus'] as $key) if (isset($job[$key])) $app[$key] = $job[$key];
        // A new scenario without its own picture shows its machine family's studio photograph rather than a broken image.
        if (($app['image'] ?? '') === '') {
            $app['image'] = bl_asset('images/range-' . (($app['product'] ?? '') === 'dumper' ? 'dumper' : 'loader') . '-studio.webp');
            if (($app['alt'] ?? '') === '') $app['alt'] = ($app['product'] ?? '') === 'dumper' ? 'BOB-LIFT mini dumper' : 'BOB-LIFT mini skid steer loader';
        }
        foreach (['subtitle', 'description'] as $key) if (array_key_exists($key, $job)) $app[$key] = $job[$key];
        // Named machines: a cleared field means none, so the page falls back to the family's first three.
        if (array_key_exists('models', $job)) $app['models'] = array_values(array_filter(array_map('trim', explode(',', (string) $job['models']))));
        $checks = [];
        foreach ((array) ($job['checks'] ?? []) as $check) {
            $item = ['title' => (string) ($check['title'] ?? ''), 'text' => (string) ($check['text'] ?? ''), 'measure' => (string) ($check['measure'] ?? '')];
            if (($check['link_url'] ?? '') !== '' && ($check['link_label'] ?? '') !== '') $item['link'] = [$check['link_url'], $check['link_label']];
            $checks[] = $item;
        }
        if (array_key_exists('checks', $job)) $app['checks'] = $checks;
    }
    unset($app);
    $applications = array_values(array_filter($applications, static fn($app) => empty($jobs[bl_application_slug($app)]['hidden'])));
    usort($applications, static fn($a, $b) => (int) ($jobs[bl_application_slug($a)]['order'] ?? 0) <=> (int) ($jobs[bl_application_slug($b)]['order'] ?? 0));
    return $applications;
}

/** The page a visitor lands on once the enquiry form has sent their message (/thank-you/, kept out of search). */
function bl_thanks_defaults(): array
{
    return [
        'seo' => [
            'title' => 'Thank You for Your Enquiry',
            'description' => 'Your enquiry has reached the BOB-LIFT loader team in Xuzhou. See what happens next, and send photos or download the catalogue while you wait.',
            'image' => '',
        ],
        'hero' => [
            'eyebrow' => 'ENQUIRY RECEIVED',
            'title' => "THANK YOU.\n*IT’S WITH*\n*OUR TEAM.*",
            'text' => 'Your enquiry has reached the BOB-LIFT team in Xuzhou, and a copy is kept on file so nothing gets lost. We will reply to the business email you gave us.',
        ],
        'next' => [
            'eyebrow' => 'WHAT HAPPENS NEXT',
            'title' => "FROM YOUR MESSAGE\nTO *A CLEAR ANSWER.*",
            'items' => [
                ['title' => 'We read your project', 'text' => 'Our team at info@boblift.com reads your equipment choice and the work you described.'],
                ['title' => 'We reply by email', 'text' => 'You’ll get the models that fit your work, their specifications and quotation details, or with a question if we need to know more about your site. Office hours are Monday–Friday, 08:30–18:00 China time (UTC+8).'],
                ['title' => 'Check your inbox', 'text' => 'Add info@boblift.com to your contacts so our reply reaches your inbox. If you can’t find it, check your spam or junk folder, or contact us by email or on WhatsApp +86 158 5249 9415.'],
            ],
        ],
        'more' => [
            'eyebrow' => 'WHILE YOU WAIT',
            'whatsapp' => 'Send photos of the route and work area on WhatsApp',
            'catalogue' => 'Download the equipment catalogue',
            'range' => 'Browse the range',
        ],
    ];
}

function bl_content_defaults(string $page): array
{
    $extra = bl_site_content_definition($page)['defaults'] ?? [];
    if ($page === 'tracking') return ['head' => '', 'body_open' => '', 'footer' => '', 'ads_head' => '', 'ads_body_open' => '', 'ads_footer' => '', 'google_tag' => '', 'google_conversion' => '', 'google_conversion_whatsapp' => '', 'google_conversion_email' => '', 'google_regional' => '', 'meta_pixel' => '', 'clarity' => '', 'grouped' => ''];
    if ($extra && !in_array($page, ['loaders', 'dumpers'], true)) return $extra;
    return array_replace_recursive(match ($page) {
        'support' => bl_support_defaults(),
        'applications' => bl_applications_defaults(),
        'loaders' => bl_loaders_defaults(),
        'dumpers' => bl_dumpers_defaults(),
        'thanks' => bl_thanks_defaults(),
        default => bl_home_defaults(),
    }, $extra);
}

/**
 * The home page's company figures moved from Intro to the team section. Figures saved before the move carry over unless the new
 * list was already saved; certification figures (the certificates on file cover cranes only) are left behind. A list the editor
 * emptied on purpose stays empty (the figures stay hidden); a list holding only certification figures falls back to the defaults.
 */
function bl_migrate_home_facts(array $saved): array
{
    if (isset($saved['approach']['facts']) || !is_array($saved['intro']['facts'] ?? null)) return $saved;
    $kept = array_values(array_filter($saved['intro']['facts'], static fn($fact) => is_array($fact) && !preg_match('/\bISO\b|\bCE\b|\bEAC\b|certif/i', ($fact['value'] ?? '') . ' ' . ($fact['label'] ?? ''))));
    if ($kept || !$saved['intro']['facts']) $saved['approach']['facts'] = $kept;
    return $saved;
}

/** A page's content: the defaults with the editor's saved changes laid over them. */
function bl_editable(string $page): array
{
    static $cache = [];
    if (isset($cache[$page])) return $cache[$page];
    $saved = bl_is_wordpress() ? get_option('bl_content_' . $page) : [];
    return $cache[$page] = bl_business_render($page, bl_content_resolve($page, is_array($saved) ? $saved : []));
}

/** Saved values replace defaults of the same kind; only declared maps accept dynamic keys. */
function bl_merge_content(array $defaults, array $saved, array $dynamic = [], string $path = ''): array
{
    foreach ($saved as $key => $value) {
        if (in_array($path, $dynamic, true)) {
            if (is_array($value)) $defaults[$key] = $path === 'jobs' ? array_replace($defaults[$key] ?? bl_application_empty(), $value) : $value;
            continue;
        }
        if (!array_key_exists($key, $defaults)) continue;
        $default = $defaults[$key];
        $child = $path === '' ? (string) $key : $path . '.' . $key;
        if (is_array($default) && (!array_is_list($default) || in_array($child, $dynamic, true)) && is_array($value)) $defaults[$key] = bl_merge_content($default, $value, $dynamic, $child);
        elseif (is_array($default) === is_array($value)) $defaults[$key] = $value;
    }
    return $defaults;
}

/** A heading: new lines break, *words* take the accent class (an empty class still wraps them in a plain span). */
function bl_heading(string $text, string $accent = 'bl-blue-text', bool $period = false): string
{
    $html = bl_escape($text);
    if ($period && str_ends_with($html, '.')) $html = substr($html, 0, -1) . '<span class="bl-period">.</span>';
    $html = preg_replace('/\*(.+?)\*/s', $accent === '' ? '<span>$1</span>' : '<span class="' . bl_escape($accent) . '">$1</span>', $html);
    return str_replace(["\r\n", "\n"], '<br>', $html);
}

/** A display title set line by line: each line its own span, a line in *stars* takes the accent. */
function bl_heading_lines(string $text, bool $period = false): string
{
    $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $text)), 'strlen'));
    $html = '';
    foreach ($lines as $i => $line) {
        if ($html !== '') $html .= ' '; // the lines are block spans: the space is invisible, but without it search engines and screen readers read "SERIOUSCAPABILITY"
        $accent = preg_match('/^\*(.+)\*$/s', $line, $match) === 1;
        $inner = bl_escape($accent ? $match[1] : $line);
        if ($period && $i === count($lines) - 1 && str_ends_with($inner, '.')) $inner = substr($inner, 0, -1) . '<span class="bl-period">.</span>';
        $html .= $accent ? '<span class="bl-blue-text">' . $inner . '</span>' : '<span>' . $inner . '</span>';
    }
    return $html;
}

/** The family page's buying guide: its points and questions with the empty rows left out (templates/partials/range-guide.php). */
function bl_family_buying(string $page): array
{
    $buying = bl_editable($page)['buying'] ?? [];
    $rows = static fn($list, array $need): array => array_values(array_filter(is_array($list) ? $list : [], static function ($row) use ($need): bool {
        if (!is_array($row)) return false;
        foreach ($need as $key) if (trim((string) ($row[$key] ?? '')) === '') return false;
        return true;
    }));
    return ['points' => $rows($buying['points'] ?? [], ['title', 'text']), 'faq' => $rows($buying['faq'] ?? [], ['q', 'a'])] + $buying;
}

/** Rich text: already filtered when saved (links, bold, italics), so only its line breaks are turned into <br>. */
function bl_rich(string $text, array $replace = []): string
{
    return str_replace(["\r\n", "\n"], '<br>', strtr($text, $replace));
}

/**
 * An image slot: the theme's own photograph (with its responsive sizes) unless the editor chose another. A chosen image from
 * the media library brings its own sizes and dimensions.
 */
function bl_content_image(string $custom, array $default): array
{
    if ($custom === '') return $default + ['srcset' => '', 'width' => 0, 'height' => 0];
    $image = ['src' => $custom, 'srcset' => '', 'width' => 0, 'height' => 0];
    // Saved links to this site are root-relative paths; the media lookup needs the full address, so only the origin is added.
    if (bl_is_wordpress() && ($id = attachment_url_to_postid(str_starts_with($custom, '/') ? bl_site_origin() . $custom : $custom))) {
        $meta = wp_get_attachment_metadata($id);
        $image['srcset'] = (string) wp_get_attachment_image_srcset($id, 'full');
        $image['width'] = (int) ($meta['width'] ?? 0);
        $image['height'] = (int) ($meta['height'] ?? 0);
    }
    return $image;
}

/** scheme://host[:port] of this WordPress site, without any installation subdirectory. */
function bl_site_origin(): string
{
    $home = wp_parse_url(home_url());
    return ($home['scheme'] ?? 'http') . '://' . ($home['host'] ?? '') . (isset($home['port']) ? ':' . $home['port'] : '');
}

/** src / srcset / sizes / width / height attributes for an image slot. */
function bl_image_attributes(array $image, string $sizes = ''): string
{
    $html = ($image['srcset'] ? ' srcset="' . bl_escape($image['srcset']) . '"' . ($sizes ? ' sizes="' . bl_escape($sizes) . '"' : '') : '') . ' src="' . bl_escape($image['src']) . '"';
    if ($image['width'] && $image['height']) $html .= ' width="' . (int) $image['width'] . '" height="' . (int) $image['height'] . '"';
    return $html;
}

/**
 * A home hero slide's pictures, wide screens and phones, each falling back to the theme's own. Empty when the slide has
 * no picture at all, so it is left out.
 */
function bl_home_hero_images(string $group = 'hero'): array
{
    $hero = bl_editable('home')[$group];
    [$wideFile, $narrowFile] = $group === 'hero_dumper' ? ['images/hero-dumper-2k.webp', 'images/hero-dumper-mobile.webp'] : ['images/hero-banner-2k.webp', 'images/hero-real-loader.webp'];
    $theme = static fn(string $file): string => is_file(dirname(__DIR__) . '/assets/' . $file) ? bl_asset($file) : '';
    $wide = $hero['image'] ?: $theme($wideFile);
    $narrow = $hero['image_mobile'] ?: ($hero['image'] ?: ($theme($narrowFile) ?: $wide));
    // Phones show only a slice of the theme's own phone picture, so they get that slice (922 × 1024, cut at 72% of the spare
    // width): at 480px or narrower, on a screen taller than 500px, the hero is at least 536px tall (responsive.css), so it is never wider than the slice and
    // the slice, scaled to the hero's height, frames exactly what the whole picture did. A picture chosen in the admin is used whole.
    $portrait = $narrow === $theme($narrowFile) ? $theme(substr($narrowFile, 0, -5) . '-portrait.webp') : '';
    return $wide && $narrow ? ['wide' => $wide, 'narrow' => $narrow, 'portrait' => $portrait] : [];
}

/**
 * The bauma CHINA 2026 recap: the home hero's first slide until 31 December 2026 (Shanghai time), linking to the show story.
 * From 1 January 2027 it returns null and the hero is the two family slides again. Photographs from stand H.03.
 */
function bl_home_recap_slide(?string $today = null): ?array
{
    $today = new DateTimeImmutable($today ?? 'now', new DateTimeZone('Asia/Shanghai'));
    if ($today->format('Y-m-d') > '2026-12-31') return null;
    $files = ['wide' => 'images/hero-bauma-2k.webp', 'narrow' => 'images/hero-bauma-mobile.webp', 'portrait' => 'images/hero-bauma-mobile-portrait.webp'];
    foreach ($files as $file) if (!is_file(dirname(__DIR__) . '/assets/' . $file)) return null;
    // The slide's button leads to the show story, so it stays out wherever that story is not published.
    if (bl_is_wordpress()) {
        $story = get_page_by_path('bauma-china-2026', OBJECT, 'bl_news');
        if (!$story instanceof WP_Post || $story->post_status !== 'publish' || $story->post_password !== '') return null;
    } elseif (!bl_find_record(bl_read_data('news'), 'bauma-china-2026')) {
        return null;
    }
    return [
        'key' => 'recap',
        'images' => array_map('bl_asset', $files),
        'url' => bl_url('/news/bauma-china-2026/'),
        'eyebrow' => 'BAUMA CHINA 2026. STAND H.03.',
        'title' => "SHOW\nRECAP.",
        'button' => 'Watch the recap',
        'link' => 'Talk to our team',
        'alt' => 'BOB-LIFT wheeled stand-on mini skid steer with a bucket on stand H.03 at bauma CHINA 2026',
        'tab' => 'Show recap',
        'tab_short' => 'Recap',
    ];
}

/** The media query under which a hero slide shows its phone slice; see bl_home_hero_images(). */
const BL_HERO_PORTRAIT_MEDIA = '(max-width: 480px) and (min-height: 501px)'; // shorter screens get the sideways-phone hero (responsive.css)
