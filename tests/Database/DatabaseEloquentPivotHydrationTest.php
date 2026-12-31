<?php

namespace Illuminate\Tests\Database;

use Illuminate\Database\Capsule\Manager as DB;
use Illuminate\Database\Eloquent\Model as Eloquent;
use Illuminate\Database\Eloquent\Relations\MorphPivot;
use Illuminate\Database\Eloquent\Relations\Pivot;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;

class DatabaseEloquentPivotHydrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $db = new DB;
        $db->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
        $db->bootEloquent();
        $db->setAsGlobal();

        DB::schema()->create('posts', fn ($table) => $table->id());
        DB::schema()->create('tags', fn ($table) => $table->id());
        DB::schema()->create('taggables', function ($table): void {
            $table->integer('taggable_id');
            $table->string('taggable_type');
            $table->integer('tag_id');
            $table->timestamps(6);
        });
    }

    protected function tearDown(): void
    {
        Eloquent::unsetConnectionResolver();

        parent::tearDown();
    }

    #[TestWith(['tags', Pivot::class])]
    #[TestWith(['morphTags', MorphPivot::class])]
    public function testPivotTimestampsAreHydratedAsStoredInTheDatabase(string $relation, string $pivotClass): void
    {
        DB::table('posts')->insert(['id' => 1]);
        DB::table('tags')->insert(['id' => 1]);
        DB::table('taggables')->insert([
            'taggable_id' => 1,
            'taggable_type' => PivotHydrationPost::class,
            'tag_id' => 1,
            'created_at' => '2026-01-02 03:04:05.123456',
            'updated_at' => '2026-01-02 03:04:05.123456',
        ]);

        $pivot = PivotHydrationPost::with($relation)->first()->{$relation}->first()->pivot;

        $this->assertInstanceOf($pivotClass, $pivot);
        $this->assertTrue($pivot->exists);
        $this->assertTrue($pivot->timestamps);
        $this->assertFalse($pivot->isDirty());
        $this->assertSame('2026-01-02 03:04:05.123456', $pivot->getRawOriginal('created_at'));
        $this->assertSame('123456', $pivot->created_at->format('u'));
    }

    #[TestWith(['tags'])]
    #[TestWith(['morphTags'])]
    public function testDatesAreStillConvertedForNewPivots(string $relation): void
    {
        $pivot = (new PivotHydrationPost)->{$relation}()->newPivot(['created_at' => new \DateTime('2026-01-02 03:04:05')]);

        $this->assertFalse($pivot->exists);
        $this->assertSame('2026-01-02 03:04:05', $pivot->getAttributes()['created_at']);
    }
}

class PivotHydrationPost extends Eloquent
{
    protected $table = 'posts';

    public function tags()
    {
        return $this->belongsToMany(PivotHydrationTag::class, 'taggables', 'taggable_id', 'tag_id')->withTimestamps();
    }

    public function morphTags()
    {
        return $this->morphToMany(PivotHydrationTag::class, 'taggable', 'taggables', 'taggable_id', 'tag_id')->withTimestamps();
    }
}

class PivotHydrationTag extends Eloquent
{
    protected $table = 'tags';
}
