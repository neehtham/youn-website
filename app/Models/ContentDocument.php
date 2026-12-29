<?php

namespace App\Models;

use Athphane\FilamentEditorjs\FilamentEditorjs;
use Dom\Element;
use Dom\HTMLDocument;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class ContentDocument
{
    public const array BLOCK_TYPES = ['paragraph', 'header', 'list', 'image', 'quote', 'delimiter'];

    public static function normalize(?array $content): array
    {
        if (array_is_list($content ?? [])) {
            return ['blocks' => self::fromBuilder($content ?? [])];
        }

        $blocks = collect(is_array($content['blocks'] ?? null) ? $content['blocks'] : [])
            ->filter(fn (mixed $block): bool => is_array($block)
                && in_array($block['type'] ?? null, self::BLOCK_TYPES, true)
                && is_array($block['data'] ?? null));

        return array_replace($content, ['blocks' => $blocks->values()->all()]);
    }

    public static function editorState(?array $content, ?HasMedia $record): array
    {
        $document = self::normalize($content);
        $media = $record?->getMedia($record->editorjsMediaCollectionName())->keyBy('id');

        foreach ($document['blocks'] as &$block) {
            if ($block['type'] !== 'image') {
                continue;
            }

            $file = is_array($block['data']['file'] ?? null) ? $block['data']['file'] : [];
            $id = $file['media_id'] ?? null;
            $attachment = is_numeric($id) ? $media?->get($id) : null;
            $file['url'] = match (true) {
                $attachment !== null => route('content.media', $attachment->uuid, absolute: false),
                is_string($file['legacy_path'] ?? null) => self::legacyImageUrl($file['legacy_path']),
                default => '',
            };
            $block['data']['file'] = $file;
        }
        unset($block);

        return $document;
    }

    public static function forEditing(?array $content, ?HasMedia $record): array
    {
        $document = self::editorState($content, $record);

        // The bundled Editor.js list tool expects plain strings. Keep the
        // source nesting for the public page until an editor saves the list.
        foreach ($document['blocks'] as &$block) {
            if ($block['type'] === 'list') {
                $block['data']['items'] = self::editableListItems($block['data']['items'] ?? []);
            }
        }

        return $document;
    }

    private static function editableListItems(array $items): array
    {
        $editable = [];

        foreach ($items as $item) {
            if (is_array($item)) {
                $editable[] = $item['content'] ?? '';
                array_push($editable, ...self::editableListItems($item['items'] ?? []));
            } else {
                $editable[] = $item;
            }
        }

        return $editable;
    }

    public static function render(HasMedia $record, ?array $content = null): string
    {
        $document = self::editorState($content ?? $record->content, $record);
        $html = FilamentEditorjs::renderContent($document, ['wrapper_template' => 'content.blocks']);
        $config = (new HtmlSanitizerConfig)
            ->allowRelativeLinks()->allowRelativeMedias()
            ->allowLinkSchemes(['https', 'http', 'mailto'])->allowMediaSchemes(['https', 'http'])
            ->allowElement('a', ['href'])->allowElement('img', ['src', 'alt', 'loading']);

        foreach (['p', 'h2', 'h3', 'ul', 'ol', 'li', 'strong', 'b', 'em', 'i', 'u', 's', 'br', 'hr', 'figure', 'figcaption', 'blockquote', 'cite'] as $tag) {
            $config = $config->allowElement($tag);
        }

        return (new HtmlSanitizer($config))->sanitize($html);
    }

    private static function legacyImageUrl(string $path): string
    {
        if (! preg_match('/\A[a-zA-Z0-9_-]+\.(?:jpe?g|png|webp|gif|bmp|avif)\z/i', $path)) {
            return '';
        }

        $disk = Storage::disk(config('filament.default_filesystem_disk'));

        return $disk->providesTemporaryUrls()
            ? $disk->temporaryUrl($path, now()->addMinutes(10))
            : $disk->url($path);
    }

    /** @return list<array{type: string, data: array}> */
    private static function fromBuilder(array $blocks): array
    {
        $converted = [];

        foreach ($blocks as $block) {
            $data = $block['data'] ?? [];

            if (($block['type'] ?? null) === 'image' && filled($data['url'] ?? null)) {
                $converted[] = ['type' => 'image', 'data' => [
                    'file' => ['legacy_path' => $data['url']],
                    'caption' => $data['alt'] ?? '',
                ]];
            }

            if (($block['type'] ?? null) === 'text' && filled($data['body'] ?? null)) {
                $html = HTMLDocument::createFromString($data['body'], LIBXML_NOERROR, 'UTF-8');

                foreach ($html->body->childNodes as $node) {
                    $tag = $node instanceof Element ? $node->localName : null;
                    $text = $node instanceof Element ? $node->innerHTML : e($node->textContent);

                    if ($tag === 'hr') {
                        $converted[] = ['type' => 'delimiter', 'data' => []];
                    }

                    if (in_array($tag, ['script', 'style'], true) || ! filled(trim($text))) {
                        continue;
                    }

                    $converted[] = match ($tag) {
                        'h1', 'h2', 'h3', 'h4', 'h5', 'h6' => ['type' => 'header', 'data' => [
                            'text' => $text, 'level' => in_array($tag, ['h1', 'h2'], true) ? 2 : 3,
                        ]],
                        'ul', 'ol' => ['type' => 'list', 'data' => [
                            'style' => $tag === 'ol' ? 'ordered' : 'unordered',
                            'items' => self::legacyListItems($node),
                        ]],
                        'blockquote' => ['type' => 'quote', 'data' => ['text' => $text, 'caption' => '']],
                        default => ['type' => 'paragraph', 'data' => ['text' => $text]],
                    };
                }
            }
        }

        return $converted;
    }

    private static function legacyListItems(Element $list): array
    {
        $items = [];

        foreach ($list->childNodes as $item) {
            if (! $item instanceof Element || $item->localName !== 'li') {
                continue;
            }

            $nested = [];
            foreach (iterator_to_array($item->childNodes) as $child) {
                if ($child instanceof Element && in_array($child->localName, ['ul', 'ol'], true)) {
                    array_push($nested, ...self::legacyListItems($child));
                    $child->remove();
                }
            }

            $items[] = ['content' => $item->innerHTML, 'items' => $nested, 'meta' => new \stdClass];
        }

        return $items;
    }
}
