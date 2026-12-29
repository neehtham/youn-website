<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\News;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class NewsShowcaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(EditorJsShowcaseSeeder::class);

        DB::transaction(function (): void {
            $event = Event::firstOrCreate(['slug' => 'string-roundtable'], [
                'title' => 'String roundtable',
                'title_dv' => 'ސްޓްރިންގް މަޝްވަރާ',
                'excerpt' => 'A space for young people to share ideas with a guest speaker and each other.',
                'excerpt_dv' => 'ޒުވާނުންނަށް ޚިޔާލު ހިއްސާކުރުމަށް ފުރުޞަތެއް.',
                'content' => $this->paragraphs('Bring a question about your community. After a short talk, small groups explore the question together and choose one idea to try.',
                    '<a href="/en/Pages/editorjs-showcase">Take a closer look at a String session</a>.'),
                'content_dv' => $this->paragraphs('މުޖުތަމަޢަށް މަންފާވާނެ ޚިޔާލެއް ގެނެސް އެކުގައި މަޝްވަރާ ކުރަމާ.',
                    '<a href="/dv/Pages/editorjs-showcase">ސްޓްރިންގްގެ ޖަލްސާއެއް ބަލާލާ</a>'),
            ]);
            if ($event->wasRecentlyCreated) {
                $this->publishExample($event, 'String1.jpg', 7);
            }

            if ($event->isPublished()) {
                $this->roundtableStory($event);
            }

            $volunteers = News::firstOrCreate(['slug' => 'first-time-volunteers'], [
                'title' => 'A guide for first-time volunteers',
                'title_dv' => 'ފުރަތަމަ ފަހަރަށް ވޮލަންޓިއަރުކުރާ މީހުންނަށް',
                'excerpt' => 'From welcoming guests to setting up a session, here are a few ways to get involved.',
                'excerpt_dv' => 'މެހެމާނުންނަށް މަރުޙަބާ ކިޔުމުން ފެށިގެން އެހީވެދެވޭނެ ގޮތްތައް.',
                'content' => $this->paragraphs('Arrive early and introduce yourself to the coordinator. Tell them what you enjoy doing and how much time you have.',
                    'Try welcoming participants, arranging seats or taking notes. Before you leave, check in with the team about what went well.'),
                'content_dv' => $this->paragraphs('ވަގުތުން އައިސް ޓީމާ ތަޢާރަފުވެ، ތިބާ ކުރަން ކަމުދާ މަސައްކަތްތައް ބުނެދޭ.',
                    'ބައިވެރިންނަށް މަރުޙަބާ ކިޔުމާއި ގޮނޑިތައް އެޅުމުގައި އެހީވެދޭ.'),
            ]);
            if ($volunteers->wasRecentlyCreated) {
                $this->publishExample($volunteers, 'syg1.jpg', 3);
                $volunteers->update(['title' => 'Your first day volunteering with YOUN']);
            }

            $sport = News::firstOrCreate(['slug' => 'teamwork-in-the-water'], [
                'title' => 'Teamwork in the water',
                'title_dv' => 'ކަނޑުގައި އެކުގައި ކުޅެލާ',
                'excerpt' => 'How a day of water games helps volunteers get to know one another.',
                'excerpt_dv' => 'ކަނޑުގައި ކުޅެލުމުން ވޮލަންޓިއަރުންގެ ގުޅުން ބަދަހިވޭ.',
                'content' => $this->paragraphs('King of the Ring brings volunteers together for a different kind of team practice. Players take turns leading, listening and adjusting their plans in the water.'),
                'content_dv' => $this->paragraphs('ކިންގް އޮފް ދަ ރިންގްގައި ވޮލަންޓިއަރުން އެކުގައި ކުޅެމުން ޓީމެއްގެ ގޮތުގައި މަސައްކަތް ކުރަން ދަސްކުރޭ.'),
            ]);
            if ($sport->wasRecentlyCreated) {
                $this->publishExample($sport, 'ykothr1.jpg', 5);
            }

            $review = News::firstOrCreate(['slug' => 'volunteer-meetup-notes'], [
                'title' => 'Volunteer meetup notes',
                'title_dv' => 'ވޮލަންޓިއަރުންގެ ބައްދަލުވުން',
                'content' => $this->paragraphs('Confirm the next meeting date before publication.'),
                'content_dv' => $this->paragraphs('ޝާއިޢުކުރުގެ ކުރިން ތާރީޚު ކަށަވަރުކުރޭ.'),
            ]);
            if ($review->wasRecentlyCreated) {
                $review->forceFill(['needs_review' => true])->save();
            }
        });
    }

    private function roundtableStory(Event $event): void
    {
        $story = News::firstOrCreate(['slug' => 'inside-the-roundtable'], [
            'event_id' => $event->id,
            'title' => 'Young voices take the lead at String',
            'title_dv' => 'ސްޓްރިންގްގައި ޒުވާނުންގެ އަޑު',
            'excerpt' => 'A photo story from the roundtable where young people turned questions into plans for their community.',
            'excerpt_dv' => 'ޒުވާނުން ޚިޔާލު ހިއްސާކުރި ޖަލްސާގެ ފޮޓޯތައް.',
            'content' => $this->paragraphs('The conversation started with a question. What would you change in your neighbourhood if you had a team to help?',
                'Around the tables, participants compared experiences and chose one idea to develop together. The photographs below capture those conversations.'),
            'content_dv' => $this->paragraphs('ތިބާއަށް އެހީވާނެ ޓީމެއް ލިބިއްޖެނަމަ ރަށުގައި ބަދަލުކުރާނީ ކޮން ކަމެއް؟',
                'ބައިވެރިން ތަޖުރިބާ ހިއްސާކޮށް އެކުގައި ކުރާނެ ކަމެއް ހޮވާލިއެވެ.'),
        ]);
        if (! $story->wasRecentlyCreated) {
            return;
        }

        foreach ([
            ['String1.jpg', 'Group photo at String', 'ސްޓްރިންގްގެ ގްރޫޕް ފޮޓޯ'],
            ['String2.jpg', 'Participants around a table', 'މޭޒުވަށާ އިންނަވާ ބައިވެރިން'],
            ['String3.jpg', 'Listening to the speaker', 'މުޤައްރިރަށް އަޑުއަހާ ބައިވެރިން'],
        ] as [$file, $alt, $altDv]) {
            $story->addMedia(public_path('images/program_images/'.$file))->preservingOriginal()
                ->usingName($alt)->withCustomProperties(['alt_dv' => $altDv])->toMediaCollection('gallery');
        }

        $this->publishExample($story, 'String3.jpg', 1);
    }

    private function publishExample(Event|News $record, string $file, int $daysAgo): void
    {
        $record->addMedia(public_path('images/program_images/'.$file))->preservingOriginal()->toMediaCollection('cover');
        $record->forceFill([
            'published_at' => now()->subDays($daysAgo),
            'published_snapshot' => $record->draftSnapshot(),
        ])->saveQuietly();
    }

    private function paragraphs(string ...$paragraphs): array
    {
        return ['blocks' => array_map(fn (string $text) => ['type' => 'paragraph', 'data' => ['text' => $text]], $paragraphs)];
    }
}
