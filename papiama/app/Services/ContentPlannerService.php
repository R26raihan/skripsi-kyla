<?php

namespace App\Services;

use App\Models\Category;
use App\Models\ContentPlan;
use App\Models\InstagramAccount;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Perencanaan konten Papiama: daftar konten yang akan dibuat beserta
 * jadwal tayangnya. Melengkapi modul Rekomendasi — rekomendasi menjawab
 * "konten apa yang sebaiknya dibuat", perencana menjawab
 * "konten itu dibuat siapa dan tayang kapan".
 */
class ContentPlannerService
{
    public const TIMEZONE = 'Asia/Jakarta';

    public function formats(): array
    {
        return DummyAnalyticsService::FORMATS;
    }

    public function statuses(): array
    {
        return ContentPlan::STATUSES;
    }

    public function categories(): Collection
    {
        return Category::query()->orderBy('name')->get(['id', 'name', 'color']);
    }

    public function accounts(): Collection
    {
        return InstagramAccount::query()->orderBy('id')->get(['id', 'username']);
    }

    public function defaultAccountId(): ?int
    {
        return InstagramAccount::query()->orderBy('id')->value('id');
    }

    public function find(int $id): ?ContentPlan
    {
        return ContentPlan::query()->find($id);
    }

    /**
     * @param  array{status?: string, format?: string, category_id?: int|string, search?: string}  $filters
     */
    public function plans(array $filters = []): Collection
    {
        return ContentPlan::query()
            ->with(['category:id,name,color', 'instagramAccount:id,username'])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['format']), fn ($q) => $q->where('format', $filters['format']))
            ->when(! empty($filters['category_id']), fn ($q) => $q->where('category_id', $filters['category_id']))
            ->when(! empty($filters['search']), function ($q) use ($filters) {
                $term = '%'.$filters['search'].'%';
                $q->where(fn ($inner) => $inner
                    ->where('title', 'like', $term)
                    ->orWhere('brief', 'like', $term)
                    ->orWhere('caption', 'like', $term)
                    ->orWhere('pic', 'like', $term));
            })
            ->orderByRaw('CASE WHEN scheduled_for IS NULL THEN 1 ELSE 0 END')
            ->orderBy('scheduled_for')
            ->orderByDesc('id')
            ->get();
    }

    public function save(array $data, ?int $id = null): ContentPlan
    {
        $payload = [
            'instagram_account_id' => $data['instagram_account_id'] ?: null,
            'category_id' => $data['category_id'] ?: null,
            'title' => $data['title'],
            'format' => $data['format'],
            'status' => $data['status'],
            'brief' => $data['brief'] ?: null,
            'caption' => $data['caption'] ?: null,
            'hashtags' => $this->normalizeHashtags($data['hashtags'] ?? ''),
            'pic' => $data['pic'] ?: null,
            'notes' => $data['notes'] ?: null,
            'scheduled_for' => $this->parseSchedule($data['scheduled_date'] ?? null, $data['scheduled_time'] ?? null),
        ];

        if ($id && $plan = $this->find($id)) {
            $plan->update($payload);

            return $plan;
        }

        return ContentPlan::create($payload);
    }

    public function updateStatus(int $id, string $status): ?ContentPlan
    {
        if (! array_key_exists($status, ContentPlan::STATUSES)) {
            return null;
        }

        $plan = $this->find($id);
        $plan?->update(['status' => $status]);

        return $plan;
    }

    /** Geser tanggal tayang tanpa mengubah jamnya (dipakai saat drag di kalender). */
    public function reschedule(int $id, string $date): ?ContentPlan
    {
        $plan = $this->find($id);

        if (! $plan) {
            return null;
        }

        $target = Carbon::parse($date, self::TIMEZONE);
        $existing = $plan->scheduled_for?->timezone(self::TIMEZONE);

        $plan->update([
            'scheduled_for' => $target->setTime(
                $existing?->hour ?? 10,
                $existing?->minute ?? 0,
            ),
        ]);

        return $plan;
    }

    public function delete(int $id): void
    {
        $this->find($id)?->delete();
    }

    /** Ringkasan jumlah rencana per status untuk kartu statistik. */
    public function statusCounts(): array
    {
        $counts = ContentPlan::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return collect(ContentPlan::STATUSES)
            ->map(fn (array $meta, string $key) => (int) ($counts[$key] ?? 0))
            ->all();
    }

    public function overdueCount(): int
    {
        return ContentPlan::query()
            ->whereNotNull('scheduled_for')
            ->whereNotIn('status', ['tayang', 'batal'])
            ->where('scheduled_for', '<', Carbon::now(self::TIMEZONE))
            ->count();
    }

    /**
     * Grid kalender bulanan (Senin–Minggu) berisi rencana konten per tanggal.
     *
     * @return array<int, array<int, array{date: Carbon, in_month: bool, is_today: bool, plans: Collection}>>
     */
    public function calendarGrid(Carbon $month, array $filters = []): array
    {
        $start = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $plans = ContentPlan::query()
            ->with(['category:id,name,color'])
            ->whereNotNull('scheduled_for')
            ->whereBetween('scheduled_for', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->when(! empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(! empty($filters['format']), fn ($q) => $q->where('format', $filters['format']))
            ->orderBy('scheduled_for')
            ->get()
            ->groupBy(fn (ContentPlan $p) => $p->scheduled_for->timezone(self::TIMEZONE)->toDateString());

        $today = Carbon::now(self::TIMEZONE)->toDateString();
        $weeks = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $week = [];

            for ($i = 0; $i < 7; $i++) {
                $key = $cursor->toDateString();
                $week[] = [
                    'date' => $cursor->copy(),
                    'in_month' => $cursor->month === $month->month,
                    'is_today' => $key === $today,
                    'plans' => $plans->get($key, collect()),
                ];
                $cursor->addDay();
            }

            $weeks[] = $week;
        }

        return $weeks;
    }

    /** Rencana terdekat yang belum tayang, untuk panel "Antrean Tayang". */
    public function upcoming(int $limit = 5): Collection
    {
        return ContentPlan::query()
            ->with('category:id,name,color')
            ->whereNotNull('scheduled_for')
            ->whereNotIn('status', ['tayang', 'batal'])
            ->where('scheduled_for', '>=', Carbon::now(self::TIMEZONE)->startOfDay())
            ->orderBy('scheduled_for')
            ->limit($limit)
            ->get();
    }

    private function normalizeHashtags(string $raw): array
    {
        return collect(explode(',', $raw))
            ->map(fn ($tag) => mb_strtolower(ltrim(trim($tag), '#')))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    private function parseSchedule(?string $date, ?string $time): ?Carbon
    {
        if (! $date) {
            return null;
        }

        $parsed = Carbon::parse($date, self::TIMEZONE);
        [$hour, $minute] = array_pad(explode(':', $time ?: '10:00'), 2, '0');

        return $parsed->setTime((int) $hour, (int) $minute);
    }
}
