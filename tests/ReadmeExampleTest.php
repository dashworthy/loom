<?php

use Dashworthy\Loom\Data\Row;
use Dashworthy\Loom\Data\SourceProblem;
use Dashworthy\Loom\Enums\DateFormat;
use Dashworthy\Loom\Enums\SourceProblemReason;
use Dashworthy\Loom\Enums\Unmatched;
use Dashworthy\Loom\Loom;
use Dashworthy\Loom\Pattern\ColumnPattern;
use Dashworthy\Loom\Pattern\Pattern;
use Dashworthy\Loom\Pattern\PatternJsonAdapter;
use Dashworthy\Loom\Pattern\SourcePiece;
use Dashworthy\Loom\Pattern\TextPiece;
use Dashworthy\Loom\Steps\MapStep;
use Dashworthy\Loom\Steps\ParseDateStep;
use Dashworthy\Loom\Steps\TrimStep;
use Dashworthy\Loom\Validation\PatternRules;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

it('runs the README mapping and source-check examples as written', function() {
    $pattern = new Pattern(fields: [
        new ColumnPattern(
            targetKey: 'name',
            pieces: [new SourcePiece(sourceKey: 'First'), new TextPiece(text: ' '), new SourcePiece(sourceKey: 'Last')],
        ),
        new ColumnPattern(
            targetKey: 'starts_on',
            pieces: [new SourcePiece(sourceKey: 'Start')],
            steps: [new ParseDateStep(format: DateFormat::MonthDayYear)],
        ),
        new ColumnPattern(
            targetKey: 'status',
            pieces: [new SourcePiece(sourceKey: 'Status')],
            steps: [new MapStep(pairs: ['Active' => 'A'], unmatched: Unmatched::Fail)],
        ),
    ]);

    $loom   = new Loom(pattern: $pattern);
    $mapped = $loom->map(row: new Row(cells: ['First' => 'Ada', 'Last' => 'Lovelace', 'Start' => '03/05/2024', 'Status' => 'Gone']));

    expect($mapped->values['name'])->toBe('Ada Lovelace')
        ->and($mapped->values['starts_on'])->toEqual(new DateTimeImmutable('2024-03-05 00:00:00'))
        ->and($mapped->errors['status']->message())->toBe('"Gone" isn\'t in the list');

    $problems = $loom->checkSources(availableSourceKeys: ['First', 'Start'], requiredKeys: ['name', 'country']);

    expect(array_map(fn(SourceProblem $problem) => [$problem->targetKey, $problem->sourceKey, $problem->reason], $problems))->toBe([
        ['name', 'Last', SourceProblemReason::Missing],
        ['status', 'Status', SourceProblemReason::Missing],
        ['country', null, SourceProblemReason::Unmapped],
    ]);
});

it('runs the README stored-pattern example as written', function() {
    $input = json_decode('{"fields": [{
        "target_key": "status",
        "label": "Status",
        "pieces": [{"type": "source", "source_key": "Status", "steps": [{"type": "trim"}]}],
        "steps": [{"type": "map", "unmatched": "fail", "pairs": [{"from": "Active", "to": "A"}]}],
        "drop_text_next_to_blank": false
    }]}', true);

    $rules   = app(PatternRules::class)->rules(data: $input);
    $json    = Validator::make(data: $input, rules: $rules)->validate();
    $pattern = app(PatternJsonAdapter::class)->toPattern(json: $json);

    expect($pattern)->toEqual(new Pattern(fields: [new ColumnPattern(
        targetKey: 'status',
        pieces: [new SourcePiece(sourceKey: 'Status', steps: [new TrimStep])],
        steps: [new MapStep(pairs: ['Active' => 'A'], unmatched: Unmatched::Fail)],
        label: 'Status',
    )]));
});

final class AsPattern implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Pattern
    {
        return $value === null
            ? null
            : app(PatternJsonAdapter::class)->toPattern(json: json_decode($value, true, flags: JSON_THROW_ON_ERROR));
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null
            ? null
            : json_encode(app(PatternJsonAdapter::class)->toJson(pattern: $value), JSON_THROW_ON_ERROR);
    }
}

final class ColumnMapping extends Model
{
    protected $fillable = ['name', 'pattern'];

    protected function casts(): array
    {
        return ['pattern' => AsPattern::class];
    }
}

final class StoreColumnMappingRequest extends FormRequest
{
    private const array COLUMNS  = ['name', 'email', 'starts_on'];
    private const array REQUIRED = ['name', 'email'];

    public function rules(): array
    {
        $rules = app(PatternRules::class)->rules(data: $this->all());

        $rules['name']                  = ['required', 'string', 'max:255'];
        $rules['fields.*.target_key'][] = Rule::in(self::COLUMNS);
        $rules['fields'][]              = function(string $attribute, mixed $fields, Closure $fail) {
            $mapped = collect($fields)->pluck('target_key');

            collect(self::REQUIRED)->diff($mapped)->each(fn(string $key) => $fail("{$key} must be mapped"));
        };

        return $rules;
    }
}

function readmeColumn(string $key, string $source): array
{
    return ['target_key' => $key, 'pieces' => [['type' => 'source', 'source_key' => $source, 'steps' => []]], 'steps' => []];
}

function readmeRequestErrors(array $data): array
{
    $request = StoreColumnMappingRequest::create('/column-mappings', 'POST', $data);

    return Validator::make($data, $request->rules())->errors()->messages();
}

it('runs the README form request: the app adds its own target keys and required columns', function() {
    $valid = ['name' => 'Vendor A', 'fields' => [readmeColumn('name', 'Name'), readmeColumn('email', 'Email')]];

    expect(readmeRequestErrors($valid))->toBe([])
        ->and(array_keys(readmeRequestErrors(['name' => 'Vendor A', 'fields' => [readmeColumn('name', 'Name'), readmeColumn('phone', 'Phone')]])))
        ->toEqualCanonicalizing(['fields', 'fields.1.target_key'])
        ->and(readmeRequestErrors(['name' => 'Vendor A', 'fields' => [readmeColumn('name', 'Name')]])['fields'])->toBe(['email must be mapped']);
});

it('runs the README database example: a pattern with a custom step is saved as JSON and loaded back', function() {
    config()->push('loom.steps', ShoutStep::class);

    Schema::create('column_mappings', function(Blueprint $table) {
        $table->id();
        $table->string('name');
        $table->json('pattern');
        $table->timestamps();
    });

    $fields  = [['target_key' => 'name', 'pieces' => [['type' => 'source', 'source_key' => 'Name', 'steps' => []]], 'steps' => [['type' => 'shout', 'times' => 2]]]];
    $mapping = ColumnMapping::create([
        'name'    => 'Vendor A',
        'pattern' => app(PatternJsonAdapter::class)->toPattern(json: ['fields' => $fields]),
    ]);

    $stored = json_decode(ColumnMapping::query()->toBase()->where('id', $mapping->id)->value('pattern'), true);
    $loom   = new Loom(pattern: ColumnMapping::find($mapping->id)->pattern);

    expect($stored['fields'][0]['steps'])->toBe([['type' => 'shout', 'times' => 2]])
        ->and($loom->map(row: new Row(cells: ['Name' => 'ada']))->values['name'])->toBe('ADA!!');
});
