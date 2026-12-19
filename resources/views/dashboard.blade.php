<x-layouts.app title="لوحة التحكم" :breadcrumbs="[['label' => 'نظرة عامة']]">
    @can('viewAny', App\Models\User::class)
        <section class="stats">
            <x-stat-card label="المستخدمون" :value="$counts['users']" hint="كل الحسابات في النظام" />
            <x-stat-card label="الأدوار" :value="$counts['roles']" hint="الصلاحيات المعرّفة" />
            <x-stat-card label="مديرو النظام" :value="$counts['admins']" hint="حسابات كاملة الصلاحية" />
        </section>
    @endcan

    @cannot('viewAny', App\Models\User::class)
        <section class="panel">
            <h2>أهلًا {{ auth()->user()->name }}</h2>
            <p class="muted">مساحة عملك ستظهر هنا أول ما تبدأ التذاكر والمهام.</p>
        </section>
    @endcannot

    <section class="panel">
        <div class="panel-head">
            <h2>التذاكر</h2>
        </div>

        <x-empty-state
            title="لا توجد تذاكر بعد"
            description="أول ما تُضاف تذاكر، ستجد هنا آخر ما تحرّك عليها. النظام ما زال في بدايته."
        />
    </section>
</x-layouts.app>
