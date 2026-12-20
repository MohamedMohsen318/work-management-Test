<x-layouts.app :title="__('users.title')" :breadcrumbs="[['label' => __('users.title')]]">
    <section class="panel">
        <div class="panel-head">
            <h2>{{ __('users.heading') }}</h2>
            <span class="muted">{{ trans_choice('users.count', $users->count()) }}</span>
        </div>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('users.name') }}</th>
                        <th>{{ __('users.email') }}</th>
                        <th>{{ __('users.role') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <td>{{ $user->name }}</td>
                            <td class="ltr">{{ $user->email }}</td>
                            <td>
                                @forelse ($user->roles as $role)
                                    <span class="badge">{{ $role->translatedLabel() }}</span>
                                @empty
                                    <span class="badge muted">{{ __('app.no_role') }}</span>
                                @endforelse
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</x-layouts.app>
