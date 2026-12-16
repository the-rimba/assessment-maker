<?php
declare(strict_types=1);
namespace Rimba\AssessmentMaker\Tests;
use BladeUI\Heroicons\BladeHeroiconsServiceProvider;
use BladeUI\Icons\BladeIconsServiceProvider;
use Filament\Actions\ActionsServiceProvider;
use Filament\Facades\Filament;
use Filament\FilamentServiceProvider;
use Filament\Forms\FormsServiceProvider;
use Filament\Infolists\InfolistsServiceProvider;
use Filament\Notifications\NotificationsServiceProvider;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Schemas\SchemasServiceProvider;
use Filament\Support\SupportServiceProvider;
use Filament\Tables\TablesServiceProvider;
use Filament\Widgets\WidgetsServiceProvider;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;
use Rimba\MediaLibrary\MediaLibraryServiceProvider;
use Rimba\AssessmentMaker\AssessmentMakerPlugin;
use Rimba\AssessmentMaker\AssessmentMakerServiceProvider;
class TestPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('team')->path('team')->plugin(AssessmentMakerPlugin::make());
    }
}
class TestStaffPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->id('staff')->path('staff')->plugin(AssessmentMakerPlugin::make());
    }
}
class TestStaff extends Model
{
    protected $table = 'staff';
    protected $guarded = [];
    public $timestamps = false;
}
abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class, BladeIconsServiceProvider::class, BladeHeroiconsServiceProvider::class,
            SupportServiceProvider::class, ActionsServiceProvider::class, SchemasServiceProvider::class,
            FormsServiceProvider::class, InfolistsServiceProvider::class, NotificationsServiceProvider::class,
            TablesServiceProvider::class, WidgetsServiceProvider::class, FilamentServiceProvider::class,
            AssessmentMakerServiceProvider::class, MediaLibraryServiceProvider::class, TestPanelProvider::class, TestStaffPanelProvider::class,
        ];
    }
    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
            'foreign_key_constraints' => true,
        ]);
    }
    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('team'));
        config()->set('assessment-maker.models.staff', TestStaff::class);
        Schema::create('staff', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name')->nullable();
        });
        Schema::create('kn_learning_modules', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('code')->unique();
            $table->string('name');
            $table->timestamps();
        });
        $this->artisan('migrate', ['--database' => 'testing'])->run();
        TestStaff::query()->create(['user_id' => 101, 'name' => 'Example staff']);
        $this->actingAs(new GenericUser(['id' => 101]));
    }
    protected function useStaffPanel(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('staff'));
    }
}

## Dependencies
array (
  0 => 'BladeUI\\Heroicons',
  1 => 'BladeUI\\Icons',
  2 => 'Livewire\\Livewire',
  3 => 'Livewire\\LivewireServiceProvider',
  4 => 'Orchestra\\Testbench',
  5 => 'Rimba\\Base',
  6 => 'Rimba\\Knowledge',
  7 => 'Rimba\\People',
)

