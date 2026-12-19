<x-layouts.app title="المستخدمون" :breadcrumbs="[['label' => 'المستخدمون']]">
    <section class="panel">
        <div class="panel-head">
            <h2>كل الحسابات</h2>
            <span class="muted">{{ $users->count() }} حساب</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>الاسم</th>
                        <th>البريد الإلكتروني</th>
                        <th>الصلاحية</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td class="ltr">{{ $user->email }}</td>
                            <td>
                                @forelse ($user->roles as $role)
                                    <span class="badge">{{ $role->label }}</span>
                                @empty
                                    <span class="badge muted">بدون صلاحية</span>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
