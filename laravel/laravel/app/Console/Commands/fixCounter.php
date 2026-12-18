<?php

namespace App\Console\Commands;

use App\Models\Counter;
use App\Models\User;
use App\Models\WebSite;
use App\Services\DashboardMetrics;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

#[Signature('fixcounter')]
#[Description('Assign every counter row at random to one of the three current websites')]
class fixCounter extends Command
{
    /**
     * Old counter rows do not match the websites in this project.
     * Each row is pointed at one of these sites, and the company follows the site.
     *
     * @var array<int, int>
     */
    private const SITES = [
        1 => 2,
        2 => 3,
        3 => 4,
    ];

    public function handle(DashboardMetrics $metrics): int
    {
        foreach (self::SITES as $websiteId => $companyId) {
            $website = WebSite::query()->find($websiteId);

            if ($website === null || (int) $website->company_id !== $companyId) {
                $this->error("Website {$websiteId} is not stored with company {$companyId}.");

                return self::FAILURE;
            }
        }

        $counters = $this->counters();
        $total = $counters->table('counters')->count();
        $bar = $this->output->createProgressBar($total);
        $bar->start();

        $counters->table('counters')->orderBy('id')->chunkById(1000, function (Collection $rows) use ($bar): void {
            $this->assign($rows->pluck('id'));
            $bar->advance($rows->count());
        });

        $bar->finish();
        $this->newLine(2);

        User::query()->orderBy('id')->each(fn (User $user) => $metrics->forget($user));

        $counts = $this->counters()->table('counters')
            ->selectRaw('website_id, company_id, COUNT(*) as total')
            ->groupBy('website_id', 'company_id')
            ->orderBy('website_id')
            ->get();

        $this->table(
            ['website_id', 'company_id', 'rows'],
            $counts->map(fn ($row): array => [(int) $row->website_id, (int) $row->company_id, (int) $row->total])->all(),
        );

        $this->info("Updated {$total} counter rows.");

        return self::SUCCESS;
    }

    /**
     * @param  Collection<int, int|string>  $ids
     */
    private function assign(Collection $ids): void
    {
        if ($ids->isEmpty()) {
            return;
        }

        $websiteCase = '';
        $companyCase = '';
        $keys = [];

        foreach ($ids as $id) {
            $id = (int) $id;
            $websiteId = array_rand(self::SITES);
            $keys[] = $id;
            $websiteCase .= " WHEN {$id} THEN {$websiteId}";
            $companyCase .= " WHEN {$id} THEN ".self::SITES[$websiteId];
        }

        $list = implode(',', $keys);

        $this->counters()->update("UPDATE counters SET website_id = CASE id{$websiteCase} END, company_id = CASE id{$companyCase} END WHERE id IN ({$list})");
    }

    private function counters(): Connection
    {
        return DB::connection((new Counter)->getConnectionName());
    }
}
