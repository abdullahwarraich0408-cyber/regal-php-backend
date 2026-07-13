<?php

const PORTFOLIO_CATEGORIES = ["Weddings", "Private Events", "Corporate"];

const EVENT_TYPE_ICONS = [
    "heart", "cake", "baby", "party-popper", "briefcase",
    "wand-2", "sparkles", "calendar", "star", "flower-2"
];

const SERVICE_ICONS = [
    "heart", "cake", "baby", "party-popper", "briefcase",
    "wand-2", "sparkles", "calendar", "star", "flower-2",
    "frame", "utensils"
];

const DEMO_EVENT_TYPES = [
    ['name' => "Wedding", 'icon' => "heart", 'published' => true, 'sortOrder' => 1],
    ['name' => "Birthday", 'icon' => "cake", 'published' => true, 'sortOrder' => 2],
    ['name' => "Baby Shower", 'icon' => "baby", 'published' => true, 'sortOrder' => 3],
    ['name' => "Party", 'icon' => "party-popper", 'published' => true, 'sortOrder' => 4],
    ['name' => "Corporate or Private Event", 'icon' => "briefcase", 'published' => true, 'sortOrder' => 5],
    ['name' => "Custom Theme", 'icon' => "wand-2", 'published' => true, 'sortOrder' => 6]
];

const DEMO_SERVICES = [
    [
        'slug' => "wedding-decor",
        'title' => "Wedding Decor",
        'icon' => "heart",
        'bestFor' => "Brides & couples",
        'shortDescription' => "Considered, romantic styling that turns your venue into a portrait of the day.",
        'longDescription' => "From ceremony aisles and statement floral arches to receptions styled down to the smallest place card, we craft weddings that feel personal, polished, and timeless.",
        'highlights' => [
            "Ceremony Arches & Aisles",
            "Bespoke Table Settings",
            "Lead Stylist Coordination",
            "Florals & Candlelight"
        ],
        'published' => true,
        'sortOrder' => 1
    ],
    [
        'slug' => "birthday-decor",
        'title' => "Birthday Decor",
        'icon' => "cake",
        'bestFor' => "Milestone celebrations",
        'shortDescription' => "Birthday styling with a sense of occasion, from intimate dinners to landmark birthdays.",
        'longDescription' => "Tailored colour stories, sculptural balloon work, and table styling designed around the guest of honour. Every detail considered, nothing left to chance.",
        'highlights' => [
            "Milestone Balloon Clouds",
            "Personalized Backdrop Signs",
            "Coordinated Dessert Tables",
            "Theme Lighting Setup"
        ],
        'published' => true,
        'sortOrder' => 2
    ],
    [
        'slug' => "baby-shower-decor",
        'title' => "Baby Shower Decor",
        'icon' => "baby",
        'bestFor' => "Mothers-to-be",
        'shortDescription' => "Soft, elegant baby showers that feel modern, warm, and quietly luxurious.",
        'longDescription' => "Refined palettes, lush florals, and grazing-table styling that move beyond pastel cliché — a welcome befitting the moment.",
        'highlights' => [
            "Blush & Pastel Garlands",
            "Welcome Board Signage",
            "Organic Sage Panel Sets",
            "Coordinated Linens"
        ],
        'published' => true,
        'sortOrder' => 3
    ],
    [
        'slug' => "party-private-events",
        'title' => "Parties & Private Events",
        'icon' => "party-popper",
        'bestFor' => "Hosts & private gatherings",
        'shortDescription' => "Statement styling for engagement parties, anniversaries, and private gatherings.",
        'longDescription' => "Whether it is a rooftop celebration or an intimate dinner at home, we shape the atmosphere, lighting, and details to match the occasion.",
        'highlights' => [
            "Rooftop Styling Elements",
            "Champagne Cart Backdrops",
            "Accent Furniture Sourcing",
            "Entrance Signage & Floral Trims"
        ],
        'published' => true,
        'sortOrder' => 4
    ],
    [
        'slug' => "custom-theme-styling",
        'title' => "Custom Theme Styling",
        'icon' => "wand-2",
        'bestFor' => "Bespoke concepts",
        'shortDescription' => "Bespoke themes designed end-to-end — from mood board to final setup.",
        'longDescription' => "Bring us a feeling, a film, a colour, or a fragment of an idea. We translate it into a cohesive theme with art direction, decor, and styling.",
        'highlights' => [
            "End-to-End Creative Direction",
            "Art Direction Mood Boards",
            "Custom Fabrications",
            "Bespoke Prop Sourcing"
        ],
        'published' => true,
        'sortOrder' => 5
    ],
    [
        'slug' => "balloon-decoration",
        'title' => "Balloon Decoration",
        'icon' => "sparkles",
        'bestFor' => "Statement moments",
        'shortDescription' => "Architectural balloon installations — never the basic arch.",
        'longDescription' => "Sculptural garlands, ceiling clouds, organic columns and signature pieces designed to anchor the room and photograph beautifully.",
        'highlights' => [
            "Architectural Organic Arches",
            "Ceiling Clouds & Garlands",
            "Metallic Chrome Accents",
            "Organic Column Structures"
        ],
        'published' => true,
        'sortOrder' => 6
    ],
    [
        'slug' => "backdrops",
        'title' => "Backdrops",
        'icon' => "frame",
        'bestFor' => "Photo & focal points",
        'shortDescription' => "Custom backdrops styled around your colour palette, signage, and theme.",
        'longDescription' => "Mesh circles, fluted panels, draped fabric, floral walls, and neon signage — built to anchor the photo moment of the evening.",
        'highlights' => [
            "Fluted Arch Panel Sets",
            "Mesh Circles & Neon Signs",
            "Floral Walls & Fabric Drapes",
            "Custom Logo Board Trims"
        ],
        'published' => true,
        'sortOrder' => 7
    ],
    [
        'slug' => "table-settings",
        'title' => "Table Settings",
        'icon' => "utensils",
        'bestFor' => "Dining experiences",
        'shortDescription' => "Tablescapes layered with linen, glassware, candlelight, and considered florals.",
        'longDescription' => "Charger plates, napkin folds, menu cards, runners and centrepieces — everything coordinated so the table feels like a single, deliberate composition.",
        'highlights' => [
            "Luxury Linen & Runners",
            "Charger Plates & Glassware",
            "Candlelight Composition",
            "Menu Card Layering"
        ],
        'published' => true,
        'sortOrder' => 8
    ],
    [
        'slug' => "floral-arrangements",
        'title' => "Floral Arrangements",
        'icon' => "flower-2",
        'bestFor' => "Florals with intention",
        'shortDescription' => "Seasonal, sculpted florals that bring movement and softness to the room.",
        'longDescription' => "Centrepieces, aisle florals, installations and bouquets — designed in harmony with your venue's light, scale, and palette.",
        'highlights' => [
            "Centerpiece Styling",
            "Aisle Ground Meadows",
            "Lounge Floral Installs",
            "Bespoke Bouquets"
        ],
        'published' => true,
        'sortOrder' => 9
    ]
];

const DEMO_TESTIMONIALS = [
    [
        'quote' => "Regal Knot transformed our wedding reception into something straight from a magazine. Every detail felt intentional, luxurious, and completely us.",
        'name' => "Sarah & James",
        'event' => "Wedding Reception",
        'rating' => 5,
        'source' => "client",
        'published' => true,
        'sortOrder' => 1
    ],
    [
        'quote' => "From the first mood board to pack-down on the night, the team were calm, creative, and incredibly professional. Our guests couldn't stop talking about the decor.",
        'name' => "Amira K.",
        'event' => "Milestone Birthday",
        'rating' => 5,
        'source' => "client",
        'published' => true,
        'sortOrder' => 2
    ],
    [
        'quote' => "They understood our baby shower theme instantly and delivered a setup that felt warm, elegant, and beautifully styled. Booking was effortless too.",
        'name' => "Priya M.",
        'event' => "Baby Shower",
        'rating' => 5,
        'source' => "client",
        'published' => true,
        'sortOrder' => 3
    ],
    [
        'quote' => "Outstanding attention to detail for our corporate awards evening. Professional, punctual, and the styling elevated our entire brand presence.",
        'name' => "James T.",
        'event' => "Corporate Awards",
        'rating' => 5,
        'source' => "google",
        'published' => true,
        'sortOrder' => 4
    ]
];

const DEMO_PORTFOLIO_ITEMS = [
    [
        'title' => "Champagne & Ivory Reception",
        'category' => "Weddings",
        'imageUrl' => "https://images.unsplash.com/photo-1519225421980-715cb0215aed?w=1200&q=80&auto=format&fit=crop",
        'gallery' => [
            "https://images.unsplash.com/photo-1464366400600-664085567c68?w=1200&q=80&auto=format&fit=crop",
            "https://images.unsplash.com/photo-1469371670807-bbcd6457942f?w=1200&q=80&auto=format&fit=crop"
        ],
        'clientName' => "Sarah & James",
        'description' => "A romantic Manchester wedding reception styled with ivory draping, soft candlelight, and bespoke floral runners across every table.",
        'highlights' => [
            "Custom head table backdrop",
            "Luxury candlelit tablescapes",
            "Coordinated floral palette",
            "Full setup and pack-down"
        ],
        'instagramUrl' => "",
        'palette' => ["oklch(0.95 0.03 85)", "oklch(0.82 0.08 70)"],
        'published' => true,
        'sortOrder' => 1
    ],
    [
        'title' => "Gilded Milestone Birthday",
        'category' => "Private Events",
        'imageUrl' => "https://images.unsplash.com/photo-1530103862676-de8c9debad1d?w=1200&q=80&auto=format&fit=crop",
        'gallery' => [
            "https://images.unsplash.com/photo-1533174072545-7a4b6ad7a6c3?w=1200&q=80&auto=format&fit=crop"
        ],
        'clientName' => "Amira K.",
        'description' => "A milestone birthday transformed with midnight panels, chrome accents, and cascading warm lights for an unforgettable celebration.",
        'highlights' => [
            "Statement entrance styling",
            "Custom signage and theming",
            "Balloon and floral accents",
            "On-site styling team"
        ],
        'instagramUrl' => "",
        'palette' => ["oklch(0.88 0.05 50)", "oklch(0.55 0.1 40)"],
        'published' => true,
        'sortOrder' => 2
    ],
    [
        'title' => "Executive Brand Launch",
        'category' => "Corporate",
        'imageUrl' => "https://images.unsplash.com/photo-1540575467063-178a50c2df87?w=1200&q=80&auto=format&fit=crop",
        'gallery' => [
            "https://images.unsplash.com/photo-1475727098255-f74acf875659?w=1200&q=80&auto=format&fit=crop"
        ],
        'clientName' => "North West Tech Co.",
        'description' => "A polished corporate launch event with architectural installations, branded focal points, and refined table styling for 120 guests.",
        'highlights' => [
            "Brand-aligned colour palette",
            "Stage and focal-point decor",
            "Professional setup timeline",
            "Premium table styling"
        ],
        'instagramUrl' => "",
        'palette' => ["oklch(0.32 0.02 30)", "oklch(0.65 0.12 35)"],
        'published' => true,
        'sortOrder' => 3
    ],
    [
        'title' => "Blush Botanical Baby Welcome",
        'category' => "Private Events",
        'imageUrl' => "https://images.unsplash.com/photo-1556702587-c4f9a2c52884?w=1200&q=80&auto=format&fit=crop",
        'gallery' => [],
        'clientName' => "Priya M.",
        'description' => "A warm, elegant baby shower with organic sage frames, luxury cloud installations, and custom welcome signage.",
        'highlights' => [
            "Custom welcome backdrop",
            "Soft botanical colour story",
            "Gift table styling",
            "Instagram-ready moments"
        ],
        'instagramUrl' => "",
        'palette' => ["oklch(0.94 0.04 25)", "oklch(0.82 0.06 20)"],
        'published' => true,
        'sortOrder' => 4
    ],
    [
        'title' => "Garden Ceremony Arch",
        'category' => "Weddings",
        'imageUrl' => "https://images.unsplash.com/photo-1464366400600-664085567c68?w=1200&q=80&auto=format&fit=crop",
        'gallery' => [
            "https://images.unsplash.com/photo-1469371670807-bbcd6457942f?w=1200&q=80&auto=format&fit=crop"
        ],
        'clientName' => "Emma & Daniel",
        'description' => "An outdoor ceremony styled with a fluted arch, cascading florals, and aisle details that framed the couple beautifully.",
        'highlights' => [
            "Ceremony arch installation",
            "Aisle and pew styling",
            "Floral coordination",
            "Weather-ready setup"
        ],
        'instagramUrl' => "",
        'palette' => ["oklch(0.9 0.04 95)", "oklch(0.6 0.09 150)"],
        'published' => true,
        'sortOrder' => 5
    ],
    [
        'title' => "Annual Awards Evening",
        'category' => "Corporate",
        'imageUrl' => "https://images.unsplash.com/photo-1511578314322-379afb476865?w=1200&q=80&auto=format&fit=crop",
        'gallery' => [],
        'clientName' => "Manchester Business Network",
        'description' => "An awards evening with dramatic draping, gold accents, and stage styling that elevated the entire venue experience.",
        'highlights' => [
            "Stage and backdrop design",
            "VIP table styling",
            "Entrance feature install",
            "End-to-end event styling"
        ],
        'instagramUrl' => "",
        'palette' => ["oklch(0.92 0.04 85)", "oklch(0.7 0.1 60)"],
        'published' => true,
        'sortOrder' => 6
    ]
];
