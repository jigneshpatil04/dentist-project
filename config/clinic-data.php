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
            'href' => 'book.php?service=Braces+or+Aligner',
        ],
        [
            'id' => 'ulcers',
            'title' => 'Mouth Ulcers',
            'href' => 'services.php',
        ],
        [
            'id' => 'implant',
            'title' => 'Dental Implant',
            'href' => 'services.php',
        ],
        [
            'id' => 'aligners',
            'title' => 'Aligners',
            'href' => 'book.php?service=Braces+or+Aligner',
        ],
        [
            'id' => 'kids',
            'title' => 'Kids Dentistry',
            'href' => 'services.php',
        ],
        [
            'id' => 'laser',
            'title' => 'Laser Dentistry',
            'href' => 'services.php',
        ],
        [
            'id' => 'rct',
            'title' => 'Root Canal Treatment',
            'href' => 'book.php?service=Root+Canal+Treatment',
        ],
        [
            'id' => 'crowns',
            'title' => 'Dental Crowns',
            'href' => 'book.php?service=Composite+Restoration',
        ],
        [
            'id' => 'fillings',
            'title' => 'Dental Fillings',
            'href' => 'book.php?service=Composite+Restoration',
        ],
        [
            'id' => 'wisdom',
            'title' => 'Wisdom Teeth Extraction',
            'href' => 'book.php?service=Disimpaction+or+Wisdom+Tooth+Removal',
        ],
        [
            'id' => 'dentures',
            'title' => 'Dentures',
            'href' => 'services.php',
        ],
        [
            'id' => 'gum',
            'title' => 'Advanced Gum Treatment',
            'href' => 'services.php',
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
