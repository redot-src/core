<?php

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Redot\Datatables\Columns\TextColumn;
use Redot\Traits\HasTranslations;

class TranslationSorterPage extends Model
{
    use HasTranslations;

    public $timestamps = false;

    public array $translatable = ['title'];

    protected $table = 'translation_sorter_pages';

    protected $guarded = [];
}

it('sorts a translatable column by its text in the current locale', function () {
    Schema::create('translation_sorter_pages', function (Blueprint $table) {
        $table->id();
        $table->json('title');
        $table->string('slug');
    });

    TranslationSorterPage::create(['slug' => 'b', 'title' => ['en' => 'beta', 'ar' => 'أ']]);
    TranslationSorterPage::create(['slug' => 'a', 'title' => ['en' => 'Alpha', 'ar' => 'ب']]);

    $sort = function (string $column, string $direction) {
        $query = TranslationSorterPage::query();
        TextColumn::make($column)->sortable()->applySort($query, $direction);

        return $query->pluck('slug')->all();
    };

    expect($sort('title', 'asc'))->toBe(['a', 'b'])
        ->and($sort('title', 'desc'))->toBe(['b', 'a'])
        ->and($sort('slug', 'desc'))->toBe(['b', 'a']);

    app()->setLocale('ar');

    expect($sort('title', 'asc'))->toBe(['b', 'a']);
});
