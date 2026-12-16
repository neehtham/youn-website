<?php

namespace Database\Seeders;

use App\Models\Event;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EventSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $events = [
            [
                'title' => 'String',
                'slug' => 'string',
                'excerpt' => 'Our very first own program launched in 2024 with a total of 1 event held and many more planned and ready to be held.',
                'paragraph1' => 'String is an initiative designed to foster connectivity and collaboration among youth. This event serves as a platform for young individuals to share their ideas, learn from experienced professionals, and work together to enhance their communities.',
                'paragraph2' => 'Monthly events are hosted for 30+ participants aged 15-30, featuring a guest speaker aligned with the theme to provide insights and expertise. These events offer opportunities for interactive discussions, learning from professionals, and engaging in diverse outdoor activities, creating a dynamic and enriching experience for all attendees.',
            ],
            [
                'title' => 'Set Your Goal',
                'slug' => 'set-your-goal',
                'excerpt' => 'An event started by a collaboration between YOUN and Al-Hijrah held every year in Ramadan.',
                'paragraph1' => 'SET YOUR GOAL is a highly anticipated annual outdoor event that takes place during Ramadan, designed to foster learning, entertainment, and community connection. This welcoming gathering invites individuals and their loved ones to come together to grow, share, and celebrate the blessings of the holy month in a vibrant atmosphere.',
                'paragraph2' => 'Organized in collaboration with various NGOs, SYG offers a unique opportunity for attendees to deepen their understanding of Islamic teachings through engaging discussions with renowned scholars from the Maldives. In addition to enriching educational experiences, the event features a variety of fun activities for children, making it a delightful evening for families to enjoy outdoors.',
            ],
            [
                'title' => 'King Of The Ring',
                'slug' => 'king-of-the-ring',
                'excerpt' => 'The physical activity held monthly to promote a healthy lifestyle and bonding within our volunteer group.',
                'paragraph1' => 'YOUN King of the Ring is a dynamic weekly sports event that offers participants an engaging experience in crystal-clear water while promoting personal growth. Attendees will take part in challenging water-based activities that test their strength, endurance, and agility, all within a supportive environment.',
                'paragraph2' => 'Each event features a special guest—an expert or well-known figure—who shares motivational lessons and competes alongside participants. This unique format fosters camaraderie and emphasizes that success is rooted in teamwork, resilience, and a commitment to learning. YKOTR provides an exciting way to challenge yourself and connect with others.',
            ],
        ];

        foreach ($events as $event) {
            DB::transaction(function () use ($event): void {
                $record = Event::firstOrCreate(['slug' => $event['slug']], [
                    'title' => $event['title'],
                    'excerpt' => $event['excerpt'],
                    'content' => ['blocks' => [
                        ['type' => 'paragraph', 'data' => ['text' => e($event['paragraph1'])]],
                        ['type' => 'paragraph', 'data' => ['text' => e($event['paragraph2'])]],
                    ]],
                    'published_verified_at' => now(),
                ]);

                if ($record->wasRecentlyCreated) {
                    if ($record->slug === 'string') {
                        $this->seedStringExample($record);
                    }

                    $record->forceFill(['published_at' => $record->published_verified_at, 'published_snapshot' => $record->draftSnapshot(['en'])])->saveQuietly();
                }
            });
        }
    }

    private function seedStringExample(Event $event): void
    {
        $assets = public_path('images/program_images');
        $event->addMedia($assets.'/String1.jpg')->preservingOriginal()
            ->usingName('String participants gathered in front of the programme logo')->toMediaCollection('cover');
        $inline = $event->addMedia($assets.'/String2.jpg')->preservingOriginal()
            ->usingName('Participants seated at a String session')->toMediaCollection('content_images');

        foreach ([
            'String1.jpg' => 'Group photo at String',
            'String2.jpg' => 'Participants listening at their table',
            'String3.jpg' => 'Attendees seated at a String session',
        ] as $filename => $name) {
            $event->addMedia($assets.'/'.$filename)->preservingOriginal()
                ->usingName($name)->toMediaCollection('gallery');
        }

        [$intro, $overview] = $event->content['blocks'];
        $event->update(['content' => ['blocks' => [
            $intro,
            ['type' => 'image', 'data' => [
                'file' => ['media_id' => $inline->id],
                'caption' => 'Participants seated at a String session.',
            ]],
            ['type' => 'header', 'data' => ['text' => 'What happens at String', 'level' => 2]],
            $overview,
            ['type' => 'header', 'data' => ['text' => 'What to expect', 'level' => 3]],
            ['type' => 'list', 'data' => [
                'style' => 'unordered',
                'items' => [
                    'A guest speaker with practical experience in the session’s topic.',
                    'Interactive discussions where participants share ideas and learn from each other.',
                    'Outdoor activities that give participants a chance to connect.',
                ],
            ]],
            ['type' => 'quote', 'data' => [
                'text' => 'String is an initiative designed to foster connectivity and collaboration among youth.',
                'caption' => 'String programme overview',
                'alignment' => 'left',
            ]],
            ['type' => 'delimiter', 'data' => []],
        ]]]);
    }
}
