<?php
/**
 * Lumina Dental Studio - Centralized Clinic Catalog & Content Data
 */

declare(strict_types=1);

function get_clinic_info(): array
{
    return [
        'name' => "Dr. Ketan's Advanced Dental Clinic",
        'tagline' => 'Calm, Precision Dentistry for Every Smile',
        'phone' => '+91 90286 14191',
        'emergency_phone' => '+91 90286 14191',
        'email' => 'dr.ketan55052@gmail.com',
        'address' => 'Shop no 13, 3rd floor, Aatman, Madhuram-2, near Madhuram Circle, New Dindoli, Vrukshmani Society, Dindoli',
        'city_state' => 'Surat, Karadva, Gujarat 394210',
        'hours' => [
            ['days' => 'Mon – Sat (Morning)', 'time' => '10:00 AM – 1:30 PM'],
            ['days' => 'Mon – Sat (Evening)', 'time' => '5:00 PM – 8:30 PM'],
            ['days' => 'Sunday', 'time' => 'Emergency On-Call'],
        ],
        'stats' => [
            ['value' => '4.9 / 5', 'label' => '1,420+ Patient Reviews'],
            ['value' => '15+ Yrs', 'label' => 'Clinical Excellence'],
            ['value' => 'Same-Day', 'label' => 'Emergency Relief'],
            ['value' => '100%', 'label' => 'Digital Low-Dose Imaging'],
        ],
    ];
}

function get_dental_services(): array
{
    return [
        [
            'slug' => 'comprehensive-exam-cleaning',
            'category' => 'Preventive',
            'title' => 'Comprehensive Exam & Airflow Cleaning',
            'short' => 'Gentle warm-water biofilm removal, digital X-rays, oral checkup, and personalized prevention plan.',
            'duration' => '45 min',
            'price' => 'From ₹800',
            'badge' => 'Most Popular',
            'highlights' => ['Pain-free Swiss Airflow polish', 'Digital X-ray & 3D scan included', 'Sterilized single-use kits'],
        ],
        [
            'slug' => 'root-canal-treatment',
            'category' => 'Restorative',
            'title' => 'Root Canal Treatment (Single-Sitting RCT)',
            'short' => 'Precision rotary endodontics to save infected or painful teeth comfortably in one or two calm visits.',
            'duration' => '45–60 min',
            'price' => 'From ₹3,500',
            'badge' => 'Pain-Free RCT',
            'highlights' => ['Rotary endodontics & apex locator', 'Gentle local anesthesia', 'Digital Rx & crown guidance'],
        ],
        [
            'slug' => 'extraction-wisdom-disimpaction',
            'category' => 'Emergency',
            'title' => 'Tooth Extraction & Wisdom Tooth Disimpaction',
            'short' => 'Atraumatic simple extractions and surgical wisdom tooth removal with quick recovery and pain relief.',
            'duration' => '30–60 min',
            'price' => 'From ₹1,000',
            'badge' => 'Surgical Care',
            'highlights' => ['Simple & impacted wisdom removal', 'Gentle local anesthesia', 'Post-care medicines via WhatsApp PDF'],
        ],
        [
            'slug' => 'composite-restoration-crowns',
            'category' => 'Restorative',
            'title' => 'Composite Restoration & Ceramic Crowns',
            'short' => 'Tooth-colored BPA-free composite fillings and natural zirconia/ceramic crowns milled for an exact fit.',
            'duration' => '45–60 min',
            'price' => 'From ₹1,200',
            'badge' => 'Natural Finish',
            'highlights' => ['BPA-free tooth-colored composite', 'Precision shade & bite matching', 'Metal-free zirconia & E.max crowns'],
        ],
        [
            'slug' => 'braces-clear-aligners',
            'category' => 'Orthodontics',
            'title' => 'Braces & Clear Aligner Therapy',
            'short' => 'Straighten crooked teeth or gaps with discreet removable clear aligners or modern ceramic/metal braces.',
            'duration' => '6–14 Months',
            'price' => 'From ₹25,000',
            'badge' => '0% EMI',
            'highlights' => ['Clear aligners & ceramic/metal braces', '3D digital smile simulation', 'Flexible monthly EMI plans'],
        ],
        [
            'slug' => 'dental-implants-restoration',
            'category' => 'Restorative',
            'title' => '3D-Guided Dental Implants',
            'short' => 'Biocompatible titanium and zirconia implants placed using CBCT computer guidance for lifelong stability.',
            'duration' => '90 min',
            'price' => 'From ₹22,000',
            'badge' => 'Lifetime Care',
            'highlights' => ['3D CBCT bone mapping', 'Natural-looking custom crown', 'Comfort & sedation options'],
        ],
        [
            'slug' => 'porcelain-veneers-smile-design',
            'category' => 'Cosmetic',
            'title' => 'Porcelain Veneers & Digital Smile Design',
            'short' => 'Ultra-thin, hand-layered ceramic veneers previewed digitally in 3D before any tooth preparation.',
            'duration' => '2 Visits',
            'price' => 'From ₹12,000 / tooth',
            'badge' => 'Signature',
            'highlights' => ['Preview your new smile first', 'Stain-resistant E.max ceramic', 'Minimally invasive prep'],
        ],
        [
            'slug' => 'in-office-teeth-whitening',
            'category' => 'Cosmetic',
            'title' => 'Enamel-Safe Laser Whitening',
            'short' => 'Brighten teeth up to 6 shades in a single relaxing visit with desensitizing hydroxyapatite serum.',
            'duration' => '60 min',
            'price' => 'From ₹6,500',
            'badge' => 'Zero Sensitivity',
            'highlights' => ['Immediate 4–6 shade lift', 'Enamel-protecting mineral gel', 'Safe single-visit brightening'],
        ],
        [
            'slug' => 'pediatric-family-dentistry',
            'category' => 'Preventive',
            'title' => 'Kids & Family Gentle Dentistry',
            'short' => 'Fear-free checkups, protective sealants, and gentle habit guidance designed to make kids love dental visits.',
            'duration' => '30–45 min',
            'price' => 'From ₹600',
            'badge' => 'Kid Approved',
            'highlights' => ['Calm, fear-free kids checkups', 'Fluoride & sealant protection', 'Parent-friendly family slots'],
        ],
    ];
}

function get_doctors(): array
{
    return [
        [
            'name' => 'Dr. Het M. Shah',
            'role' => 'BDS MDS',
            'credentials' => 'Oral and maxillofacial surgeon and Implantologist',
            'experience' => '',
            'languages' => '',
            'image' => 'assets/images/doctor-het-shah.jpg',
            'bio' => '',
            'specialties' => ['Oral & Maxillofacial Surgery', 'Implantology'],
        ],
        [
            'name' => 'Dr. Jigarsinh D. Solanki',
            'role' => 'M.D.S. – Orthodontics and Dentofacial Orthopaedics',
            'credentials' => 'Reg. No.: A-18294',
            'experience' => '',
            'languages' => '',
            'image' => 'assets/images/doctor-jigarsinh-solanki.jpg',
            'bio' => "This is to certify that Dr. Jigarsinh D. Solanki (M.D.S. – Orthodontics and Dentofacial Orthopaedics, Reg. No.: A-18294) is associated with Dr. Ketan's Advanced Dental Clinic, located at Shop no 13, 3rd floor, Aatman, Madhuram-2, near Madhuram Circle, New Dindoli, Vrukshmani Society, Dindoli, Surat, Karadva, Gujarat 394210, as a Visiting Consultant Orthodontist.",
            'specialties' => ['Orthodontics', 'Dentofacial Orthopaedics'],
        ],
    ];
}

function get_testimonials(): array
{
    return [
        [
            'name' => 'Hannah R.',
            'treatment' => 'Porcelain Veneers & Whitening',
            'quote' => "I avoided dentists for six years out of sheer anxiety. Walking into Dr. Ketan's Advanced Dental Clinic felt calm and welcoming—and everything was explained clearly before touching a single tooth.",
            'rating' => 5,
        ],
        [
            'name' => 'David K.',
            'treatment' => 'Same-Day Emergency Crown',
            'quote' => 'Cracked a molar on a Friday morning and was seen within two hours. They scanned my tooth digitally and placed my permanent ceramic crown the very same afternoon.',
            'rating' => 5,
        ],
        [
            'name' => 'Sofia & Mateo L.',
            'treatment' => 'Family Preventive Care',
            'quote' => 'My seven-year-old actually asks when we get to go back to see Dr. Priya. Transparent pricing, zero surprise bills, and the warmest hygienists in town.',
            'rating' => 5,
        ],
    ];
}

function get_faqs(): array
{
    return [
        [
            'q' => 'Do you accept dental insurance and offer payment plans?',
            'a' => "Yes! We are in-network with major dental plans and electronically assist with all claims. For uninsured patients, we offer our Clinic Care Membership and 0% EMI monthly financing.",
        ],
        [
            'q' => 'What if I have severe dental anxiety?',
            'a' => 'You are always in control. We offer longer unhurried appointments, topical numbing before any injection, warm blankets, noise-canceling headphones, nitrous oxide (laughing gas), and oral conscious sedation.',
        ],
        [
            'q' => 'Can I really be seen today for a dental emergency?',
            'a' => 'Yes. We hold dedicated same-day slots every weekday and Saturday morning specifically for sudden toothaches, broken teeth, swelling, or lost crowns.',
        ],
        [
            'q' => 'What happens during a New Patient Visit?',
            'a' => 'Your 60-minute visit includes a warm clinic welcome, ultra-low-dose digital X-rays, a 3D wellness scan of your teeth and gums, an unhurried exam with your dentist, and a gentle Airflow cleaning.',
        ],
    ];
}

function get_specialty_treatment_cards(): array
{
    return [
        [
            'id' => 'braces',
            'title' => 'Teeth Braces',
            'category' => 'Orthodontics',
            'short' => 'Precision metal & ceramic braces to straighten crooked teeth and correct bite alignment.',
            'overview' => 'Dental braces use gentle, steady orthodontic pressure to gradually move misaligned teeth, close gaps, and balance your bite for lifelong jaw comfort and a confident smile.',
            'when_needed' => [
                'Crowded, overlapping, or crooked front/back teeth',
                'Visible gaps between teeth or protruding upper teeth',
                'Overbite, underbite, crossbite, or difficulty chewing evenly',
            ],
            'procedure' => 'After 3D digital scanning and X-ray planning with our specialist orthodontist Dr. Jigarsinh D. Solanki, sleek low-profile brackets (metal or tooth-colored ceramic) are bonded comfortably and adjusted every 4–6 weeks.',
            'duration' => '12–24 Months (45 min setup)',
            'recovery' => 'Mild pressure for 2–3 days after adjustments; normal daily routine immediately',
            'starting_fee' => 'From ₹25,000',
            'care_tips' => [
                'Use a soft orthodontic brush and interdental brush around brackets after meals.',
                'Avoid biting directly into very hard foods like whole nuts, ice, or sticky toffee.',
                'Wear prescribed retainers after braces removal to keep teeth permanently aligned.',
            ],
            'href' => 'book.php?service=Braces+or+Aligner',
        ],
        [
            'id' => 'ulcers',
            'title' => 'Mouth Ulcers',
            'category' => 'Oral Medicine',
            'short' => 'Targeted diagnosis and soothing relief for painful oral ulcers, sores, and mucosal irritation.',
            'overview' => 'Mouth ulcers and recurring oral sores can make eating and speaking painful. We identify the underlying trigger—whether nutritional, friction from sharp teeth/braces, stress, or infection—and provide rapid healing therapy.',
            'when_needed' => [
                'Painful white or red sores on the inner cheeks, lips, tongue, or gums',
                'Ulcers that do not heal within 10–14 days or keep returning frequently',
                'Sharp tooth edges or dentures rubbing against soft oral tissue',
            ],
            'procedure' => 'Following a gentle clinical oral examination, we prescribe targeted topical soothing gels, antiseptic rinses, laser biostimulation (when needed), or smooth any sharp tooth/appliance edges causing trauma.',
            'duration' => '20–30 min Consultation',
            'recovery' => 'Immediate pain relief with soothing gel; most sores heal in 5–7 days',
            'starting_fee' => 'From ₹500',
            'care_tips' => [
                'Avoid very spicy, sour, or piping hot foods until the sore heals completely.',
                'Rinse gently with warm salt water or doctor-prescribed soothing mouthwash.',
                'Stay hydrated and get recurring ulcers (>2 weeks) checked promptly.',
            ],
            'href' => 'book.php',
        ],
        [
            'id' => 'implant',
            'title' => 'Dental Implant',
            'category' => 'Implantology',
            'short' => 'Permanent, natural-feeling titanium tooth replacement that looks and chews like a real tooth.',
            'overview' => 'A dental implant replaces both the missing tooth root and crown using a biocompatible medical-grade titanium post anchored securely in the jawbone—without grinding down neighboring healthy teeth.',
            'when_needed' => [
                'One or more missing teeth affecting chewing or smile confidence',
                'Loose or uncomfortable removable partial/full dentures',
                'Preventing jawbone shrinkage and shifting of adjacent teeth after extraction',
            ],
            'procedure' => 'Led by our Oral & Maxillofacial Surgeon & Implantologist Dr. Het M. Shah, we map bone density with 3D CBCT imaging, gently place the implant under local anesthesia, and fit a custom ceramic crown.',
            'duration' => '60–90 min Placement',
            'recovery' => 'Back to light routine next day; bone integration completes in 8–12 weeks',
            'starting_fee' => 'From ₹22,000',
            'care_tips' => [
                'Eat soft, cool-to-lukewarm foods for the first 48 hours after implant placement.',
                'Keep the area clean with gentle brushing and prescribed antimicrobial rinse.',
                'Attend follow-up checks and routine 6-month cleanings for lifelong implant success.',
            ],
            'href' => 'book.php',
        ],
        [
            'id' => 'aligners',
            'title' => 'Aligners',
            'category' => 'Orthodontics',
            'short' => 'Virtually invisible, removable clear trays that straighten teeth comfortably without metal wires.',
            'overview' => 'Clear aligners use a custom series of transparent, medical-grade BPA-free trays digital-planned to move your teeth step-by-step—letting you brush, floss, and enjoy meals normally.',
            'when_needed' => [
                'Mild to moderate spacing, crowding, or relapse after childhood braces',
                'Adults and teens wanting discreet teeth straightening without brackets',
                'Patients who prefer removable trays for easier oral hygiene and special occasions',
            ],
            'procedure' => 'We capture a fast 3D digital scan (zero messy putty molds), preview your future smile simulation, and deliver custom-trimmed aligner sets swapped every 7–14 days.',
            'duration' => '6–14 Months Average',
            'recovery' => 'Zero wire pokes; mild snugness for 1–2 days per new tray',
            'starting_fee' => 'From ₹45,000',
            'care_tips' => [
                'Wear your aligner trays 20–22 hours daily, removing only to eat and brush.',
                'Rinse trays with cool water (never hot water) and clean gently with soft soap.',
                'Always store trays in their protective case when not in your mouth.',
            ],
            'href' => 'book.php?service=Braces+or+Aligner',
        ],
        [
            'id' => 'kids',
            'title' => 'Kids Dentistry',
            'category' => 'Pediatric Care',
            'short' => 'Fear-free, gentle checkups, fluoride shields, and cavity care built especially for children.',
            'overview' => 'Healthy milk teeth guide permanent teeth into the right spot and support proper speech and nutrition. Our calm "tell-show-do" pediatric approach makes children look forward to dental visits.',
            'when_needed' => [
                'First dental checkup around age 1 or every 6 months as teeth grow in',
                'Early white/brown spots, toothache, or swollen gums in milk teeth',
                'Protective dental sealants, topical fluoride, or habit guidance (thumb sucking)',
            ],
            'procedure' => 'At child-friendly speed, we examine tooth development, apply protective fluoride/pit-and-fissure sealants to cavity-prone molars, or perform pain-free tooth-colored fillings and pulpotomies.',
            'duration' => '30–40 min Gentle Visit',
            'recovery' => 'Immediate return to school, play, and normal meals',
            'starting_fee' => 'From ₹600',
            'care_tips' => [
                'Brush kids\' teeth twice daily with an age-appropriate fluoride toothpaste smear/pea size.',
                'Limit sticky sweets and packaged juices between meals; rinse with water after snacks.',
                'Schedule checkups every 6 months so cavities are caught before any pain starts.',
            ],
            'href' => 'book.php',
        ],
        [
            'id' => 'laser',
            'title' => 'Laser Dentistry',
            'category' => 'Modern Tech',
            'short' => 'Minimally invasive soft-tissue & gum laser care with minimal bleeding and faster healing.',
            'overview' => 'Dental lasers use focused light energy to treat gums, cold sores, tongue-tie/lip-tie, and gum depigmentation cleanly and gently—often reducing the need for stitches or heavy anesthesia.',
            'when_needed' => [
                'Uneven "gummy smile" contouring or dark gum pigmentation lightening',
                'Bleeding gums, periodontal pocket disinfection, or tongue/lip-tie release',
                'Rapid soothing relief for recurring mouth ulcers and cold sores',
            ],
            'procedure' => 'After protective eyewear and topical/local numbing as needed, the precision diode laser gently reshapes or sterilizes targeted tissue while instantly sealing micro-vessels.',
            'duration' => '20–45 min Procedure',
            'recovery' => 'Minimal swelling or bleeding; soft diet for 24 hours with quick healing',
            'starting_fee' => 'From ₹3,000',
            'care_tips' => [
                'Avoid crunchy, hot, or spicy foods for the first 24–48 hours.',
                'Use gentle warm salt rinses or prescribed soothing gel as instructed.',
                'Follow normal soft brushing around the treated area from the next day.',
            ],
            'href' => 'book.php',
        ],
        [
            'id' => 'rct',
            'title' => 'Root Canal Treatment',
            'category' => 'Restorative',
            'short' => 'Pain-free single or two-sitting rotary endodontics to save infected teeth and stop toothache.',
            'overview' => 'Root Canal Treatment (RCT) rescues a deeply decayed, cracked, or abscessed natural tooth by removing infected pulp tissue, disinfecting the canals, and sealing them cleanly so pain disappears immediately.',
            'when_needed' => [
                'Severe throbbing toothache—especially at night or when biting down',
                'Lingering pain with hot tea/coffee or cold water',
                'Gum swelling, pimple near the tooth root, or darkened painful tooth',
            ],
            'procedure' => 'Under comfortable local anesthesia, we clean the tooth canals using digital apex locators and flexible rotary NiTi instruments, disinfect thoroughly, seal with biocompatible gutta-percha, and plan a protective crown.',
            'duration' => '45–60 min (Often 1 Visit)',
            'recovery' => 'Pain relief right away; minor chewing tenderness fades within 2–3 days',
            'starting_fee' => 'From ₹3,500',
            'care_tips' => [
                'Avoid chewing hard food on the treated side until your permanent Dental Crown is placed.',
                'Complete prescribed pain/antibiotic medication course as instructed on your Rx PDF.',
                'Get the final protective cap/crown placed on time to prevent tooth fracture.',
            ],
            'href' => 'book.php?service=Root+Canal+Treatment',
        ],
        [
            'id' => 'crowns',
            'title' => 'Dental Crowns',
            'category' => 'Restorative',
            'short' => 'Custom-milled Zirconia, E.max ceramic & PFM caps that protect weak or root-canal treated teeth.',
            'overview' => 'A dental crown acts like a custom-fitted protective armor over a weakened, cracked, heavily filled, or root-canal-treated tooth—restoring natural chewing strength, shape, and exact tooth color.',
            'when_needed' => [
                'Protecting a tooth immediately after Root Canal Treatment (RCT)',
                'Cracked, worn-down, or broken teeth with little remaining enamel',
                'Covering severely discolored/misshapen teeth or topping a Dental Implant',
            ],
            'procedure' => 'The tooth is gently shaped and digitally scanned or impressed for lab-precision Zirconia / all-ceramic milling. A comfortable temporary cap protects your tooth until the permanent crown is cemented.',
            'duration' => '2 Short Visits (30–45 min)',
            'recovery' => 'Instant normal chewing once cemented; zero downtime',
            'starting_fee' => 'From ₹3,500',
            'care_tips' => [
                'Brush and floss carefully around the crown gumline every day to keep gums healthy.',
                'Do not use teeth to open packets, crack hard shells, or chew ice.',
                'Notify the clinic if your bite feels slightly high so we can polish it in minutes.',
            ],
            'href' => 'book.php?service=Composite+Restoration',
        ],
        [
            'id' => 'fillings',
            'title' => 'Dental Fillings',
            'category' => 'Preventive & Restorative',
            'short' => 'Natural tooth-colored BPA-free composite restorations that repair cavities invisibly.',
            'overview' => 'Modern composite tooth fillings remove decay cleanly and bond directly to enamel using exact-shade resin—blending seamlessly with your natural tooth without dark silver amalgam lines.',
            'when_needed' => [
                'Early cavities, dark pits, or food getting stuck in back teeth',
                'Sharp sensitivity to sweets or cold drinks',
                'Small chipped tooth edges or replacing old cracked/leaking fillings',
            ],
            'procedure' => 'After removing softened decay gently, we condition the enamel, layer shade-matched composite resin, light-cure it hard in seconds, and sculpt/polish it for a smooth, natural bite.',
            'duration' => '30–40 min Single Visit',
            'recovery' => 'Ready to eat and smile immediately after the appointment',
            'starting_fee' => 'From ₹1,200',
            'care_tips' => [
                'Wait until numbness wears off (if anesthesia was used) before chewing to avoid biting your cheek.',
                'Mild cold sensitivity for a few days settles naturally as the tooth adjusts.',
                'Maintain twice-daily brushing and 6-month checkups to stop new decay early.',
            ],
            'href' => 'book.php?service=Composite+Restoration',
        ],
        [
            'id' => 'wisdom',
            'title' => 'Wisdom Teeth Extraction',
            'category' => 'Oral Surgery',
            'short' => 'Safe, painless simple & surgical disimpaction of troublesome or impacted wisdom teeth.',
            'overview' => 'When third molars (wisdom teeth) erupt tilted, trapped under gums, or crowd neighboring teeth, timely extraction by our oral surgeon prevents recurring gum infections, cyst formation, and jaw pain.',
            'when_needed' => [
                'Swollen, tender gums or jaw stiffness at the very back of your mouth',
                'Sideways or partially erupted wisdom tooth trapping food & causing decay',
                'Earache, radiating jaw pain, or crowding pressure on other teeth',
            ],
            'procedure' => 'Using digital X-rays/CBCT to map nerve safety, Dr. Het M. Shah gently numbs the area completely and performs atraumatic extraction or micro-surgical disimpaction with dissolvable sutures when needed.',
            'duration' => '30–60 min Procedure',
            'recovery' => 'Rest 24 hours; soft diet for 3–4 days, full comfort within 1 week',
            'starting_fee' => 'From ₹1,500',
            'care_tips' => [
                'Bite gently on the gauze pad for 45 minutes and avoid spitting or using straws for 24 hours.',
                'Apply a wrapped ice pack on the outside cheek intermittently on Day 1 to minimize swelling.',
                'Eat cool, soft foods (curd, dal, khichdi, smoothies) and start warm salt rinses from Day 2.',
            ],
            'href' => 'book.php?service=Disimpaction+or+Wisdom+Tooth+Removal',
        ],
        [
            'id' => 'dentures',
            'title' => 'Dentures',
            'category' => 'Prosthodontics',
            'short' => 'Comfortable custom-fitted partial, complete, and implant-supported dentures for confident chewing.',
            'overview' => 'Custom dentures restore natural facial fullness, clear speech, and comfortable chewing when several or all teeth are missing—crafted using lightweight acrylic, flexible Valplast, or snap-on implant attachments.',
            'when_needed' => [
                'Multiple missing teeth or complete tooth loss in upper/lower jaw',
                'Old loose, cracked, or sore-spot-causing dentures needing replacement',
                'Desire for stable implant-retained overdentures that never slip while speaking',
            ],
            'procedure' => 'Across precision jaw impressions, bite-height recording, and tooth shade/trial fittings, we craft natural-looking teeth tailored to your facial smile line and fine-tune comfort spots.',
            'duration' => '3–4 Short Visits (~1–2 Weeks)',
            'recovery' => 'Gradual 1–2 week adaptation period with quick adjustment support',
            'starting_fee' => 'From ₹12,000',
            'care_tips' => [
                'Remove and brush dentures daily using a soft denture brush and mild cleanser (not abrasive toothpaste).',
                'Soak removable dentures in clean water or soaking solution overnight so gums rest.',
                'Visit the clinic promptly for tiny adjustments rather than enduring a sore spot.',
            ],
            'href' => 'book.php',
        ],
        [
            'id' => 'gum',
            'title' => 'Advanced Gum Treatment',
            'category' => 'Periodontics',
            'short' => 'Deep ultrasonic scaling, root planing, and periodontal care to stop bleeding gums and loose teeth.',
            'overview' => 'Healthy pink gums hold every tooth securely in place. Advanced periodontal therapy removes deep tartar below the gumline, eliminates chronic bad breath, and halts bone loss before teeth loosen.',
            'when_needed' => [
                'Gums that bleed easily during brushing or feel swollen and tender',
                'Persistent bad breath or receding gums making teeth look longer',
                'Shifting or slightly loose teeth and deep gum pockets detected on checkup',
            ],
            'procedure' => 'We use gentle warm-water ultrasonic scaling, root planing, local antibacterial gel pockets, or laser disinfection (and flap/graft care for severe cases) to restore tight, healthy gum attachment.',
            'duration' => '45–60 min Per Quadrant/Session',
            'recovery' => 'Fresher breath & calmer gums within days; return to normal routine right away',
            'starting_fee' => 'From ₹1,800',
            'care_tips' => [
                'Use a soft-bristle brush angled gently toward the gumline twice daily plus interdental flossing.',
                'Use prescribed antimicrobial mouthwash for the recommended duration only.',
                'Schedule periodontal maintenance cleanings every 4–6 months to prevent tartar return.',
            ],
            'href' => 'book.php',
        ],
    ];
}

function get_time_slots(): array
{
    return [
        '10:00 AM',
        '10:45 AM',
        '11:30 AM',
        '12:15 PM',
        '01:00 PM',
        '05:00 PM',
        '05:45 PM',
        '06:30 PM',
        '07:15 PM',
        '08:00 PM',
    ];
}
