@php
    $statePath = $getStatePath();
    $attachmentPath = 'componentFileAttachments.' . $statePath;
    $binding = $applyStateBindingModifiers("\$entangle('{$statePath}')");
@endphp

<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div
        wire:ignore
        id="editorjs-{{ str_replace('.', '-', $statePath) }}"
        {{ $getExtraAttributeBag()->class(['editorjs-wrapper']) }}
        x-data="editorjs({
            state: $wire.{{ $binding }},
            statePath: @js($statePath),
            placeholder: @js($getPlaceholder()),
            readOnly: @js($isDisabled()),
            tools: @js($getTools()),
            minHeight: @js($getMinHeight()),
            wire: {
                upload: (_key, ...args) => $wire.upload(@js($attachmentPath), ...args),
                callSchemaComponentMethod: (...args) => $wire.callSchemaComponentMethod(...args),
            },
            componentKey: @js($getKey()),
            imageMimeTypes: @js(config('filament-editorjs.image_mime_types')),
            maxSize: 5242880,
            canUpload: @js($recordExists()),
        })"
    ></div>
</x-dynamic-component>
