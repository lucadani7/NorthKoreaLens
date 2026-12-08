<?php

namespace App\Filament\Resources\Posts\Schemas;

use App\Models\Category;
use App\Models\Post;
use App\Models\Topic;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PostForm
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function normalizeImageUpload(array $data): array
    {
        $uploadedImage = $data['image_upload'] ?? null;
        unset($data['image_upload']);

        if (is_string($uploadedImage) && $uploadedImage !== '') {
            $data['image_url'] = '/storage/'.ltrim($uploadedImage, '/');
        }

        return $data;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Content')
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->required()
                        ->maxLength(255),
                    Textarea::make('excerpt')
                        ->rows(3)
                        ->hint(fn (?Post $record): ?string => $record !== null && filled($record->excerpt) && trim($record->excerpt) === trim($record->title)
                            ? 'Same as the title: empty it or write a real excerpt'
                            : null)
                        ->hintColor('danger')
                        ->helperText('For third-party articles keep this to a short excerpt, never the full text.'),
                    Select::make('no_excerpt_reason')
                        ->label('When there is no excerpt, tell readers')
                        ->options([
                            'propaganda_only' => 'The article contains only propaganda, nothing to summarise',
                            'text_not_found' => 'The Rodong Sinmun site did not load, the summary will follow',
                        ])
                        ->placeholder('Nothing')
                        ->helperText('Shown in every language instead of the excerpt, only while the excerpt is empty.'),
                    Textarea::make('body')
                        ->rows(12)
                        ->helperText('Full text, only for content written by the NK Lens team.'),
                    Textarea::make('editorial_note')
                        ->label('What the article doesn\'t say')
                        ->rows(4)
                        ->helperText('Editorial context with independent sources. Shown in a box under the post, above all on propaganda.'),
                    CheckboxList::make('propaganda_techniques')
                        ->label('Propaganda techniques')
                        ->options([
                            'personality_cult' => 'Personality cult',
                            'mobilisation_slogans' => 'Mobilisation slogans',
                            'enemy_image' => 'Enemy image',
                            'triumphalism' => 'Triumphalism',
                            'formulaic_language' => 'Formulaic state-media language',
                        ])
                        // Mark what the Unspun service found, so the editor sees where a tick came from.
                        ->descriptions(fn (?Post $record): array => array_fill_keys(
                            Post::techniqueCodes($record?->proposal_techniques),
                            'Detected by the Unspun service',
                        ))
                        ->columns(2)
                        ->helperText('Readers see the ticked techniques. Those the Unspun service detected come ticked; untick any the article does not use.'),
                ]),
            Section::make('Unspun proposal')
                ->description('Suggested by the Rodong Sinmun Unspun service. Nothing here is shown on the site until you apply it with the button at the top. Check every claim in the note and add independent sources before applying.')
                ->columnSpanFull()
                ->collapsible()
                ->visible(fn (?Post $record): bool => $record?->proposal_status !== null)
                ->schema([
                    TextEntry::make('proposal_status')
                        ->label('Status')
                        ->badge()
                        ->color(fn (?string $state): string => match ($state) {
                            'applied', 'unchanged' => 'success',
                            'rejected' => 'danger',
                            default => 'warning',
                        }),
                    TextEntry::make('proposal_reason')
                        ->label('No excerpt proposed')
                        ->visible(fn (?Post $record): bool => $record?->proposal_reason !== null)
                        ->formatStateUsing(fn (?string $state): string => match ($state) {
                            'text_not_found' => 'The article text could not be read: the Rodong Sinmun site loads very slowly and often only in part. Try again later with "sail artisan posts:unspin --post=ID".',
                            'propaganda_only' => 'The article contains only propaganda: there is no factual sentence to use as an excerpt.',
                            default => (string) $state,
                        }),
                    Textarea::make('proposed_excerpt')
                        ->label('Proposed excerpt')
                        ->rows(3),
                    Textarea::make('proposed_editorial_note')
                        ->label('Proposed "What the article doesn\'t say"')
                        ->rows(5)
                        ->helperText('Generated from keywords, without sources: verify it and add sources before applying.'),
                ]),
            Section::make('Translations')
                ->description('The same post in other languages. Empty fields fall back to the text above.')
                ->columnSpanFull()
                ->collapsible()
                ->schema([
                    Repeater::make('translations')
                        ->hiddenLabel()
                        ->relationship()
                        ->itemLabel(fn (array $state): ?string => config('locales.supported.'.($state['locale'] ?? ''), $state['locale'] ?? null))
                        ->collapsed()
                        ->addActionLabel('Add a language')
                        ->schema([
                            Select::make('locale')
                                ->label('Language')
                                ->options(config('locales.supported'))
                                ->required()
                                ->distinct(),
                            TextInput::make('title')
                                ->required()
                                ->maxLength(255),
                            Textarea::make('excerpt')->rows(3),
                            Textarea::make('body')->rows(12),
                            Textarea::make('editorial_note')
                                ->label('What the article doesn\'t say')
                                ->rows(4),
                        ]),
                ]),
            Section::make('Classification')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Select::make('category_id')
                        ->label('Section')
                        ->relationship('category', 'sort_order', fn ($query) => $query->orderBy('sort_order'))
                        ->getOptionLabelFromRecordUsing(fn (Category $record) => $record->name())
                        ->live()
                        ->required(),
                    Select::make('news_event_id')
                        ->label('News event')
                        ->relationship('newsEvent', 'title')
                        ->searchable()
                        ->visible(fn (Get $get): bool => Category::whereKey($get('category_id'))->where('slug', Category::DEFAULT)->exists())
                        ->createOptionForm([
                            TextInput::make('title')->required()->maxLength(255),
                        ])
                        ->editOptionForm([
                            TextInput::make('title')->required()->maxLength(255),
                        ])
                        ->helperText('Choose the same event for articles that cover it. Clear the selection to show this article separately.'),
                    Select::make('topics')
                        ->label('Topics')
                        ->relationship('topics', 'sort_order', fn ($query) => $query->orderBy('sort_order'))
                        ->getOptionLabelFromRecordUsing(fn (Topic $record) => $record->name())
                        ->multiple()
                        ->preload()
                        ->helperText('Shown as filters inside the section, e.g. Curiosities → History.'),
                    Select::make('source_id')
                        ->label('Source')
                        ->relationship('source', 'name')
                        ->searchable()
                        ->preload()
                        ->helperText('Empty for posts written by the NK Lens team.'),
                    TextInput::make('language')
                        ->required()
                        ->default('en')
                        ->maxLength(5),
                    DateTimePicker::make('published_at')
                        ->label('Published')
                        ->helperText('Empty keeps the post as a draft. A future date schedules it.'),
                ]),
            Section::make('Links')
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('original_url')
                        ->label('Original article')
                        ->url()
                        ->maxLength(2048),
                    FileUpload::make('image_upload')
                        ->label('Upload image')
                        ->image()
                        ->disk('public')
                        ->directory('post-images')
                        ->visibility('public')
                        ->maxSize(5120)
                        ->helperText('An uploaded image replaces the image URL or public path below when saved.'),
                    TextInput::make('image_url')
                        ->label('Image URL or public path')
                        ->helperText('Use a full URL or a path under public/, such as /images/curiosities/….jpg.')
                        ->maxLength(2048),
                    TextInput::make('image_credit')
                        ->label('Image credit')
                        ->helperText('Author and licence, e.g. "Photo: …, CC BY-SA 4.0, via Wikimedia Commons".')
                        ->maxLength(500),
                    Textarea::make('epigraph')
                        ->label('Epigraph')
                        ->helperText('Optional verse or quote, shown centred in bold italics above the text. One line per row; the same in every language.')
                        ->rows(5)
                        ->columnSpanFull(),
                    Select::make('title_language')
                        ->label('Language of the title')
                        ->options(config('locales.supported'))
                        ->placeholder('The language of each translation')
                        ->helperText('Only for a title kept the same in every language: the audio reads it with a voice for this language.'),
                    Select::make('epigraph_language')
                        ->label('Language of the epigraph')
                        ->options(config('locales.supported'))
                        ->placeholder('Unknown (not read in the audio)')
                        ->helperText('The audio recites the epigraph with a voice for this language.'),
                    Toggle::make('strong_language')
                        ->label('Contains vulgar language')
                        ->helperText('Readers see a warning above the text, and the audio reads it before the title.'),
                ]),
        ]);
    }
}
