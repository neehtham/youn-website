<?php

namespace Database\Seeders;

use App\Models\Page;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EditorJsShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $page = Page::firstOrCreate(['slug' => 'editorjs-showcase'], [
                'title' => 'Inside String • ސްޓްރިންގް',
                'title_dv' => 'ސްޓްރިންގް',
                'content' => ['blocks' => []],
            ]);

            if (! $page->wasRecentlyCreated) {
                return;
            }

            $image = $page->addMedia(public_path('images/program_images/String2.jpg'))
                ->preservingOriginal()->toMediaCollection($page->editorjsMediaCollectionName());

            $page->update([
                'content' => $this->document($image->id, false),
                'content_dv' => $this->document($image->id, true),
            ]);
            $page->forceFill(['published_at' => now(), 'published_snapshot' => $page->draftSnapshot()])->saveQuietly();
        });
    }

    private function document(int $imageId, bool $dv): array
    {
        return ['blocks' => [
            ['type' => 'header', 'data' => ['level' => 2, 'text' => $dv ? 'އެއްކޮށް ދަސްކުރަމާ' : 'Meeting the group']],
            ['type' => 'paragraph', 'data' => ['text' => $dv
                ? 'އަހަރެމެންގެ <b>ޚިޔާލުތައް</b> އެކަކު އަނެކަކާ ހިއްސާ ކުރަމާ. <a href="/dv/Programes">އިތުރު ޕްރޮގްރާމްތައް</a>'
                : 'At <b>String</b>, a guest speaker opens the conversation. The rest of the session belongs to the people around the table. Explore <a href="/en/Programes">more programmes</a>.']],
            ['type' => 'image', 'data' => [
                'file' => ['media_id' => $imageId],
                'caption' => $dv ? 'ސްޓްރިންގްގެ ބައިވެރިން' : 'Participants at a String discussion.',
            ]],
            ['type' => 'header', 'data' => ['level' => 3, 'text' => $dv ? 'ގެންނަންވީ ތަކެތި' : 'What to bring']],
            ['type' => 'list', 'data' => ['style' => 'unordered', 'items' => $dv
                ? ['ސުވާލެއް', 'އައު ޚިޔާލެއް']
                : ['A question for the speaker', 'An idea for your community']]],
            ['type' => 'quote', 'data' => [
                'text' => $dv ? 'އެއްކޮށް ކުރެވޭނީ ކޮން ކަމެއް؟' : 'What could we build together?',
                'caption' => 'ސްޓްރިންގް • YOUN', 'alignment' => 'left',
            ]],
            ['type' => 'delimiter', 'data' => []],
            ['type' => 'header', 'data' => ['level' => 3, 'text' => $dv ? 'ރައްޓެހިއަކާއެކު މަސައްކަތް ކުރަމާ' : 'Try it with a friend']],
            ['type' => 'list', 'data' => ['style' => 'ordered', 'items' => $dv
                ? ['މައްސަލައެއް ހޮވާލާ.', 'ޚިޔާލުތަކަށް އަޑުއަހާ.', 'ހަލްލެއް ހޯދާ.']
                : ['Choose a local issue.', 'Listen to each other’s ideas.', 'Agree on one <i>small step</i> to take this week.']]],
        ]];
    }
}
