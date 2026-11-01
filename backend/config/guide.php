<?php
declare(strict_types=1);

/**
 * Hajjk Platform - Structured Hajj Guide Configuration
 * STATUS: Legacy Migration Source & Transition Fallback.
 * The primary canonical runtime storage for Hajj Guide content is now the MySQL database CMS:
 * (guide_sections, guide_contents, guide_faqs).
 * This configuration file is retained as an emergency fallback and migration data baseline.
 */

return [
    'categories' => [
        [
            'id' => 'stages',
            'icon' => 'kaaba',
            'title_ar' => 'مناسك الحج خطوة بخطوة',
            'title_en' => 'Step-by-Step Hajj Rituals',
            'badge_ar' => '9 مراحل',
            'badge_en' => '9 Stages',
        ],
        [
            'id' => 'health',
            'icon' => 'heart',
            'title_ar' => 'الإرشادات الصحية',
            'title_en' => 'Health Guidance',
            'badge_ar' => 'وقاية ورعاية',
            'badge_en' => 'Prevention & Care',
        ],
        [
            'id' => 'safety',
            'icon' => 'alert-triangle',
            'title_ar' => 'السلامة والتنقل',
            'title_en' => 'Safety & Transit',
            'badge_ar' => 'إدارة الحشود',
            'badge_en' => 'Crowd Flow',
        ],
        [
            'id' => 'preparation',
            'icon' => 'briefcase',
            'title_ar' => 'تجهيزات الحاج',
            'title_en' => 'Pilgrim Preparation',
            'badge_ar' => 'قائمة تحقق',
            'badge_en' => 'Checklist',
        ],
        [
            'id' => 'notices',
            'icon' => 'info',
            'title_ar' => 'تنبيهات هامة',
            'title_en' => 'Important Notices',
            'badge_ar' => 'إرشادات ملزمة',
            'badge_en' => 'Directives',
        ],
        [
            'id' => 'faq',
            'icon' => 'help-circle',
            'title_ar' => 'الأسئلة الشائعة',
            'title_en' => 'Common Questions',
            'badge_ar' => 'إيضاحات',
            'badge_en' => 'Clarifications',
        ],
    ],

    // 1. HAJJ STAGES ARCHITECTURE
    'stages' => [
        [
            'id' => 'stage-prep',
            'anchor' => 'stage-prep',
            'sort_order' => 1,
            'enabled' => true,
            'icon' => 'clipboard',
            'badge_ar' => 'قبل المغادرة',
            'badge_en' => 'Pre-Travel',
            'title_ar' => 'الاستعداد قبل الحج',
            'title_en' => 'Preparing for Hajj',
            'summary_ar' => 'الاستعداد الروحي والتنظيمي واستكمال الوثائق والتصاريح الرسمية المعتمدة.',
            'summary_en' => 'Spiritual and logistical preparation, arranging verified permits and essentials.',
            'key_points_ar' => [
                'التأكد من صدور تصريح الحج الرسمي عبر المنصات المعتمدة وربطه بالحملة النظامية',
                'استكمال التطعيمات والتحصينات الوقائية المطلوبة للموسم بوقت كافٍ',
                'ترتيب الأدوية الشخصية والمستلزمات الضرورية وفق التعليمات التنظيمية'
            ],
            'key_points_en' => [
                'Verify official Hajj permit issuance via authorized channels linked to your campaign',
                'Complete all mandatory seasonal vaccinations and preventive health requirements early',
                'Prepare essential personal medications and vital necessities per regulatory guidelines'
            ],
            'notice_ar' => 'أداء الحج يتطلب تصريحاً نظامياً معتمداً وساري المفعول وفق الأنظمة والتعليمات المعمول بها.',
            'notice_en' => 'Performing Hajj legally mandates holding a verified active permit under applicable regulations.',
            'notice_type' => 'important',
            'source_name' => null,
            'source_url' => null,
            'last_reviewed' => '2026-02-15'
        ],
        [
            'id' => 'stage-ihram',
            'anchor' => 'stage-ihram',
            'sort_order' => 2,
            'enabled' => true,
            'icon' => 'sparkles',
            'badge_ar' => 'بدء النسك',
            'badge_en' => 'Commencement',
            'title_ar' => 'الإحرام',
            'title_en' => 'Ihram',
            'summary_ar' => 'نية الدخول في النسك من الميقات المكاني المعتمد مع الالتزام بمحظورات الإحرام.',
            'summary_en' => 'Entering the consecrated state from designated geographical Miqat boundaries.',
            'key_points_ar' => [
                'الإحرام من الميقات المكاني المحدد لحجاج الداخل أو بحسب مسار خطة التفويج المعتمدة',
                'التلبية والتجرد من المخيط للرجال ولبس رداء الإحرام الأبيض النظيف',
                'الالتزام الكامل بمحظورات الإحرام المقررة شرعاً حتى التحلل'
            ],
            'key_points_en' => [
                'Assume Ihram from designated Miqat boundaries aligned with your transport schedule',
                'Recite the Talbiyah and don the traditional unstitched white two-piece attire for men',
                'Observe all prescribed prohibitions of Ihram attentively until lawful release'
            ],
            'notice_ar' => 'راجع جدول حملتك لمعرفة التوقيت المخصص ونقطة الانطلاق للإحرام وتفادي الازدحام.',
            'notice_en' => 'Review your campaign itinerary for designated assembly points and departure timings for Ihram.',
            'notice_type' => 'info',
            'source_name' => null,
            'source_url' => null,
            'last_reviewed' => '2026-02-15'
        ],
        [
            'id' => 'stage-tarwiyah',
            'anchor' => 'stage-tarwiyah',
            'sort_order' => 3,
            'enabled' => true,
            'icon' => 'tent',
            'badge_ar' => '8 ذو الحجة',
            'badge_en' => '8th Dhul-Hijjah',
            'title_ar' => 'يوم التروية',
            'title_en' => 'Day of Tarwiyah',
            'summary_ar' => 'الانتقال إلى مشعر منى وقضاء يوم التروية والمبيت بها استعداداً للوقوف بعرفة.',
            'summary_en' => 'Proceeding to Mina encampments and staying overnight in readiness for Arafah.',
            'key_points_ar' => [
                'الانطلاق صباح اليوم الثامن إلى مشعر منى مع الحملة المنظمة',
                'أداء الصلوات (الظهر، العصر، المغرب، العشاء، فجر التاسع) قصراً دون جمع في أوقاتها',
                'الاستقرار في مخيم الحملة وأخذ قسط وافر من الراحة والاستعداد ليوم عرفة'
            ],
            'key_points_en' => [
                'Depart on the morning of 8th Dhul-Hijjah to Mina alongside your organized campaign',
                'Perform Dhuhr, Asr, Maghrib, Isha, and Fajr shortened without combining at prayer times',
                'Settle inside assigned campaign tents, resting adequately in preparation for Arafah'
            ],
            'notice_ar' => 'التزم بالبقاء مع مجموعتك المحددة داخل مخيم الحملة واستخدم بطاقة الحاج عند الدخول.',
            'notice_en' => 'Stay within your designated camp sector and ensure your pilgrim credential is kept handy.',
            'notice_type' => 'info',
            'source_name' => null,
            'source_url' => null,
            'last_reviewed' => '2026-02-15'
        ],
        [
            'id' => 'stage-arafah',
            'anchor' => 'stage-arafah',
            'sort_order' => 4,
            'enabled' => true,
            'icon' => 'sun',
            'badge_ar' => '9 ذو الحجة',
            'badge_en' => '9th Dhul-Hijjah',
            'title_ar' => 'يوم عرفة',
            'title_en' => 'Day of Arafah',
            'summary_ar' => 'الركن الأعظم للحج؛ الوقوف بصعيد عرفات والتضرع بالدعاء حتى غروب الشمس.',
            'summary_en' => 'The cornerstone pillar of Hajj; standing in devotion on the plains of Arafat until sunset.',
            'key_points_ar' => [
                'التأكد من الوجود داخل حدود مشعر عرفات الجغرافية المعتمدة وفق اللوحات الإرشادية',
                'جمع صلاتي الظهر والعصر جمع تقديم وقصراً بأذان واحد وإقامتين',
                'استثمار ساعات النهار في الذكر والتضرع والدعاء الخالص حتى مغيب الشمس'
            ],
            'key_points_en' => [
                'Verify positioning strictly inside officially marked boundary markers of Arafat',
                'Perform combined early shortened Dhuhr and Asr prayers with one adhan and two iqamahs',
                'Devote daytime hours to remembrance, sincere supplication, and worship until sunset'
            ],
            'notice_ar' => 'البقاء داخل حدود عرفات حتى غروب الشمس شرط واجب. تجنب التعرض المباشر لحرارة الشمس واستخدم المظلات الواقية.',
            'notice_en' => 'Remaining within Arafat borders until complete sunset is mandatory. Avoid direct sun exposure and stay hydrated.',
            'notice_type' => 'important',
            'source_name' => null,
            'source_url' => null,
            'last_reviewed' => '2026-02-15'
        ],
        [
            'id' => 'stage-muzdalifah',
            'anchor' => 'stage-muzdalifah',
            'sort_order' => 5,
            'enabled' => true,
            'icon' => 'moon',
            'badge_ar' => 'ليلة 10 ذو الحجة',
            'badge_en' => 'Eve of 10th Dhul-Hijjah',
            'title_ar' => 'مزدلفة',
            'title_en' => 'Muzdalifah',
            'summary_ar' => 'الإفاضة من عرفات إلى مزدلفة بعد الغروب والجمع بين المغرب والعشاء والمبيت بها.',
            'summary_en' => 'Departing Arafat to Muzdalifah post-sunset, combining prayers, and resting overnight.',
            'key_points_ar' => [
                'الانطلاق بسكينة وانتظام مع وسائل نقل الحملة بعد غروب شمس يوم عرفة',
                'صلاة المغرب ثلاثاً والعشاء ركعتين جمع تأخير بأذان واحد وإقامتين فور الوصول',
                'المبيت بمزدلفة والتقاط حصيات الجمرات وفق توجيهات المرشد'
            ],
            'key_points_en' => [
                'Depart calmly with your campaign transit arrangement following sunset at Arafat',
                'Perform combined delayed Maghrib and Isha prayers upon arrival with one call and two iqamahs',
                'Rest overnight in Muzdalifah and collect Jamarat pebbles per group leader guidelines'
            ],
            'notice_ar' => 'يُرخص لكبار السن والنساء والمرضى ومرافقيهم الدفع من مزدلفة بعد منتصف الليل تيسيراً وتخفيفاً.',
            'notice_en' => 'Elderly pilgrims, women, and those with health conditions are accommodated to depart after midnight.',
            'notice_type' => 'info',
            'source_name' => null,
            'source_url' => null,
            'last_reviewed' => '2026-02-15'
        ],
        [
            'id' => 'stage-nahr',
            'anchor' => 'stage-nahr',
            'sort_order' => 6,
            'enabled' => true,
            'icon' => 'kaaba',
            'badge_ar' => '10 ذو الحجة',
            'badge_en' => '10th Dhul-Hijjah',
            'title_ar' => 'يوم النحر',
            'title_en' => 'Day of Sacrifice',
            'summary_ar' => 'يوم الحج الأكبر؛ رمي جمرة العقبة، ذبح الهدي، الحلق أو التقصير، وطواف الإفاضة.',
            'summary_en' => 'The major day of Hajj: stoning Jamarat al-Aqaba, sacrificial offering, trimming/shaving, and Tawaf.',
            'key_points_ar' => [
                'رمي جمرة العقبة الكبرى بسبع حصيات متعاقبات مع التكبير عند كل حصاة',
                'أداء الهدي للمتمتع والقارن عبر المنصات والمنافذ المعتمدة الرسمية',
                'الحلق أو التقصير للتحلل الأول (التحلل الأصغر) من محظورات الإحرام'
            ],
            'key_points_en' => [
                'Stone Jamarat al-Aqaba with seven successive pebbles, pronouncing Takbeer with each throw',
                'Fulfill sacrificial offering (Hady) through officially licensed institutional platforms',
                'Shave or trim hair to achieve the initial release (Tahallul al-Asghar) from Ihram restrictions'
            ],
            'notice_ar' => 'الالتزام الدقيق بجدول ومسار التفويج لمنشأة الجمرات ضروري لحفظ السلامة وانسيابية حركة الحشود.',
            'notice_en' => 'Strict compliance with assigned dispatch slots to Jamarat is essential for crowd safety.',
            'notice_type' => 'warning',
            'source_name' => null,
            'source_url' => null,
            'last_reviewed' => '2026-02-15'
        ],
        [
            'id' => 'stage-tashreeq',
            'anchor' => 'stage-tashreeq',
            'sort_order' => 7,
            'enabled' => true,
            'icon' => 'tent',
            'badge_ar' => '11، 12، 13 ذو الحجة',
            'badge_en' => '11, 12, 13 Dhul-Hijjah',
            'title_ar' => 'أيام التشريق',
            'title_en' => 'Days of Tashreeq',
            'summary_ar' => 'المبيت بمنى ورمي الجمرات الثلاث (الصغرى والوسطى والكبرى) بعد الزوال في كل يوم.',
            'summary_en' => 'Staying overnight in Mina and stoning the three Jamarat pillars sequentially each afternoon.',
            'key_points_ar' => [
                'المبيت بمشعر منى ليالي أيام التشريق لمن لم يتعجل',
                'رمي الجمرات الثلاث بالترتيب (الصغرى، الوسطى، الكبرى) بسبع حصيات لكل منها بعد الزوال',
                'يجوز للمتعجل الخروج من منى في اليوم الثاني عشر قبل مغيب الشمس'
            ],
            'key_points_en' => [
                'Stay overnight in Mina during Tashreeq nights unless departing under verified Ta’ajjul',
                'Stone the three Jamarat in sequential order (Minor, Medium, Major) with 7 pebbles each post-zenith',
                'Pilgrims choosing to hasten (Ta’ajjul) may conclude and leave Mina on the 12th before sunset'
            ],
            'notice_ar' => 'امشِ في المسارات المحددة داخل منشأة الجمرات وتجنب حمل الأمتعة والحقائب الكبيرة أثناء الرمي.',
            'notice_en' => 'Walk within designated pathways inside Jamarat and refrain from carrying heavy luggage during stoning.',
            'notice_type' => 'info',
            'source_name' => null,
            'source_url' => null,
            'last_reviewed' => '2026-02-15'
        ],
        [
            'id' => 'stage-ifadah',
            'anchor' => 'stage-ifadah',
            'sort_order' => 8,
            'enabled' => true,
            'icon' => 'mosque',
            'badge_ar' => 'ركن الحج',
            'badge_en' => 'Core Pillar',
            'title_ar' => 'طواف الإفاضة',
            'title_en' => 'Tawaf al-Ifadah',
            'summary_ar' => 'الطواف بالبيت العتيق سبعة أشواط والسعي بين الصفا والمروة لإتمام أركان الحج.',
            'summary_en' => 'Circumambulating the Kaaba seven circuits and Sa’i between Safa and Marwah.',
            'key_points_ar' => [
                'أداء طواف الإفاضة سبعة أشواط كاملة حول الكعبة المشرفة',
                'صلاة ركعتي الطواف خلف مقام إبراهيم عليه السلام أو في أي مكان متاح بالمسجد الحرام',
                'السعي بين الصفا والمروة سبعة أشواط للمتمتع وكذلك للقارن والمفرد إن لم يسعيا مع طواف القدوم'
            ],
            'key_points_en' => [
                'Perform seven complete circumambulation circuits around the Holy Kaaba',
                'Offer two rak’ahs behind the Station of Ibrahim or anywhere accessible within the Grand Mosque',
                'Perform seven circuits of Sa’i between Safa and Marwah according to your rite requirements'
            ],
            'notice_ar' => 'نسق مع إدارة حملتك لاختيار فترات الكثافة المنخفضة في صحن المطاف وأروقة الحرم.',
            'notice_en' => 'Coordinate with your campaign to pick low-density periods for circumambulation at the Grand Mosque.',
            'notice_type' => 'info',
            'source_name' => null,
            'source_url' => null,
            'last_reviewed' => '2026-02-15'
        ],
        [
            'id' => 'stage-wadaa',
            'anchor' => 'stage-wadaa',
            'sort_order' => 9,
            'enabled' => true,
            'icon' => 'kaaba',
            'badge_ar' => 'خاتمة المناسك',
            'badge_en' => 'Final Farewell',
            'title_ar' => 'طواف الوداع',
            'title_en' => 'Farewell Tawaf',
            'summary_ar' => 'آخر عهد الحاج بالبيت الحرام قبيل مغادرة مكة المكرمة إلى مدينته أو وطنه.',
            'summary_en' => 'The concluding circumambulation of the Sacred House before leaving Makkah.',
            'key_points_ar' => [
                'يكون الطواف آخر ما يفعله الحاج بمكة المكرمة مباشرة قبل السفر',
                'أداء سبعة أشواط حول الكعبة دون سعي بعده للمتعجل وغير المتعجل',
                'تسقط هذه الفريضة عن أصحاب الأعذار الشرعية المعتبرة تيسيراً من الشريعة'
            ],
            'key_points_en' => [
                'Observed as the final act by pilgrims immediately prior to their journey home',
                'Comprises seven circuits around the Kaaba with no subsequent Sa’i required',
                'Exemptions apply for validated legitimate medical and personal circumstances'
            ],
            'notice_ar' => 'احرص على إنهاء حزم أمتعتك وترتيب وسيلة النقل قبل التوجه للحرم ليكون الطواف آخر عهدك بمكة.',
            'notice_en' => 'Ensure baggage packing and departure transport are finalized prior to Tawaf so it is your final act.',
            'notice_type' => 'info',
            'source_name' => null,
            'source_url' => null,
            'last_reviewed' => '2026-02-15'
        ],
    ],

    // 2. HEALTH GUIDANCE ARCHITECTURE
    'health' => [
        [
            'id' => 'health-hydration',
            'icon' => 'sun',
            'title_ar' => 'شرب السوائل والوقاية من الإجهاد الحراري',
            'title_en' => 'Hydration & Heat Protection',
            'points_ar' => [
                'الحرص على شرب كميات كافية من المياه النظيفة بانتظام على مدار اليوم',
                'استخدام المظلات الشمسية الفاتحة وتجنب المشي تحت أشعة الشمس المباشرة وقت الذروة',
                'ارتداء ملابس خفيفة مريحة وتجنب التواجد في الأماكن المغلقة سيئة التهوية'
            ],
            'points_en' => [
                'Maintain regular consumption of clean drinking water continuously throughout daytime',
                'Utilize light-colored umbrellas and avoid unshielded walking during peak midday solar hours',
                'Wear comfortable breathable garments and avoid unventilated crowded enclosures'
            ]
        ],
        [
            'id' => 'health-meds',
            'icon' => 'heart',
            'title_ar' => 'الأدوية الشخصية والرعاية الصحية المستمرة',
            'title_en' => 'Personal Medications & Care',
            'points_ar' => [
                'اصطحاب كمية كافية من الأدوية الدورية والمنتظمة في علبها الأصلية مع الوصفة الطبية',
                'الاحتفاظ بتقرير طبي موجز للحالات المزمنة يوضح التشخيص وخطة العلاج',
                'حفظ الأدوية التي تتطلب تبريداً (مثل الإنسولين) في حافظات مبردة مخصصة أثناء السفر والتنقل'
            ],
            'points_en' => [
                'Bring an ample supply of regular prescription medications in original labeled containers',
                'Keep a concise medical summary detailing chronic conditions and therapeutic plans',
                'Carry temperature-sensitive medications (e.g. insulin) in insulated travel cooler pouches'
            ]
        ],
        [
            'id' => 'health-hygiene',
            'icon' => 'shield-check',
            'title_ar' => 'النظافة العامة والتدابير الوقائية',
            'title_en' => 'Hygiene & Infection Prevention',
            'points_ar' => [
                'غسل اليدين جيداً بالماء والصابون واستخدام معقمات اليدين الطبية بانتظام',
                'ارتداء الكمامة في مواطن الزحام الشديد لتقليل احتمالات انتقال العدوى التنفسية',
                'تناول الوجبات المحفوظة بطرق صحية وسليمة والامتناع عن تناول الأطعمة المكشوفة'
            ],
            'points_en' => [
                'Wash hands frequently with soap and water or apply authorized antiseptic hand gels',
                'Wear protective facial masks in dense crowd settings to curb airborne respiratory contagion',
                'Consume only hygienically stored meals and avoid uncovered or unregulated food sources'
            ]
        ]
    ],

    // 3. SAFETY & TRANSIT ARCHITECTURE
    'safety' => [
        [
            'id' => 'safety-crowd',
            'icon' => 'users',
            'title_ar' => 'إدارة الحشود ومسارات المشاة',
            'title_en' => 'Crowd Movement & Pathways',
            'points_ar' => [
                'الالتزام الصارم بمواعيد وجداول التفويج المخصصة لحملتك وعدم الخروج الفردي العشوائي',
                'السير في نفس اتجاه حركة الحشود والامتناع التام عن الوقوف المفاجئ أو السير المعاكس',
                'الابتعاد عن مناطق التدافع والحفاظ على مسافة أمان مريحة قدر الإمكان'
            ],
            'points_en' => [
                'Adhere strictly to group dispatch schedules assigned to your campaign without solitary deviation',
                'Move in the natural direction of crowd flow; never stop abruptly or walk counter-flow',
                'Steer clear of narrow bottlenecks and maintain personal physical safety buffers'
            ]
        ],
        [
            'id' => 'safety-lost',
            'icon' => 'map-pin',
            'title_ar' => 'الإرشاد والتواصل في المشاعر المقدسة',
            'title_en' => 'Wayfinding & Pilgrim Assistance',
            'points_ar' => [
                'ارتداء سوار المعصم التعريفي وبطاقة الحاج الخاصة بالحملة بصورة دائمة',
                'حفظ أرقام مشرفي الحملة وموقع المخيم في الهاتف المحمول وفي بطاقة ورقية في الجيب',
                'التوجه إلى مراكز إرشاد التائهين المنتشرة في المشاعر فور الحاجة للمساعدة'
            ],
            'points_en' => [
                'Keep official wristbands and campaign credentials worn securely around the clock',
                'Store group supervisor contact details and camp map coordinates both on mobile and paper',
                'Report to official assistance kiosks situated throughout holy sites whenever assistance is needed'
            ]
        ]
    ],

    // 4. PILGRIM PREPARATION CHECKLIST
    'checklist' => [
        [
            'id' => 'chk-1',
            'icon' => 'clipboard',
            'title_ar' => 'تصريح الحج الرسمي المعتمد وبطاقة الحاج الذكية',
            'title_en' => 'Valid official Hajj permit and smart pilgrim credential'
        ],
        [
            'id' => 'chk-2',
            'icon' => 'document',
            'title_ar' => 'إثبات الهوية الشخصية (الهوية الوطنية / الإقامة / جواز السفر الساري)',
            'title_en' => 'National ID, Iqama, or valid international passport'
        ],
        [
            'id' => 'chk-3',
            'icon' => 'shield-check',
            'title_ar' => 'شهادات التحصين والتطعيمات الوقائية المقررة رسمياً للموسم',
            'title_en' => 'Mandatory vaccination documentation required for the season'
        ],
        [
            'id' => 'chk-4',
            'icon' => 'heart',
            'title_ar' => 'الأدوية الموصوفة للحالات المزمنة مع تقرير طبي موجز',
            'title_en' => 'Prescription chronic medications accompanied by medical brief'
        ],
        [
            'id' => 'chk-5',
            'icon' => 'sparkles',
            'title_ar' => 'ملابس الإحرام البيضاء للرجال وملابس مريحة وساترة للنساء',
            'title_en' => 'White Ihram garments for men, comfortable modest attire for women'
        ],
        [
            'id' => 'chk-6',
            'icon' => 'check-circle',
            'title_ar' => 'مظلة شمسية واقية وحذاء مشي طبي ومريح للمسافات الطويلة',
            'title_en' => 'Protective sun umbrella and comfortable ergonomic walking footwear'
        ],
        [
            'id' => 'chk-7',
            'icon' => 'briefcase',
            'title_ar' => 'حقيبة ظهر خفيفة وشاحن هاتف متنقل (Power Bank) ومستلزمات شحن',
            'title_en' => 'Lightweight daypack, mobile power bank, and charging accessories'
        ],
        [
            'id' => 'chk-8',
            'icon' => 'check',
            'title_ar' => 'مستلزمات العناية الشخصية غير المعطرة الخاصة بفترة الإحرام',
            'title_en' => 'Unscented personal toiletries permissible during consecrated Ihram'
        ],
    ],

    // 5. IMPORTANT NOTICES
    'notices' => [
        [
            'id' => 'notice-legal',
            'type' => 'important',
            'icon' => 'alert-triangle',
            'title_ar' => 'تنبيه تنظيمي ملزم',
            'title_en' => 'Mandatory Regulatory Directive',
            'text_ar' => 'أداء فريضة الحج مشروط نظاماً بالحصول على تصريح حج رسمي معتمد وصادر عبر القنوات الرسمية. منصة حجك متخصصة في استعراض بيانات ومواصفات حملات الحج المنشورة ولا تصدر تصاريح حج مباشرة.',
            'text_en' => 'Performing Hajj is legally conditioned upon holding a verified official Hajj permit issued through authorized channels. The Hajjk platform displays published campaign information and does not issue permits directly.'
        ],
        [
            'id' => 'notice-education',
            'type' => 'info',
            'icon' => 'info',
            'title_ar' => 'إشعار المرجعية التوعوية',
            'title_en' => 'Educational Orientation Notice',
            'text_ar' => 'المحتوى الوارد في هذا الدليل مخصص للتوعية التنظيمية والإرشادية العامة لخطوات المناسك. يُرجى الرجوع إلى المرشد الشرعي المعتمد المرافق لحملتك لأي استفسارات فقهية تفصيلية تتعلق بحالتك الخاصة.',
            'text_en' => 'The material in this guide serves general informational and logistical orientation. Please consult your campaign’s certified religious counselor for specific jurisprudential questions matching your individual situation.'
        ]
    ],

    // 6. FREQUENTLY ASKED QUESTIONS
    'faqs' => [
        [
            'id' => 'faq-1',
            'sort_order' => 1,
            'enabled' => true,
            'question_ar' => 'ما هو الترتيب الزمني الأساسي لأيام مناسك الحج؟',
            'question_en' => 'What is the standard chronological sequence of Hajj rituals?',
            'answer_ar' => 'تبدأ المناسك بالإحرام من الميقات، يليه يوم التروية بمنى (8 ذو الحجة)، ثم الوقوف بعرفة (9 ذو الحجة)، فالمبيت بمزدلفة ليلة النحر، ثم أعمال يوم النحر (10 ذو الحجة: رمي جمرة العقبة، الهدي، الحلق والتحلل، وطواف الإفاضة)، تليها أيام التشريق بمنى (11 و12 و13 ذو الحجة) لرمي الجمرات، وخاتمتها بطواف الوداع قبيل السفر.',
            'answer_en' => 'Rituals commence with Ihram at the Miqat, followed by Tarwiyah in Mina (8th Dhul-Hijjah), the Day of Arafah (9th), Muzdalifah overnight, Day of Nahr (10th: stoning Jamarat al-Aqaba, sacrifice, trimming/shaving, and Tawaf al-Ifadah), Days of Tashreeq in Mina (11th–13th) for Jamarat stoning, concluding with Tawaf al-Wadaa prior to departure.'
        ],
        [
            'id' => 'faq-2',
            'sort_order' => 2,
            'enabled' => true,
            'question_ar' => 'ما الفرق الجوهري بين طواف الإفاضة وطواف الوداع؟',
            'question_en' => 'What is the core distinction between Tawaf al-Ifadah and Tawaf al-Wadaa?',
            'answer_ar' => 'طواف الإفاضة ركن أساسي من أركان الحج الأربعة التي لا يصح الحج إلا بأدائها، ويكون موعده بعد الإفاضة من عرفات ومزدلفة يوم النحر أو خلال أيام التشريق. أما طواف الوداع فهو واجب يختم به الحاج مناسكه قبيل مغادرته مكة المكرمة مباشرة توديعاً للبيت العتيق، ويسقط عن أصحاب الأعذار الشرعية المعتبرة.',
            'answer_en' => 'Tawaf al-Ifadah is an indispensable foundational pillar of Hajj without which pilgrimage is incomplete, observed following Arafah and Muzdalifah. Tawaf al-Wadaa is a concluding farewell obligation performed just before leaving Makkah, with recognized religious exemptions for specific medical conditions.'
        ],
        [
            'id' => 'faq-3',
            'sort_order' => 3,
            'enabled' => true,
            'question_ar' => 'هل يجوز للحاج التعجل ومغادرة منى في اليوم الثاني عشر من ذي الحجة؟',
            'question_en' => 'May a pilgrim hasten (Ta’ajjul) and depart Mina on the 12th of Dhul-Hijjah?',
            'answer_ar' => 'نعم، يجوز للحاج المتعجل الخروج من منى بعد رمي الجمرات الثلاث في اليوم الثاني عشر من ذي الحجة بشرط أن يغادر حدود منى قبل غروب الشمس. فإن غربت عليه الشمس داخل منى تعين عليه المبيت بها والرمي في اليوم الثالث عشر.',
            'answer_en' => 'Yes, pilgrims electing Ta’ajjul may conclude after stoning all three Jamarat on the 12th of Dhul-Hijjah provided they exit Mina borders prior to sunset. If sunset overtakes them while still inside Mina, staying overnight to stone on the 13th becomes required.'
        ],
        [
            'id' => 'faq-4',
            'sort_order' => 4,
            'enabled' => true,
            'question_ar' => 'كيف يتفادى الحاج الإجهاد الحراري وضربات الشمس في المشاعر المقدسة؟',
            'question_en' => 'How can pilgrims prevent heat exhaustion and sunstroke in the holy sites?',
            'answer_ar' => 'يُنصح بالبقاء داخل الخيام المكيفة خلال ساعات الظهيرة، وشرب كميات كافية ومستمرة من السوائل والمياه النظيفة، واستخدام المظلات الشمسية عند الاضطرار للتنقل نهاراً، والتوجه فوراً إلى المراكز الصحية والفرق الطبية الميدانية عند الشعور بالدوار أو الإجهاد الشديد.',
            'answer_en' => 'Pilgrims are advised to remain inside conditioned tents during peak afternoon sun, hydrate frequently with potable fluids, deploy sun umbrellas when walking during daylight hours, and consult field medical units immediately if experiencing acute fatigue or dizziness.'
        ]
    ]
];
