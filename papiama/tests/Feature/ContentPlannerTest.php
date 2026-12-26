<?php

namespace Tests\Feature;

use App\Livewire\Planner\Calendar as PlannerCalendar;
use App\Livewire\Planner\Index as PlannerIndex;
use App\Models\ContentPlan;
use App\Services\ContentPlannerService;
use App\Support\IndonesianFormatter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ContentPlannerTest extends TestCase
{
    use RefreshDatabase;

    private array $admin = ['id' => 1, 'name' => 'Admin Papiama', 'email' => 'admin@papiama.test', 'role' => 'admin'];

    private array $analis = ['id' => 2, 'name' => 'Tim Marketing', 'email' => 'marketing@papiama.test', 'role' => 'analis'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guests_are_redirected_from_planner_pages(): void
    {
        foreach (['/perencanaan', '/kalender'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_analis_can_open_planner_and_calendar(): void
    {
        $this->withSession(['papiama_user' => $this->analis]);

        $this->get('/perencanaan')
            ->assertOk()
            ->assertSee('Reels behind the scene dapur Papiama')
            ->assertSee('Lewat Jadwal');

        $this->get('/kalender')
            ->assertOk()
            ->assertSee('Antrean Tayang Terdekat')
            ->assertSee(IndonesianFormatter::monthYear(Carbon::now(ContentPlannerService::TIMEZONE)));
    }

    public function test_plan_can_be_created_with_schedule(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        Livewire::test(PlannerIndex::class)
            ->call('openCreate')
            ->set('title', 'Reels tutorial seduh manual brew')
            ->set('format', 'reels')
            ->set('status', 'draf')
            ->set('pic', 'Kayla')
            ->set('hashtags', 'Papiama, #ManualBrew, papiama')
            ->set('scheduledDate', '2027-01-15')
            ->set('scheduledTime', '19:30')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSee('ditambahkan');

        $plan = ContentPlan::where('title', 'Reels tutorial seduh manual brew')->firstOrFail();

        $this->assertSame('draf', $plan->status);
        $this->assertSame('Kayla', $plan->pic);
        // hashtag dinormalkan: huruf kecil, tanpa "#", duplikat dibuang
        $this->assertSame(['papiama', 'manualbrew'], $plan->hashtags);
        $this->assertSame(
            '2027-01-15 19:30',
            $plan->scheduled_for->timezone(ContentPlannerService::TIMEZONE)->format('Y-m-d H:i')
        );
    }

    public function test_plan_without_date_is_allowed_and_sorts_last(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        Livewire::test(PlannerIndex::class)
            ->call('openCreate')
            ->set('title', 'Ide tanpa jadwal')
            ->set('scheduledDate', '')
            ->call('save')
            ->assertHasNoErrors();

        $plan = ContentPlan::where('title', 'Ide tanpa jadwal')->firstOrFail();
        $this->assertNull($plan->scheduled_for);

        $titles = app(ContentPlannerService::class)->plans()->pluck('title');
        $this->assertNotSame(0, $titles->search('Ide tanpa jadwal'), 'rencana tanpa tanggal harus di urutan belakang');
    }

    public function test_validation_rejects_empty_title_and_bad_time(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        Livewire::test(PlannerIndex::class)
            ->call('openCreate')
            ->set('title', '')
            ->set('scheduledTime', '25:99')
            ->call('save')
            ->assertHasErrors(['title', 'scheduledTime']);
    }

    public function test_status_can_be_changed_and_plan_deleted(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        $plan = ContentPlan::where('status', 'draf')->firstOrFail();

        Livewire::test(PlannerIndex::class)
            ->call('setStatus', $plan->id, 'tayang')
            ->assertSee('Sudah Tayang');

        $this->assertSame('tayang', $plan->fresh()->status);

        Livewire::test(PlannerIndex::class)
            ->call('confirmDelete', $plan->id)
            ->assertSet('confirmingDeleteId', $plan->id)
            ->call('delete')
            ->assertSet('confirmingDeleteId', null)
            ->assertSee('dihapus');

        $this->assertNull(ContentPlan::find($plan->id));
    }

    public function test_filters_narrow_the_list(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        Livewire::test(PlannerIndex::class)
            ->set('filterFormat', 'carousel')
            ->assertSee('Carousel 5 menu terlaris bulan ini')
            ->assertDontSee('Reels behind the scene dapur Papiama')
            ->set('filterFormat', '')
            ->set('search', 'golden hour')
            ->assertSee('Foto suasana cafe jam golden hour')
            ->assertDontSee('Carousel 5 menu terlaris bulan ini')
            ->call('resetFilters')
            ->assertSet('search', '')
            ->assertSee('Reels behind the scene dapur Papiama');
    }

    public function test_calendar_navigates_months_and_reschedules(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        $now = Carbon::now(ContentPlannerService::TIMEZONE);
        $plan = ContentPlan::whereNotNull('scheduled_for')->orderBy('scheduled_for')->firstOrFail();
        $target = $now->copy()->addDays(2)->toDateString();

        Livewire::test(PlannerCalendar::class)
            ->assertSet('month', $now->format('Y-m'))
            ->call('previousMonth')
            ->assertSet('month', $now->copy()->subMonthNoOverflow()->format('Y-m'))
            ->call('goToToday')
            ->assertSet('month', $now->format('Y-m'))
            ->call('reschedule', $plan->id, $target)
            ->assertSet('selectedDate', $target)
            ->assertSee('dipindah ke');

        $this->assertSame(
            $target,
            $plan->fresh()->scheduled_for->timezone(ContentPlannerService::TIMEZONE)->toDateString()
        );
    }

    public function test_calendar_plus_button_prefills_planner_form(): void
    {
        $this->withSession(['papiama_user' => $this->admin]);

        $this->get('/perencanaan?date=2027-03-09')
            ->assertOk()
            ->assertSee('Rencana Konten Baru');

        Livewire::test(PlannerIndex::class, ['date' => '2027-03-09'])
            ->assertSet('showModal', true)
            ->assertSet('scheduledDate', '2027-03-09');
    }

    public function test_overdue_counts_only_unpublished_past_plans(): void
    {
        ContentPlan::query()->delete();

        $past = Carbon::now(ContentPlannerService::TIMEZONE)->subDays(2);

        ContentPlan::create(['title' => 'Telat', 'format' => 'foto', 'status' => 'siap', 'scheduled_for' => $past]);
        ContentPlan::create(['title' => 'Sudah tayang', 'format' => 'foto', 'status' => 'tayang', 'scheduled_for' => $past]);
        ContentPlan::create(['title' => 'Dibatalkan', 'format' => 'foto', 'status' => 'batal', 'scheduled_for' => $past]);
        ContentPlan::create(['title' => 'Tanpa tanggal', 'format' => 'foto', 'status' => 'ide', 'scheduled_for' => null]);

        $this->assertSame(1, app(ContentPlannerService::class)->overdueCount());
        $this->assertTrue(ContentPlan::where('title', 'Telat')->first()->isOverdue());
        $this->assertFalse(ContentPlan::where('title', 'Sudah tayang')->first()->isOverdue());
        $this->assertFalse(ContentPlan::where('title', 'Tanpa tanggal')->first()->isOverdue());
    }
}
