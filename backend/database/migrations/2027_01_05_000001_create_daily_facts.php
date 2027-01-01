<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('daily_fact_settings')) {
            Schema::create('daily_fact_settings', function (Blueprint $table) {
                $table->unsignedInteger('id')->primary();
                $table->boolean('enabled')->default(true);
                $table->unsignedSmallInteger('archive_days')->default(30);
            });
        }
        if (!Schema::hasTable('daily_facts')) {
            Schema::create('daily_facts', function (Blueprint $table) {
                $table->id();
                $table->date('publish_date');
                $table->string('category', 32)->nullable();
                $table->json('translations');
                $table->string('source_url', 2048);
                $table->string('link_url', 2048)->nullable();
                $table->boolean('enabled')->default(true);
                $table->timestamps();
                $table->index(['enabled', 'publish_date']);
            });
        }

        // Keep the marker and all 14 rows atomic even when DDL auto-commits.
        DB::transaction(function () {
            if (DB::table('daily_fact_settings')->where('id', 1)->exists()) {
                return;
            }
            DB::table('daily_fact_settings')->insert(['id' => 1]);
            $start = now();
            $rows = [];
            foreach ($this->facts() as $i => [$path, $ar, $en]) {
                $fields = ['question', 'teaser', 'body', 'deeper'];
                $rows[] = [
                    'publish_date' => $start->copy()->addDays($i)->toDateString(),
                    'category' => 'science',
                    'source_url' => "https://science.nasa.gov/{$path}/",
                    'translations' => json_encode([
                        'ar' => array_combine($fields, $ar),
                        'en' => array_combine($fields, $en),
                    ], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
                    'created_at' => $start, 'updated_at' => $start,
                ];
            }
            DB::table('daily_facts')->insert($rows);
        });
    }

    private function facts(): array
    {
        return [
            ['moon/facts', [
                'لماذا نرى الوجه نفسه للقمر مع أنه يدور؟', 'قارن بين الوقت الذي يستغرقه ليدور حول نفسه وحول الأرض.',
                'يدور القمر حول نفسه مرة في نحو 27 يومًا، وهي المدة نفسها التي يحتاجها ليكمل دورة حول الأرض. لذلك يظل الجانب نفسه مواجهًا لنا تقريبًا.',
                'جرّب أن تدور حول كرسي ووجهك نحوه دائمًا. بعد لفة كاملة ستجد أنك استدرت حول نفسك أيضًا. هذه هي فكرة الدوران المتزامن.',
            ], [
                'Why do we see the same face of the Moon if it spins?', 'Compare the time it takes to spin once with the time it takes to orbit Earth.',
                'The Moon spins once in about 27 days. It takes just as long to go around Earth, so nearly the same side keeps facing us.',
                'Walk around a chair while keeping your face toward it. By the time you get back to where you started, you have also turned once. This models synchronous rotation.',
            ]],
            ['mercury/facts', [
                'أي كوكب تمر عليه أربع سنوات قبل أن تكمل الأرض سنة واحدة؟', 'ابحث عن أقرب كوكب إلى الشمس.',
                'عطارد يكمل دورته حول الشمس في 88 يومًا أرضيًا فقط. أربع دورات تستغرق 352 يومًا، أي أقل من سنة أرضية.',
                'رغم قربه من الشمس، يبرد سطحه بشدة ليلًا. قد تبلغ الحرارة نهارًا 430 درجة مئوية ثم تهبط ليلًا إلى نحو 180 درجة تحت الصفر، إذ لا يوجد غلاف جوي كثيف يحتفظ بالحرارة.',
            ], [
                'Which planet can fit four years into one Earth year?', 'Look for the planet closest to the Sun.',
                'Mercury orbits the Sun in just 88 Earth days. Four trips take 352 days, a little less than one Earth year.',
                'Even this close to the Sun, its surface gets very cold at night. Temperatures can reach 430°C by day and drop to −180°C at night because Mercury lacks a thick atmosphere to hold in heat.',
            ]],
            ['venus/venus-facts', [
                'لماذا الزهرة أشد حرارة من عطارد؟', 'المسافة عن الشمس وحدها لا تحدد حرارة السطح.',
                'يحتجز الغلاف الجوي الكثيف للزهرة الحرارة بفعل الاحتباس الحراري الشديد. لذلك يتصدر كواكب المجموعة الشمسية في حرارة السطح رغم أنه الثاني من الشمس.',
                'تبلغ حرارة سطحه نحو 467 درجة مئوية، وهي كافية لصهر الرصاص. ويبلغ الضغط هناك نحو 93 ضعف الضغط عند مستوى البحر على الأرض.',
            ], [
                'Why is Venus hotter than Mercury?', 'Distance from the Sun is only part of the story.',
                'The thick atmosphere of Venus traps heat in a runaway greenhouse effect. The second planet from the Sun has the hottest surface of all the planets.',
                'At about 467°C, the surface is hot enough to melt lead. The pressure there is about 93 times what you feel at sea level on Earth.',
            ]],
            ['earth/facts', [
                'لو قسمنا سطح الأرض إلى 100 مربع متساوٍ، فكم مربعًا يغطيه المحيط؟', 'فكّر في المساحات الزرقاء على الكرة الأرضية.',
                'يغطي المحيط نحو 71% من سطح الأرض، أي ما يعادل مساحة 71 مربعًا من أصل 100. أما اليابسة فتشغل نحو 29 مربعًا.',
                'هناك فرق بين مساحة الماء وكميته. فالمحيط يحتوي على نحو 97% من مياه الأرض كلها، ومتوسط عمقه نحو 3.6 كيلومتر.',
            ], [
                'If Earth’s surface were 100 equal tiles, how many would the ocean cover?', 'Picture the blue areas on a globe.',
                'Ocean covers about 71% of Earth’s surface. That is the area of 71 tiles out of 100, leaving about 29 tiles of land.',
                'Area and amount are different measures. The ocean holds about 97% of all the water on Earth and has an average depth of about 3.6 km.',
            ]],
            ['mars/facts', [
                'ما الذي يعطي المريخ لونه الأحمر؟', 'ستجد أثرًا مشابهًا أحيانًا على مسمار حديدي قديم.',
                'تتأكسد معادن الحديد في تربة المريخ فيتكون الصدأ. وهذا ما يعطي سطحه اللون الذي أكسبه لقب الكوكب الأحمر.',
                'لاحظ القدماء هذا اللون أيضًا. أطلق المصريون القدماء عليه اسمًا معناه «الأحمر»، وربط الرومان لونه بإله الحرب عندهم.',
            ], [
                'What gives Mars its red color?', 'Look for a similar color on an old iron nail.',
                'Iron minerals in the soil react with oxygen and form rust. That rusty color is why Mars is called the Red Planet.',
                'People noticed the color long before spacecraft arrived. The ancient Egyptians gave Mars a name meaning “the red one,” and the Romans linked its color to their god of war.',
            ]],
            ['jupiter/jupiter-facts', [
                'هل البقعة الحمراء على المشتري جزيرة أم عاصفة؟', 'هذه البقعة أكبر من الأرض كلها.',
                'البقعة الحمراء العظيمة عاصفة هائلة مستمرة منذ مئات السنين. تبدو صغيرة في صور المشتري لكنها أكبر من الأرض.',
                'الخطوط الفاتحة والداكنة حولها سحب باردة تحتوي على الماء والأمونيا. تتحرك الأحزمة المتجاورة في اتجاهين متعاكسين، شرقًا وغربًا.',
            ], [
                'Is Jupiter’s Great Red Spot an island or a storm?', 'This spot is bigger than our entire planet.',
                'It is a vast storm that has been raging for centuries. It looks small in pictures of Jupiter, yet it is larger than Earth.',
                'The light and dark stripes around it are cold clouds containing water and ammonia. Neighboring bands flow in opposite directions, east and west.',
            ]],
            ['saturn/facts', [
                'هل حلقات زحل أقراص صلبة؟', 'الصورة من بعيد تخفي فراغات بين قطع كثيرة.',
                'تتكون حلقات زحل من مليارات القطع المنفصلة من الجليد والصخور. تتراوح أحجامها من حبيبات دقيقة إلى كتل بحجم منزل أو أكبر.',
                'يعتقد العلماء أن بعض هذه المواد كان جزءًا من مذنبات أو كويكبات أو أقمار تمزقت بفعل جاذبية زحل قبل أن تصل إليه.',
            ], [
                'Are Saturn’s rings solid disks?', 'A view from far away hides the gaps between pieces.',
                'Billions of separate pieces of rock and ice make up the rings. They range from tiny grains to chunks as large as a house or even bigger.',
                'Scientists think some of the material came from comets, asteroids or moons torn apart by Saturn’s gravity before they reached the planet.',
            ]],
            ['uranus/facts', [
                'أي كوكب يبدو كأنه يتدحرج حول الشمس؟', 'تخيّل كرة تدور وهي مائلة على جانبها.',
                'أورانوس يدور حول نفسه على جانبه تقريبًا. يميل محوره بنحو ربع دورة عن الوضع العمودي على مستوى مداره، فيبدو ككرة تتدحرج.',
                'يحيط بهذا العملاق الجليدي عدد من الحلقات الخافتة. وكان أورانوس أول كوكب يكتشفه البشر بمساعدة تلسكوب.',
            ], [
                'Which planet looks like it rolls around the Sun?', 'Imagine a spinning ball tipped onto its side.',
                'Uranus spins almost sideways. Its axis is tipped roughly a quarter turn away from upright relative to its orbit, giving the impression of a rolling ball.',
                'Faint rings surround this ice giant. Uranus was also the first planet discovered with the help of a telescope.',
            ]],
            ['neptune/neptune-facts', [
                'كم سنة أرضية يحتاج نبتون ليكمل دورة حول الشمس؟', 'اكتُشف عام 1846 وأكمل أول دورة بعد اكتشافه عام 2011.',
                'تستغرق السنة على نبتون نحو 165 سنة أرضية. يمكنك حسابها بطرح سنة اكتشافه من سنة اكتمال أول دورة بعد الاكتشاف.',
                'الشمس بعيدة جدًا هناك. فالضوء الذي يصلنا على الأرض أشد بنحو 900 مرة من ضوء الشمس عند نبتون، حتى إن الظهيرة هناك تشبه الشفق الخافت عندنا.',
            ], [
                'How many Earth years make one year on Neptune?', 'Discovered in 1846, Neptune completed its first orbit since discovery in 2011.',
                'A year on Neptune lasts about 165 Earth years. Subtract the discovery year from the year it finished that orbit to check the answer.',
                'The Sun is so far away that sunlight here on Earth is about 900 times as intense as it is at Neptune. Even noon there would look like dim twilight to us.',
            ]],
            ['sun/facts', [
                'هل تدور كل أجزاء الشمس بالسرعة نفسها؟', 'تذكّر أن الشمس ليست كرة صلبة.',
                'تكمل المنطقة عند خط استواء الشمس دورة في نحو 25 يومًا أرضيًا. أما المناطق قرب القطبين فتحتاج إلى وقت أطول، لأن الشمس ليست جسمًا صلبًا.',
                'للشمس حركة أخرى أيضًا. فهي تدور حول مركز مجرتنا بينما تدور حول محورها. وتبعد عن الأرض نحو 150 مليون كيلومتر.',
            ], [
                'Does every part of the Sun spin at the same speed?', 'Remember that the Sun is not a solid ball.',
                'At the equator the Sun spins once in about 25 Earth days. Near the poles it takes longer. Different regions can turn at different rates because the Sun is not solid.',
                'The Sun also travels around the center of our galaxy as it spins. Our nearest star is about 150 million kilometers from Earth.',
            ]],
            ['dwarf-planets/pluto/facts', [
                'لماذا لا يشرق شارون ولا يغرب في سماء بلوتو؟', 'قارن بين دوران بلوتو وحركة أكبر أقماره.',
                'يكمل شارون دورة حول بلوتو في الوقت نفسه الذي يستغرقه بلوتو ليدور حول نفسه، نحو 153 ساعة. لذلك يظل شارون فوق البقعة نفسها من سطح بلوتو.',
                'يبلغ حجم شارون نحو نصف حجم بلوتو. أما أقمار بلوتو الأربعة الأخرى فهي أصغر بكثير ولها أشكال غير منتظمة.',
            ], [
                'Why does Charon never rise or set in Pluto’s sky?', 'Compare Pluto’s spin with the motion of its largest moon.',
                'Charon takes about 153 hours to orbit Pluto, exactly as long as Pluto takes to spin once. That keeps Charon above the same point on Pluto.',
                'Charon is about half the size of Pluto. The other four moons of Pluto are much smaller and irregular in shape.',
            ]],
            ['dwarf-planets/ceres/facts', [
                'أي جرم يضم وحده نحو ربع كتلة حزام الكويكبات؟', 'كان العلماء يعدّونه كويكبًا ثم تغير تصنيفه عام 2006.',
                'سيريس كوكب قزم يضم نحو 25% من كتلة حزام الكويكبات. أي أن كل ما تبقى من الحزام يعادل نحو ثلاثة أمثال كتلته.',
                'رغم ضخامة سيريس مقارنة بجيرانه، تبلغ كتلة بلوتو نحو 14 ضعف كتلته. ينتمي كلاهما إلى فئة الكواكب القزمة.',
            ], [
                'Which object holds about a quarter of the asteroid belt’s mass?', 'It was called an asteroid until its classification changed in 2006.',
                'The dwarf planet Ceres accounts for about 25% of the belt’s mass. That leaves about three times its mass in the rest of the belt combined.',
                'Ceres is massive among its neighbors, yet Pluto has about 14 times its mass. Both are classified as dwarf planets.',
            ]],
            ['solar-system/asteroids/facts', [
                'هل يمكن أن يكون للكويكب قمر؟', 'حتى بعض الأجسام الصخرية الصغيرة لها رفاق.',
                'نعم، اكتشف العلماء أقمارًا صغيرة تدور حول أكثر من 150 كويكبًا. وبعض الكويكبات له قمران.',
                'أحيانًا يتقارب حجما الجسمين الصخريين ويدور كل منهما حول الآخر. يسمي العلماء هذه المنظومة كويكبًا ثنائيًا، وهناك أيضًا منظومات ثلاثية.',
            ], [
                'Can an asteroid have a moon?', 'Even some small rocky worlds have companions.',
                'Yes. Astronomers have found small moons around more than 150 asteroids. Some asteroids even have two moons.',
                'Sometimes two rocky bodies of similar size orbit each other. Astronomers call this a binary asteroid. Triple systems exist too.',
            ]],
            ['solar-system/comets/facts', [
                'لماذا يتجه ذيل المذنب بعيدًا عن الشمس؟', 'للضوء والجسيمات القادمة من الشمس دور في ذلك.',
                'يدفع ضغط ضوء الشمس والرياح الشمسية الغبار والغاز بعيدًا عن الشمس. وهكذا يمكن أن يمتد خلف رأس المذنب ذيل طويل لامع.',
                'للمذنب ذيلان مختلفان في التركيب. يتكون أحدهما من الغبار، والآخر من أيونات، وهي جسيمات غازية مشحونة.',
            ], [
                'Why does a comet’s tail point away from the Sun?', 'Light and particles streaming from the Sun both play a part.',
                'Sunlight exerts pressure, and the solar wind carries fast particles. Together they push dust and gas away from the Sun, forming a long bright tail.',
                'A comet can display two different tails. One is made of dust, while the other contains ions, electrically charged gas particles.',
            ]],
        ];
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_facts');
        Schema::dropIfExists('daily_fact_settings');
    }
};
