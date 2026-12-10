<?php

namespace App\Filament\Resources\Posts\Pages;

use App\Filament\Resources\Posts\PostResource;
use App\Filament\Resources\Posts\Schemas\PostForm;
use App\Models\Category;
use App\Models\Post;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Components\Attributes\Unexposed;

class EditPost extends EditRecord
{
    protected static string $resource = PostResource::class;

    #[Unexposed]
    public function hasCombinedRelationManagerTabsWithContent(): bool
    {
        $post = $this->getRecord();

        return $post instanceof Post && $post->category->slug === Category::DEFAULT;
    }

    #[Unexposed]
    public function getContentTabLabel(): string
    {
        return __('Article');
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        return PostForm::normalizeImageUpload($data);
    }

    /**
     * A proposal still waiting for review comes with the techniques it detected already ticked.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (($data['proposal_status'] ?? null) === 'pending' && empty($data['propaganda_techniques'])) {
            $data['propaganda_techniques'] = Post::techniqueCodes($data['proposal_techniques'] ?? null);
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('applyProposal')
                ->label('Apply Unspun proposal')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (Post $record): bool => $record->proposal_status === 'pending')
                ->requiresConfirmation()
                ->modalDescription('The proposed excerpt and note replace the current ones. Have you checked the note and added sources?')
                ->action(function (Post $record): void {
                    // Keep any edits made to the proposal in the form before applying it.
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);
                    $record->refresh()->applyProposal();
                    // Every field applyProposal() sets, or pressing Save afterwards would write back the old values.
                    $this->refreshFormData(['excerpt', 'no_excerpt_reason', 'editorial_note', 'propaganda_techniques', 'proposal_status']);
                }),
            Action::make('rejectProposal')
                ->label('Reject proposal')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (Post $record): bool => $record->proposal_status === 'pending')
                ->requiresConfirmation()
                ->action(function (Post $record): void {
                    $record->rejectProposal();
                    $this->refreshFormData(['proposal_status']);
                }),
            DeleteAction::make(),
            RestoreAction::make(),
            ForceDeleteAction::make(),
        ];
    }
}
