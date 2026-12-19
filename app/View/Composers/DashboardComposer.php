<?php

namespace App\View\Composers;

use App\Enums\TicketStatus;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardComposer
{
    public function compose(View $view): void
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return;
        }

        $byStatus = $this->ticketsByStatus($user);

        $statusCounts = [];

        foreach (TicketStatus::labels() as $status => $label) {
            $statusCounts[$status] = [
                'label' => $label,
                'count' => $byStatus[$status] ?? 0,
            ];
        }

        $total = array_sum(array_column($statusCounts, 'count'));

        $view->with([
            'counts' => $this->counts($user),
            'statusCounts' => $statusCounts,
            'ticketTotal' => $total,
            'latestTickets' => $total === 0 ? collect() : $this->latestTickets($user),
        ]);
    }

    /**
     * Only someone who may see users needs these, so nobody else runs the query.
     *
     * @return array<string, int>|null
     */
    private function counts(User $user): ?array
    {
        if (! $user->can('viewAny', User::class)) {
            return null;
        }

        return [
            'users' => User::query()->count(),
            'roles' => Role::query()->count(),
            'admins' => User::query()
                ->whereHas('roles', fn ($query) => $query->where('name', Role::ADMIN))
                ->count(),
        ];
    }

    /**
     * One grouped query for every status.
     *
     * @return array<string, int>
     */
    private function ticketsByStatus(User $user): array
    {
        $rows = Ticket::query()
            ->visibleTo($user)
            ->select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $counts = [];

        foreach ($rows as $status => $total) {
            $counts[(string) $status] = (int) $total;
        }

        return $counts;
    }

    /**
     * @return Collection<int, Ticket>
     */
    private function latestTickets(User $user): Collection
    {
        return Ticket::query()
            ->visibleTo($user)
            ->with('assignee')
            ->orderByDesc('number')
            ->limit(5)
            ->get();
    }
}
