<?php

namespace Database\Seeders;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketCounter;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class TicketSeeder extends Seeder
{
    public function run(): void
    {
        $this->ensureEnvironment();

        $creator = User::query()->where('email', (string) config('app.admin_email'))->firstOrFail();
        $assigneeIds = User::query()->orderBy('id')->pluck('id')->all();
        $categoryIds = Category::query()->orderBy('id')->pluck('id')->all();

        $statuses = TicketStatus::values();
        $priorities = array_keys(TicketPriority::labels());

        $highest = 0;

        foreach ($this->titles() as $index => $title) {
            $number = $index + 1;
            $highest = $number;

            Ticket::updateOrCreate(
                ['number' => $number],
                [
                    'title' => $title,
                    'status' => $statuses[$index % count($statuses)],
                    'priority' => $priorities[$index % count($priorities)],
                    'assignee_id' => $assigneeIds[$index % count($assigneeIds)],
                    'category_id' => $categoryIds === [] ? null : $categoryIds[$index % count($categoryIds)],
                    'due_date' => now()->addDays(($index % 30) - 10)->toDateString(),
                    'created_by' => $creator->id,
                ],
            );
        }

        TicketCounter::advancePast($highest);
    }

    /**
     * The sample tickets belong to a demo database, so the seeder refuses to run
     * anywhere else, whoever calls it.
     */
    private function ensureEnvironment(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('The sample tickets seeder only runs in local and testing.');
        }
    }

    /**
     * @return array<int, string>
     */
    private function titles(): array
    {
        return [
            'لا يمكن حفظ الفاتورة عند إضافة خصم',
            'زر الطباعة يظهر مكررًا في صفحة الطلب',
            'خطأ في حساب الإجمالي بعد إضافة الضريبة',
            'البحث لا يجد العميل عند كتابة رقم الهاتف',
            'التاريخ يظهر بصيغة خاطئة في تقرير المبيعات',
            'تعطّل صفحة الفواتير عند تصفية النتائج',
            'اسم المستخدم يظهر بدلًا من الاسم الكامل في التذييل',
            'رفع صورة أكبر من خمسة ميجابايت يفشل بلا رسالة',
            'تسجيل الخروج يمسح بيانات النموذج قبل الحفظ',
            'الرقم التسلسلي للطلبات يقفز بعد الحذف',
            'تصدير الإكسل يخرج بترميز غير مقروء',
            'إشعار البريد لا يصل إلى صاحب الطلب',
            'لا يمكن تعديل بيانات العميل بعد إنشاء طلب',
            'القائمة المنسدلة لا تُغلق عند النقر خارجها',
            'رسالة خطأ غير واضحة عند نفاد المخزون',
            'الحفظ التلقائي يكتب فوق التعديل اليدوي',
            'الجدول لا يناسب شاشة الهاتف',
            'رقم الصفحة لا يتحدث بعد الحذف',
            'تحميل الصفحة بطيء مع أكثر من ألف صف',
            'الصلاحية لا تتحدث إلا بعد تسجيل الخروج',
            'إضافة تصفية بالتاريخ إلى قائمة المهام',
            'إضافة تصدير CSV إلى تقرير الفواتير',
            'دعم تعدد اللغات في رسائل البريد',
            'زر حفظ كمسودة في نموذج الطلب',
            'سجل تغييرات على بيانات العميل',
            'تنبيه عند اقتراب موعد استحقاق الفاتورة',
            'إضافة اختصار لوحة المفاتيح للبحث',
            'تحسين رسائل التحقق في نموذج التسجيل',
            'إضافة عدد النتائج إلى عنوان الصفحة',
            'ترتيب المهام حسب الأولوية ثم التاريخ',
            'صفحة لعرض آخر النشاطات على الطلب',
            'إضافة ملاحظة داخلية لا تظهر للعميل',
            'ربط المرفقات بالطلب مع حد للحجم',
            'إظهار آخر تعديل واسم من قام به',
            'نقل المهمة بين الفرق من داخل الصفحة',
            'فتح المهمة في نافذة منبثقة بدلًا من صفحة جديدة',
            'إشعار داخلي عند إسناد مهمة إليك',
            'حقل بحث في قائمة العملاء',
            'إضافة حالة بانتظار العميل إلى الطلبات',
            'لون مميز للطلبات المتأخرة في الجدول',
            'نسخ رابط الطلب إلى الحافظة',
            'صفحة خطأ مخصصة بدلًا من صفحة لارافيل',
            'حماية النماذج من الإرسال المكرر',
            'تسجيل محاولات الدخول الفاشلة',
            'خفض حجم الصور المرفوعة قبل الحفظ',
            'توحيد تسمية الأزرار في كل الصفحات',
            'إضافة رأس ثابت عند التمرير في الجداول الطويلة',
            'مراجعة نصوص الواجهة وتوحيد المصطلحات',
            'إضافة صفحة تفاصيل المهمة مع مناقشة',
            'تحديث نسخة لارافيل وإصلاح التحذيرات',
        ];
    }
}
