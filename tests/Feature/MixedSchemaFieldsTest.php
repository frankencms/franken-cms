<?php

use Filament\Forms\Components\Field;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use FrankenCms\Services\FilamentFieldSchemaBuilder;

it('builds schema from array definitions', function () {
    $builder = app(FilamentFieldSchemaBuilder::class);

    $schema = $builder->buildSchema([
        ['name' => 'title', 'type' => 'text', 'label' => 'Title', 'required' => true],
        ['name' => 'description', 'type' => 'textarea', 'label' => 'Description', 'rows' => 3],
    ]);

    expect($schema)->toHaveCount(2)
        ->and($schema[0])->toBeInstanceOf(Field::class)
        ->and($schema[1])->toBeInstanceOf(Field::class);
});

it('builds schema from Filament Component instances', function () {
    $builder = app(FilamentFieldSchemaBuilder::class);

    $schema = $builder->buildSchema([
        TextInput::make('title')->label('Title')->required(),
        Textarea::make('description')->label('Description')->rows(3),
    ]);

    expect($schema)->toHaveCount(2)
        ->and($schema[0])->toBeInstanceOf(TextInput::class)
        ->and($schema[1])->toBeInstanceOf(Textarea::class);
});

it('builds schema from mixed array and Component definitions', function () {
    $builder = app(FilamentFieldSchemaBuilder::class);

    $schema = $builder->buildSchema([
        // Array definition
        ['name' => 'icon', 'type' => 'text', 'label' => 'Icon', 'default' => '🚀'],
        // Filament Component
        TextInput::make('title')->label('Title')->required(),
        // Another array definition
        ['name' => 'description', 'type' => 'textarea', 'label' => 'Description', 'rows' => 3],
    ]);

    expect($schema)->toHaveCount(3)
        ->and($schema[0])->toBeInstanceOf(Field::class)
        ->and($schema[1])->toBeInstanceOf(TextInput::class)
        ->and($schema[2])->toBeInstanceOf(Field::class);
});

it('throws exception if array definition missing name', function () {
    $builder = app(FilamentFieldSchemaBuilder::class);

    $builder->buildSchemaField([
        'type'  => 'text',
        'label' => 'Missing Name',
    ]);
})->throws(InvalidArgumentException::class, 'Field definition array must have a "name" key');

it('defaults to text type if not specified', function () {
    $builder = app(FilamentFieldSchemaBuilder::class);

    $field = $builder->buildSchemaField([
        'name'  => 'test_field',
        'label' => 'Test Field',
    ]);

    expect($field)->toBeInstanceOf(TextInput::class);
});

it('applies options from array definition', function () {
    $builder = app(FilamentFieldSchemaBuilder::class);

    $field = $builder->buildSchemaField([
        'name'     => 'description',
        'type'     => 'textarea',
        'label'    => 'Description',
        'required' => true,
        'rows'     => 5,
    ]);

    expect($field)->toBeInstanceOf(Field::class);
});

it('labels repeater items from the schema field named in itemLabel', function () {
    $repeater = app(FilamentFieldSchemaBuilder::class)->buildSchemaField([
        'name'      => 'members',
        'type'      => 'repeater',
        'schema'    => [['name' => 'name', 'type' => 'text']],
        'itemLabel' => 'name',
    ]);

    $itemLabel = (new ReflectionProperty($repeater, 'itemLabel'))->getValue($repeater);

    expect($itemLabel)->toBeInstanceOf(Closure::class)
        ->and($itemLabel(['name' => 'Igor']))->toBe('Igor')
        ->and($itemLabel(['name' => null]))->toBeNull()
        ->and($itemLabel([]))->toBeNull();
});

it('keeps an itemLabel that is not a schema field as fixed text', function () {
    $repeater = app(FilamentFieldSchemaBuilder::class)->buildSchemaField([
        'name'      => 'members',
        'type'      => 'repeater',
        'schema'    => [['name' => 'name', 'type' => 'text']],
        'itemLabel' => 'Team member',
    ]);

    expect((new ReflectionProperty($repeater, 'itemLabel'))->getValue($repeater))->toBe('Team member');
});
