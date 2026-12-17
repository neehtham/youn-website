<?php

namespace Database\Seeders;

use App\Models\MediaAsset;
use App\Models\Page;
use App\Models\PodcastEpisode;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PodcastShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $editor = User::whereNull('disabled_at')->whereIn('role', ['admin', 'super_admin'])->firstOrFail();

        DB::transaction(function () use ($editor): void {
            $page = Page::firstOrCreate(['slug' => 'podcast'], [
                'title' => 'Unified podcast',
                'title_dv' => 'ޔުނިފައިޑް ޕޮޑްކާސްޓް',
                'content' => $this->paragraph('On Unified, young people share what they learn by volunteering with YOUN. These sample episodes link to searches on YouTube and Spotify.'),
                'content_dv' => $this->paragraph('ޔުނިފައިޑްގައި ޒުވާނުން ޔޫންގައި ވޮލަންޓިއަރުކޮށް ލިބުނު ތަޖުރިބާ ހިއްސާކުރެއެވެ. މި ނަމޫނާ އެޕިސޯޑްތަކުގެ ލިންކުތަކުން ޔޫޓިއުބާއި ސްޕޮޓިފައިން ހޯދޭނެއެވެ.'),
            ]);
            if ($page->wasRecentlyCreated) {
                $page->forceFill(['published_at' => now()->subWeek(), 'published_snapshot' => $page->draftSnapshot()])->saveQuietly();
            }

            $this->episode($editor, 'finding-your-voice', 'String2.jpg', 'Participants around a table', 'މޭޒުވަށާ އިންނަވާ ބައިވެރިން', [
                'title' => 'Finding your voice at the table',
                'title_dv' => 'ތިބާގެ ޚިޔާލު ހިއްސާކުރުން',
                'description' => 'How do you speak up in a room full of strangers? Two volunteers remember their first String roundtable.',
                'description_dv' => 'ނޭނގޭ މީހުން މެދުގައި ޚިޔާލު ހިއްސާކުރާނީ ކިހިނެއް؟ ދެ ވޮލަންޓިއަރުން ސްޓްރިންގްގެ ފުރަތަމަ މަޝްވަރާ ހަނދާންކުރެއެވެ.',
                'feedback_enabled' => true,
            ], 1);
            $this->episode($editor, 'meeting-the-team', 'String1.jpg', 'Group photo at String', 'ސްޓްރިންގްގެ ގްރޫޕް ފޮޓޯ', [
                'title' => 'Meeting the team',
                'title_dv' => 'ޓީމާ ތަޢާރަފުވުން',
                'description' => 'From setting up chairs to welcoming guests, the String team talks about creating a space where everyone can join in.',
                'description_dv' => 'ގޮނޑިތައް އެޅުމުން ފެށިގެން މެހެމާނުންނަށް މަރުޙަބާ ކިޔުމާ ހަމައަށް ކުރާ މަސައްކަތް ސްޓްރިންގް ޓީމު ހިއްސާކުރެއެވެ.',
            ], 5);
            $this->episode($editor, 'questions-from-listeners', 'String3.jpg', 'Listening to the speaker', 'މުޤައްރިރަށް އަޑުއަހާ ބައިވެރިން', [
                'title' => 'Questions from listeners',
                'description' => 'A draft for the next listener Q&A, awaiting translation.',
            ]);
        });
    }

    private function paragraph(string $text): array
    {
        return ['blocks' => [['type' => 'paragraph', 'data' => ['text' => $text]]]];
    }

    private function episode(User $editor, string $slug, string $file, string $alt, string $altDv, array $data, ?int $daysAgo = null): void
    {
        if (PodcastEpisode::where('slug', $slug)->exists()) {
            return;
        }

        $asset = new MediaAsset(['alt_text' => $alt, 'alt_text_dv' => $altDv]);
        $asset->uploaded_by = $editor->id;
        $asset->save();
        $asset->addMedia(public_path('images/program_images/'.$file))->preservingOriginal()->toMediaCollection('asset');

        $episode = PodcastEpisode::create([
            ...$data, 'slug' => $slug, 'cover_media_asset_id' => $asset->id,
            'youtube_url' => 'https://www.youtube.com/results?search_query=Unified+Youth+Union+Maldives',
            'spotify_url' => 'https://open.spotify.com/search/Unified%20Youth%20Union%20Maldives',
        ]);
        if ($daysAgo !== null) {
            $episode->forceFill(['published_at' => now()->subDays($daysAgo), 'published_snapshot' => $episode->draftSnapshot()])->saveQuietly();
        }
    }
}
