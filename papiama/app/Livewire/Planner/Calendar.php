<?php

namespace App\Livewire\Planner;

use App\Services\ContentPlannerService;
use Carbon\Carbon;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.app')]
#[Title('Kalender Konten')]
class Calendar extends Component
{
    /** Bulan yang sedang ditampilkan, format Y-m. */
    public string $month = '';

    /** Tanggal yang dipilih untuk panel detail, format Y-m-d. */
    public ?string $selectedDate = null;

    public string $filterStatus = '';

    public string $filterFormat = '';

    public ?string $toastMessage = null;

    public function mount(): void
    {
        $now = Carbon::now(ContentPlannerService::TIMEZONE);
        $this->month = $now->format('Y-m');
        $this->selectedDate = $now->toDateString();
    }

    public function previousMonth(): void
    {
        $this->month = $this->monthStart()->subMonthNoOverflow()->format('Y-m');
        $this->selectedDate = null;
    }

    public function nextMonth(): void
    {
        $this->month = $this->monthStart()->addMonthNoOverflow()->format('Y-m');
        $this->selectedDate = null;
    }

    public function goToToday(): void
    {
        $now = Carbon::now(ContentPlannerService::TIMEZONE);
        $this->month = $now->format('Y-m');
        $this->selectedDate = $now->toDateString();
    }

    public function selectDate(string $date): void
    {
        $this->selectedDate = $this->selectedDate === $date ? null : $date;
    }

    public function setStatus(int $id, string $status, ContentPlannerService $planner): void
    {
        $plan = $planner->updateStatus($id, $status);

        if ($plan) {
            $this->toastMessage = "\"{$plan->title}\" dipindahkan ke {$plan->statusLabel()}.";
        }
    }

    public function reschedule(int $id, string $date, ContentPlannerService $planner): void
    {
        if ($date === '') {
            return;
        }

        $plan = $planner->reschedule($id, $date);

        if ($plan) {
            $this->toastMessage = "Jadwal \"{$plan->title}\" dipindah ke "
                .$plan->scheduled_for->timezone(ContentPlannerService::TIMEZONE)->format('d/m/Y').'.';
            $this->selectedDate = $date;
            $this->month = Carbon::parse($date, ContentPlannerService::TIMEZONE)->format('Y-m');
        }
    }

    private function monthStart(): Carbon
    {
        return Carbon::createFromFormat('Y-m-d', $this->month.'-01', ContentPlannerService::TIMEZONE)->startOfMonth();
    }

    public function render(ContentPlannerService $planner)
    {
        $monthStart = $this->monthStart();
        $filters = ['status' => $this->filterStatus, 'format' => $this->filterFormat];

        $selectedPlans = collect();

        if ($this->selectedDate) {
            $selectedPlans = $planner->plans($filters)
                ->filter(fn ($p) => $p->scheduled_for
                    && $p->scheduled_for->timezone(ContentPlannerService::TIMEZONE)->toDateString() === $this->selectedDate)
                ->values();
        }

        return view('livewire.planner.calendar', [
            'weeks' => $planner->calendarGrid($monthStart, $filters),
            'selectedDateCarbon' => $this->selectedDate
                ? Carbon::parse($this->selectedDate, ContentPlannerService::TIMEZONE)
                : null,
            'monthStart' => $monthStart,
            'selectedPlans' => $selectedPlans,
            'upcoming' => $planner->upcoming(),
            'statuses' => $planner->statuses(),
            'formats' => $planner->formats(),
        ]);
    }
}
