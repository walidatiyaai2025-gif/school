<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('app_news_settings', function (Blueprint $table) {
            $table->unsignedInteger('id')->primary();
            $table->boolean('enabled')->default(true);
            $table->unsignedSmallInteger('speed')->default(45);
        });
        Schema::create('app_news', function (Blueprint $table) {
            $table->id();
            $table->json('translations');
            $table->string('destination', 24)->default('text');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('enabled')->default(true);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->timestamps();
            $table->index(['enabled', 'sort_order']);
        });
        DB::table('app_news_settings')->insert(['id'=>1, 'enabled'=>true, 'speed'=>45]);
        $items=json_decode('[{"ar":"الآن يمكنك فتح واستعراض جميع ملفات PDF بدون إعلانات مزعجة","en":"Now open and browse all PDF files without intrusive ads","id":"Kini buka dan jelajahi semua file PDF tanpa iklan mengganggu","hi":"अब सभी PDF फ़ाइलें बिना परेशान करने वाले विज्ञापनों के खोलें और देखें","pt-BR":"Agora abra e explore todos os PDFs sem anúncios invasivos","es-419":"Ahora abre y explora todos los archivos PDF sin anuncios molestos","vi":"Giờ đây bạn có thể mở và xem mọi tệp PDF mà không có quảng cáo gây phiền","bn":"এখন বিরক্তিকর বিজ্ঞাপন ছাড়াই সব PDF ফাইল খুলুন ও দেখুন","tr":"Artık tüm PDF dosyalarını rahatsız edici reklamlar olmadan açıp inceleyin","ur":"اب تمام PDF فائلیں پریشان کن اشتہارات کے بغیر کھولیں اور دیکھیں","th":"ตอนนี้เปิดและดูไฟล์ PDF ทั้งหมดได้โดยไม่มีโฆษณารบกวน","fr":"Ouvrez et consultez désormais tous vos PDF sans publicités intrusives","de":"Jetzt alle PDF-Dateien ohne störende Werbung öffnen und ansehen","fil":"Buksan at tingnan ang lahat ng PDF nang walang nakakagambalang ads"},{"ar":"للمدرسين وأولياء الأمور، الآن درّب ابنك بأسئلة تقوم بنفسك بتعبئتها ومتابعة نتائج التحصيل","en":"Teachers and parents: create your own questions and track your child\'s learning progress","id":"Guru dan orang tua: buat soal sendiri dan pantau kemajuan belajar anak","hi":"शिक्षक और अभिभावक: अपने प्रश्न बनाएं और बच्चे की सीखने की प्रगति देखें","pt-BR":"Professores e responsáveis: crie suas perguntas e acompanhe o progresso da criança","es-419":"Docentes y familias: crea tus preguntas y sigue el progreso del estudiante","vi":"Giáo viên và phụ huynh: tự tạo câu hỏi và theo dõi tiến bộ của học sinh","bn":"শিক্ষক ও অভিভাবক: নিজে প্রশ্ন তৈরি করুন ও শিক্ষার্থীর অগ্রগতি দেখুন","tr":"Öğretmenler ve veliler: kendi sorularınızı hazırlayın ve öğrencinin gelişimini takip edin","ur":"اساتذہ اور والدین: اپنے سوالات بنائیں اور بچے کی تعلیمی پیش رفت دیکھیں","th":"ครูและผู้ปกครอง: สร้างคำถามเองและติดตามความก้าวหน้าของนักเรียน","fr":"Enseignants et parents : créez vos questions et suivez les progrès de votre enfant","de":"Lehrkräfte und Eltern: eigene Fragen erstellen und den Lernfortschritt verfolgen","fil":"Mga guro at magulang: gumawa ng sariling tanong at subaybayan ang pagkatuto ng bata"},{"ar":"الآن في أوقات الفراغ نشّط مخك","en":"Train your brain in your free time","id":"Latih otak di waktu luang","hi":"खाली समय में दिमाग की कसरत करें","pt-BR":"Exercite sua mente no tempo livre","es-419":"Entrena tu mente en tu tiempo libre","vi":"Rèn luyện trí não lúc rảnh rỗi","bn":"অবসর সময়ে মস্তিষ্কের অনুশীলন করুন","tr":"Boş zamanlarında zihnini geliştir","ur":"فارغ وقت میں اپنے دماغ کی مشق کریں","th":"ฝึกสมองในเวลาว่าง","fr":"Entraînez votre cerveau pendant votre temps libre","de":"Trainiere dein Gehirn in deiner Freizeit","fil":"Sanayin ang isip sa libreng oras"}]', true, 512, JSON_THROW_ON_ERROR);
        foreach (['device_pdf','teacher_signup','games'] as $i=>$destination) {
            DB::table('app_news')->insert([
                'translations'=>json_encode($items[$i], JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),
                'destination'=>$destination, 'sort_order'=>$i+1, 'enabled'=>true,
                'created_at'=>now(), 'updated_at'=>now(),
            ]);
        }
    }
    public function down(): void
    {
        Schema::dropIfExists('app_news');
        Schema::dropIfExists('app_news_settings');
    }
};
