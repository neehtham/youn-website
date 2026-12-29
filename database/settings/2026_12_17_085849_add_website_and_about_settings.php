<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    private const DEFAULTS = [
        'website.logo' => null,
        'website.name' => ['en' => 'YOUN', 'dv' => 'ޔޫން'],
        'website.contact_email' => 'youthunionmv@gmail.com',
        'website.phone' => '+960 9954290',
        'website.address' => ['en' => null, 'dv' => null],
        'website.social_handle' => '@youthunionmv',
        'website.socials' => [
            ['platform' => 'Instagram', 'url' => 'https://www.instagram.com/youthunionmv/'],
            ['platform' => 'Facebook', 'url' => 'https://www.facebook.com/youthunionmv/'],
            ['platform' => 'TikTok', 'url' => 'https://tiktok.com/@youthunionmv'],
            ['platform' => 'YouTube', 'url' => 'https://youtube.com/@youthunionmv'],
        ],
        'website.links' => [
            ['label' => ['en' => 'About us', 'dv' => 'އަހަރެމެން'], 'url' => '/About'],
            ['label' => ['en' => 'Donate', 'dv' => 'އެހީ'], 'url' => '/Donate'],
        ],
        'about.use_published_page' => true,
        'about.introduction' => [
            'en' => 'Our organization aims to develop and shape the future of youth, guiding them to hold honorable values, live a responsible life, and be useful to the community. This involves works targeted at promoting health mentally and physically, establishing and elevating useful skills, offering a platform to engage in community work, and enjoying occasional fun activities both indoors and outdoors.',
            'dv' => 'އަހަރެމެންގެ ޖަމިއްޔާގެ މަޤްޞަދަކީ ހެޔޮ އަޚްލާޤާއި ޒިންމާދާރުކަމާއެކު މުޖުތަމަޢަށް ފައިދާކުރާ ޒުވާން ޖީލެއް ބިނާކުރުމެވެ. މި މަޤްޞަދު ޙާޞިލުކުރުމަށް ޒުވާނުންގެ ނަފްސާނީ އަދި ޖިސްމާނީ ޞިއްޙަތު ރަނގަޅުކުރުމަށާއި، ހުނަރުތައް ތަރައްޤީކުރުމަށާއި، މުޖުތަމަޢުގެ މަސައްކަތްތަކާއި މަޖާ ހަރަކާތްތަކުގައި ބައިވެރިވުމަށް ފުރުޞަތުތައް ފަހިކޮށްދެމެވެ.',
        ],
        'about.vision' => ['en' => 'Shaping generations of responsible youth', 'dv' => 'ޒިންމާދާރު ޒުވާން ޖީލުތަކެއް ބިނާކުރުން'],
        'about.mission' => ['en' => 'To become the platform for youth to grow, enjoy, and succeed.', 'dv' => 'ޒުވާނުންނަށް ކުރިއަރައި، މަޖާކޮށް، ކާމިޔާބުވެވޭނެ މައިދާނެއް ފަހިކޮށްދިނުން.'],
    ];

    public function up(): void
    {
        foreach (self::DEFAULTS as $key => $value) {
            $this->migrator->add($key, $value);
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::DEFAULTS) as $key) {
            $this->migrator->delete($key);
        }
    }
};
